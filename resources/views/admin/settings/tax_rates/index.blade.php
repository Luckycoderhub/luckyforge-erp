<x-layouts.app title="Statutory Tax Rates & GST Master" :breadcrumbs="['Administration' => route('admin.settings.edit'), 'Settings' => route('admin.settings.edit'), 'Tax Slabs' => '']">
    {{-- Self-contained styling for responsive, high-density GST Tax Master management --}}
    <style>
        .tr-card { border: 1px solid rgb(100 116 139 / 0.18); border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgb(15 23 42 / 0.06), 0 8px 24px -14px rgb(15 23 42 / 0.18); }
        .tr-modal { position: fixed; inset: 0; z-index: 50; display: none; align-items: center; justify-content: center; padding: 16px; background: rgb(15 23 42 / 0.6); -webkit-backdrop-filter: blur(4px); backdrop-filter: blur(4px); animation: trFade 0.18s ease both; }
        .tr-modal.is-open { display: flex; }
        .tr-dlg { width: 100%; max-width: 500px; padding: 20px; border: 1px solid rgb(100 116 139 / 0.25); border-radius: 14px; box-shadow: 0 24px 60px -12px rgb(15 23 42 / 0.45); animation: trPop 0.22s cubic-bezier(0.2, 0.8, 0.2, 1) both; }
        @keyframes trFade { from { opacity: 0; } }
        @keyframes trPop { from { opacity: 0; transform: translateY(8px) scale(0.97); } }
    </style>

    <div class="space-y-4 max-w-6xl mx-auto">
        {{-- Header & Quick Navigation Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-indigo-500/10 text-indigo-400 border border-indigo-500/20">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                    </span>
                    <h1 class="text-base font-bold tracking-tight">Statutory Tax Rates & GST Slabs</h1>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                        GST Compliance Ready
                    </span>
                </div>
                <p class="text-xs theme-muted">
                    Configure standard Central (CGST), State (SGST), and Integrated (IGST) tax schedules for products, invoices, and government e-invoicing.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('admin.settings.einvoice') }}" class="theme-card px-3 py-1.5 rounded-lg text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium flex items-center gap-1.5 transition-colors">
                    <svg class="w-3.5 h-3.5 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>E-Invoice Gateway</span>
                </a>
                <button type="button" onclick="openCreateModal()" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded-lg text-xs shadow-xs flex items-center gap-1.5 transition-all cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Add New Tax Slab</span>
                </button>
            </div>
        </div>

        {{-- High-density Statutory Tax Rates Master Table --}}
        <div class="tr-card theme-card">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit bg-black/5 dark:bg-white/5">
                            <th class="py-3 px-3.5">Slab Name & Code</th>
                            <th class="py-3 px-3.5 text-right">Total Rate</th>
                            <th class="py-3 px-3.5">Standard GST Breakdown</th>
                            <th class="py-3 px-3.5 text-center">Usage Ledger</th>
                            <th class="py-3 px-3.5 text-center">System Flags</th>
                            <th class="py-3 px-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit font-sans">
                        @forelse ($taxRates as $taxRate)
                            <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-3 px-3.5">
                                    <div class="flex items-center gap-2">
                                        <div class="font-bold text-slate-900 dark:text-slate-100 text-xs">
                                            {{ $taxRate->name }}
                                        </div>
                                        <span class="font-mono text-[10px] px-1.5 py-0.5 rounded font-semibold bg-indigo-500/10 text-indigo-400 border border-indigo-500/30">
                                            {{ $taxRate->code }}
                                        </span>
                                    </div>
                                    @if ($taxRate->description)
                                        <div class="theme-muted text-[11px] mt-0.5">{{ $taxRate->description }}</div>
                                    @endif
                                </td>

                                <td class="py-3 px-3.5 text-right font-mono font-bold text-slate-900 dark:text-slate-100 text-sm">
                                    {{ number_format((float)$taxRate->rate, 2) }}%
                                </td>

                                <td class="py-3 px-3.5">
                                    <div class="flex items-center gap-2 text-[11px]">
                                        <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-mono">
                                            CGST {{ number_format((float)$taxRate->cgst_rate, 2) }}% + SGST {{ number_format((float)$taxRate->sgst_rate, 2) }}%
                                        </span>
                                        <span class="theme-muted text-[10px] font-mono">/</span>
                                        <span class="px-2 py-0.5 rounded bg-blue-500/10 text-blue-400 border border-blue-500/20 font-mono">
                                            IGST {{ number_format((float)$taxRate->igst_rate, 2) }}%
                                        </span>
                                    </div>
                                    <div class="text-[10px] theme-muted mt-0.5">
                                        Intra-state split (50/50) vs Inter-state supply
                                    </div>
                                </td>

                                <td class="py-3 px-3.5 text-center">
                                    <div class="inline-flex items-center gap-1.5 font-mono text-[11px]">
                                        <span class="px-2 py-0.5 rounded font-semibold {{ $taxRate->invoices_count > 0 ? 'bg-indigo-500/10 text-indigo-400 border border-indigo-500/25' : 'theme-muted bg-slate-500/5' }}">
                                            {{ $taxRate->invoices_count }} {{ Str::plural('Invoice', $taxRate->invoices_count) }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded font-semibold {{ $taxRate->products_count > 0 ? 'bg-purple-500/10 text-purple-400 border border-purple-500/25' : 'theme-muted bg-slate-500/5' }}">
                                            {{ $taxRate->products_count }} {{ Str::plural('Product', $taxRate->products_count) }}
                                        </span>
                                    </div>
                                </td>

                                <td class="py-3 px-3.5 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        @if ($taxRate->is_default)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30">
                                                ★ Default
                                            </span>
                                        @endif

                                        @if ($taxRate->is_active)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Active
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-500/10 text-slate-400 border border-slate-500/20">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Inactive
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <td class="py-3 px-3.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                                onclick='openEditModal(@json($taxRate))'
                                                class="px-2.5 py-1 rounded text-xs font-medium border border-indigo-500/30 text-indigo-400 hover:bg-indigo-500/10 transition-colors cursor-pointer">
                                            Edit
                                        </button>

                                        @if ($taxRate->invoices_count === 0 && $taxRate->products_count === 0)
                                            <form method="POST" action="{{ route('admin.settings.tax-rates.destroy', $taxRate->id) }}" onsubmit="return confirm('Permanently remove statutory slab [{{ $taxRate->name }}]?')" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded text-xs font-medium border border-rose-500/30 text-rose-400 hover:bg-rose-500/10 transition-colors cursor-pointer">
                                                    Delete
                                                </button>
                                            </form>
                                        @else
                                            <button type="button"
                                                    title="Cannot delete: bound to {{ $taxRate->invoices_count }} invoices and {{ $taxRate->products_count }} products. Deactivate it instead."
                                                    onclick="alert('Cannot delete [{{ addslashes($taxRate->name) }}]: It is actively referenced by {{ $taxRate->invoices_count }} commercial invoices and {{ $taxRate->products_count }} catalog products. Please set status to Inactive instead.')"
                                                    class="px-2.5 py-1 rounded text-xs font-medium border border-slate-500/20 text-slate-500 hover:text-slate-400 cursor-not-allowed">
                                                Locked
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center theme-muted">
                                    No statutory tax rates registered. Click "Add New Tax Slab" to configure your first rate.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Explanatory Compliance Footer Card --}}
        <div class="p-3.5 rounded-xl border border-indigo-500/20 bg-indigo-500/5 text-xs flex items-start gap-3">
            <span class="p-2 bg-indigo-500/10 text-indigo-400 rounded-lg shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
            <div class="space-y-1">
                <div class="font-semibold text-slate-900 dark:text-slate-100">Statutory Tax Ledger Guard & Accounting Integrity</div>
                <div class="theme-muted text-[11px] leading-relaxed">
                    Tax rates bound to finalized invoices cannot have their numeric percentages modified, and cannot be deleted from the database. This ensures that historical balance settlements and GST audit logs remain mathematically consistent with government filing requirements.
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL 1: Create Tax Slab --}}
    <div id="modal-create-tax-rate" class="tr-modal" role="dialog" aria-modal="true" aria-labelledby="create-title">
        <div class="tr-dlg theme-card">
            <div class="flex items-center justify-between pb-3 border-b border-inherit">
                <h3 id="create-title" class="text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                    <span>Add Statutory Tax Slab</span>
                </h3>
                <button type="button" onclick="closeModal('modal-create-tax-rate')" class="text-slate-400 hover:text-slate-200 text-lg leading-none cursor-pointer">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.settings.tax-rates.store') }}" class="space-y-3 mt-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Slab Name *</label>
                        <input type="text" name="name" placeholder="e.g. GST 18%" required class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Unique Code *</label>
                        <input type="text" name="code" placeholder="e.g. GST_18" required class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full font-mono uppercase">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Total Rate Percentage (%) *</label>
                    <input type="number" step="0.01" min="0" max="100" id="create-rate-input" name="rate" placeholder="18.00" required oninput="updateCreateSplitPreview(this.value)" class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full font-mono text-right font-bold">
                </div>

                {{-- Live Computed Split Preview --}}
                <div class="p-2.5 rounded-lg bg-black/5 dark:bg-white/5 border border-inherit text-xs space-y-1">
                    <div class="text-[10px] uppercase font-semibold theme-muted">Automatic Statutory Split Breakdown:</div>
                    <div class="flex items-center justify-between font-mono text-[11px]">
                        <span>CGST: <strong id="create-cgst-preview" class="text-emerald-400">0.00%</strong></span>
                        <span>SGST: <strong id="create-sgst-preview" class="text-emerald-400">0.00%</strong></span>
                        <span>IGST: <strong id="create-igst-preview" class="text-blue-400">0.00%</strong></span>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Description / Notes</label>
                    <input type="text" name="description" placeholder="Standard rate for electronics and assemblies..." class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full">
                </div>

                <div class="pt-2 border-t border-inherit space-y-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_default" value="1" class="rounded border-slate-700 bg-slate-900 text-indigo-600 focus:ring-0">
                        <span class="text-xs font-medium">Set as Default Slab for New Catalog Products & Invoices</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-700 bg-slate-900 text-indigo-600 focus:ring-0">
                        <span class="text-xs font-medium">Active and available across sales & purchase workflows</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-inherit">
                    <button type="button" onclick="closeModal('modal-create-tax-rate')" class="theme-card px-3 py-1.5 rounded-md text-xs border font-medium">Cancel</button>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded-md text-xs shadow-xs">Save Slab</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL 2: Edit Tax Slab --}}
    <div id="modal-edit-tax-rate" class="tr-modal" role="dialog" aria-modal="true" aria-labelledby="edit-title">
        <div class="tr-dlg theme-card">
            <div class="flex items-center justify-between pb-3 border-b border-inherit">
                <h3 id="edit-title" class="text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    <span>Edit Tax Slab</span>
                </h3>
                <button type="button" onclick="closeModal('modal-edit-tax-rate')" class="text-slate-400 hover:text-slate-200 text-lg leading-none cursor-pointer">&times;</button>
            </div>

            <form id="edit-tax-rate-form" method="POST" action="" class="space-y-3 mt-3">
                @csrf
                @method('PUT')

                {{-- Notice if rate is locked due to invoices --}}
                <div id="edit-rate-locked-alert" style="display:none;" class="p-2.5 rounded-lg bg-amber-500/10 border border-amber-500/30 text-amber-400 text-xs flex items-start gap-2">
                    <span class="font-bold">🔒 Locked:</span>
                    <span class="text-[11px]" id="edit-rate-locked-msg">
                        This slab is referenced by commercial invoices. The numeric rate is locked to protect financial audit trails.
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Slab Name *</label>
                        <input type="text" id="edit-name" name="name" required class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Unique Code *</label>
                        <input type="text" id="edit-code" name="code" required class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full font-mono uppercase">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Total Rate Percentage (%)</label>
                    <input type="number" step="0.01" min="0" max="100" id="edit-rate" name="rate" oninput="updateEditSplitPreview(this.value)" class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full font-mono text-right font-bold">
                </div>

                <div class="p-2.5 rounded-lg bg-black/5 dark:bg-white/5 border border-inherit text-xs space-y-1">
                    <div class="text-[10px] uppercase font-semibold theme-muted">Statutory GST Split:</div>
                    <div class="flex items-center justify-between font-mono text-[11px]">
                        <span>CGST: <strong id="edit-cgst-preview" class="text-emerald-400">0.00%</strong></span>
                        <span>SGST: <strong id="edit-sgst-preview" class="text-emerald-400">0.00%</strong></span>
                        <span>IGST: <strong id="edit-igst-preview" class="text-blue-400">0.00%</strong></span>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Description / Notes</label>
                    <input type="text" id="edit-description" name="description" class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full">
                </div>

                <div class="pt-2 border-t border-inherit space-y-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="edit-is-default" name="is_default" value="1" class="rounded border-slate-700 bg-slate-900 text-indigo-600 focus:ring-0">
                        <span class="text-xs font-medium">Default Slab for New Products & Invoices</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="edit-is-active" name="is_active" value="1" class="rounded border-slate-700 bg-slate-900 text-indigo-600 focus:ring-0">
                        <span class="text-xs font-medium">Active and available for commercial selection</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-inherit">
                    <button type="button" onclick="closeModal('modal-edit-tax-rate')" class="theme-card px-3 py-1.5 rounded-md text-xs border font-medium">Cancel</button>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded-md text-xs shadow-xs">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openCreateModal() {
            document.getElementById('modal-create-tax-rate').classList.add('is-open');
            document.getElementById('create-rate-input').value = '';
            updateCreateSplitPreview(0);
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('is-open');
        }

        function updateCreateSplitPreview(val) {
            const rate = parseFloat(val) || 0;
            const half = (rate / 2).toFixed(2);
            document.getElementById('create-cgst-preview').textContent = half + '%';
            document.getElementById('create-sgst-preview').textContent = half + '%';
            document.getElementById('create-igst-preview').textContent = rate.toFixed(2) + '%';
        }

        function updateEditSplitPreview(val) {
            const rate = parseFloat(val) || 0;
            const half = (rate / 2).toFixed(2);
            document.getElementById('edit-cgst-preview').textContent = half + '%';
            document.getElementById('edit-sgst-preview').textContent = half + '%';
            document.getElementById('edit-igst-preview').textContent = rate.toFixed(2) + '%';
        }

        function openEditModal(rate) {
            const form = document.getElementById('edit-tax-rate-form');
            form.action = "{{ url('/admin/settings/tax-rates') }}/" + rate.id;

            document.getElementById('edit-name').value = rate.name;
            document.getElementById('edit-code').value = rate.code;
            document.getElementById('edit-description').value = rate.description || '';
            document.getElementById('edit-rate').value = parseFloat(rate.rate).toFixed(2);
            document.getElementById('edit-is-default').checked = !!rate.is_default;
            document.getElementById('edit-is-active').checked = !!rate.is_active;

            updateEditSplitPreview(rate.rate);

            const lockedAlert = document.getElementById('edit-rate-locked-alert');
            const rateInput = document.getElementById('edit-rate');

            if (rate.invoices_count > 0) {
                lockedAlert.style.display = 'flex';
                document.getElementById('edit-rate-locked-msg').textContent =
                    `This tax slab is locked because it is linked to ${rate.invoices_count} commercial invoice(s). Historical numeric rate must remain immutable.`;
                rateInput.readOnly = true;
                rateInput.classList.add('opacity-60', 'cursor-not-allowed', 'bg-black/10');
            } else {
                lockedAlert.style.display = 'none';
                rateInput.readOnly = false;
                rateInput.classList.remove('opacity-60', 'cursor-not-allowed', 'bg-black/10');
            }

            document.getElementById('modal-edit-tax-rate').classList.add('is-open');
        }

        // Close on ESC and backdrop clicks
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.tr-modal.is-open').forEach(m => m.classList.remove('is-open'));
            }
        });
        document.addEventListener('mousedown', function (e) {
            if (e.target.classList && e.target.classList.contains('tr-modal')) {
                e.target.classList.remove('is-open');
            }
        });
    </script>
</x-layouts.app>
