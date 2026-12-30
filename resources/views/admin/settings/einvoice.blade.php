<x-layouts.app title="E-Invoice & E-Way Bill Configuration" :breadcrumbs="['Administration' => '#', 'System Settings' => '#', 'E-Invoice API' => '']">
    <div class="max-w-4xl space-y-4">
        {{-- Banner --}}
        <x-card>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div>
                    <h2 class="text-sm font-bold text-slate-100 flex items-center gap-2">
                        <span>GSTN / NIC E-Invoice & E-Way Bill Gateway</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold {{ $settings->environment === 'production' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : 'bg-amber-500/10 text-amber-400 border border-amber-500/30' }}">
                            {{ strtoupper($settings->environment) }} MODE
                        </span>
                        @if ($settings->mock_mode)
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-purple-500/10 text-purple-400 border border-purple-500/30">
                                MOCK SIMULATOR ACTIVE
                            </span>
                        @endif
                    </h2>
                    <p class="theme-muted text-[11px] mt-0.5">Automates IRN generation, digital QR signing, and consignment E-Way Bills directly through the IRP.</p>
                </div>
                <div>
                    <form method="POST" action="{{ route('admin.settings.einvoice.test') }}">
                        @csrf
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3 py-1.5 rounded text-xs shadow-xs transition-colors">
                            ⚡ Test Handshake
                        </button>
                    </form>
                </div>
            </div>
        </x-card>

        {{-- Configuration Form --}}
        <x-card title="Gateway Credentials & Settings" subtitle="Managed via Admin Console (Stored securely in database)">
            <form method="POST" action="{{ route('admin.settings.einvoice.update') }}" class="space-y-4 text-xs">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">API Provider / Connector *</label>
                        <select name="provider" class="theme-input rounded px-3 py-1.5 w-full text-xs font-mono">
                            <option value="nic" {{ $settings->provider === 'nic' ? 'selected' : '' }}>Direct NIC Portal (IRP API)</option>
                            <option value="cleartax" {{ $settings->provider === 'cleartax' ? 'selected' : '' }}>ClearTax GSP REST API</option>
                            <option value="masters_india" {{ $settings->provider === 'masters_india' ? 'selected' : '' }}>Masters India GSP</option>
                            <option value="iris" {{ $settings->provider === 'iris' ? 'selected' : '' }}>IRIS IRP Gateway</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Gateway Environment *</label>
                        <select name="environment" class="theme-input rounded px-3 py-1.5 w-full text-xs font-mono font-bold text-indigo-400">
                            <option value="sandbox" {{ $settings->environment === 'sandbox' ? 'selected' : '' }}>Sandbox (Staging / Testing)</option>
                            <option value="production" {{ $settings->environment === 'production' ? 'selected' : '' }}>Production (Live Tax Submissions)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Seller GSTIN *</label>
                        <input type="text" name="gstin" value="{{ old('gstin', $settings->gstin) }}" maxlength="15" required class="theme-input rounded px-3 py-1.5 w-full text-xs font-mono uppercase font-bold text-slate-100">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">API Username *</label>
                        <input type="text" name="username" value="{{ old('username', $settings->username) }}" required class="theme-input rounded px-3 py-1.5 w-full text-xs font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Client ID *</label>
                        <input type="text" name="client_id" value="{{ old('client_id', $settings->client_id) }}" required class="theme-input rounded px-3 py-1.5 w-full text-xs font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Client Secret *</label>
                        <input type="password" name="client_secret" value="{{ old('client_secret', $settings->client_secret) }}" required class="theme-input rounded px-3 py-1.5 w-full text-xs font-mono">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Portal Password</label>
                    <input type="password" name="password" placeholder="{{ $settings->password ? '•••••••••••••••• (Leave blank to keep current)' : 'Enter API portal password' }}" class="theme-input rounded px-3 py-1.5 w-full text-xs font-mono">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-inherit">
                    <div>
                        <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Sandbox Endpoint URL</label>
                        <input type="url" name="sandbox_base_url" value="{{ old('sandbox_base_url', $settings->sandbox_base_url) }}" required class="theme-input rounded px-2.5 py-1 text-xs w-full font-mono text-[11px]">
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Production Endpoint URL</label>
                        <input type="url" name="production_base_url" value="{{ old('production_base_url', $settings->production_base_url) }}" required class="theme-input rounded px-2.5 py-1 text-xs w-full font-mono text-[11px]">
                    </div>
                </div>

                <div class="space-y-2 pt-2">
                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="mock_mode" name="mock_mode" value="1" {{ $settings->mock_mode ? 'checked' : '' }} class="rounded border-slate-700 bg-slate-900 text-indigo-600 focus:ring-indigo-500">
                        <label for="mock_mode" class="text-xs text-slate-200">
                            <span class="font-bold text-amber-400">Sandbox Simulator (Mock Engine):</span> Intercept all outgoing IRP network calls and simulate instant handshake/IRN (Required for local development without an Indian NIC whitelisted static IP)
                        </label>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="auto_gen" name="auto_generate_on_delivery" value="1" {{ $settings->auto_generate_on_delivery ? 'checked' : '' }} class="rounded border-slate-700 bg-slate-900 text-indigo-600 focus:ring-indigo-500">
                        <label for="auto_gen" class="text-xs text-slate-200">Automatically generate E-Way Bill when posting a Sales Delivery Note</label>
                    </div>
                </div>

                <div class="pt-3 border-t border-inherit flex justify-end">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-2 rounded text-xs shadow-xs transition-colors">
                        Save API Settings
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>