<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $query = Review::with(['user', 'product.shop'])->latest();

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $w->where('comment', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        $rating = (int) $request->query('rating');
        if ($rating >= 1 && $rating <= 5) {
            $query->where('rating', $rating);
        }

        return view('admin.reviews.index', [
            'reviews' => $query->paginate(15)->withQueryString(),
            'search' => $search,
            'rating' => $rating ?: null,
            'total' => Review::count(),
            'avg' => (float) Review::avg('rating'),
        ]);
    }

    /** Hapus ulasan yang melanggar aturan (spam, kata kasar, dll). */
    public function destroy(Review $review)
    {
        $review->loadMissing(['user', 'product']);
        $who = $review->user?->name ?? 'pengguna';
        $what = $review->product?->name ?? 'produk';

        foreach ($review->photos ?? [] as $photo) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($photo);
        }
        $review->delete();
        AdminLog::record('review.delete', "Menghapus ulasan {$who} pada \"{$what}\"", 'review', null);

        return back()->with('success', 'Ulasan dihapus.');
    }
}
