<?php

namespace App\Http\Controllers;

use App\Models\PlatformReview;
use App\Rules\NoLinks;
use Illuminate\Http\Request;

/** Ulasan untuk platform Lokaloka. Halaman daftar terbuka untuk umum; menulis butuh login. */
class PlatformReviewController extends Controller
{
    public function index(Request $request)
    {
        $published = PlatformReview::published();
        $count = (clone $published)->count();
        $dist = (clone $published)->selectRaw('rating, COUNT(*) as n')->groupBy('rating')->pluck('n', 'rating');

        $user = $request->user();

        return view('platform.reviews', [
            'reviews' => (clone $published)->with('user')->orderByDesc('is_featured')->latest()->paginate(10),
            'count' => $count,
            'avg' => $count ? (float) (clone $published)->avg('rating') : 0,
            'dist' => collect(range(5, 1))->mapWithKeys(fn ($i) => [$i => (int) ($dist[$i] ?? 0)]),
            'mine' => $user && ! $user->isAdmin() ? PlatformReview::where('user_id', $user->id)->first() : null,
            'canWrite' => $user && ! $user->isAdmin(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:10', 'max:600', new NoLinks],
        ], [
            'comment.min' => 'Ceritakan sedikit lebih lengkap (minimal 10 karakter).',
        ]);

        $user = $request->user();
        $existing = PlatformReview::where('user_id', $user->id)->first();

        PlatformReview::updateOrCreate(['user_id' => $user->id], [
            'rating' => $data['rating'],
            'comment' => trim($data['comment']),
            'role_label' => PlatformReview::roleLabelFor($user),
            // Ulasan yang disembunyikan admin tetap tersembunyi walau diedit pemiliknya.
            'status' => $existing?->status ?? 'published',
        ]);

        return redirect()->route('platform.reviews')->with('success', $existing ? 'Ulasan Anda diperbarui. Terima kasih!' : 'Terima kasih atas ulasan Anda!');
    }

    public function destroy(Request $request)
    {
        PlatformReview::where('user_id', $request->user()->id)->delete();

        return redirect()->route('platform.reviews')->with('success', 'Ulasan Anda dihapus.');
    }
}
