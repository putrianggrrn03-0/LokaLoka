{{-- Satu banner dari admin. Butuh: $b (Banner), $cls. Teks tampil hanya bila admin mengisinya. --}}
@include('home._tile', [
    'img' => $b->image_url, 'cls' => $cls, 'alt' => $b->title,
    'href' => \App\Models\Banner::safeLink($b->link_url) ? route('banner.go', $b->id) : null, 'nofollow' => true,
    'title' => $b->title, 'subtitle' => $b->subtitle, 'badge' => $b->badge, 'cta' => $b->cta_label,
])
