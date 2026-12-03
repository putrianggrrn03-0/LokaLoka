<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketService
{
    public function open(User $reporter, array $d, ?Order $order): Ticket
    {
        return DB::transaction(function () use ($reporter, $d, $order) {
            do {
                $code = 'TKT-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
            } while (Ticket::where('code', $code)->exists());

            $ticket = Ticket::create([
                'code' => $code, 'user_id' => $reporter->id, 'order_id' => $order?->id,
                'category' => $d['category'], 'subject' => $d['subject'],
                'priority' => in_array($d['category'], ['pembayaran', 'pengiriman'], true) ? 'high' : 'normal',
                'last_activity_at' => now(),
            ]);

            TicketMessage::create(['ticket_id' => $ticket->id, 'user_id' => $reporter->id, 'channel' => 'reporter', 'body' => $d['message'], 'created_at' => now()]);

            Notifier::toAdmins('Tiket baru '.$ticket->code, $reporter->name.': '.$ticket->subject, route('admin.tickets.show', $ticket->code, false), 'ticket');

            return $ticket;
        });
    }

    /** Tambah pesan pada satu kanal dan atur status serta notifikasi. */
    public function post(Ticket $t, User $author, string $channel, string $body, bool $staff): TicketMessage
    {
        $m = TicketMessage::create(['ticket_id' => $t->id, 'user_id' => $author->id, 'channel' => $channel, 'body' => $body, 'is_staff' => $staff, 'created_at' => now()]);

        $data = ['last_activity_at' => now()];
        if ($channel !== 'internal') {
            if ($staff) {
                $data['status'] = in_array($t->status, ['resolved', 'closed'], true) ? $t->status : 'waiting';
                if ($t->status === 'open' && ! $t->assigned_to) {
                    $data['assigned_to'] = $author->id;
                }
            } else {
                $data['status'] = 'in_progress';
                $data['resolved_at'] = null;
            }
        }
        $t->update($data);

        if ($channel === 'internal') {
            return $m;
        }

        $label = 'Tiket '.$t->code;
        if ($staff) {
            $target = $channel === 'other' ? $t->against : $t->user;
            if ($target) {
                Notifier::to($target, $label.': balasan dari admin', Str::limit($body, 100), route('help.show', $t->code, false), 'ticket');
            }
        } else {
            $url = route('admin.tickets.show', $t->code, false);
            $assignee = $t->assignee;
            $assignee ? Notifier::to($assignee, $label.': pesan baru', Str::limit($body, 100), $url, 'ticket')
                : Notifier::toAdmins($label.': pesan baru', Str::limit($body, 100), $url, 'ticket');
        }

        return $m;
    }

    /** Admin meneruskan keluhan ke pihak terkait (toko, kurir, pembeli). */
    public function forward(Ticket $t, User $admin, User $target, string $body): void
    {
        $t->update(['against_user_id' => $target->id]);
        $this->post($t, $admin, 'other', $body, true);
        TicketMessage::create(['ticket_id' => $t->id, 'user_id' => $admin->id, 'channel' => 'internal', 'is_staff' => true, 'created_at' => now(),
            'body' => 'Keluhan diteruskan ke '.$target->name.' ('.$target->role.').']);
    }

    public function resolve(Ticket $t, User $admin, string $note): void
    {
        $t->update(['status' => 'resolved', 'resolution_note' => $note, 'resolved_at' => now(), 'last_activity_at' => now(), 'assigned_to' => $t->assigned_to ?? $admin->id]);

        foreach (array_filter([['reporter', $t->user], ['other', $t->against]]) as [$channel, $target]) {
            TicketMessage::create(['ticket_id' => $t->id, 'user_id' => $admin->id, 'channel' => $channel, 'is_staff' => true, 'created_at' => now(), 'body' => 'Kendala diselesaikan. '.$note]);
            Notifier::to($target, 'Tiket '.$t->code.' selesai', Str::limit($note, 100), route('help.show', $t->code, false), 'ticket');
        }
    }

    /** Pesanan yang boleh dilaporkan oleh $user. */
    public function orderFor(User $user, ?string $code): ?Order
    {
        if (! $code) {
            return null;
        }
        $q = Order::where('code', $code);
        if ($user->role === 'buyer') {
            $q->where('user_id', $user->id);
        } elseif ($user->role === 'seller') {
            $q->whereHas('shop.partner', fn ($p) => $p->where('user_id', $user->id));
        } elseif ($user->role === 'logistics') {
            $q->whereHas('shipment.courierPartner', fn ($p) => $p->where('user_id', $user->id));
        } else {
            return null;
        }

        return $q->first();
    }

    /** Pilihan pesanan untuk formulir pelaporan. */
    public function orderOptions(User $user)
    {
        $q = Order::latest()->limit(30);
        if ($user->role === 'buyer') {
            $q->where('user_id', $user->id);
        } elseif ($user->role === 'seller') {
            $q->whereHas('shop.partner', fn ($p) => $p->where('user_id', $user->id));
        } elseif ($user->role === 'logistics') {
            $q->whereHas('shipment.courierPartner', fn ($p) => $p->where('user_id', $user->id));
        } else {
            return collect();
        }

        return $q->get(['id', 'code', 'status', 'created_at']);
    }

    public static function openCount(): int
    {
        return Ticket::where('status', 'open')->count();
    }
}
