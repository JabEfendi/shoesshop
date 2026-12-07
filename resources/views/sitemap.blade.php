{{-- resources/views/sitemap.blade.php: template sitemap.xml - menghasilkan daftar URL (loc + changefreq) untuk mesin pencari. --}}<?php echo '<?xml version="1.0" encoding="UTF-8"?>'."\n"; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
{{-- Daftar URL: setiap $path menjadi entri <url>; beranda diberi changefreq mingguan. --}}
@foreach ($urls as $path)
    <url>
        <loc>{{ url($path) }}</loc>
        <changefreq>{{ $path === '/' ? 'weekly' : 'monthly' }}</changefreq>
    </url>
@endforeach
</urlset>
