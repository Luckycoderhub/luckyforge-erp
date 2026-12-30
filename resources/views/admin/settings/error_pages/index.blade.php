<x-layouts.app title="Error Pages & Media Management" :breadcrumbs="['Administration' => route('admin.settings.edit'), 'Settings' => route('admin.settings.edit'), 'Error Pages' => '']">
    <div class="space-y-6">

        {{-- Hero Header --}}
        <div class="theme-card p-6 rounded-2xl border shadow-xs relative overflow-hidden">
            <div class="absolute -top-12 -right-12 w-64 h-64 rounded-full bg-gradient-to-br from-indigo-500/10 via-purple-500/10 to-transparent pointer-events-none blur-2xl"></div>
            
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative z-10">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-500 animate-pulse"></span>
                        <span class="text-xs font-mono font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                            Enterprise Telemetry & Experience Control
                        </span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-slate-100 tracking-tight">
                        HTTP Error Pages & Media Customizer
                    </h1>
                    <p class="text-xs sm:text-sm theme-muted max-w-2xl leading-relaxed">
                        Customize user-facing error layouts, 3D generated image assets, streaming video elements, corporate copy, and emergency support routing for all standard HTTP exception states.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('admin.settings.error-pages.preview', 404) }}" target="_blank" class="theme-card px-3.5 py-2 rounded-xl text-xs font-semibold border hover:bg-black/5 dark:hover:bg-white/5 flex items-center gap-1.5 transition-colors shadow-2xs">
                        <span>👁️</span> Preview 404 Page
                    </a>
                    <a href="{{ route('admin.settings.error-pages.preview', 500) }}" target="_blank" class="theme-card px-3.5 py-2 rounded-xl text-xs font-semibold border hover:bg-black/5 dark:hover:bg-white/5 flex items-center gap-1.5 transition-colors shadow-2xs">
                        <span>⚙️</span> Preview 500 Page
                    </a>
                </div>
            </div>
        </div>

        {{-- Error Pages Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($settings as $setting)
                <div class="theme-card rounded-2xl border shadow-xs hover:shadow-lg transition-all flex flex-col justify-between overflow-hidden group">
                    
                    {{-- Media Card Header / Preview Area --}}
                    <div class="aspect-video w-full bg-slate-950 relative overflow-hidden flex items-center justify-center border-b border-inherit">
                        @if($setting->media_type === 'video' && $setting->display_video_url)
                            <div class="w-full h-full relative flex items-center justify-center bg-slate-900">
                                @if($setting->isEmbedVideo())
                                    <iframe src="{{ $setting->display_video_url }}" class="w-full h-full pointer-events-none" frameborder="0"></iframe>
                                @else
                                    <video src="{{ $setting->display_video_url }}" class="w-full h-full object-cover opacity-80 group-hover:opacity-100 transition-opacity" muted loop autoplay playsinline></video>
                                @endif
                                <span class="absolute top-3 right-3 px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-black/70 text-violet-300 border border-violet-500/30 backdrop-blur-xs flex items-center gap-1">
                                    <span>▶</span> Video Stream
                                </span>
                            </div>
                        @elseif($setting->media_type === 'none')
                            <div class="flex flex-col items-center justify-center p-6 text-center">
                                <span class="font-mono font-black text-5xl" style="color: {{ $setting->theme_color }};">
                                    {{ $setting->status_code }}
                                </span>
                                <span class="text-[10px] uppercase font-bold text-slate-500 mt-1">Text-Only Layout</span>
                            </div>
                        @else
                            <img src="{{ $setting->display_image_url }}" 
                                 alt="{{ $setting->title }}" 
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out"
                                 onerror="this.src='/images/errors/{{ $setting->status_code }}.jpg';">
                            <span class="absolute top-3 right-3 px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-black/70 text-cyan-300 border border-cyan-500/30 backdrop-blur-xs flex items-center gap-1">
                                <span>🖼️</span> 3D Asset
                            </span>
                        @endif

                        {{-- Code Badge Overlay --}}
                        <div class="absolute bottom-3 left-3 flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-black/75 backdrop-blur-md border border-white/10 text-white font-mono text-xs font-bold">
                            <span class="w-2 h-2 rounded-full" style="background-color: {{ $setting->theme_color }};"></span>
                            <span>HTTP {{ $setting->status_code }}</span>
                        </div>
                    </div>

                    {{-- Body Content --}}
                    <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-mono font-bold uppercase tracking-wider px-2 py-0.5 rounded border" style="background-color: color-mix(in srgb, {{ $setting->theme_color }} 12%, transparent); color: {{ $setting->theme_color }}; border-color: color-mix(in srgb, {{ $setting->theme_color }} 30%, transparent);">
                                    {{ $setting->badge_text ?: "HTTP {$setting->status_code}" }}
                                </span>
                                <span class="text-[11px] font-semibold {{ $setting->is_active ? 'text-emerald-500' : 'text-slate-400' }}">
                                    {{ $setting->is_active ? '● Active' : '○ Inactive' }}
                                </span>
                            </div>

                            <h3 class="font-extrabold text-sm sm:text-base text-slate-900 dark:text-slate-100 line-clamp-1 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">
                                {{ $setting->title }}
                            </h3>

                            <p class="text-xs theme-muted line-clamp-2 leading-relaxed">
                                {{ $setting->message }}
                            </p>
                        </div>

                        {{-- Action Buttons --}}
                        <div class="pt-3 border-t border-inherit flex items-center justify-between gap-2">
                            <a href="{{ route('admin.settings.error-pages.preview', $setting->status_code) }}" target="_blank" class="theme-card px-2.5 py-1.5 rounded-lg text-xs font-medium border hover:bg-black/5 dark:hover:bg-white/5 flex items-center gap-1 transition-colors theme-muted hover:text-slate-200">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <span>Preview</span>
                            </a>

                            <a href="{{ route('admin.settings.error-pages.edit', $setting->status_code) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-3 py-1.5 rounded-lg text-xs flex items-center gap-1.5 shadow-xs transition-colors cursor-pointer">
                                <span>Modify &amp; Media</span>
                                <span class="text-[11px]">&rarr;</span>
                            </a>
                        </div>
                    </div>

                </div>
            @endforeach
        </div>

    </div>
</x-layouts.app>
