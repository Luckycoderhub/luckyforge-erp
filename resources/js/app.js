import './bootstrap';
import Alpine from 'alpinejs';
import Collapse from '@alpinejs/collapse';
import { initAllAnimations } from './useanimations';

window.Alpine = Alpine;
Alpine.plugin(Collapse);

Alpine.data('erpAppShell', () => ({
    sidebarCollapsed: (() => {
        const savedCollapsed = localStorage.getItem('erp_sidebar_collapsed');
        if (savedCollapsed !== null) return savedCollapsed === 'true';

        const savedPinned = localStorage.getItem('erp_sidebar_pinned') ??
            localStorage.getItem('erp-sidebar-pinned');
        return savedPinned === null || savedPinned !== 'true';
    })(),
    sidebarHovered: false,
    mobileOpen: false,

    get sidebarExpanded() {
        return !this.sidebarCollapsed || this.sidebarHovered;
    },

    toggleSidebarCollapse() {
        this.sidebarCollapsed = !this.sidebarCollapsed;
        localStorage.setItem('erp_sidebar_collapsed', String(this.sidebarCollapsed));
        localStorage.setItem('erp_sidebar_pinned', String(!this.sidebarCollapsed));
        localStorage.setItem('erp-sidebar-pinned', String(!this.sidebarCollapsed));
    },

    toggleMobileSidebar() {
        this.mobileOpen = !this.mobileOpen;
    },

    closeMobileSidebar() {
        this.mobileOpen = false;
    }
}));

Alpine.data('erpCommandPalette', () => ({
    isOpen: false,
    query: '',
    selectedIndex: 0,
    items: [],

    init() {
        const rawEl = document.getElementById('erp-nav-data');
        if (!rawEl) return;

        try {
            this.items = JSON.parse(rawEl.textContent || '[]').map(item => ({
                ...item,
                title: item.title || item.label || ''
            }));
        } catch (error) {
            console.error('Failed to parse navigation data', error);
            this.items = [];
        }
    },

    get filteredItems() {
        const query = this.query.trim().toLowerCase();
        const matchingItems = query
            ? this.items.filter(item =>
                item.title.toLowerCase().includes(query) ||
                (item.section && item.section.toLowerCase().includes(query))
            )
            : this.items;

        return matchingItems.slice(0, 15);
    },

    open() {
        this.isOpen = true;
        this.query = '';
        this.selectedIndex = 0;
        this.$nextTick(() => this.$refs.paletteInput?.focus());
    },

    close() {
        this.isOpen = false;
    },

    toggle() {
        this.isOpen ? this.close() : this.open();
    },

    selectNext() {
        if (this.selectedIndex < this.filteredItems.length - 1) this.selectedIndex++;
    },

    selectPrev() {
        if (this.selectedIndex > 0) this.selectedIndex--;
    },

    navigateSelected() {
        const target = this.filteredItems[this.selectedIndex];
        if (target?.url) window.location.href = target.url;
    }
}));

