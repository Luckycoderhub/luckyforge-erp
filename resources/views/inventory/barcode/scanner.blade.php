<x-layouts.app title="Barcode & Mobile Scanner Cockpit" :breadcrumbs="['Inventory' => '#', 'Scanner' => '']">
    <style>
        .rm{--ln:rgb(100 116 139 / .18);--ac:99 102 241;display:flex;flex-direction:column;gap:10px;max-width:56rem;margin:0 auto;font-size:11.5px;line-height:1.35}
        .rm svg{fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        .rm-card{position:relative;overflow:hidden;border:1px solid var(--ln);border-radius:12px;box-shadow:0 1px 2px rgb(15 23 42 / .05),0 8px 24px -14px rgb(15 23 42 / .2)}
        .rm-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-bottom:1px solid var(--ln)}
        .rm-head{display:flex;align-items:center;gap:10px;min-width:0}
        .rm-ico{flex:none;display:grid;place-items:center;width:30px;height:30px;border-radius:9px;color:rgb(var(--ac));background:linear-gradient(135deg,rgb(var(--ac) / .18),rgb(168 85 247 / .12))}
        .rm-ico svg{width:16px;height:16px}
        .rm-title{font-size:13px;font-weight:600;letter-spacing:-.01em}
        .rm-sub{margin-top:1px;font-size:10.5px}
        .rm-label{display:block;margin-bottom:4px;font-size:10.5px;font-weight:600}
        .rm-hint{margin-top:4px;font-size:10px}

        /* Live status pill + busy progress line */
        .rm-pill{--s:100 116 139;display:inline-flex;align-items:center;gap:6px;height:24px;padding:0 10px;border:1px solid rgb(var(--s) / .28);border-radius:999px;font-size:10.5px;font-weight:500;color:rgb(var(--s));color:color-mix(in srgb,rgb(var(--s)) 70%,currentColor);background:rgb(var(--s) / .1);transition:background-color .2s,border-color .2s}
        .rm-pill[data-state=busy]{--s:245 158 11}
        .rm-pill[data-state=ok]{--s:16 185 129}
        .rm-pill[data-state=err]{--s:244 63 94}
        .rm-pill[data-state=cam]{--s:99 102 241}
        .rm-pill i{width:6px;height:6px;border-radius:50%;background:rgb(var(--s))}
        .rm-pill[data-state=busy] i,.rm-pill[data-state=cam] i{animation:rm-blink 1s ease-in-out infinite}
        .rm-prog{position:absolute;inset:0 0 auto;height:2px;opacity:0;overflow:hidden;pointer-events:none;transition:opacity .2s}
        .is-busy>.rm-prog{opacity:1}
        .rm-prog::after{content:"";position:absolute;inset:0 auto 0 0;width:40%;background:linear-gradient(90deg,transparent,rgb(var(--ac)),transparent);animation:rm-slide 1s ease-in-out infinite}

        /* Layout */
        .rm-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;padding:12px}
        .rm-col{display:flex;flex-direction:column;gap:10px;min-width:0}
        @media (max-width:720px){.rm-grid{grid-template-columns:1fr}}

        /* Input group */
        .rm-grp{display:flex;border-radius:8px}
        .rm-field{width:100%;height:28px;padding:0 10px;border-radius:8px;font-size:11.5px;transition:border-color .15s,box-shadow .15s}
        .rm-field:focus{outline:0;border-color:rgb(var(--ac) / .7);box-shadow:0 0 0 3px rgb(var(--ac) / .16)}
        .rm-grp .rm-field{flex:1;min-width:0;height:34px;border-radius:8px 0 0 8px;font:700 13px/1 ui-monospace,SFMono-Regular,Menlo,monospace;letter-spacing:.02em;color:rgb(var(--ac));color:color-mix(in srgb,rgb(var(--ac)) 75%,currentColor)}
        .rm-grp .rm-btn{height:34px;padding:0 16px;border-radius:0 8px 8px 0}
        .rm-grp.ok{animation:rm-ring .6s ease-out}
        .rm-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:28px;padding:0 11px;border:1px solid var(--ln);border-radius:8px;font-size:11.5px;font-weight:500;white-space:nowrap;cursor:pointer;transition:background-color .15s,border-color .15s,box-shadow .15s,transform .1s}
        .rm-btn:hover{border-color:rgb(var(--ac) / .5);background-color:rgb(var(--ac) / .07)}
        .rm-btn:active{transform:scale(.97)}
        .rm-btn:disabled{opacity:.7;cursor:progress}
        .rm-btn:focus-visible{outline:2px solid rgb(var(--ac));outline-offset:2px}
        .rm-btn-pri,.rm-btn-cam{border-color:transparent;color:#fff;background:linear-gradient(180deg,#6366f1,#4f46e5);box-shadow:0 1px 2px rgb(79 70 229 / .35),inset 0 1px 0 rgb(255 255 255 / .18)}
        .rm-btn-pri:hover{border-color:transparent;background:linear-gradient(180deg,#6d70f5,#4f46e5);box-shadow:0 4px 12px -3px rgb(79 70 229 / .55),inset 0 1px 0 rgb(255 255 255 / .18)}
        .rm-btn-cam{background:linear-gradient(180deg,#10b981,#059669)}
        .rm-btn-cam:hover{border-color:transparent;background:linear-gradient(180deg,#14c18c,#059669)}
        .rm-btn-cam[data-state=live]{background:linear-gradient(180deg,#f43f5e,#e11d48)}
        .rm-btn-cam[data-state=live]:hover{background:linear-gradient(180deg,#fb5774,#e11d48)}
        .rm-spin{display:none;width:11px;height:11px;border:2px solid rgb(255 255 255 / .4);border-top-color:#fff;border-radius:50%;animation:rm-rot .7s linear infinite}
        .rm-btn.is-loading .rm-spin,.rm-btn[data-state=busy] .rm-spin{display:block}

        /* Supported identifiers */
        .rm-ids{padding:10px 12px;border:1px solid var(--ln);border-radius:10px;background:rgb(100 116 139 / .06)}
        .rm-ids b{display:block;margin-bottom:6px;font-size:11px;font-weight:600}
        .rm-ids div{display:grid;grid-template-columns:1fr 1fr;gap:4px 10px;font-size:10px}
        .rm-ids span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .rm-ids span::before{content:"";display:inline-block;width:5px;height:5px;margin-right:6px;border-radius:50%;background:rgb(var(--ac) / .6)}
        @media (max-width:480px){.rm-ids div{grid-template-columns:1fr}}

        /* Camera viewport */
        .rm-camh{display:flex;align-items:center;justify-content:space-between;gap:8px}
        .rm-camh .rm-label{margin:0}
        .rm-cam{position:relative;display:grid;place-items:center;min-height:200px;overflow:hidden;border:1px solid var(--ln);border-radius:10px;background:#0b1020;transition:border-color .2s,box-shadow .2s}
        .rm-cam.is-live{border-color:rgb(var(--ac) / .6);box-shadow:0 0 0 3px rgb(var(--ac) / .14)}
        .rm-ph{padding:16px;text-align:center;color:#94a3b8}
        .rm-ph svg{width:38px;height:38px;margin:0 auto 8px;stroke-width:1.4;animation:rm-float 3s ease-in-out infinite}
        .rm-ph b{display:block;font-size:11.5px;font-weight:500;color:#cbd5e1}
        .rm-ph span{display:block;margin-top:2px;font-size:10px}
        #camera-reader{display:none;width:100%}
        .is-live #camera-reader{display:block}
        .is-live .rm-ph{display:none}
        .rm-fr,.rm-laser,.rm-snap,.rm-live{position:absolute;z-index:5;pointer-events:none}
        .rm-fr{inset:12px;opacity:0;transition:opacity .3s;background:linear-gradient(#fff,#fff) top left/16px 2px,linear-gradient(#fff,#fff) top left/2px 16px,linear-gradient(#fff,#fff) top right/16px 2px,linear-gradient(#fff,#fff) top right/2px 16px,linear-gradient(#fff,#fff) bottom left/16px 2px,linear-gradient(#fff,#fff) bottom left/2px 16px,linear-gradient(#fff,#fff) bottom right/16px 2px,linear-gradient(#fff,#fff) bottom right/2px 16px;background-repeat:no-repeat}
        .rm-laser{inset:12px;overflow:hidden;opacity:0;transition:opacity .3s}
        .rm-laser::after{content:"";position:absolute;inset:0;background:linear-gradient(to bottom,transparent calc(100% - 30px),rgb(244 63 94 / .2) calc(100% - 2px),#f43f5e 100%);animation:rm-sweep 1.8s ease-in-out infinite alternate}
        .is-live .rm-fr{opacity:.85}
        .is-live .rm-laser{opacity:1}
        .rm-snap{inset:0;background:#fff;opacity:0}
        .rm-cam.snap .rm-snap{animation:rm-snap .4s ease-out}
        .rm-live{top:8px;left:8px;display:none;align-items:center;gap:5px;padding:1px 7px;border-radius:999px;font-size:9px;font-weight:700;letter-spacing:.06em;color:#fff;background:rgb(244 63 94 / .85)}
        .rm-live i{width:5px;height:5px;border-radius:50%;background:#fff;animation:rm-blink 1s ease-in-out infinite}
        .is-live .rm-live{display:inline-flex}

        /* Result + error */
        .rm-res{display:none}
        .rm-res.is-on{display:block;animation:rm-up .28s cubic-bezier(.2,.8,.2,1),rm-glow .9s ease-out}
        .rm-resb{display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:12px;padding:12px}
        .rm-resm{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:6px;font-size:10px}
        .rm-rt{font-size:15px;font-weight:700;letter-spacing:-.01em;overflow-wrap:anywhere}
        .rm-rs{margin-top:2px;overflow-wrap:anywhere}
        .rm-tag{--t:99 102 241;padding:1px 8px;border:1px solid rgb(var(--t) / .3);border-radius:6px;font-size:10px;font-weight:600;text-transform:capitalize;color:rgb(var(--t));color:color-mix(in srgb,rgb(var(--t)) 75%,currentColor);background:rgb(var(--t) / .12)}
        .rm-tag[data-tone=amber]{--t:245 158 11}
        .rm-tag[data-tone=emerald]{--t:16 185 129}
        .rm-tag[data-tone=sky]{--t:14 165 233}
        .rm-stk{display:none;padding:10px 12px 12px;border-top:1px solid var(--ln)}
        .rm-stk.is-on{display:block}
        .rm-stk>b{font-size:10.5px;font-weight:600}
        .rm-sg{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;margin-top:8px}
        .rm-tile{display:flex;flex-direction:column;gap:2px;padding:8px 10px;border:1px solid var(--ln);border-radius:10px;animation:rm-up .3s cubic-bezier(.2,.8,.2,1) both;animation-delay:calc(var(--i) * 45ms)}
        .rm-tc{font-size:10px;font-weight:600}
        .rm-tv{font-size:11px;font-weight:600;color:#10b981;color:color-mix(in srgb,#10b981 80%,currentColor)}
        .rm-tn{font-size:16px;font-weight:700;font-variant-numeric:tabular-nums}
        .rm-tb{height:3px;margin:3px 0;overflow:hidden;border-radius:3px;background:rgb(100 116 139 / .18)}
        .rm-tb i{display:block;height:100%;border-radius:3px;background:linear-gradient(90deg,#10b981,#34d399);transform-origin:left;transform:scaleX(var(--w));animation:rm-fill .6s cubic-bezier(.2,.8,.2,1) both;animation-delay:calc(var(--i) * 45ms + 120ms)}
        .rm-tp{font-size:10px}
        .rm-err{display:none;align-items:center;gap:8px;padding:10px 12px;border:1px solid rgb(244 63 94 / .4);border-radius:10px;font-size:11.5px;color:#f43f5e;color:color-mix(in srgb,#f43f5e 75%,currentColor);background:rgb(244 63 94 / .1)}
        .rm-err svg{flex:none;width:15px;height:15px}
        .rm-err.is-on{display:flex;animation:rm-up .25s ease-out,rm-shake .4s .05s}

        @keyframes rm-up{from{opacity:0;transform:translateY(8px)}}
        @keyframes rm-fill{from{transform:scaleX(0)}}
        @keyframes rm-glow{from{box-shadow:0 0 0 0 rgb(16 185 129 / .45)}to{box-shadow:0 0 0 10px rgb(16 185 129 / 0)}}
        @keyframes rm-ring{from{box-shadow:0 0 0 0 rgb(16 185 129 / .5)}to{box-shadow:0 0 0 8px rgb(16 185 129 / 0)}}
        @keyframes rm-shake{20%{transform:translateX(-5px)}40%{transform:translateX(5px)}60%{transform:translateX(-3px)}80%{transform:translateX(3px)}}
        @keyframes rm-sweep{from{transform:translateY(-100%)}to{transform:translateY(0)}}
        @keyframes rm-snap{from{opacity:.55}to{opacity:0}}
        @keyframes rm-slide{from{transform:translateX(-100%)}to{transform:translateX(250%)}}
        @keyframes rm-blink{50%{opacity:.3}}
        @keyframes rm-float{50%{transform:translateY(-4px)}}
        @keyframes rm-rot{to{transform:rotate(360deg)}}
        @media (prefers-reduced-motion:reduce){.rm *{animation-duration:.01ms!important;animation-iteration-count:1!important;transition:none!important}}
    </style>

    <div class="rm">
        {{-- Scanner Input & Camera Controls Card --}}
        <div id="scan-card" class="rm-card theme-card">
            <i class="rm-prog"></i>
            <div class="rm-bar">
                <div class="rm-head">
                    <div class="rm-ico"><svg viewBox="0 0 24 24"><path d="M4 6v12M7 6v12M11 6v12M14 6v12M18 6v12M20 6v12"/></svg></div>
                    <div>
                        <h2 class="rm-title">Optical &amp; Hardware Barcode Terminal</h2>
                        <p class="rm-sub theme-muted">Compatible with hardware USB/Bluetooth laser guns and mobile device cameras</p>
                    </div>
                </div>
                <div id="scan-pill" class="rm-pill" data-state="idle" role="status" aria-live="polite"><i></i><span id="scan-pill-text">Ready to scan</span></div>
            </div>

            <div class="rm-grid">
                {{-- Left: Keyboard Wedge & Gun Input --}}
                <div class="rm-col">
                    <div>
                        <label for="barcode-input" class="rm-label theme-muted">Barcode Gun / Manual Input</label>
                        <div id="scan-group" class="rm-grp">
                            <input type="text" id="barcode-input" autofocus inputmode="text" autocorrect="off" autocapitalize="characters" autocomplete="off" spellcheck="false" placeholder="Scan barcode or type SKU..." class="theme-input rm-field">
                            <button type="button" id="manual-lookup-btn" class="rm-btn rm-btn-pri"><i class="rm-spin"></i><span>Lookup</span></button>
                        </div>
                        <p class="rm-hint theme-muted">Hardware laser guns automatically submit on scan.</p>
                    </div>

                    <div class="rm-ids">
                        <b>Supported Barcode Identifiers:</b>
                        <div class="theme-muted">
                            <span>Product SKU (e.g. RAW-STL-01)</span>
                            <span>PO # (e.g. PO-20261021-240)</span>
                            <span>Goods Receipt (GRN #)</span>
                            <span>Delivery Note (DN #)</span>
                        </div>
                    </div>
                </div>

                {{-- Right: Live Video Camera Scanner --}}
                <div class="rm-col">
                    <div class="rm-camh">
                        <label class="rm-label theme-muted">Mobile Camera Scanner</label>
                        <button type="button" id="toggle-camera-btn" data-state="idle" class="rm-btn rm-btn-cam"><i class="rm-spin"></i><span>Start Camera</span></button>
                    </div>

                    <div id="camera-reader-container" class="rm-cam">
                        <div id="camera-placeholder" class="rm-ph">
                            <svg viewBox="0 0 24 24"><path d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <b>Camera scanner inactive</b>
                            <span>Tap "Start Camera" to scan barcodes via rear lens</span>
                        </div>
                        <div id="camera-reader"></div>
                        <i class="rm-fr"></i><i class="rm-laser"></i><i class="rm-snap"></i>
                        <span class="rm-live"><i></i>LIVE</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Dynamic Live Lookup Result Card --}}
        <div id="scan-result-card" class="rm-card rm-res theme-card">
            <div class="rm-resb">
                <div style="flex:1;min-width:0">
                    <div class="rm-resm">
                        <span id="result-badge" class="rm-tag" data-tone="indigo">ENTITY</span>
                        <span id="result-timestamp" class="theme-muted"></span>
                    </div>
                    <h2 id="result-title" class="rm-rt"></h2>
                    <p id="result-subtitle" class="rm-rs theme-muted"></p>
                </div>
                <a id="result-action-link" href="#" class="rm-btn rm-btn-pri" style="height:32px;padding:0 18px;text-decoration:none">View Record &rarr;</a>
            </div>

            {{-- Product Stock Breakdown Grid (Rendered for products) --}}
            <div id="result-stocks-container" class="rm-stk">
                <b class="theme-muted">Live Warehouse Stock Balances:</b>
                <div id="result-stocks-grid" class="rm-sg"></div>
            </div>
        </div>

        {{-- Not Found Error Notification --}}
        <div id="scan-error-card" class="rm-err theme-card" role="alert">
            <svg viewBox="0 0 24 24"><path d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            <span id="scan-error-message"></span>
        </div>
    </div>

    <script>
        (function () {
            const $ = (id) => document.getElementById(id);
            const LOOKUP_URL = @json(route('inventory.barcode.lookup'));
            const input = $('barcode-input'), group = $('scan-group'), lookupBtn = $('manual-lookup-btn');
            const camBtn = $('toggle-camera-btn'), cam = $('camera-reader-container'), card = $('scan-card');
            const pill = $('scan-pill'), pillText = $('scan-pill-text');
            const resCard = $('scan-result-card'), errCard = $('scan-error-card'), errMsg = $('scan-error-message');
            const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
            const TONES = { product: 'indigo', po: 'amber', purchase_order: 'amber', grn: 'emerald', goods_receipt: 'emerald', dn: 'sky', delivery_note: 'sky' };
            const mk = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; };
            const replay = (el, cls) => { el.classList.remove(cls); void el.offsetWidth; el.classList.add(cls); };

            /* ---------- Camera library: loaded on demand, pinned, with CDN fallbacks ---------- */
            const LIB = [
                'https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js',
                'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js',
                'https://unpkg.com/html5-qrcode'
            ];
            let libPromise = null;
            function loadLib() {
                if (window.Html5Qrcode) return Promise.resolve();
                if (!libPromise) {
                    libPromise = LIB.reduce((chain, src) => chain.catch(() => new Promise((ok, fail) => {
                        const s = document.createElement('script');
                        s.src = src; s.async = true;
                        s.onload = () => (window.Html5Qrcode ? ok() : fail());
                        s.onerror = () => { s.remove(); fail(); };
                        document.head.appendChild(s);
                    })), Promise.reject()).catch((e) => { libPromise = null; throw e; });
                }
                return libPromise;
            }
            const warm = () => loadLib().catch(() => {});
            ['pointerenter', 'touchstart', 'focusin'].forEach((ev) => camBtn.addEventListener(ev, warm, { once: true, passive: true }));
            if (matchMedia('(pointer: coarse)').matches) {
                window.requestIdleCallback ? requestIdleCallback(warm, { timeout: 3000 }) : setTimeout(warm, 1500);
            }

            /* ---------- Feedback: one shared audio context, haptics, status pill ---------- */
            let actx = null, pillTimer = null;
            function unlockAudio() {
                try { actx = actx || new (window.AudioContext || window.webkitAudioContext)(); if (actx.state === 'suspended') actx.resume(); } catch (e) {}
            }
            function tone(freq, dur, type) {
                if (!actx) return;
                const o = actx.createOscillator(), g = actx.createGain(), t = actx.currentTime;
                o.type = type; o.frequency.value = freq;
                g.gain.setValueAtTime(0.1, t); g.gain.exponentialRampToValueAtTime(0.001, t + dur);
                o.connect(g); g.connect(actx.destination); o.start(t); o.stop(t + dur);
            }
            function feedback(good) {
                good ? tone(880, 0.12, 'sine') : tone(220, 0.16, 'square');
                if (navigator.vibrate) navigator.vibrate(good ? 40 : [60, 40, 60]);
            }
            function setState(state, text) { pill.dataset.state = state; pillText.textContent = text; }
            function settle() {
                clearTimeout(pillTimer);
                pillTimer = setTimeout(() => (camLive ? setState('cam', 'Camera live') : setState('idle', 'Ready to scan')), 3500);
            }
            function busy(on) { card.classList.toggle('is-busy', on); lookupBtn.classList.toggle('is-loading', on); }

            /* ---------- Lookup: abortable, de-duplicated, cached for instant repeat scans ---------- */
            const cache = new Map();
            let seq = 0, ctrl = null, last = { code: '', at: 0 };

            async function performLookup(raw, src) {
                const code = (raw || '').trim();
                if (!code) return;
                const now = Date.now();
                if (src === 'camera' && code === last.code && now - last.at < 2500) return; // same code still in view
                last = { code, at: now };

                const mine = ++seq;
                if (ctrl) ctrl.abort();
                ctrl = new AbortController();
                const timer = setTimeout(() => ctrl.abort(), 10000);

                errCard.classList.remove('is-on');
                busy(true); setState('busy', 'Looking up…');

                const hit = cache.get(code);
                if (hit) show(hit, src); else resCard.classList.remove('is-on');

                try {
                    const res = await fetch(`${LOOKUP_URL}?code=${encodeURIComponent(code)}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                        signal: ctrl.signal
                    });
                    const data = await res.json().catch(() => ({}));
                    if (mine !== seq) return;

                    if (res.ok && data.found) {
                        cache.set(code, data);
                        if (!hit || JSON.stringify(hit) !== JSON.stringify(data)) show(data, src);
                        success(src);
                    } else {
                        const msg = data.message || (res.status === 401 || res.status === 419 ? 'Session expired. Please reload the page.'
                            : res.status >= 500 ? 'Server error while resolving barcode.' : `No record matches [${code}].`);
                        failure(msg, src);
                    }
                } catch (err) {
                    if (mine !== seq) return;
                    failure(err.name === 'AbortError' ? 'Lookup timed out. Please try again.' : 'Network error while resolving barcode.', src);
                } finally {
                    clearTimeout(timer);
                    if (mine === seq) busy(false);
                }
            }

            function countUp(el, to) {
                if (reduce || to === 0) { el.textContent = to.toFixed(2); return; }
                const t0 = performance.now();
                (function step(t) {
                    const p = Math.min(1, (t - t0) / 450);
                    el.textContent = (to * (1 - Math.pow(1 - p, 3))).toFixed(2);
                    if (p < 1) requestAnimationFrame(step);
                })(t0);
            }

            function show(d, src) {
                const badge = $('result-badge');
                badge.textContent = d.type;
                badge.dataset.tone = TONES[String(d.type).toLowerCase()] || 'indigo';
                $('result-title').textContent = d.title;
                $('result-subtitle').textContent = d.subtitle;
                $('result-timestamp').textContent = new Date().toLocaleTimeString();

                const link = $('result-action-link');
                link.href = d.action_url;
                link.textContent = d.action_label;

                const grid = $('result-stocks-grid');
                const stocks = d.type === 'product' && Array.isArray(d.stocks) ? d.stocks : [];
                grid.textContent = '';
                stocks.forEach((s, i) => {
                    const avail = parseFloat(s.available) || 0, onHand = parseFloat(s.on_hand) || 0;
                    const tile = mk('div', 'rm-tile'); tile.style.setProperty('--i', i);
                    const num = mk('span', 'rm-tn', '0.00');
                    const val = mk('div', 'rm-tv'); val.append('Net Available: ', num, ' ' + (s.uom || ''));
                    const fill = mk('i'); fill.style.setProperty('--w', onHand > 0 ? Math.max(0, Math.min(1, avail / onHand)).toFixed(3) : 0);
                    const bar = mk('div', 'rm-tb'); bar.append(fill);
                    tile.append(mk('span', 'rm-tc', s.code), val, bar, mk('span', 'rm-tp theme-muted', 'Physical: ' + onHand.toFixed(2)));
                    grid.append(tile);
                    countUp(num, avail);
                });
                $('result-stocks-container').classList.toggle('is-on', stocks.length > 0);

                replay(resCard, 'is-on');
                if (src !== 'camera') { input.value = ''; input.focus(); }
            }

            function success(src) {
                feedback(true); setState('ok', 'Match found'); replay(group, 'ok');
                if (src === 'camera') replay(cam, 'snap');
                settle();
            }

            function failure(msg, src) {
                resCard.classList.remove('is-on');
                errMsg.textContent = msg;
                replay(errCard, 'is-on');
                feedback(false); setState('err', 'No match'); settle();
                if (src !== 'camera') input.select();
            }

            /* ---------- Hardware gun / manual input ---------- */
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') { e.preventDefault(); unlockAudio(); performLookup(input.value, 'manual'); }
            });
            lookupBtn.addEventListener('click', () => { unlockAudio(); performLookup(input.value, 'manual'); });

            // Keyboard-wedge guns type into whatever has focus: send stray keystrokes to the scan field.
            document.addEventListener('keydown', (e) => {
                if (e.ctrlKey || e.metaKey || e.altKey || e.key.length !== 1) return;
                const a = document.activeElement;
                if (a && (/^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) || a.isContentEditable)) return;
                input.focus();
            });

            /* ---------- Camera ---------- */
            let qr = null, camLive = false, camBusy = false;
            const camLabel = { idle: 'Start Camera', busy: 'Starting…', live: 'Stop Camera' };
            function camUI(state) {
                camBtn.dataset.state = state;
                camBtn.querySelector('span').textContent = camLabel[state];
                camBtn.disabled = state === 'busy';
            }
            const qrbox = (w, h) => {
                const size = Math.floor(Math.min(w, h) * 0.75);
                return { width: Math.max(180, Math.min(size, 320)), height: Math.max(120, Math.min(Math.floor(size * 0.7), 240)) };
            };
            function camConfig() {
                const F = window.Html5QrcodeSupportedFormats;
                return {
                    verbose: false,
                    useBarCodeDetectorIfSupported: true,
                    experimentalFeatures: { useBarCodeDetectorIfSupported: true },
                    ...(F ? { formatsToSupport: [F.QR_CODE, F.CODE_128, F.CODE_39, F.CODE_93, F.EAN_13, F.EAN_8, F.UPC_A, F.UPC_E, F.ITF, F.CODABAR] } : {})
                };
            }

            async function startCamera() {
                if (camBusy || camLive) return;
                camBusy = true; unlockAudio(); camUI('busy'); setState('busy', 'Starting camera…');
                cam.classList.add('is-live');
                try {
                    await loadLib();
                    qr = new Html5Qrcode('camera-reader', camConfig());
                    await qr.start(
                        { facingMode: 'environment' },
                        { fps: 15, qrbox: qrbox, aspectRatio: 1.333333, disableFlip: true },
                        (text) => performLookup(text, 'camera'),
                        () => {}
                    );
                    camLive = true; camUI('live'); setState('cam', 'Camera live');
                } catch (err) {
                    cam.classList.remove('is-live'); camUI('idle'); setState('idle', 'Ready to scan');
                    failure(window.Html5Qrcode ? 'Camera access denied or unavailable on this device.'
                        : 'Scanner library failed to load. Check your connection and try again.', 'camera');
                } finally { camBusy = false; }
            }

            async function stopCamera() {
                if (camBusy || !qr) return;
                camBusy = true;
                try { await qr.stop(); qr.clear(); } catch (e) {}
                qr = null; camLive = false;
                cam.classList.remove('is-live'); camUI('idle'); setState('idle', 'Ready to scan');
                camBusy = false; input.focus();
            }

            camBtn.addEventListener('click', () => (camLive ? stopCamera() : startCamera()));
            addEventListener('pagehide', () => { if (qr && camLive) qr.stop().catch(() => {}); });
        })();
    </script>
</x-layouts.app>