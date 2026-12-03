<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\PlatformReview;
use App\Rules\NoLinks;
use Illuminate\Http\Request;

class PlatformReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['published', 'hidden'], true) ? $request->query('status') : null;
        $rating = (int) $request->query('rating') ?: null;

        $query = PlatformReview::with('user')->latest();
        if ($status) {
            $query->where('status', $status);
        }
        if ($rating) {
            $query->where('rating', $rating);
        }

        return view('admin.platform-reviews.index', [
            'reviews' => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'rating' => $rating,
            'total' => PlatformReview::count(),
            'avg' => (float) (PlatformReview::published()->avg('rating') ?? 0),
            'hidden' => PlatformReview::where('status', 'hidden')->count(),
        ]);
    }

    public function toggle(PlatformReview $review)
    {
        $review->update(['status' => $review->status === 'published' ? 'hidden' : 'published']);
        AdminLog::record('platform_review.'.$review->status, 'Ulasan platform #'.$review->id.' kini '.$review->status, 'platform_review', $review->id);

        return back()->with('success', $review->status === 'published' ? 'Ulasan ditampilkan.' : 'Ulasan disembunyikan dari publik.');
    }

    public function feature(PlatformReview $review)
    {
        $review->update(['is_featured' => ! $review->is_featured]);

        return back()->with('success', $review->is_featured ? 'Ulasan disematkan di atas.' : 'Sematan dilepas.');
    }

    public function reply(Request $request, PlatformReview $review)
    {
        $data = $request->validate(['reply' => ['nullable', 'string', 'max:500', new NoLinks]]);
        $reply = trim((string) ($data['reply'] ?? ''));
        $review->update(['reply' => $reply !== '' ? $reply : null, 'replied_at' => $reply !== '' ? now() : null]);

        return back()->with('success', $reply !== '' ? 'Balasan tersimpan.' : 'Balasan dihapus.');
    }

    public function destroy(PlatformReview $review)
    {
        AdminLog::record('platform_review.delete', 'Menghapus ulasan platform #'.$review->id, 'platform_review', $review->id);
        $review->delete();

        return back()->with('success', 'Ulasan dihapus.');
    }
}