Alpine.data('erpSidebarCustomizerModal', () => ({
    isOpen: false,
    isSaving: false,
    saveSuccess: false,
    sortables: [],

    init() {
        this.$watch('isOpen', isOpen => {
            if (isOpen) this.$nextTick(() => this.initSortable());
        });
    },

    close() {
        this.isOpen = false;
    },

    initSortable() {
        if (this.sortables.length) return;
        if (!window.Sortable) {
            console.error('Sidebar customizer could not load Sortable.js.');
            return;
        }

        const sections = this.$root.querySelector('#customizer-sections-container');
        if (sections) {
            this.sortables.push(new window.Sortable(sections, {
                handle: '.section-drag-handle',
                animation: 180,
                ghostClass: 'opacity-40',
                chosenClass: 'bg-indigo-50/50',
                onEnd: () => this.persistSectionOrder()
            }));

        }

        this.$root.querySelectorAll('.sortable-customizer-list').forEach(container => {
            this.sortables.push(new window.Sortable(container, {
                handle: '.drag-handle',
                animation: 180,
                ghostClass: 'opacity-40',
                chosenClass: 'bg-indigo-50/50',
                onEnd: () => this.persistOrder()
            }));
        });
    },

    async persistSectionOrder() {
        const sections = Array.from(this.$root.querySelectorAll('.customizer-section-card[data-section-name]'))
            .map(element => element.dataset.sectionName)
            .filter(Boolean);

        await this.saveOrder(this.$root.dataset.reorderSectionsUrl, { sections }, 'Failed to reorder sidebar sections.');
    },

    async persistOrder() {
        const items = Array.from(this.$root.querySelectorAll('.customizer-item-card[data-id]'))
            .map((element, index) => ({
                id: Number.parseInt(element.dataset.id, 10),
                sort_order: (index + 1) * 10
            }))
            .filter(item => Number.isInteger(item.id) && item.id > 0);

        await this.saveOrder(this.$root.dataset.reorderUrl, { items }, 'Failed to reorder sidebar items.');
    },

    async saveOrder(url, payload, errorMessage) {
        this.isSaving = true;
        this.saveSuccess = false;

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const result = await response.json();
            if (result.success === false) throw new Error(result.message || errorMessage);
            this.saveSuccess = true;
            window.setTimeout(() => { this.saveSuccess = false; }, 1800);
        } catch (error) {
            console.error(errorMessage, error);
            window.alert(errorMessage);
        } finally {
            this.isSaving = false;
        }
    },

    async toggleActive(id) {
        try {
            const response = await fetch(`${this.$root.dataset.toggleUrl}/${id}/toggle`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'Accept': 'application/json'
                }
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const result = await response.json();
            const button = this.$root.querySelector(`#toggle-btn-${id}`);
            if (!button || typeof result.is_active === 'undefined') return;

            button.className = result.is_active
                ? 'px-2 py-0.5 text-[10px] font-mono font-semibold rounded-md border transition-all cursor-pointer bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-400 dark:border-emerald-800'
                : 'px-2 py-0.5 text-[10px] font-mono font-semibold rounded-md border transition-all cursor-pointer bg-slate-100 text-slate-400 border-slate-200 dark:bg-slate-800 dark:text-slate-500 dark:border-slate-700';
            button.textContent = result.is_active ? 'Active' : 'Hidden';
        } catch (error) {
            console.error('Failed to update sidebar item visibility.', error);
            window.alert('Failed to update sidebar item visibility.');
        }
    }
}));

