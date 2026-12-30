<x-layouts.app title="Shared SVG Icon Library" :breadcrumbs="['Administration' => route('admin.sidebar.index'), 'Sidebar Studio' => route('admin.sidebar.index'), 'SVG Icons' => '']">
    <div class="mx-auto max-w-5xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-white">Shared SVG Icon Library</h1>
                <p class="mt-1 text-xs text-slate-500">Create reusable, monochrome path icons for global navigation items.</p>
            </div>
            <a href="{{ route('admin.sidebar.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold dark:border-slate-700">Back to Sidebar Studio</a>
        </div>

        @if (session('success'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 class="mb-3 text-sm font-semibold">Add shared icon</h2>
            <form method="POST" action="{{ route('admin.sidebar.icons.store') }}" class="grid gap-3 md:grid-cols-2">
                @csrf
                <label class="text-xs font-medium">Name
                    <input name="name" value="{{ old('name') }}" required maxlength="80" class="theme-input mt-1 w-full rounded-lg px-3 py-2">
                </label>
                <label class="text-xs font-medium">Icon key
                    <input name="slug" value="{{ old('slug') }}" required maxlength="50" pattern="custom-[a-z0-9-]+" placeholder="custom-factory-mark" class="theme-input mt-1 w-full rounded-lg px-3 py-2 font-mono">
                </label>
                <label class="text-xs font-medium md:col-span-2">SVG path data
                    <textarea name="path_data" required maxlength="2000" rows="3" placeholder="M4 4h16v16H4z" class="theme-input mt-1 w-full rounded-lg px-3 py-2 font-mono"></textarea>
                    <span class="mt-1 block text-[10px] text-slate-500">Only SVG path commands are accepted; markup and scripting are not stored.</span>
                </label>
                <div class="md:col-span-2"><button class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Add Icon</button></div>
            </form>
        </section>

        <section class="space-y-3">
            @forelse ($icons as $icon)
                <article class="grid gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 md:grid-cols-[auto_1fr_auto]">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 text-indigo-600 dark:border-slate-700 dark:text-indigo-400">{!! $icon->toSvg('h-6 w-6') !!}</div>
                    <form id="icon-form-{{ $icon->id }}" method="POST" action="{{ route('admin.sidebar.icons.update', $icon) }}" class="grid gap-3 md:grid-cols-2">
                        @csrf
                        @method('PUT')
                        <label class="text-xs font-medium">Name
                            <input name="name" value="{{ $icon->name }}" required maxlength="80" class="theme-input mt-1 w-full rounded-lg px-3 py-2">
                        </label>
                        <label class="text-xs font-medium">Icon key
                            <input name="slug" value="{{ $icon->slug }}" required maxlength="50" pattern="custom-[a-z0-9-]+" class="theme-input mt-1 w-full rounded-lg px-3 py-2 font-mono">
                        </label>
                        <label class="text-xs font-medium md:col-span-2">SVG path data
                            <textarea name="path_data" required maxlength="2000" rows="2" class="theme-input mt-1 w-full rounded-lg px-3 py-2 font-mono">{{ $icon->path_data }}</textarea>
                        </label>
                        <div class="md:col-span-2"><button class="rounded-lg border border-indigo-300 px-3 py-1.5 text-xs font-semibold text-indigo-700 dark:border-indigo-800 dark:text-indigo-300">Save changes</button></div>
                    </form>
                    <form method="POST" action="{{ route('admin.sidebar.icons.destroy', $icon) }}" onsubmit="return confirm('Delete this shared icon? Existing navigation items will use their standard fallback icon.')">
                        @csrf
                        @method('DELETE')
                        <button class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 dark:border-rose-900/60 dark:text-rose-400">Delete</button>
                    </form>
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500 dark:border-slate-700">No custom icons have been added.</p>
            @endforelse
        </section>
    </div>
</x-layouts.app>
