@php
    $code = (int) ($code ?? 404);
    $setting = \App\Models\ErrorPageSetting::getForCode($code);

    $title = $title ?? $setting->title;
    $subtitle = $subtitle ?? $setting->subtitle;
    $badgeText = $badgeText ?? $setting->badge_text ?? "HTTP {$code}";

    // Exception messages are only shown for client errors (<500) so internal details never leak on server errors.
    $customExceptionMsg = $code < 500 && isset($exception) && method_exists($exception, 'getMessage') && !empty($exception->getMessage()) ? $exception->getMessage() : null;
    $message = $customExceptionMsg ?? $setting->message;

    $themeColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $setting->theme_color) ? $setting->theme_color : '#6366f1';
    $mediaType = $setting->media_type ?? 'image';
    $imageUrl = $setting->display_image_url ?: "/images/errors/{$code}.jpg";
    $videoUrl = $setting->display_video_url;
    $isEmbed = $setting->isEmbedVideo();

    $primaryText = $setting->primary_button_text ?: 'Return to Dashboard';
    $primaryUrl = $setting->primary_button_url ?: '/dashboard';
    $secondaryText = $setting->secondary_button_text ?: 'Go Back';
    $secondaryUrl = $setting->secondary_button_url;

    $showQuickLinks = $setting->show_quick_links;
    $showSupport = $setting->show_support_contact;
    $supportEmail = $setting->support_email ?: 'support@enterprisepro.local';

    $words = preg_split('/\s+/', trim((string) $title), -1, PREG_SPLIT_NO_EMPTY);
    $quickLinks = [
        ['dashboard', '📊', 'Dashboard'],
        ['crm.pipeline', '💼', 'Deals Pipeline'],
        ['sales.orders.index', '📦', 'Sales Orders'],
        ['inventory.warehouses.index', '🏬', 'Inventory & Bins'],
        ['system.guide', '📖', 'ERP Guide'],
    ];
    $refId = strtoupper(substr(md5(request()->fullUrl() . microtime()), 0, 10));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $themeColor }}">
    <title>{{ $code }} • {{ $title }} — LuckyForge ERP</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root { --a: {{ $themeColor }}; --fg: #0f172a; --card: #fff; --bd: rgb(148 163 184 / .45);
            --sans: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; --mono: 'JetBrains Mono', ui-monospace, monospace; }
        .dark { --fg: #f1f5f9; --card: #1e293b; --bd: rgb(71 85 105 / .75); }
        body { font-family: var(--sans); }
        :where(a, button):focus-visible { outline: 2px solid var(--a); outline-offset: 3px; }

        @keyframes down { from { opacity: 0; transform: translateY(-100%); } to { opacity: 1; transform: none; } }
        @keyframes drift { to { transform: translate(60px, 40px) scale(1.15); } }
        @keyframes grid { to { background-position: 32px 32px; } }
        @keyframes ping { to { transform: scale(3.2); opacity: 0; } }
        @keyframes hint { 0%, 100% { opacity: 0; transform: translate(-50%, 8px); } 12%, 85% { opacity: 1; transform: translate(-50%, 0); } }

        /* Ambient background */
        .bg-grid { position: absolute; inset: 0; background-size: 32px 32px; animation: grid 24s linear infinite;
            background-image: linear-gradient(to right, rgb(128 128 128 / .1) 1px, transparent 1px), linear-gradient(to bottom, rgb(128 128 128 / .1) 1px, transparent 1px);
            -webkit-mask-image: radial-gradient(ellipse 80% 70% at 50% 40%, #000 30%, transparent); mask-image: radial-gradient(ellipse 80% 70% at 50% 40%, #000 30%, transparent); }
        /* --px / --py / --rot are written by JS (tilt or mouse) → layers shift at different depths */
        .orb { position: absolute; border-radius: 50%; background: var(--a); filter: blur(100px); opacity: .22; animation: drift 16s ease-in-out infinite alternate;
            translate: calc(var(--px, 0) * 46px * var(--k, 1)) calc(var(--py, 0) * 32px * var(--k, 1)); will-change: transform; }
        .glass { background: rgb(255 255 255 / .78); -webkit-backdrop-filter: blur(18px) saturate(1.4); backdrop-filter: blur(18px) saturate(1.4); }
        .dark .glass { background: rgb(15 23 42 / .72); }
        .hdr { animation: down .7s cubic-bezier(.2, .8, .2, 1) both; }
        #foot { box-shadow: 0 -1px 0 color-mix(in srgb, var(--a) 40%, transparent); }

        /* Stage: normal centred flow without JS, physics playground with it */
        .stage { position: fixed; inset: 0; z-index: 10; display: flex; flex-wrap: wrap; align-content: center; justify-content: center; gap: .9em; padding: 6em 1.2em 3.5em;
            overflow: auto; font-size: clamp(11px, min(1.2vw, 1.85vh), 17px); user-select: none; -webkit-user-select: none; }
        .stage h1 { display: contents; }
        .stage.phys { overflow: hidden; touch-action: none; }
        .it { display: inline-flex; align-items: center; justify-content: center; margin: 0; cursor: grab; font-family: var(--sans); -webkit-tap-highlight-color: transparent; }
        .it:hover { filter: brightness(1.06); }
        .phys .it { position: absolute; left: 0; top: 0; opacity: 0; will-change: transform; }
        .it.hold { cursor: grabbing; z-index: 5; filter: drop-shadow(0 .9em 1em rgb(0 0 0 / .3)); }

        /* Error code tiles ("0" is a ball that rolls) */
        .d { width: 8em; height: 8em; border-radius: 1.6em; color: #fff;
            background: linear-gradient(150deg, color-mix(in srgb, var(--a) 78%, #fff), var(--a) 50%, color-mix(in srgb, var(--a) 55%, #000));
            box-shadow: inset 0 .06em .1em rgb(255 255 255 / .5), inset 0 -.12em .25em rgb(0 0 0 / .25), 0 .6em 1.2em -.4em color-mix(in srgb, var(--a) 70%, transparent); }
        .d.r { border-radius: 50%; }
        .d b { font: 800 5.6em/1 var(--mono); text-shadow: 0 .03em .06em rgb(0 0 0 / .25); }

        /* Title words, message, badges, buttons, chips */
        .t { padding: .08em .45em .16em; border-radius: .4em; font: 800 3.2em/1.15 var(--sans); letter-spacing: -.02em; color: var(--fg); background: var(--card); border: 1px solid var(--bd); box-shadow: 0 .1em .3em rgb(0 0 0 / .12); }
        .m { max-width: min(30em, 88vw); padding: 1.1em 1.3em; border-radius: 1.1em; text-align: left; font: 500 1.05em/1.6 var(--sans); color: var(--fg); background: var(--card); border: 1px solid var(--bd); border-left: .3em solid var(--a); box-shadow: 0 .5em 1.2em -.6em rgb(0 0 0 / .35); }
        .g { gap: .55em; padding: .4em 1em; border-radius: 999px; font: 700 .85em var(--mono); color: var(--a); background: color-mix(in srgb, var(--a) 14%, var(--card)); border: 1px solid color-mix(in srgb, var(--a) 35%, transparent); }
        .dot { position: relative; width: .55em; height: .55em; border-radius: 50%; background: var(--a); flex: none; }
        .dot::after { content: ''; position: absolute; inset: 0; border-radius: 50%; background: var(--a); animation: ping 1.8s ease-out infinite; }
        .s, .c, .f { padding: .45em .9em; border-radius: 999px; font: 500 .85em var(--sans); color: var(--fg); background: var(--card); border: 1px solid var(--bd); }
        .c { gap: .4em; border-radius: .8em; }
        .f { font: 600 .78em var(--mono); border-style: dashed; }
        .b { gap: .6em; padding: .85em 1.5em; border-radius: 1em; font: 700 1em var(--sans); color: var(--fg); background: var(--card); border: 1px solid var(--bd); }
        .b.p { color: #fff; border: 0; background: linear-gradient(135deg, var(--a), color-mix(in srgb, var(--a) 65%, #000)); box-shadow: 0 .6em 1.4em -.5em color-mix(in srgb, var(--a) 80%, transparent); }

        /* Polaroid for the configured image / video */
        .ph { position: relative; width: 11em; flex-direction: column; align-items: stretch; padding: .55em .55em 1.7em; border-radius: .9em; background: var(--card); border: 1px solid var(--bd); box-shadow: 0 .6em 1.4em -.6em rgb(0 0 0 / .4); }
        .ph img, .ph video, .ph iframe { display: block; width: 100%; aspect-ratio: 1; object-fit: cover; border: 0; border-radius: .5em; pointer-events: none; background: linear-gradient(135deg, #0f172a, color-mix(in srgb, var(--a) 40%, #0f172a)); }
        .ph small { position: absolute; left: .9em; bottom: .5em; font: 700 .7em var(--mono); color: var(--a); }

        /* ── Atmosphere: light beam from above, drifting motes, ghost code, glowing floor ── */
        @keyframes fall { from { transform: translateY(-5vh); opacity: 0; } 10%, 85% { opacity: .7; } to { transform: translateY(105vh); opacity: 0; } }
        @keyframes sheen { 0%, 60% { transform: translateX(-120%); } 100% { transform: translateX(120%); } }
        @keyframes rip { from { transform: translate(-50%, -50%) scale(.2); opacity: .9; } to { transform: translate(-50%, -50%) scale(1); opacity: 0; } }
        /* The beam pivots from its top centre, so tilting the phone swings the light with gravity */
        .beam { position: absolute; top: -2rem; left: calc(50% - min(80vw, 64rem) / 2); width: min(80vw, 64rem); height: 80vh; transform-origin: 50% 0; rotate: var(--rot, 0deg); will-change: transform; filter: blur(24px); opacity: .8;
            background: conic-gradient(from 180deg at 50% 0, transparent 158deg, color-mix(in srgb, var(--a) 24%, transparent) 180deg, transparent 202deg);
            -webkit-mask-image: linear-gradient(#000, transparent 85%); mask-image: linear-gradient(#000, transparent 85%); }
        .mote { position: absolute; top: 0; left: var(--x); width: var(--s); height: var(--s); border-radius: 50%; background: var(--a); box-shadow: 0 0 10px var(--a); animation: fall var(--t) linear var(--d) infinite; }
        .ghost { position: absolute; left: 50%; top: 9vh; transform: translateX(-50%); white-space: nowrap; opacity: .7; color: transparent; will-change: transform;
            translate: calc(var(--px, 0) * -28px) calc(var(--py, 0) * -18px);
            font: 800 clamp(12rem, 38vw, 32rem)/1 var(--mono); letter-spacing: -.04em; -webkit-text-stroke: 1.5px color-mix(in srgb, var(--a) 24%, transparent); }
        #foot::before { content: ''; position: absolute; left: 0; right: 0; top: -30px; height: 30px; pointer-events: none; background: linear-gradient(to top, color-mix(in srgb, var(--a) 24%, transparent), transparent); }

        /* ── Material polish ── */
        .d { position: relative; overflow: hidden; }
        .d::before { content: ''; position: absolute; inset: .35em .35em auto; height: 38%; border-radius: 1.2em 1.2em 3em 3em / 1em 1em 2em 2em; background: linear-gradient(rgb(255 255 255 / .35), transparent); }
        .d::after { content: ''; position: absolute; inset: 0; border-radius: inherit; background: linear-gradient(115deg, transparent 35%, rgb(255 255 255 / .38) 48%, transparent 60%); transform: translateX(-120%); animation: sheen 5s ease-in-out 2.5s infinite; }
        .d b { position: relative; z-index: 1; }
        .t { font-size: 3.5em; background: linear-gradient(180deg, var(--card), color-mix(in srgb, var(--card) 92%, var(--a))); }
        .t:last-child { color: var(--a); border-color: color-mix(in srgb, var(--a) 40%, transparent); }
        .rip { position: fixed; z-index: 12; width: 12rem; height: 2.2rem; margin-top: -.2rem; border-radius: 50%; border: 2px solid var(--a); box-shadow: 0 0 18px var(--a); pointer-events: none; animation: rip .8s cubic-bezier(.2, .8, .2, 1) forwards; }
        .cur { position: fixed; left: 0; top: 0; width: 0; height: 0; z-index: 99; pointer-events: none; }
        .cur::before { content: ''; position: absolute; width: 30px; height: 30px; margin: -15px 0 0 -15px; border-radius: 50%; border: 1.5px solid var(--a); transition: width .25s, height .25s, margin .25s, background-color .25s; }
        .cur.on::before { width: 46px; height: 46px; margin: -23px 0 0 -23px; background: color-mix(in srgb, var(--a) 14%, transparent); }
        .cur.dn::before { width: 22px; height: 22px; margin: -11px 0 0 -11px; background: color-mix(in srgb, var(--a) 35%, transparent); }

        .ctl[hidden] { display: none; }
        .ctl button { padding: .375rem .75rem; border-radius: .5rem; font-size: .75rem; font-weight: 600; border: 1px solid rgb(148 163 184 / .5); transition: color .2s, border-color .2s, transform .2s; }
        .ctl button:hover { color: var(--a); border-color: var(--a); transform: translateY(-2px); }
        .hint { position: fixed; left: 50%; bottom: 3rem; z-index: 15; padding: .4rem .9rem; border-radius: 999px; font-size: .75rem; font-weight: 600; pointer-events: none; opacity: 0; color: #fff; background: rgb(15 23 42 / .85); animation: hint 6s 3.2s both; }
        .hint[hidden] { display: none; }

        /* ── Motion dock: live tilt indicator + toggle (appears only where a motion sensor exists) ── */
        @keyframes pop { from { opacity: 0; transform: translate(-50%, -10px) scale(.94); } }
        @keyframes beat { from { box-shadow: 0 0 0 0 color-mix(in srgb, var(--a) 55%, transparent); } to { box-shadow: 0 0 0 .75rem transparent; } }
        @keyframes sway { from { transform: translate(-7px, 3px); } to { transform: translate(7px, 3px); } }
        @keyframes burst { from { transform: translate(-50%, -50%) scale(.1); opacity: .8; } to { transform: translate(-50%, -50%) scale(1); opacity: 0; } }
        .dock { position: fixed; top: calc(var(--hh, 64px) + .75rem); left: 50%; z-index: 18; transform: translateX(-50%); display: inline-flex; align-items: center; gap: .55rem;
            max-width: calc(100vw - 1.5rem); padding: .3rem .95rem .3rem .3rem; border-radius: 999px; font: 700 .72rem/1 var(--mono); color: var(--fg); cursor: pointer; -webkit-tap-highlight-color: transparent;
            border: 1px solid var(--bd); box-shadow: 0 .6rem 1.4rem -.8rem rgb(0 0 0 / .5); transition: transform .25s, border-color .25s, padding .35s, gap .35s;
            animation: pop .6s cubic-bezier(.2, .8, .2, 1) backwards; }
        .dock[hidden] { display: none; }
        .dock:hover { transform: translate(-50%, -2px); border-color: var(--a); }
        .dock:active { transform: translate(-50%, 0) scale(.97); }
        .lvl { position: relative; flex: none; width: 1.7rem; height: 1.7rem; border-radius: 50%; border: 1.5px solid color-mix(in srgb, var(--a) 55%, transparent);
            background: radial-gradient(circle, color-mix(in srgb, var(--a) 16%, transparent), transparent 72%); }
        .lvl::before, .lvl::after { content: ''; position: absolute; background: color-mix(in srgb, var(--a) 30%, transparent); }
        .lvl::before { left: 50%; top: 22%; bottom: 22%; width: 1px; }
        .lvl::after { top: 50%; left: 22%; right: 22%; height: 1px; }
        .lvl i { position: absolute; left: 50%; top: 50%; z-index: 1; width: .55rem; height: .55rem; margin: -.275rem 0 0 -.275rem; border-radius: 50%; background: var(--a); box-shadow: 0 0 .6rem var(--a); }
        .lbl { max-width: 14rem; overflow: hidden; white-space: nowrap; transition: max-width .45s cubic-bezier(.2, .8, .2, 1), opacity .3s; }
        .dock.mini { gap: 0; padding-right: .3rem; }
        .dock.mini .lbl { max-width: 0; opacity: 0; }
        .dock[data-state="ask"] .lvl { animation: beat 1.8s ease-out infinite; }
        .dock[data-state="ask"] .lvl i { animation: sway 1.3s ease-in-out infinite alternate; }
        .dock[data-state="off"] .lvl, .dock[data-state="denied"] .lvl { border-color: var(--bd); }
        .dock[data-state="off"] .lvl i, .dock[data-state="denied"] .lvl i { background: #94a3b8; box-shadow: none; }
        .dock[data-state="denied"] { color: #b45309; }
        .dark .dock[data-state="denied"] { color: #fbbf24; }
        .burst { position: fixed; left: 50%; top: 50%; z-index: 12; width: 80vmax; height: 80vmax; border-radius: 50%; pointer-events: none; border: 2px solid var(--a);
            box-shadow: 0 0 40px var(--a), inset 0 0 60px color-mix(in srgb, var(--a) 40%, transparent); animation: burst .75s cubic-bezier(.2, .8, .2, 1) forwards; }

        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } .hdr { opacity: 1; } }
    </style>
</head>
<body class="h-full overflow-hidden bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 antialiased selection:bg-indigo-500 selection:text-white">

    <div id="amb" class="fixed inset-0 pointer-events-none overflow-hidden z-0" aria-hidden="true">
        <div class="bg-grid"></div>
        <div class="orb" style="width:34rem;height:34rem;top:-14rem;left:-8rem;--k:1"></div>
        <div class="orb" style="width:28rem;height:28rem;bottom:-12rem;right:-6rem;animation-delay:-8s;--k:-.7"></div>
        <div class="beam"></div>
        <div class="ghost">{{ $code }}</div>
        @for($i = 0; $i < 18; $i++)<i class="mote" style="--x:{{ mt_rand(2, 98) }}%;--s:{{ mt_rand(2, 5) }}px;--t:{{ mt_rand(10, 22) }}s;--d:-{{ mt_rand(0, 22) }}s"></i>@endfor
    </div>

    <header class="hdr glass fixed top-0 inset-x-0 z-20 px-4 sm:px-6 py-3.5 border-b border-slate-200/80 dark:border-slate-800/80">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
            <a href="{{ url('/') }}" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-600 via-indigo-500 to-violet-500 text-white font-extrabold flex items-center justify-center text-sm shadow-md shadow-indigo-500/30 transition-transform duration-300 group-hover:scale-110 group-hover:-rotate-6">ERP</div>
                <div class="flex flex-col">
                    <span class="font-extrabold text-sm tracking-tight text-slate-900 dark:text-white flex items-center gap-2">Enterprise Pro
                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 font-bold border border-indigo-500/20" style="font-family:var(--mono)">Cloud ERP</span></span>
                    <span class="hidden sm:block text-[11px] text-slate-500 dark:text-slate-400">Mission-Critical Supply Chain Core</span>
                </div>
            </a>
            <div class="flex items-center gap-2 sm:gap-3">
                <div class="ctl flex items-center gap-2" hidden>
                    <button type="button" id="shake" title="Throw everything up">Shake</button>
                    <button type="button" id="replay" title="Drop everything again">Replay</button>
                </div>
                @auth
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.settings.error-pages.edit', $code) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-500/10 hover:bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-500/30 transition-all hover:-translate-y-0.5">Customize<span class="hidden sm:inline"> in Admin</span></a>
                    @endif
                    <a href="{{ route('dashboard') }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-300 dark:border-slate-700 transition-all hover:-translate-y-0.5">Dashboard &rarr;</a>
                @else
                    <a href="{{ route('login') }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white shadow-md shadow-indigo-500/25 transition-all hover:-translate-y-0.5">Sign In</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Everything inside #stage with class "it" becomes a physics object --}}
    <main id="stage" class="stage">
        <span class="sr-only">Error {{ $code }}</span>

        @if($mediaType !== 'none')
            <figure class="it ph">
                @if($mediaType === 'video' && !empty($videoUrl))
                    @if($isEmbed)
                        <iframe src="{{ $videoUrl }}" title="{{ $title }}" allow="autoplay; encrypted-media"></iframe>
                    @else
                        <video src="{{ $videoUrl }}" @if($setting->video_autoplay) autoplay @endif @if($setting->video_loop) loop @endif @if($setting->video_muted) muted @endif playsinline></video>
                    @endif
                @else
                    <img src="{{ $imageUrl }}" alt="{{ $title }}" draggable="false" onerror="if(!this.dataset.r){this.dataset.r=1;this.src='/images/errors/{{ $code }}.jpg'}else{this.style.visibility='hidden'}">
                @endif
                <small>ERR {{ $code }}</small>
            </figure>
        @endif

        @foreach(str_split((string) $code) as $ch)
            <div class="it d {{ $ch === '0' ? 'r' : '' }}" aria-hidden="true"><b>{{ $ch }}</b></div>
        @endforeach

        <span class="it g"><span class="dot"></span>{{ $badgeText }}</span>
        @if(!empty($subtitle))<span class="it s">{{ $subtitle }}</span>@endif

        <h1>@foreach($words as $w)<span class="it t">{{ $w }}</span>@endforeach</h1>
        <p class="it m">{{ $message }}</p>

        <a href="{{ url($primaryUrl) }}" class="it b p">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            {{ $primaryText }}
        </a>
        @if($secondaryUrl)
            <a href="{{ url($secondaryUrl) }}" class="it b">{{ $secondaryText }}</a>
        @else
            <button type="button" onclick="history.back()" class="it b">&larr; {{ $secondaryText }}</button>
        @endif

        @if($showQuickLinks)
            @foreach($quickLinks as $l)
                @if(\Illuminate\Support\Facades\Route::has($l[0]))
                    <a href="{{ route($l[0]) }}" class="it c"><span>{{ $l[1] }}</span>{{ $l[2] }}</a>
                @endif
            @endforeach
        @endif

        @if($showSupport)
            <button type="button" class="it f" data-copy="{{ $refId }}" title="Copy reference">Ref {{ $refId }}</button>
            <a href="mailto:{{ $supportEmail }}" class="it f">{{ $supportEmail }}</a>
        @endif
    </main>

    {{-- Motion dock: stays hidden unless the device has a motion sensor (JS reveals it) --}}
    <button type="button" id="motion" class="dock glass" data-state="ask" aria-pressed="false" hidden title="Tilt your phone to roll things around, shake it to launch them">
        <span class="lvl" aria-hidden="true"><i></i></span>
        <span class="lbl">Enable tilt &amp; shake</span>
    </button>

    <div class="hint" role="status" aria-live="polite" hidden>✋ Grab, throw or poke anything</div>

    <footer id="foot" class="glass fixed bottom-0 inset-x-0 z-20 px-6 py-2 text-center text-[11px] text-slate-500 dark:text-slate-400">
        Enterprise Pro Core ERP &bull; High-Availability Ledger Engine &bull; {{ gmdate('Y-m-d H:i') }} UTC &copy; {{ date('Y') }}
    </footer>

    {{-- Matter.js (pinned). Swap for a local copy or npm import if you prefer to self-host. If it fails to load, the page stays a normal static layout. --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/matter-js/0.19.0/matter.min.js"></script>
    <script>
        (() => {
            const stage = document.getElementById('stage');
            if (!window.Matter) return;
            const { Engine, Bodies, Body, Composite, Mouse, MouseConstraint, Events } = Matter;
            const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
            const rnd = (a, b) => a + Math.random() * (b - a), clamp = (v, a, b) => Math.max(a, Math.min(b, v));
            const floorY = () => innerHeight - document.getElementById('foot').offsetHeight;
            const BASE_G = 1.15, D2R = Math.PI / 180;

            // Gravity direction in screen space: G chases the target (tx, ty). Length <= 1, (0, 1) = straight down.
            const G = { x: 0, y: 1, tx: 0, ty: 1 };
            let tilting = false, haptics = false, lastBuzz = 0, paintBall = null;
            const buzz = p => { const t = Date.now(); if (haptics && t - lastBuzz > 120) { lastBuzz = t; try { navigator.vibrate(p); } catch (_) {} } };

            // Background parallax: follows the tilt on phones, the mouse on desktop
            const amb = document.getElementById('amb'), ptr = { x: 0, y: 0, tx: 0, ty: 0 };
            let ambLast = [9, 9];
            if (!calm) addEventListener('pointermove', e => { if (e.pointerType !== 'touch') { ptr.tx = (e.clientX / innerWidth - .5) * .9; ptr.ty = (e.clientY / innerHeight - .5) * .6; } });
            const ambient = () => {
                if (calm) return;
                ptr.x += (ptr.tx - ptr.x) * .06; ptr.y += (ptr.ty - ptr.y) * .06;
                const px = tilting ? G.x : ptr.x, py = tilting ? (G.y - 1) * .8 : ptr.y;
                if (Math.abs(px - ambLast[0]) + Math.abs(py - ambLast[1]) < .003) return;
                ambLast = [px, py];
                amb.style.setProperty('--px', px.toFixed(3)); amb.style.setProperty('--py', py.toFixed(3));
                amb.style.setProperty('--rot', clamp(px * 30, -38, 38).toFixed(2) + 'deg');
            };

            try {
                // 1) Measure the natural layout, freeze sizes, switch to absolute positioning
                const items = [...stage.querySelectorAll('.it')].map((el, i) => {
                    const r = el.getBoundingClientRect();
                    return { el, i, w: r.width, h: r.height, x: r.left + r.width / 2, sq: 0 };
                });
                items.forEach(it => { it.el.style.width = it.w + 'px'; it.el.style.height = it.h + 'px'; });
                stage.classList.add('phys');

                // 2) Bodies: "0" is a ball, everything else a rounded block
                const eng = Engine.create({ positionIterations: 10, velocityIterations: 8, gravity: { y: BASE_G } });
                items.forEach(it => {
                    const ball = it.el.classList.contains('r'), tile = it.el.classList.contains('d');
                    const o = { restitution: ball ? .55 : tile ? .4 : .25, friction: ball ? .25 : .6, frictionStatic: .8, frictionAir: .004, slop: .05 };
                    it.b = ball ? Bodies.circle(0, 0, it.w / 2, o) : Bodies.rectangle(0, 0, it.w, it.h, { ...o, chamfer: { radius: Math.min(it.h / 2, it.w * .2, 26) } });
                    if (!ball && !tile) Body.setInertia(it.b, it.b.inertia * 2.5); // wide pieces resist spinning, stay readable
                });

                // 3) Floor (top of the footer), side walls and, once the intro drop is over, a roof under the header.
                //    The roof keeps everything on screen when the phone is tilted sideways or turned upside down.
                const hdr = document.querySelector('header');
                let walls = [], roofOn = false, roofH = 64, roofTm;
                const build = () => {
                    Composite.remove(eng.world, walls);
                    roofH = hdr.offsetHeight;
                    document.documentElement.style.setProperty('--hh', roofH + 'px');
                    const W = innerWidth, H = floorY(), T = 300;
                    walls = [Bodies.rectangle(W / 2, H + T / 2, W + T * 2, T, { isStatic: true, friction: .8 }),
                             Bodies.rectangle(-T / 2, -H, T, H * 4, { isStatic: true }), Bodies.rectangle(W + T / 2, -H, T, H * 4, { isStatic: true })];
                    if (roofOn) walls.push(Bodies.rectangle(W / 2, roofH - T / 2, W + T * 2, T, { isStatic: true, friction: .4 }));
                    Composite.add(eng.world, walls);
                };
                build();

                // 4) Rain everything in from above the top edge, one piece at a time
                const drop = it => {
                    const k = innerWidth > 760 ? .5 : .95, x = clamp(innerWidth / 2 + (it.x - innerWidth / 2) * k + rnd(-16, 16), it.w / 2 + 6, innerWidth - it.w / 2 - 6);
                    Body.setPosition(it.b, { x, y: -it.h - (calm ? it.i * 90 : 0) });
                    Body.setAngle(it.b, rnd(-.6, .6)); Body.setAngularVelocity(it.b, rnd(-.05, .05)); Body.setVelocity(it.b, { x: rnd(-1, 1), y: 3 });
                    Composite.add(eng.world, it.b); it.live = true; it.el.style.opacity = 1;
                };
                const play = () => {
                    roofOn = false; clearTimeout(roofTm); build();
                    items.forEach(it => { clearTimeout(it.tm); Composite.remove(eng.world, it.b); it.live = false; it.el.style.opacity = 0; calm ? drop(it) : (it.tm = setTimeout(() => drop(it), 350 + it.i * 130)); });
                    const seal = () => { roofOn = true; build(); };
                    if (calm) { for (let k = 0; k < 500; k++) Engine.update(eng, 16.7); seal(); } // reduced motion: start already settled
                    else roofTm = setTimeout(seal, 350 + items.length * 130 + 1800);               // roof closes after the last piece has landed
                };
                play();

                // 5) Render loop: gravity follows the tilt, DOM follows physics
                let last = performance.now();
                const tick = now => {
                    G.x += (G.tx - G.x) * .14; G.y += (G.ty - G.y) * .14;
                    eng.gravity.x = G.x * BASE_G; eng.gravity.y = G.y * BASE_G;
                    Engine.update(eng, Math.min(now - last, 33)); last = now;
                    for (const it of items) if (it.live) {
                        // safety net: a piece that slipped out above the roof is brought back inside
                        if (roofOn && it.b.position.y < roofH - it.h) { Body.setPosition(it.b, { x: it.b.position.x, y: roofH + it.h }); Body.setVelocity(it.b, { x: 0, y: 0 }); }
                        it.el.style.transform = `translate(${(it.b.position.x - it.w / 2).toFixed(1)}px,${(it.b.position.y - it.h / 2).toFixed(1)}px) rotate(${it.b.angle.toFixed(4)}rad) scale(${1 + (it.sq *= .86)},${1 - it.sq})`;
                    }
                    ambient(); if (paintBall) paintBall();
                    requestAnimationFrame(tick);
                };
                requestAnimationFrame(tick);

                // 6) Mouse / touch: grab and throw like real objects
                const mouse = Mouse.create(stage), mc = MouseConstraint.create(eng, { mouse, constraint: { stiffness: .2, damping: .12, render: { visible: false } } });
                Composite.add(eng.world, mc);
                addEventListener('mousemove', mouse.mousemove); addEventListener('mouseup', mouse.mouseup); // keep dragging over header/footer
                const find = b => items.find(i => i.b === b);
                let down = null;
                Events.on(mc, 'startdrag', e => { const it = find(e.body); if (!it) return; it.el.classList.add('hold'); down = { it, x: mouse.position.x, y: mouse.position.y, t: Date.now() }; });
                Events.on(mc, 'enddrag', e => {
                    const it = find(e.body); if (!it) return;
                    it.el.classList.remove('hold');
                    // a short, still press is a click (links / buttons still work, also on touch)
                    if (down && down.it === it && Date.now() - down.t < 500 && Math.hypot(mouse.position.x - down.x, mouse.position.y - down.y) < 8) it.el.click();
                });
                stage.addEventListener('click', e => { if (e.detail) { e.preventDefault(); e.stopImmediatePropagation(); } }, true); // real clicks handled above; keyboard clicks (detail 0) pass through

                // Poke: moving the cursor through pieces nudges them
                let px = 0, py = 0;
                stage.addEventListener('pointermove', e => {
                    const dx = e.clientX - px, dy = e.clientY - py; px = e.clientX; py = e.clientY;
                    if (mc.body || e.pointerType === 'touch' || Math.hypot(dx, dy) < 3 || Math.hypot(dx, dy) > 120) return;
                    items.forEach(it => { if (it.live && Math.hypot(it.b.position.x - px, it.b.position.y - py) < it.w / 2 + 30) Body.applyForce(it.b, it.b.position, { x: dx * it.b.mass * 2.5e-4, y: dy * it.b.mass * 2.5e-4 }); });
                });

                // Hard landings shake the screen a little
                let hit = 0;
                if (!calm) Events.on(eng, 'collisionStart', ev => ev.pairs.forEach(p => {
                    const b = p.bodyA.isStatic ? p.bodyB : p.bodyB.isStatic ? p.bodyA : null;
                    if (b && b.speed > 12 && Date.now() - hit > 300) {
                        hit = Date.now();
                        stage.animate([{ transform: 'none' }, { transform: `translateY(${Math.min(b.speed / 3, 7)}px)` }, { transform: 'none' }], { duration: 240, easing: 'ease-out' });
                    }
                }));

                // Impact feedback: pieces squash on contact, hard floor hits send out a ripple (and a tiny haptic tap on phones)
                const ripple = x => {
                    const r = document.createElement('i'); r.className = 'rip'; r.style.cssText = `left:${x}px;top:${floorY()}px`;
                    document.body.append(r); setTimeout(() => r.remove(), 800);
                };
                Events.on(eng, 'collisionStart', ev => ev.pairs.forEach(p => {
                    const v = Math.hypot(p.bodyA.velocity.x - p.bodyB.velocity.x, p.bodyA.velocity.y - p.bodyB.velocity.y);
                    if (v < 3) return;
                    [p.bodyA, p.bodyB].forEach(b => { const it = find(b); if (it) it.sq = Math.min(.14, v * .012); });
                    const f = p.bodyA.isStatic ? p.bodyB : p.bodyB.isStatic ? p.bodyA : null;
                    if (f && v > 6 && !calm) { ripple(f.position.x); if (v > 9) buzz(Math.min(20, Math.round(v * 1.4))); }
                }));

                // Trailing cursor ring (pointer devices only)
                if (matchMedia('(hover: hover)').matches && !calm) {
                    const cur = document.createElement('i'); cur.className = 'cur'; document.body.append(cur);
                    let cx = -99, cy = -99, tx = -99, ty = -99;
                    addEventListener('pointermove', e => { tx = e.clientX; ty = e.clientY; cur.classList.toggle('on', !!(e.target.closest && e.target.closest('.it')) || !!mc.body); });
                    addEventListener('pointerdown', () => cur.classList.add('dn'));
                    addEventListener('pointerup', () => cur.classList.remove('dn'));
                    (function follow() { cx += (tx - cx) * .22; cy += (ty - cy) * .22; cur.style.transform = `translate(${cx}px,${cy}px)`; requestAnimationFrame(follow); })();
                }

                // Launch: throws every piece *against* the current gravity (straight up when the phone is upright)
                const launch = (power = 1) => {
                    const n = Math.hypot(G.x, G.y) || 1, ux = -G.x / n, uy = -G.y / n;
                    items.forEach(it => {
                        if (!it.live) return;
                        const f = rnd(14, 26) * power, s = rnd(-9, 9);
                        Body.setVelocity(it.b, { x: ux * f - uy * s, y: uy * f + ux * s });
                        Body.setAngularVelocity(it.b, rnd(-.2, .2));
                    });
                };
                const burst = () => {
                    if (calm) return;
                    const r = document.createElement('i'); r.className = 'burst'; document.body.append(r); setTimeout(() => r.remove(), 800);
                };

                // Controls, copy-ref, resize
                document.getElementById('replay').onclick = play;
                document.getElementById('shake').onclick = () => { launch(); burst(); };
                document.querySelector('.ctl').hidden = false;
                const hint = document.querySelector('.hint'); if (!calm) hint.hidden = false;
                let sayTm;
                const say = txt => {
                    hint.textContent = txt; hint.hidden = false;
                    if (calm) { hint.style.opacity = 1; clearTimeout(sayTm); sayTm = setTimeout(() => hint.style.opacity = 0, 3500); return; }
                    hint.style.animation = 'none'; void hint.offsetWidth; hint.style.animation = 'hint 4.2s both'; // restart the toast
                };
                stage.addEventListener('click', async e => {
                    const c = e.target.closest('[data-copy]'); if (!c) return;
                    try { await navigator.clipboard.writeText(c.dataset.copy); const t = c.textContent; c.textContent = 'Copied ✓'; setTimeout(() => c.textContent = t, 1400); } catch (_) {}
                });
                addEventListener('resize', () => {
                    build();
                    items.forEach(it => it.live && Body.setPosition(it.b, { x: clamp(it.b.position.x, it.w / 2, innerWidth - it.w / 2), y: clamp(it.b.position.y, roofOn ? roofH + it.h / 2 : -Infinity, floorY() - it.h / 2) }));
                });

                // 7) Phone motion: tilt steers gravity, a shake launches everything.
                //    Needs HTTPS (or localhost). iOS asks for permission via a tap on the dock; Android just works.
                const initMotion = () => {
                    const dock = document.getElementById('motion');
                    if (!dock || !('DeviceMotionEvent' in window)) return;
                    const lbl = dock.querySelector('.lbl'), ball = dock.querySelector('.lvl i');
                    const ask = typeof DeviceMotionEvent.requestPermission === 'function';   // iOS 13+
                    const coarse = matchMedia('(pointer: coarse)').matches;
                    const pref = {
                        get: () => { try { return localStorage.getItem('erp-motion'); } catch (_) { return null; } },
                        set: v => { try { localStorage.setItem('erp-motion', v); } catch (_) {} }
                    };
                    const SHAKE = { min: 9, swings: 4, gap: 450, cooldown: 1100 };           // tune: lower min / swings = more sensitive

                    let live = false, on = !calm && pref.get() !== 'off', denied = false, attached = false, miniTm;
                    // iOS reports accelerationIncludingGravity with the opposite sign to Android; the sign is auto-calibrated below.
                    const ios = /iP(hone|ad|od)/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
                    let flip = ios ? -1 : 1, vote = flip, up = null, gl = null, lastLin = null, swings = 0, lastStrong = 0, lastShake = 0;
                    const screenAngle = () => ((screen.orientation && typeof screen.orientation.angle === 'number') ? screen.orientation.angle : (window.orientation || 0)) * D2R;

                    const apply = () => {
                        const st = denied ? 'denied' : !live ? 'ask' : on ? 'on' : 'off';
                        dock.dataset.state = st;
                        dock.setAttribute('aria-pressed', String(st === 'on'));
                        lbl.textContent = { ask: 'Enable tilt & shake', on: 'Tilt & shake on', off: 'Tilt & shake off', denied: 'Motion blocked' }[st];
                        dock.classList.remove('mini'); clearTimeout(miniTm);
                        tilting = st === 'on';
                        haptics = tilting && 'vibrate' in navigator;
                        if (tilting) miniTm = setTimeout(() => dock.classList.add('mini'), 3200); // collapses to just the level ring
                        else { ball.style.transform = ''; G.tx = 0; G.ty = 1; }
                    };

                    // deviceorientation is only used to work out which sign the sensor uses ("where is up" in device coordinates)
                    const onOrient = e => {
                        if (e.beta == null || e.gamma == null) return;
                        const b = e.beta * D2R, g = e.gamma * D2R;
                        up = { x: -Math.sin(g) * Math.cos(b), y: Math.sin(b), z: Math.cos(g) * Math.cos(b) };
                    };

                    const onMotion = e => {
                        const a = e.accelerationIncludingGravity;
                        if (!a || a.x == null || a.y == null) return;                         // desktop browsers fire one empty event
                        if (!live) { live = true; dock.hidden = false; apply(); if (on) say('📱 Tilt to roll · Shake to launch'); }
                        const z0 = a.z || 0;
                        if (up) { vote = clamp(vote + (a.x * up.x + a.y * up.y + z0 * up.z) * .05, -10, 10); flip = vote < 0 ? -1 : 1; }
                        const ax = a.x * flip, ay = a.y * flip, az = z0 * flip;
                        gl = gl ? { x: gl.x + (ax - gl.x) * .1, y: gl.y + (ay - gl.y) * .1, z: gl.z + (az - gl.z) * .1 } : { x: ax, y: ay, z: az };
                        // linear acceleration (gravity removed): native when the browser provides it, otherwise high-pass filtered
                        const ea = e.acceleration, has = ea && ea.x != null && ea.y != null;
                        const lx = has ? ea.x : ax - gl.x, ly = has ? ea.y : ay - gl.y, lz = has ? (ea.z || 0) : az - gl.z;
                        if (!on) return;
                        const m = Math.hypot(lx, ly, lz);

                        // Tilt: rotate the gravity reading into screen space (handles landscape) and use it as the new gravity direction.
                        // Ignored while the phone is being jolted so a shake doesn't flick gravity around.
                        if (m < 4) {
                            const ang = screenAngle(), c = Math.cos(ang), s = Math.sin(ang);
                            let sx = (ay * s - ax * c) / 9.81, sy = (ax * s + ay * c) / 9.81;
                            const n = Math.hypot(sx, sy); if (n > 1) { sx /= n; sy /= n; }
                            G.tx = sx; G.ty = sy + (1 - Math.min(1, n)) * .35;                   // phone lying flat → keep a gentle pull so nothing floats
                        }

                        // Shake: several direction reversals of strong acceleration in quick succession (a knock on the table is ignored)
                        if (m >= SHAKE.min) {
                            const now = performance.now();
                            if (now - lastStrong > SHAKE.gap) { swings = 0; lastLin = null; }
                            if (lastLin && lx * lastLin[0] + ly * lastLin[1] + lz * lastLin[2] < 0) swings++;
                            lastLin = [lx, ly, lz]; lastStrong = now;
                            if (swings >= SHAKE.swings && now - lastShake > SHAKE.cooldown) {
                                swings = 0; lastShake = now;
                                launch(clamp(m / 18, 1, 1.6)); burst(); buzz([18, 30, 18]);
                            }
                        }
                    };

                    const attach = () => {
                        if (attached) return; attached = true;
                        addEventListener('devicemotion', onMotion);
                        addEventListener('deviceorientation', onOrient);
                    };
                    const request = async () => {
                        try {
                            if (await DeviceMotionEvent.requestPermission() !== 'granted') throw 0;
                            on = true; pref.set('on'); apply(); attach();
                            setTimeout(() => { if (!live) { dock.hidden = true; say('No motion sensor found on this device'); } }, 1800);
                        } catch (_) {
                            denied = true; apply(); say('Motion access blocked — allow it in your browser settings');
                        }
                    };

                    dock.onclick = () => {
                        if (denied) return say('Motion access blocked — allow it in your browser settings');
                        if (!live) { if (ask) request(); return; }
                        on = !on; pref.set(on ? 'on' : 'off'); apply();
                        say(on ? '📱 Tilt to roll · Shake to launch' : 'Motion paused');
                    };
                    paintBall = () => { if (tilting) ball.style.transform = `translate(${(G.x * 8).toFixed(1)}px,${(G.y * 8).toFixed(1)}px)`; };

                    attach();
                    // No data after a moment: iOS still needs the user's tap (show the dock); anything else has no sensor (stay hidden)
                    setTimeout(() => { if (!live && ask && coarse) { dock.hidden = false; apply(); } }, 900);
                };
                try { initMotion(); } catch (_) {}
            } catch (err) {
                // Anything went wrong: fall back to the plain static layout
                stage.classList.remove('phys');
                stage.querySelectorAll('.it').forEach(el => el.removeAttribute('style'));
            }
        })();
    </script>
</body>
</html>