Alpine.data('crmCalendarComponent', () => ({
    calendar: null,
    drawerOpen: false,
    selectedRep: '',
    selectedType: '',
    newDateTime: '',
    activeEvent: {},

    async init() {
        const calendarEl = this.$root.querySelector('#calendar');
        if (!calendarEl) return;

        let attempts = 0;
        while (!window.FullCalendar && attempts < 50) {
            await new Promise(resolve => window.setTimeout(resolve, 60));
            attempts++;
        }

        if (!window.FullCalendar) {
            console.error('FullCalendar library could not be loaded.');
            return;
        }

        if (this.calendar) return;

        this.calendar = new window.FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            eventDisplay: 'block',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
            },
            editable: true,
            droppable: false,
            dayMaxEvents: 4,
            eventTimeFormat: {
                hour: 'numeric',
                minute: '2-digit',
                meridiem: 'short'
            },
            events: (info, successCallback, failureCallback) => {
                const params = new URLSearchParams({
                    start: info.startStr,
                    end: info.endStr,
                    rep_id: this.selectedRep || '',
                    type: this.selectedType || ''
                });

                fetch(`${this.$root.dataset.eventsUrl}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                })
                    .then(response => {
                        if (!response.ok) throw new Error(`HTTP ${response.status}`);
                        return response.json();
                    })
                    .then(data => {
                        this.updateMetrics(data);
                        successCallback(data);
                    })
                    .catch(error => {
                        console.error('Failed to load calendar events:', error);
                        failureCallback(error);
                    });
            },
            eventClick: info => {
                info.jsEvent.preventDefault();
                this.openDrawer(info.event);
            },
            eventDrop: info => this.handleEventDrop(info)
        });

        this.calendar.render();
    },

    filterByRep(repId) {
        this.selectedRep = repId;
        this.calendar?.refetchEvents();
    },

    filterByType(type) {
        this.selectedType = type;
        this.calendar?.refetchEvents();
    },

    updateMetrics(events) {
        let demos = 0;
        let meetings = 0;
        let closingTotal = 0;

        events.forEach(event => {
            const props = event.extendedProps || {};
            const type = (props.type || props.activityType || '').toLowerCase();
            if (type === 'demo' || type === 'demo_scheduled') demos++;
            if (type === 'meeting' || type === 'site_visit' || type === 'call') meetings++;
            if (props.is_deal || props.isDeal || props.itemType === 'deal') {
                closingTotal += Number.parseFloat(props.estimated_value || props.dealValue || 0);
            }
        });

        const demoEl = document.getElementById('metric-demos-count');
        const meetingsEl = document.getElementById('metric-meetings-count');
        const closingEl = document.getElementById('metric-closing-val');
        if (demoEl) demoEl.innerText = demos;
        if (meetingsEl) meetingsEl.innerText = meetings;
        if (closingEl) closingEl.innerText = `₹${closingTotal.toLocaleString('en-IN', { maximumFractionDigits: 0 })}`;
    },

    openDrawer(calendarEvent) {
        const props = calendarEvent.extendedProps || {};
        const isDeal = Boolean(props.is_deal || props.isDeal || props.itemType === 'deal');

        this.activeEvent = {
            id: calendarEvent.id,
            title: calendarEvent.title,
            isDeal,
            badge: isDeal ? 'Target Close' : (props.type ? props.type.toUpperCase() : (props.activityType ? props.activityType.toUpperCase() : 'ACTIVITY')),
            leadId: props.lead_id || props.leadId,
            leadNumber: props.lead_number || props.leadNumber || '',
            companyName: props.company_name || props.companyName || calendarEvent.title,
            contactName: props.contact_name || props.contactName || '',
            repName: props.rep_name || props.repName || '',
            phone: props.phone || '',
            email: props.email || '',
            description: props.description || props.notes || '',
            dealValueFormatted: (props.estimated_value || props.dealValue)
                ? `₹${Number.parseFloat(props.estimated_value || props.dealValue).toLocaleString('en-IN')}`
                : '₹0.00',
            probability: props.probability || 0,
            startFormatted: calendarEvent.start ? calendarEvent.start.toLocaleString() : '',
            statusTitle: isDeal ? 'Target Revenue Closing Horizon' : 'Scheduled Commercial Engagement',
            statusSub: isDeal ? 'Estimated deal finalization milestone' : (props.status ? `Deal Status: ${props.status}` : '')
        };

        if (calendarEvent.start) {
            const date = new Date(calendarEvent.start);
            date.setMinutes(date.getMinutes() - date.getTimezoneOffset());
            this.newDateTime = date.toISOString().slice(0, 16);
        }

        this.drawerOpen = true;
    },

    closeDrawer() {
        this.drawerOpen = false;
        this.activeEvent = {};
    },

    async submitReschedule() {
        if (!this.activeEvent.id || !this.newDateTime) return;

        try {
            const response = await fetch(`${this.$root.dataset.rescheduleUrl}/${this.activeEvent.id}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    scheduled_at: this.newDateTime,
                    type: this.activeEvent.isDeal ? 'deal' : 'activity'
                })
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const result = await response.json();
            if (!result.success) {
                window.alert(result.message || 'Failed to reschedule.');
                return;
            }

            this.closeDrawer();
            this.calendar?.refetchEvents();
        } catch (error) {
            console.error('Failed to reschedule calendar event.', error);
            window.alert('Network error while rescheduling.');
        }
    },

    async handleEventDrop(info) {
        const isDeal = Boolean(
            info.event.extendedProps?.is_deal ||
            info.event.extendedProps?.isDeal ||
            info.event.extendedProps?.itemType === 'deal'
        );

        try {
            const response = await fetch(`${this.$root.dataset.rescheduleUrl}/${info.event.id}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    scheduled_at: info.event.startStr,
                    type: isDeal ? 'deal' : 'activity'
                })
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const result = await response.json();
            if (!result.success) {
                info.revert();
                window.alert(result.message || 'Could not move event.');
            }
        } catch (error) {
            console.error('Failed to reschedule calendar event.', error);
            info.revert();
            window.alert('Network error while rescheduling.');
        }
    }
}));

const exportTableToCSV = (tableId, filename = 'export.csv') => {
    const table = document.getElementById(tableId);
    if (!(table instanceof HTMLTableElement)) {
        console.warn(`Table with ID '${tableId}' not found.`);
        return;
    }

    const headers = Array.from(table.tHead?.rows[0]?.cells || []);
    const exportIndexes = headers
        .map((cell, index) => ({ cell, index }))
        .filter(({ cell }) => {
            const label = (cell.innerText || cell.textContent || '').trim().toLowerCase();
            return !cell.hasAttribute('data-export-exclude')
                && !cell.classList.contains('no-print')
                && !/\bactions?\b/.test(label);
        })
        .map(({ index }) => index);
    const rows = [
        exportIndexes.map(index => headers[index]),
        ...Array.from(table.tBodies[0]?.rows || [])
            .filter(row => !row.querySelector('td[colspan]'))
            .map(row => exportIndexes
                .filter(index => !row.cells[index]?.hasAttribute('data-export-exclude'))
                .map(index => row.cells[index]))
    ];
    const csv = rows.map(row => row.map(cell => {
        let value = (cell?.innerText || cell?.textContent || '').replace(/\s+/g, ' ').trim();
        if (/^[=+\-@]/.test(value)) value = `'${value}`;
        return `"${value.replaceAll('"', '""')}"`;
    }).join(',')).join('\r\n');

    const blob = new Blob(['\uFEFF', csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    link.hidden = true;
    document.body.append(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
};

window.exportTableToCSV = exportTableToCSV;

Alpine.data('erpApexChart', () => ({
    chart: null,
    error: false,
    destroyed: false,

    async init() {
        const optionsElement = this.$el.querySelector('[data-chart-options]');
        if (!optionsElement || !this.$refs.chart) {
            this.error = true;
            console.error('ApexCharts could not find its options or chart container.');
            return;
        }

        let options;
        try {
            options = JSON.parse(optionsElement.textContent || '');
        } catch (error) {
            this.error = true;
            console.error('ApexCharts options are not valid JSON.', error);
            return;
        }

        try {
            const { default: ApexCharts } = await import('apexcharts');
            if (this.destroyed) return;

            this.chart = new ApexCharts(this.$refs.chart, {
                ...options,
                chart: {
                    height: 240,
                    fontFamily: 'inherit',
                    foreColor: '#94a3b8',
                    toolbar: { show: false },
                    animations: { enabled: !window.matchMedia('(prefers-reduced-motion: reduce)').matches },
                    ...options.chart
                },
                grid: {
                    borderColor: 'rgba(148, 163, 184, 0.14)',
                    ...options.grid
                },
                tooltip: {
                    theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
                    ...options.tooltip
                }
            });

            await this.chart.render();
        } catch (error) {
            if (this.destroyed) return;
            this.error = true;
            console.error('ApexCharts failed to render.', error);
        }
    },

    destroy() {
        this.destroyed = true;
        this.chart?.destroy();
    }
}));

Alpine.start();

document.addEventListener('click', event => {
    const target = event.target instanceof Element ? event.target : null;
    const exportButton = target?.closest('[data-export-table]');
    if (exportButton) {
        exportTableToCSV(exportButton.dataset.exportTable, exportButton.dataset.exportFilename || 'export.csv');
        return;
    }

    if (target?.closest('[data-print-table]')) window.print();
});

document.addEventListener('DOMContentLoaded', () => {
    // 0. Initialize useAnimations Icon Engine
    initAllAnimations();

    // Keep the active destination visible when opening a page from a long sidebar.
    const scrollToActiveSidebarItem = () => {
        const container = document.getElementById('sidebar-nav-scroll');
        const activeItem = container?.querySelector('[data-active="true"]');
        if (!container || !activeItem) return;

        const containerBounds = container.getBoundingClientRect();
        const itemBounds = activeItem.getBoundingClientRect();
        const top = container.scrollTop + itemBounds.top - containerBounds.top -
            (container.clientHeight - itemBounds.height) / 2;
        container.scrollTo({ top, behavior: 'smooth' });
    };

    requestAnimationFrame(() => requestAnimationFrame(scrollToActiveSidebarItem));

    const toggleBtn = document.getElementById('sidebar-toggle-btn');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            window.useAnimations?.get?.(toggleBtn.querySelector('[data-useanimation]'))?.toggle?.();
        });
    }

    // 1. Desktop Sidebar Pin / Lock Toggle
    const pinBtn = document.getElementById('sidebar-pin-btn');
    if (pinBtn) {
        pinBtn.addEventListener('click', () => {
            window.useAnimations?.get?.(pinBtn.querySelector('[data-useanimation]'))?.play?.();
        });
    }

    // 2. Dynamic Visual Design Style Engine Switcher Handler
    const themeSelect = document.getElementById('theme-select');
    const VALID_STYLES = ['classic', 'glass', 'clay', 'bento', 'swiss'];
    if (themeSelect) {
        const currentStyle = localStorage.getItem('erp-style') || localStorage.getItem('erp-theme') || 'classic';
        themeSelect.value = VALID_STYLES.includes(currentStyle) ? currentStyle : 'classic';

        themeSelect.addEventListener('change', (e) => {
            const newStyle = VALID_STYLES.includes(e.target.value) ? e.target.value : 'classic';
            document.documentElement.setAttribute('data-style', newStyle);
            document.documentElement.setAttribute('data-theme', newStyle);
            if (newStyle === 'classic') {
                document.documentElement.classList.remove('dark');
            } else {
                document.documentElement.classList.add('dark');
            }
            localStorage.setItem('erp-style', newStyle);
            localStorage.setItem('erp-theme', newStyle);
        });
    }

    // 3. Dynamic Line Item Repeaters
    const setupItemRepeater = (addBtnId, tableBodyId, templateId, rowClass, removeBtnClass) => {
        const addBtn = document.getElementById(addBtnId);
        const tableBody = document.getElementById(tableBodyId);
        const template = document.getElementById(templateId);

        if (addBtn && tableBody && template) {
            addBtn.addEventListener('click', () => {
                const index = tableBody.children.length;
                const clone = template.content.cloneNode(true);
                const html = clone.firstElementChild.outerHTML.replaceAll('INDEX', index);
                tableBody.insertAdjacentHTML('beforeend', html);
                const newRow = tableBody.lastElementChild;
                if (newRow) {
                    initAllSearchableSelects(newRow);
                }
            });

            tableBody.addEventListener('click', (e) => {
                if (e.target.closest(`.${removeBtnClass}`)) {
                    if (tableBody.children.length > 1) {
                        e.target.closest(`.${rowClass}`).remove();
                    } else {
                        alert('Must retain at least one item line.');
                    }
                }
            });
        }
    };

    setupItemRepeater('add-bom-item-btn', 'bom-items-table-body', 'bom-item-row-template', 'bom-item-row', 'remove-bom-item-btn');
    setupItemRepeater('add-po-item-btn', 'po-items-table-body', 'po-item-row-template', 'po-item-row', 'remove-po-item-btn');
    setupItemRepeater('add-so-item-btn', 'so-items-table-body', 'so-item-row-template', 'so-item-row', 'remove-so-item-btn');

    // 5. Universal Searchable Select Combobox Engine for All Select Inputs
    function initSearchableSelect(select) {
        if (!select || select.dataset.searchableInitialized === 'true') return;

        // Skip theme-select (native theme switcher in header/login)
        if (select.id === 'theme-select') return;

        select.dataset.searchableInitialized = 'true';

        // Keep native select interactive for form submissions, standard POSTs, and validation
        select.style.position = 'absolute';
        select.style.opacity = '0';
        select.style.pointerEvents = 'none';
        select.style.width = '1px';
        select.style.height = '1px';
        select.style.overflow = 'hidden';
        select.style.clip = 'rect(0, 0, 0, 0)';
        select.setAttribute('tabindex', '-1');

        // Create wrapper element
        const wrapper = document.createElement('div');
        wrapper.className = 'searchable-select-wrapper relative inline-block w-full text-left';
        select.parentNode.insertBefore(wrapper, select.nextSibling);

        // Create trigger button
        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'searchable-select-trigger theme-input flex items-center justify-between gap-2 px-2.5 py-1.5 text-xs rounded font-medium w-full cursor-pointer transition-all';
        
        if (select.classList.contains('py-1')) {
            trigger.classList.remove('py-1.5');
            trigger.classList.add('py-1');
        }

        if (select.disabled) {
            trigger.disabled = true;
            trigger.classList.add('opacity-50', 'cursor-not-allowed');
        }

        const label = document.createElement('span');
        label.className = 'searchable-select-label truncate flex-1';

        const chevron = document.createElement('span');
        chevron.className = 'searchable-select-chevron shrink-0 text-slate-400 dark:text-slate-500 transition-transform duration-150';
        chevron.innerHTML = `<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>`;

        trigger.appendChild(label);
        trigger.appendChild(chevron);
        wrapper.appendChild(trigger);

        // Create dropdown menu (teleported to body as a floating portal to prevent clipping by parent overflow/tables)
        const dropdown = document.createElement('div');
        dropdown.className = 'searchable-select-dropdown fixed z-[99999] rounded-md shadow-2xl border theme-card p-2 hidden';
        dropdown.style.minWidth = '240px';
        dropdown._trigger = trigger;

        // Search container
        const searchContainer = document.createElement('div');
        searchContainer.className = 'relative mb-1.5';
        
        const searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.className = 'searchable-select-input theme-input w-full text-xs pl-7 pr-6 py-1.5 rounded focus:outline-none';
        searchInput.placeholder = 'Type to search items...';
        searchInput.autocomplete = 'off';

        const searchIcon = document.createElement('span');
        searchIcon.className = 'absolute left-2 top-1/2 -translate-y-1/2 text-slate-400 dark:text-slate-500 pointer-events-none';
        searchIcon.innerHTML = `<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>`;

        const clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.className = 'absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xs hidden';
        clearBtn.innerHTML = '&times;';

        searchContainer.appendChild(searchIcon);
        searchContainer.appendChild(searchInput);
        searchContainer.appendChild(clearBtn);
        dropdown.appendChild(searchContainer);

        // Meta status bar
        const metaBar = document.createElement('div');
        metaBar.className = 'flex items-center justify-between text-[10px] theme-muted px-1 pb-1 border-b border-inherit mb-1';
        const countSpan = document.createElement('span');
        const hintSpan = document.createElement('span');
        hintSpan.textContent = '↑↓ navigate • ↵ select';
        metaBar.appendChild(countSpan);
        metaBar.appendChild(hintSpan);
        dropdown.appendChild(metaBar);

        // Options list container
        const optionsList = document.createElement('div');
        optionsList.className = 'searchable-select-list max-h-56 overflow-y-auto space-y-0.5 text-xs';
        dropdown.appendChild(optionsList);

        // Empty state
        const emptyState = document.createElement('div');
        emptyState.className = 'searchable-select-empty py-3 text-center text-xs theme-muted hidden';
        emptyState.textContent = 'No matching items found';
        dropdown.appendChild(emptyState);

        // Append dropdown to body to escape table and card overflow boundaries
        document.body.appendChild(dropdown);

        // Observe changes to select options or attributes (e.g. cascading options, disabled state)
        const selectObserver = new MutationObserver(() => {
            updateLabel();
            if (trigger.disabled !== select.disabled) {
                trigger.disabled = select.disabled;
                trigger.classList.toggle('opacity-50', select.disabled);
                trigger.classList.toggle('cursor-not-allowed', select.disabled);
            }
        });
        selectObserver.observe(select, { childList: true, attributes: true, subtree: true });

        // Automatic cleanup if the host element is removed from DOM (e.g. line deleted)
        const domObserver = new MutationObserver(() => {
            if (!document.body.contains(wrapper)) {
                dropdown.remove();
                selectObserver.disconnect();
                domObserver.disconnect();
            }
        });
        domObserver.observe(document.body, { childList: true, subtree: true });

        // Helper: retrieve options
        const getOptionsData = () => {
            return Array.from(select.options).map(opt => ({
                value: opt.value,
                text: opt.textContent.trim(),
                selected: opt.selected,
                disabled: opt.disabled
            }));
        };

        // Update trigger label
        const updateLabel = () => {
            const selectedOpt = select.options[select.selectedIndex];
            if (selectedOpt && selectedOpt.value !== '') {
                label.textContent = selectedOpt.textContent.trim();
                label.classList.remove('theme-muted');
            } else {
                label.textContent = selectedOpt ? selectedOpt.textContent.trim() : 'Select option...';
                label.classList.add('theme-muted');
            }
        };

        // Render options with bulk data optimization
        const renderOptions = (query = '') => {
            const trimmed = query.trim().toLowerCase();
            const allOptions = getOptionsData();
            const filtered = trimmed === '' 
                ? allOptions 
                : allOptions.filter(opt => opt.text.toLowerCase().includes(trimmed) || opt.value.toLowerCase().includes(trimmed));

            optionsList.innerHTML = '';

            if (filtered.length === 0) {
                emptyState.classList.remove('hidden');
                countSpan.textContent = '0 items';
                return;
            }

            emptyState.classList.add('hidden');
            
            // Limit rendered DOM nodes to 100 max for high performance with bulk datasets
            const maxDisplay = 100;
            const displayList = filtered.slice(0, maxDisplay);

            if (filtered.length > maxDisplay) {
                countSpan.textContent = `Showing ${maxDisplay} of ${filtered.length} (type to narrow)`;
            } else {
                countSpan.textContent = `${filtered.length} item${filtered.length === 1 ? '' : 's'}`;
            }

            displayList.forEach((opt, idx) => {
                const itemEl = document.createElement('div');
                itemEl.className = 'searchable-select-option px-2.5 py-1.5 rounded cursor-pointer transition-colors flex items-center justify-between text-left';
                if (opt.value === select.value) {
                    itemEl.classList.add('is-selected');
                }
                if (idx === 0 && trimmed !== '') {
                    itemEl.classList.add('is-highlighted');
                }
                itemEl.dataset.value = opt.value;
                
                if (trimmed !== '' && opt.text.toLowerCase().includes(trimmed)) {
                    const regex = new RegExp(`(${trimmed.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
                    itemEl.innerHTML = `<span>${opt.text.replace(regex, '<mark class="bg-indigo-500/20 text-indigo-500 dark:text-indigo-300 font-semibold rounded-xs px-0.5">$1</mark>')}</span>`;
                } else {
                    itemEl.innerHTML = `<span>${opt.text}</span>`;
                }

                if (opt.value === select.value) {
                    itemEl.innerHTML += `<span class="text-indigo-600 dark:text-indigo-400 font-bold ml-1">✓</span>`;
                }

                itemEl.addEventListener('click', () => {
                    selectValue(opt.value);
                    closeDropdown();
                    trigger.focus();
                });

                optionsList.appendChild(itemEl);
            });
        };

        const selectValue = (val) => {
            if (select.value !== val) {
                select.value = val;
                updateLabel();
                select.dispatchEvent(new Event('change', { bubbles: true }));
            } else {
                updateLabel();
            }
            trigger.classList.remove('border-rose-500', 'ring-1', 'ring-rose-500');
        };

        const positionDropdown = () => {
            if (dropdown.classList.contains('hidden')) return;
            const rect = trigger.getBoundingClientRect();
            if (rect.width === 0 && rect.height === 0) {
                closeDropdown();
                return;
            }

            const preferredWidth = Math.max(rect.width, 260);
            dropdown.style.width = `${preferredWidth}px`;

            // Calculate horizontal offset with window margin
            let left = rect.left;
            if (left + preferredWidth > window.innerWidth - 12) {
                left = Math.max(8, window.innerWidth - preferredWidth - 12);
            }
            dropdown.style.left = `${left}px`;

            // Vertical positioning: check space below vs above
            const spaceBelow = window.innerHeight - rect.bottom;
            const spaceAbove = rect.top;
            const dropdownHeight = dropdown.offsetHeight || 260;

            if (spaceBelow < dropdownHeight + 10 && spaceAbove > spaceBelow) {
                dropdown.style.top = 'auto';
                dropdown.style.bottom = `${window.innerHeight - rect.top + 4}px`;
            } else {
                dropdown.style.top = `${rect.bottom + 4}px`;
                dropdown.style.bottom = 'auto';
            }
        };

        const onReposition = () => {
            positionDropdown();
        };

        const openDropdown = () => {
            document.querySelectorAll('.searchable-select-dropdown:not(.hidden)').forEach(d => {
                if (d !== dropdown) {
                    d.classList.add('hidden');
                    const otherChevron = d._trigger?.querySelector('.searchable-select-chevron');
                    if (otherChevron) otherChevron.classList.remove('rotate-180');
                }
            });

            dropdown.classList.remove('hidden');
            chevron.classList.add('rotate-180');
            searchInput.value = '';
            clearBtn.classList.add('hidden');
            renderOptions('');
            positionDropdown();

            window.addEventListener('scroll', onReposition, true);
            window.addEventListener('resize', onReposition);

            setTimeout(() => {
                positionDropdown();
                searchInput.focus();
            }, 25);
        };

        const closeDropdown = () => {
            dropdown.classList.add('hidden');
            chevron.classList.remove('rotate-180');
            window.removeEventListener('scroll', onReposition, true);
            window.removeEventListener('resize', onReposition);
        };

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            if (dropdown.classList.contains('hidden')) {
                openDropdown();
            } else {
                closeDropdown();
            }
        });

        searchInput.addEventListener('input', (e) => {
            const val = e.target.value;
            clearBtn.classList.toggle('hidden', val.length === 0);
            renderOptions(val);
            positionDropdown();
        });

        clearBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            searchInput.value = '';
            clearBtn.classList.add('hidden');
            renderOptions('');
            positionDropdown();
            searchInput.focus();
        });

        searchInput.addEventListener('keydown', (e) => {
            const items = Array.from(optionsList.querySelectorAll('.searchable-select-option'));
            let highlightedIdx = items.findIndex(el => el.classList.contains('is-highlighted'));

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                const nextIdx = highlightedIdx < items.length - 1 ? highlightedIdx + 1 : 0;
                items.forEach((el, i) => el.classList.toggle('is-highlighted', i === nextIdx));
                if (items[nextIdx]) items[nextIdx].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                const prevIdx = highlightedIdx > 0 ? highlightedIdx - 1 : items.length - 1;
                items.forEach((el, i) => el.classList.toggle('is-highlighted', i === prevIdx));
                if (items[prevIdx]) items[prevIdx].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                e.preventDefault();
                const chosen = highlightedIdx >= 0 ? items[highlightedIdx] : items[0];
                if (chosen) {
                    selectValue(chosen.dataset.value);
                    closeDropdown();
                    trigger.focus();
                }
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closeDropdown();
                trigger.focus();
            }
        });

        trigger.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ' || e.key === 'ArrowDown') {
                e.preventDefault();
                openDropdown();
            }
        });

        document.addEventListener('click', (e) => {
            if (!wrapper.contains(e.target) && !dropdown.contains(e.target)) {
                closeDropdown();
            }
        });

        select.addEventListener('change', () => {
            updateLabel();
        });

        select.addEventListener('invalid', () => {
            trigger.classList.add('border-rose-500', 'ring-1', 'ring-rose-500');
        });

        updateLabel();
    }

    function initAllSearchableSelects(container = document) {
        if (!container) return;
        const selects = container.querySelectorAll('select');
        selects.forEach(initSearchableSelect);
    }

    // Initialize all searchable dropdowns on initial DOM load
    initAllSearchableSelects(document);

    // Watch for dynamically added select elements (modals, repeaters, AJAX content)
    const bodySelectObserver = new MutationObserver((mutations) => {
        for (const m of mutations) {
            for (const node of m.addedNodes) {
                if (node.nodeType === 1) {
                    if (node.tagName === 'SELECT') {
                        initSearchableSelect(node);
                    } else if (node.querySelectorAll) {
                        node.querySelectorAll('select').forEach(initSearchableSelect);
                    }
                }
            }
        }
    });
    // 6. Safe Non-Blocking Submit Guard (bubble phase only — never capture phase)
    // This replaces the former aggressive capture-phase interceptor that set
    // pointer-events: none / btn.disabled = true during event dispatch, which
    // caused modal forms, select-based forms, and Alpine-wired buttons to freeze.
    function initDoubleSubmitProtection() {
        // Safety guard — only init once even if the script is included twice
        if (window.__erpSafeSubmitGuardActive) return;
        window.__erpSafeSubmitGuardActive = true;

        // Bubble-phase only (false = NOT capture). This prevents interfering with
        // Alpine.js x-on:submit, native select change events, and modal submission.
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form || form.tagName !== 'FORM') return;

            // Skip forms opting out or using AJAX/Livewire/Alpine custom submission
            if (form.hasAttribute('data-no-debounce') || form.hasAttribute('data-no-protect') ||
                form.dataset.allowMultipleSubmit === 'true') return;

            // Check HTML5 validity before touching anything
            if (form.checkValidity && !form.checkValidity()) {
                return; // Let native browser validation display without locking
            }

            // If form is already actively submitting, prevent duplicate submission
            if (form.dataset.submitting === 'true') {
                e.preventDefault();
                return;
            }

            // Set submitting flag
            form.dataset.submitting = 'true';

            // Visual feedback on submit button WITHOUT disabling during event dispatch.
            // Setting btn.disabled = true synchronously in submit handler cancels
            // the native submit in WebKit/Blink — so we defer with a 50ms timeout.
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.classList.add('opacity-75');
                setTimeout(() => {
                    // Only disable if the form is still marked as submitting
                    if (form.dataset.submitting === 'true') {
                        submitBtn.disabled = true;
                        submitBtn.style.pointerEvents = 'none';
                        submitBtn.classList.add('cursor-not-allowed');
                    }
                }, 50);
            }

            // Reset flag after 8 seconds (validation errors, network abort, server error response)
            setTimeout(() => {
                delete form.dataset.submitting;
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.style.pointerEvents = '';
                    submitBtn.classList.remove('opacity-75', 'cursor-not-allowed');
                }
            }, 8000);
        }, false); // ← false = BUBBLE phase, not capture

        // Reset on page restore from Back/Forward Cache
        window.addEventListener('pageshow', () => {
            document.querySelectorAll('form[data-submitting]').forEach(f => {
                delete f.dataset.submitting;
                const btn = f.querySelector('button[type="submit"]');
                if (btn) {
                    btn.disabled = false;
                    btn.style.pointerEvents = '';
                    btn.classList.remove('opacity-75', 'cursor-not-allowed');
                }
            });
        });
    }

    initDoubleSubmitProtection();
});