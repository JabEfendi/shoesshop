{{-- resources/views/app.blade.php: layout root Inertia - kerangka HTML, meta SEO, font, gaya global, dan preloader boot aplikasi. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>document.documentElement.classList.add('boot-loading');</script>
    <title inertia>{{ config('app.name', 'ShoeShop') }}</title>
    <meta name="description" content="ShoeShop - sepatu kulit handmade yang dibuat per pesanan. Pilih model, atur bahan dan detail, lalu produksi dimulai setelah DP.">
    <meta name="theme-color" content="#F5F2EB">
    <meta property="og:site_name" content="{{ config('app.name', 'ShoeShop') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ config('app.name', 'ShoeShop') }} - Sepatu Kulit Handmade">
    <meta property="og:description" content="Sepatu kulit handmade yang dibuat per pesanan. Pilih model, atur bahan dan detail, produksi dimulai setelah DP.">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('assets/images/opt/boots/front-side.webp') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="{{ url()->current() }}">
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => config('app.name', 'ShoeShop'),
            'url' => url('/'),
            'logo' => asset('favicon.svg'),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-mono:400,500|inter:300,400,500,600,700|cormorant-garamond:400,500,600,700|playfair-display:400,500,600,700,800,900|oswald:300,400,500,600,700" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2.0/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', 'Roboto', sans-serif; background: #F5F2EB; }
        .d-grid { display: grid; }
        .gap-1 { gap: .25rem; }
        .gap-2 { gap: .5rem; }
        .gap-3 { gap: 1rem; }
        .gap-4 { gap: 1.5rem; }
        .content-wrapper { margin-left: 0 !important; }
        .main-sidebar { display: none; }
        .brand-link.industrial {
            background: #181714 !important;
            border-bottom: 3px solid #a7671f;
        }
        .card-configurator {
            border-top: 3px solid #a7671f;
            box-shadow: 0 4px 14px 0 rgba(24,23,20,0.25);
        }
        .swatch-color {
            width: 32px; height: 32px; border-radius: 50%;
            border: 2px solid #fff;
            box-shadow: 0 0 0 1px rgba(0,0,0,.15), 0 2px 4px rgba(0,0,0,.15);
            cursor: pointer; transition: transform .15s;
        }
        .swatch-color:hover { transform: scale(1.1); }
        .swatch-color.active { box-shadow: 0 0 0 3px #a7671f; transform: scale(1.15); }
        .option-card {
            cursor: pointer; border: 2px solid transparent;
            transition: all .15s;
        }
        .option-card:hover { border-color: #cac6bf; }
        .option-card.active {
            border-color: #a7671f;
            background: #fff9f1;
        }
        .price-line-through { text-decoration: line-through; color: #888; font-weight: 400; }
        .total-price-box {
            background: linear-gradient(135deg, #22201c 0%, #302d29 100%);
            color: #fff; padding: 18px; border-radius: 6px;
            border-left: 4px solid #cb8f4b;
        }
        .total-price { font-family: 'Oswald', sans-serif; font-size: 2.2rem; color: #ffb74d; }
        .btn-industrial-primary {
            background: linear-gradient(135deg,#a7671f 0%,#8b4e11 100%);
            color: #fff; border: 0; font-weight: 600;
            text-transform: uppercase; letter-spacing: .5px;
        }
        .btn-industrial-primary:hover { background: #8b4e11; color: #fff; box-shadow: 0 6px 18px rgba(139,78,17,.35); }
        .canvas-wrap-3d {
            position: relative; height: 70vh; min-height: 520px; width: 100%;
            background: radial-gradient(ellipse at 50% 80%, #e9e7e3 0%, #cac6bf 50%, #a8a298 100%);
            overflow: hidden; border-radius: 6px;
        }
        .canvas-wrap-3d.loading::before {
            content: "Memuat model 3D...";
            position: absolute; inset: 0; display: flex;
            align-items: center; justify-content: center;
            font-size: 1.1rem; color: #454039; font-weight: 500;
            background: rgba(255,255,255,0.45); backdrop-filter: blur(4px);
            z-index: 10;
        }
        .loading-bar {
            position: absolute; top: 0; left: 0; height: 4px;
            background: linear-gradient(90deg, #a7671f, #ffb74d);
            transition: width .25s; z-index: 11;
        }
    </style>
    <noscript><style>#boot-preloader{display:none!important}html.boot-loading{overflow:auto!important}</style></noscript>
    @verbatim
    <style>
      html.boot-loading { overflow: hidden; }
      #boot-preloader {
        position: fixed; inset: 0; z-index: 10000; display: grid; place-items: center;
        padding: 24px; background: #F5F2EB; color: #171717;
        font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
        transition: opacity .5s cubic-bezier(.23, 1, .32, 1), visibility 0s .5s;
      }
      #boot-preloader.boot-preloader--done { opacity: 0; visibility: hidden; }
      .bp-inner { display: flex; flex-direction: column; align-items: center; width: min(280px, 80vw); text-align: center; }
      .bp-stage { position: relative; width: 172px; height: 172px; }
      .bp-ring { position: absolute; inset: 0; border: 1px dashed rgba(23, 23, 23, .22); border-radius: 50%; animation: bp-turn 9s linear infinite; }
      .bp-ring--inner { inset: 28px; border-style: solid; border-color: rgba(23, 23, 23, .12); animation-direction: reverse; animation-duration: 6s; }
      .bp-core { position: absolute; inset: 0; margin: auto; width: 10px; height: 10px; border-radius: 50%; background: #A17A5A; box-shadow: 0 0 0 6px rgba(161, 122, 90, .16); }
      .bp-orbit { position: absolute; inset: 14px; animation: bp-orbit 6s linear infinite; }
      .bp-shoe { position: absolute; top: -16px; left: 50%; width: 58px; height: 58px; margin-left: -29px; animation: bp-counter 6s linear infinite; }
      .bp-shoe svg { display: block; width: 100%; height: 100%; }
      .bp-brand { margin: 24px 0 0; font-size: 12px; line-height: 16px; font-weight: 600; letter-spacing: .34em; text-indent: .34em; color: #171717; }
      .bp-brand span { color: #A17A5A; }
      .bp-bar { position: relative; margin-top: 24px; width: 168px; height: 2px; border-radius: 999px; background: rgba(23, 23, 23, .14); overflow: hidden; }
      .bp-fill { display: block; width: 100%; height: 100%; background: #171717; transform: scaleX(var(--bp-progress, 0)); transform-origin: left center; transition: transform .38s cubic-bezier(.23, 1, .32, 1); }
      .bp-status { margin: 12px 0 0; font-family: ui-monospace, "Cascadia Mono", Consolas, monospace; font-size: 10px; line-height: 16px; letter-spacing: .18em; text-transform: uppercase; color: #777777; }
      @keyframes bp-orbit { to { transform: rotate(360deg); } }
      @keyframes bp-counter { to { transform: rotate(-360deg); } }
      @keyframes bp-turn { to { transform: rotate(360deg); } }
      @media (prefers-reduced-motion: reduce) {
        .bp-ring, .bp-orbit, .bp-shoe { animation: none; }
        .bp-fill { transition: none; }
        #boot-preloader { transition: opacity .2s linear, visibility 0s .2s; }
      }
    </style>
    @endverbatim
    @viteReactRefresh
    @vite(['resources/js/app.jsx'])
    @inertiaHead
</head>
<body class="hm-body">
    @inertia
    {{-- Blok boot-preloader: layar pemuatan awal yang tampil sebelum aplikasi JS siap. --}}
    @verbatim
    <div id="boot-preloader" role="status" aria-live="polite" aria-label="Memuat SHOESHOP.ID">
      <div class="bp-inner">
        <div class="bp-stage" aria-hidden="true">
          <span class="bp-ring"></span>
          <span class="bp-ring bp-ring--inner"></span>
          <span class="bp-core"></span>
          <span class="bp-orbit">
            <span class="bp-shoe">
              <svg viewBox="0 0 256 256" xmlns="http://www.w3.org/2000/svg">
                <path fill="#2e2f24" d="M192,112H160V56a16,16,0,0,0-16-16H32a8,8,0,0,0-7.47,10.86c11.06,28.84,8.76,83.71-.22,114.93A8.25,8.25,0,0,0,24,168v32a16,16,0,0,0,16,16H66.11a16,16,0,0,0,7.16-1.69L85.89,208h16.22l12.62,6.31a16,16,0,0,0,7.16,1.69h28.22a16,16,0,0,0,7.16-1.69L169.89,208h16.22l12.62,6.31a16,16,0,0,0,7.16,1.69H232a16,16,0,0,0,16-16V168A56.06,56.06,0,0,0,192,112ZM42.86,56H144V80H112a8,8,0,0,0,0,16h32v16H112a8,8,0,0,0,0,16h80a40.07,40.07,0,0,1,39.2,32H42.25C49,129.16,50.41,85.83,42.86,56ZM232,200H205.89l-12.62-6.31a16,16,0,0,0-7.16-1.69H169.89a16,16,0,0,0-7.16,1.69L150.11,200H121.89l-12.62-6.31a16,16,0,0,0-7.16-1.69H85.89a16,16,0,0,0-7.16,1.69L66.11,200H40V176H232Z" />
              </svg>
            </span>
          </span>
        </div>
        <p class="bp-brand">SHOESHOP<span>.ID</span></p>
        <div class="bp-bar" role="progressbar" aria-label="Progres memuat" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-preloader-bar>
          <span class="bp-fill" data-preloader-fill></span>
        </div>
        <p class="bp-status" data-preloader-status>Memuat aset</p>
      </div>
    </div>
    <script>
      (function () {
        var el = document.getElementById('boot-preloader');
        if (!el) return;
        window.__bootPreloaderStart = performance.now();
        document.documentElement.classList.add('boot-loading');
        window.setTimeout(function () {
          if (!el.isConnected || el.classList.contains('boot-preloader--done')) return;
          el.classList.add('boot-preloader--done');
          document.documentElement.classList.remove('boot-loading');
          window.setTimeout(function () { el.remove(); }, 600);
        }, 15000);
      })();
    </script>
    @endverbatim
</body>
</html>
