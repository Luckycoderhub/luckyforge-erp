<x-layouts.app title="Customize HTTP {{ $code }} Error Page" :breadcrumbs="['Administration' => route('admin.settings.edit'), 'Settings' => route('admin.settings.edit'), 'Error Pages' => route('admin.settings.error-pages.index'), 'HTTP ' . $code => '']">
    <div class="space-y-6 max-w-6xl mx-auto">

        {{-- Status Code Quick Switcher Tabs --}}
        <div class="flex items-center gap-2 overflow-x-auto pb-2 border-b border-inherit">
            @php
                $allCodes = [404, 403, 401, 419, 429, 500, 503];
            @endphp
            @foreach ($allCodes as $c)
                <a href="{{ route('admin.settings.error-pages.edit', $c) }}" 
                   class="px-3.5 py-1.5 rounded-xl text-xs font-mono font-bold transition-all flex items-center gap-1.5 shrink-0 {{ $c === (int)$code ? 'bg-indigo-600 text-white shadow-sm ring-2 ring-indigo-500/30' : 'theme-card border theme-muted hover:text-slate-200 hover:border-slate-400' }}">
                    <span>HTTP {{ $c }}</span>
                    @if($c === (int)$code)
                        <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                    @endif
                </a>
            @endforeach
        </div>

        {{-- Header Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2 py-0.5 rounded text-[11px] font-mono font-bold uppercase tracking-wider text-white" style="background-color: {{ $setting->theme_color }};">
                        HTTP {{ $code }}
                    </span>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-slate-100">
                        {{ $setting->title }}
                    </h1>
                </div>
                <p class="text-xs theme-muted">Configure visual media (custom images or video streams), narrative copy, and emergency action routing for this status code.</p>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="{{ route('admin.settings.error-pages.preview', $code) }}" target="_blank" class="theme-card px-3.5 py-2 rounded-xl text-xs font-semibold border hover:bg-black/5 dark:hover:bg-white/5 flex items-center gap-1.5 transition-colors shadow-2xs">
                    <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                    </svg>
                    <span>Full-Screen Live Preview</span>
                </a>
                <form method="POST" action="{{ route('admin.settings.error-pages.reset', $code) }}" onsubmit="return confirm('Reset HTTP {{ $code }} error page to enterprise factory defaults?')">
                    @csrf
                    <button type="submit" class="theme-card px-3 py-2 rounded-xl text-xs font-semibold border border-rose-500/30 text-rose-600 dark:text-rose-400 hover:bg-rose-500/10 transition-colors cursor-pointer">
                        Reset Defaults
                    </button>
                </form>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.settings.error-pages.update', $code) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                {{-- Left Form Column (8 cols) --}}
                <div class="lg:col-span-7 space-y-6">

                    {{-- Card 1: Copywriting & Content --}}
                    <x-card title="Content & Messaging" subtitle="Headlines and diagnostic copy presented to users">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold uppercase theme-muted mb-1">Page Title / Main Headline *</label>
                                <input type="text" name="title" id="input-title" value="{{ old('title', $setting->title) }}" required class="theme-input rounded-xl px-3 py-2 text-xs w-full font-semibold">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold uppercase theme-muted mb-1">Subtitle / Category</label>
                                    <input type="text" name="subtitle" id="input-subtitle" value="{{ old('subtitle', $setting->subtitle) }}" class="theme-input rounded-xl px-3 py-2 text-xs w-full">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase theme-muted mb-1">Badge Pill Code Tag</label>
                                    <input type="text" name="badge_text" id="input-badge" value="{{ old('badge_text', $setting->badge_text) }}" placeholder="e.g. 404: RESOURCE_NOT_FOUND" class="theme-input rounded-xl px-3 py-2 text-xs w-full font-mono">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase theme-muted mb-1">Diagnostic Message / Body *</label>
                                <textarea name="message" id="input-message" rows="3" required class="theme-input rounded-xl px-3 py-2 text-xs w-full leading-relaxed">{{ old('message', $setting->message) }}</textarea>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase theme-muted mb-1.5">Theme Accent Glow &amp; Badge Color *</label>
                                <div class="flex items-center gap-3">
                                    <input type="color" name="theme_color" id="input-color" value="{{ old('theme_color', $setting->theme_color) }}" class="w-10 h-10 rounded-lg cursor-pointer border border-inherit p-0.5 bg-transparent">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @php
                                            $presets = ['#06b6d4' => 'Cyan', '#6366f1' => 'Indigo', '#8b5cf6' => 'Purple', '#f59e0b' => 'Amber', '#ec4899' => 'Pink', '#10b981' => 'Emerald', '#ef4444' => 'Red', '#f97316' => 'Orange'];
                                        @endphp
                                        @foreach($presets as $hex => $label)
                                            <button type="button" onclick="setColor('{{ $hex }}')" class="w-6 h-6 rounded-full border border-white/20 shadow-2xs hover:scale-110 transition-transform" style="background-color: {{ $hex }};" title="{{ $label }}"></button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </x-card>

                    {{-- Card 2: Visual Media (Image or Video) --}}
                    <x-card title="Visual Media Elements" subtitle="Select between high-resolution 3D illustrations, custom uploaded images, or streaming video loops">
                        <div class="space-y-5">
                            
                            {{-- Media Type Radio Selector --}}
                            <div>
                                <label class="block text-xs font-bold uppercase theme-muted mb-2">Active Media Representation *</label>
                                <div class="grid grid-cols-3 gap-3">
                                    <label class="theme-card p-3 rounded-xl border flex items-center gap-2.5 cursor-pointer hover:border-indigo-500 transition-colors">
                                        <input type="radio" name="media_type" value="image" {{ old('media_type', $setting->media_type) === 'image' ? 'checked' : '' }} onchange="toggleMediaType('image')" class="text-indigo-600">
                                        <div class="text-xs">
                                            <span class="font-bold block">Image Element</span>
                                            <span class="theme-muted text-[10px]">3D or Uploaded Image</span>
                                        </div>
                                    </label>
                                    <label class="theme-card p-3 rounded-xl border flex items-center gap-2.5 cursor-pointer hover:border-indigo-500 transition-colors">
                                        <input type="radio" name="media_type" value="video" {{ old('media_type', $setting->media_type) === 'video' ? 'checked' : '' }} onchange="toggleMediaType('video')" class="text-indigo-600">
                                        <div class="text-xs">
                                            <span class="font-bold block">Video Element</span>
                                            <span class="theme-muted text-[10px]">MP4/WebM / Embed</span>
                                        </div>
                                    </label>
                                    <label class="theme-card p-3 rounded-xl border flex items-center gap-2.5 cursor-pointer hover:border-indigo-500 transition-colors">
                                        <input type="radio" name="media_type" value="none" {{ old('media_type', $setting->media_type) === 'none' ? 'checked' : '' }} onchange="toggleMediaType('none')" class="text-indigo-600">
                                        <div class="text-xs">
                                            <span class="font-bold block">None (Minimal)</span>
                                            <span class="theme-muted text-[10px]">Typography Only</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            {{-- Image Settings Section --}}
                            <div id="media-image-section" class="space-y-3 {{ old('media_type', $setting->media_type) === 'image' ? '' : 'hidden' }}">
                                <div class="p-3.5 rounded-xl border border-inherit bg-slate-500/5 space-y-3">
                                    <div class="text-xs font-bold text-slate-800 dark:text-slate-200 flex items-center justify-between">
                                        <span>Image Source &amp; Asset Upload</span>
                                        <span class="text-[10px] theme-muted font-normal">Supports WebP, PNG, JPG, SVG, GIF (Max 5MB)</span>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="block text-[11px] font-semibold theme-muted uppercase">Upload Custom Image File</label>
                                        <input type="file" name="image" accept="image/*" class="theme-input rounded-xl px-3 py-2 text-xs w-full file:mr-3 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 cursor-pointer">
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Or External / Public Image Asset URL</label>
                                        <input type="text" name="image_url" value="{{ old('image_url', $setting->image_url) }}" placeholder="e.g. /images/errors/404.jpg or https://cdn.../asset.webp" class="theme-input rounded-xl px-3 py-2 text-xs w-full font-mono">
                                    </div>

                                    @if($setting->image_path)
                                        <div class="pt-2 border-t border-inherit flex items-center justify-between text-xs">
                                            <span class="theme-muted">Custom Upload Active: <span class="font-mono text-indigo-500">{{ $setting->image_path }}</span></span>
                                            <label class="inline-flex items-center gap-1.5 text-rose-500 font-semibold cursor-pointer">
                                                <input type="checkbox" name="remove_image" value="1">
                                                <span>Revert to Default 3D Illustration</span>
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Video Settings Section --}}
                            <div id="media-video-section" class="space-y-3 {{ old('media_type', $setting->media_type) === 'video' ? '' : 'hidden' }}">
                                <div class="p-3.5 rounded-xl border border-inherit bg-slate-500/5 space-y-3">
                                    <div class="text-xs font-bold text-slate-800 dark:text-slate-200 flex items-center justify-between">
                                        <span>Video Stream &amp; Embed Settings</span>
                                        <span class="text-[10px] theme-muted font-normal">MP4, WebM (Max 25MB) or YouTube/Vimeo Embed</span>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="block text-[11px] font-semibold theme-muted uppercase">Upload Video File</label>
                                        <input type="file" name="video" accept="video/mp4,video/webm,video/ogg" class="theme-input rounded-xl px-3 py-2 text-xs w-full file:mr-3 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 cursor-pointer">
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Direct Video URL or Embed URL</label>
                                        <input type="text" name="video_url" value="{{ old('video_url', $setting->video_url) }}" placeholder="e.g. https://cdn.../animation.mp4 or https://www.youtube.com/embed/..." class="theme-input rounded-xl px-3 py-2 text-xs w-full font-mono">
                                    </div>

                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 border-t border-inherit text-xs">
                                        <label class="flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox" name="video_autoplay" value="1" {{ old('video_autoplay', $setting->video_autoplay) ? 'checked' : '' }} class="rounded text-indigo-600">
                                            <span>Autoplay</span>
                                        </label>
                                        <label class="flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox" name="video_loop" value="1" {{ old('video_loop', $setting->video_loop) ? 'checked' : '' }} class="rounded text-indigo-600">
                                            <span>Loop</span>
                                        </label>
                                        <label class="flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox" name="video_muted" value="1" {{ old('video_muted', $setting->video_muted) ? 'checked' : '' }} class="rounded text-indigo-600">
                                            <span>Muted</span>
                                        </label>
                                        <label class="flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox" name="video_controls" value="1" {{ old('video_controls', $setting->video_controls) ? 'checked' : '' }} class="rounded text-indigo-600">
                                            <span>Show Controls</span>
                                        </label>
                                    </div>

                                    @if($setting->video_path)
                                        <div class="pt-2 border-t border-inherit flex items-center justify-between text-xs">
                                            <span class="theme-muted">Custom Video Active: <span class="font-mono text-indigo-500">{{ $setting->video_path }}</span></span>
                                            <label class="inline-flex items-center gap-1.5 text-rose-500 font-semibold cursor-pointer">
                                                <input type="checkbox" name="remove_video" value="1">
                                                <span>Delete Uploaded Video</span>
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            </div>

                        </div>
                    </x-card>

                    {{-- Card 3: Call to Action Buttons & Navigation Routing --}}
                    <x-card title="Call to Action &amp; Routing" subtitle="Buttons and navigation targets provided to the user">
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold uppercase theme-muted mb-1">Primary Action Label *</label>
                                    <input type="text" name="primary_button_text" value="{{ old('primary_button_text', $setting->primary_button_text) }}" required class="theme-input rounded-xl px-3 py-2 text-xs w-full">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase theme-muted mb-1">Primary Action URL *</label>
                                    <input type="text" name="primary_button_url" value="{{ old('primary_button_url', $setting->primary_button_url) }}" required class="theme-input rounded-xl px-3 py-2 text-xs w-full font-mono">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold uppercase theme-muted mb-1">Secondary Action Label</label>
                                    <input type="text" name="secondary_button_text" value="{{ old('secondary_button_text', $setting->secondary_button_text) }}" class="theme-input rounded-xl px-3 py-2 text-xs w-full">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase theme-muted mb-1">Secondary Action URL (Leave blank for history.back)</label>
                                    <input type="text" name="secondary_button_url" value="{{ old('secondary_button_url', $setting->secondary_button_url) }}" placeholder="Blank = history.back()" class="theme-input rounded-xl px-3 py-2 text-xs w-full font-mono">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-inherit">
                                <label class="flex items-center gap-2 text-xs font-semibold cursor-pointer">
                                    <input type="checkbox" name="show_quick_links" value="1" {{ old('show_quick_links', $setting->show_quick_links) ? 'checked' : '' }} class="rounded text-indigo-600">
                                    <span>Show Quick Module Shortcuts</span>
                                </label>
                                <label class="flex items-center gap-2 text-xs font-semibold cursor-pointer">
                                    <input type="checkbox" name="show_support_contact" value="1" {{ old('show_support_contact', $setting->show_support_contact) ? 'checked' : '' }} class="rounded text-indigo-600">
                                    <span>Show Support Email &amp; Incident Ping</span>
                                </label>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase theme-muted mb-1">Support Contact Email</label>
                                <input type="email" name="support_email" value="{{ old('support_email', $setting->support_email) }}" class="theme-input rounded-xl px-3 py-2 text-xs w-full font-mono">
                            </div>

                            <div class="pt-2 border-t border-inherit flex items-center justify-between">
                                <label class="flex items-center gap-2 text-xs font-semibold cursor-pointer">
                                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $setting->is_active) ? 'checked' : '' }} class="rounded text-indigo-600">
                                    <span>Active (Custom error styling enabled)</span>
                                </label>
                            </div>
                        </div>
                    </x-card>

                    {{-- Form Submit Bar --}}
                    <div class="flex items-center justify-end gap-3 pt-2">
                        <a href="{{ route('admin.settings.error-pages.index') }}" class="theme-card px-4 py-2.5 rounded-xl text-xs font-semibold border hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                            Cancel
                        </a>
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-6 py-2.5 rounded-xl text-xs sm:text-sm shadow-md shadow-indigo-500/25 transition-all cursor-pointer">
                            Save HTTP {{ $code }} Configuration
                        </button>
                    </div>

                </div>

                {{-- Right Column (5 cols): Live Interactive Visual Mockup Preview --}}
                <div class="lg:col-span-5 space-y-4">
                    <div class="sticky top-20 space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider theme-muted flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                Live Visual Preview
                            </span>
                            <a href="{{ route('admin.settings.error-pages.preview', $code) }}" target="_blank" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                Full Screen &rarr;
                            </a>
                        </div>

                        {{-- Miniature Mockup Container --}}
                        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-900 p-5 shadow-xl text-white space-y-4 relative overflow-hidden" id="preview-container">
                            <div class="aspect-square w-full rounded-xl overflow-hidden border border-white/10 relative bg-black flex items-center justify-center">
                                @if($setting->media_type === 'video' && $setting->display_video_url)
                                    @if($setting->isEmbedVideo())
                                        <iframe src="{{ $setting->display_video_url }}" class="w-full h-full pointer-events-none" frameborder="0"></iframe>
                                    @else
                                        <video src="{{ $setting->display_video_url }}" class="w-full h-full object-cover" muted loop autoplay playsinline></video>
                                    @endif
                                @elseif($setting->media_type === 'none')
                                    <span class="font-mono font-black text-6xl" id="preview-code-large" style="color: {{ $setting->theme_color }};">{{ $code }}</span>
                                @else
                                    <img src="{{ $setting->display_image_url }}" alt="Preview" class="w-full h-full object-cover" id="preview-img" onerror="this.src='/images/errors/{{ $code }}.jpg';">
                                @endif
                                
                                <div class="absolute bottom-2 left-2 right-2 flex items-center justify-between px-2.5 py-1 rounded-md bg-black/70 backdrop-blur-xs text-[10px] font-mono text-white/90">
                                    <span class="font-bold flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full" id="preview-dot" style="background-color: {{ $setting->theme_color }};"></span>
                                        {{ $code }} ERROR
                                    </span>
                                    <span class="opacity-75">PREVIEW</span>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase" id="preview-badge" style="background-color: color-mix(in srgb, {{ $setting->theme_color }} 20%, transparent); color: {{ $setting->theme_color }};">
                                    {{ $setting->badge_text ?: "HTTP {$code}" }}
                                </span>
                                <h3 class="font-extrabold text-base leading-snug line-clamp-2" id="preview-title">
                                    {{ $setting->title }}
                                </h3>
                                <p class="text-xs text-slate-400 line-clamp-3 leading-relaxed" id="preview-message">
                                    {{ $setting->message }}
                                </p>
                            </div>

                            <div class="pt-2 flex items-center gap-2">
                                <span class="px-3 py-1.5 rounded-lg text-xs font-bold text-white shadow-xs inline-flex items-center gap-1" id="preview-btn" style="background-color: {{ $setting->theme_color }};">
                                    {{ $setting->primary_button_text }}
                                </span>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900 text-xs theme-muted space-y-1">
                            <span class="font-bold text-slate-800 dark:text-slate-200 block">💡 Pro Tip for Media Customization:</span>
                            <p>You can upload any MP4 video animation or paste YouTube/Vimeo embed links to deliver an engaging, interactive error state for your users.</p>
                        </div>
                    </div>
                </div>

            </div>
        </form>

    </div>

    {{-- Interactive Live Preview Script --}}
    <script>
        function toggleMediaType(type) {
            document.getElementById('media-image-section').classList.toggle('hidden', type !== 'image');
            document.getElementById('media-video-section').classList.toggle('hidden', type !== 'video');
        }

        function setColor(hex) {
            document.getElementById('input-color').value = hex;
            updateAccentColor(hex);
        }

        function updateAccentColor(hex) {
            const badge = document.getElementById('preview-badge');
            const dot = document.getElementById('preview-dot');
            const btn = document.getElementById('preview-btn');
            const codeLg = document.getElementById('preview-code-large');

            if (badge) {
                badge.style.color = hex;
                badge.style.backgroundColor = hex + '33';
            }
            if (dot) dot.style.backgroundColor = hex;
            if (btn) btn.style.backgroundColor = hex;
            if (codeLg) codeLg.style.color = hex;
        }

        document.addEventListener('DOMContentLoaded', () => {
            const titleInput = document.getElementById('input-title');
            const badgeInput = document.getElementById('input-badge');
            const messageInput = document.getElementById('input-message');
            const colorInput = document.getElementById('input-color');

            if (titleInput) {
                titleInput.addEventListener('input', (e) => {
                    document.getElementById('preview-title').textContent = e.target.value || 'Page Title';
                });
            }
            if (badgeInput) {
                badgeInput.addEventListener('input', (e) => {
                    document.getElementById('preview-badge').textContent = e.target.value || 'HTTP {{ $code }}';
                });
            }
            if (messageInput) {
                messageInput.addEventListener('input', (e) => {
                    document.getElementById('preview-message').textContent = e.target.value || 'Error message...';
                });
            }
            if (colorInput) {
                colorInput.addEventListener('input', (e) => {
                    updateAccentColor(e.target.value);
                });
            }
        });
    </script>
</x-layouts.app>
