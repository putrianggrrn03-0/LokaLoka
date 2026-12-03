<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Order $order, OrderItem $item)
    {
        abort_unless($order->user_id === $request->user()->id && $item->order_id === $order->id, 404);

        if ($order->status !== 'completed' || ! $item->product_id) {
            return back()->with('error', 'Ulasan hanya bisa diberikan setelah pesanan selesai.');
        }

        if (Review::where('order_id', $order->id)->where('product_id', $item->product_id)->exists()) {
            return back()->with('error', 'Anda sudah memberi ulasan untuk produk ini.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000', new \App\Rules\NoLinks],
            'photos' => ['nullable', 'array', 'max:3'],
            'photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'photos.max' => 'Maksimal 3 foto per ulasan.',
            'photos.*.image' => 'Berkas harus berupa foto.',
            'photos.*.mimes' => 'Foto harus JPG, PNG, atau WebP.',
            'photos.*.max' => 'Setiap foto maksimal 2 MB.',
        ]);

        $paths = [];
        foreach ((array) $request->file('photos', []) as $file) {
            $paths[] = $file->store('reviews', 'public');
        }

        Review::create([
            'user_id' => $request->user()->id,
            'product_id' => $item->product_id,
            'order_id' => $order->id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
            'photos' => $paths ?: null,
        ]);

        return back()->with('success', 'Terima kasih atas ulasan Anda!');
    }
}
