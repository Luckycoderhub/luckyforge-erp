<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomSvgIcon;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SidebarItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SidebarStudioController extends Controller
{
    /**
     * Display the dynamic sidebar management studio.
     */
    public function index(): View
    {
        $items = SidebarItem::ordered()->get();
        $sections = $items->groupBy('section_label');

        $groupedItems = $sections;

        $permissions = Permission::orderBy('module')->orderBy('name')->get();
        $roles = Role::orderBy('name')->get();

        // Standard Icon catalogue
        $iconList = [
            'home' => 'Home / Dashboard',
            'cal' => 'Calendar / Scheduling',
            'doc' => 'BOM / Formula / Document',
            'flask' => 'Flask / Production Order',
            'kanban' => 'Kanban / Work Center',
            'bag' => 'Bag / Purchase Order',
            'clip' => 'Clipboard / Requisition / Task',
            'wh' => 'Warehouse / Storage Facility',
            'list' => 'List / Audit Ledger',
            'sliders' => 'Sliders / Configuration / Adjust',
            'swap' => 'Swap / Transfer / Relocation',
            'trend' => 'Trend / Minimum Rule',
            'barcode' => 'Barcode / QR Scanner',
            'trendup' => 'Trend Up / Sales Velocity',
            'shield' => 'Shield / Security / Warranty',
            'cube' => 'Cube / Product Item',
            'ruler' => 'Ruler / Unit of Measure',
            'users' => 'Users / Partners Directory',
            'user' => 'User / Staff Profile',
            'cog' => 'Cog / System Settings',
            'receipt' => 'Receipt / Tax Invoice / Gate',
            'percent' => 'Percent / Statutory Tax Slab',
            'clock' => 'Clock / History & Audit',
            'book' => 'Book / Documentation Guide',
            'pipeline' => 'Pipeline / Bento Grid',
            'lead' => 'Lead / Opportunity',
            'alert' => 'Alert / Error Customization',
            'truck' => 'Truck / Delivery & Logistics',
        ];
        $iconList += CustomSvgIcon::orderBy('name')->pluck('name', 'slug')->all();

        return view('admin.sidebar.index', compact('items', 'sections', 'groupedItems', 'permissions', 'roles', 'iconList'));
    }

    /**
     * Store a newly created sidebar item.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'label' => 'nullable|string|max:100',
            'title' => 'nullable|string|max:100',
            'route' => 'nullable|string|max:150',
            'route_pattern' => 'nullable|string|max:150',
            'section_label' => 'nullable|string|max:100',
            'section_color' => 'nullable|string|max:20',
            'tooltip' => 'nullable|string|max:150',
            'badge' => 'nullable|string|max:150',
            'icon' => 'nullable|string|max:50',
            'permission' => 'nullable|string|max:100',
            'required_permission' => 'nullable|string|max:100',
            'roles' => 'nullable|array',
        ]);

        $maxOrder = SidebarItem::max('sort_order') ?? 0;
        $label = $request->input('title') ?: $request->input('label', 'New Item');
        $itemData = [
            'label' => $label,
            'route' => $request->input('route', 'dashboard'),
            'route_pattern' => $request->input('route_pattern'),
            'section_label' => $request->input('section_label', 'Custom'),
            'section_color' => $request->input('section_color', '#6366f1'),
            'tooltip' => $request->input('badge') ?: $request->input('tooltip'),
            'icon' => $request->input('icon', 'circle'),
            'permission' => $request->input('required_permission') ?: $request->input('permission'),
            'roles' => $request->input('roles'),
            'sort_order' => $maxOrder + 10,
            'is_active' => $request->boolean('is_active', true),
        ];

        SidebarItem::create($itemData);

        return redirect()->route('admin.sidebar.index')->with('success', "Sidebar item '{$label}' created successfully.");
    }

    /**
     * Update an existing sidebar item.
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $item = SidebarItem::findOrFail($id);

        $request->validate([
            'label' => 'nullable|string|max:100',
            'title' => 'nullable|string|max:100',
            'route' => 'nullable|string|max:150',
            'route_pattern' => 'nullable|string|max:150',
            'section_label' => 'nullable|string|max:100',
            'section_color' => 'nullable|string|max:20',
            'tooltip' => 'nullable|string|max:150',
            'badge' => 'nullable|string|max:150',
            'icon' => 'nullable|string|max:50',
            'permission' => 'nullable|string|max:100',
            'required_permission' => 'nullable|string|max:100',
            'roles' => 'nullable|array',
            'sort_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $updateData = [];
        if ($request->filled('title') || $request->filled('label')) {
            $updateData['label'] = $request->input('title') ?: $request->input('label');
        }
        if ($request->filled('icon')) {
            $updateData['icon'] = $request->input('icon');
        }
        if ($request->has('badge') || $request->has('tooltip')) {
            $updateData['tooltip'] = $request->input('badge') ?: $request->input('tooltip');
        }
        if ($request->has('required_permission') || $request->has('permission')) {
            $updateData['permission'] = $request->input('required_permission') ?: $request->input('permission');
        }
        if ($request->filled('route')) {
            $updateData['route'] = $request->input('route');
        }
        if ($request->filled('route_pattern')) {
            $updateData['route_pattern'] = $request->input('route_pattern');
        }
        if ($request->filled('section_label')) {
            $updateData['section_label'] = $request->input('section_label');
        }
        if ($request->filled('section_color')) {
            $updateData['section_color'] = $request->input('section_color');
        }
        if ($request->has('roles')) {
            $updateData['roles'] = $request->input('roles');
        }
        if ($request->filled('sort_order')) {
            $updateData['sort_order'] = (int) $request->input('sort_order');
        }
        if ($request->has('is_active')) {
            $updateData['is_active'] = $request->boolean('is_active');
        }

        $item->update($updateData);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Sidebar item '{$item->label}' updated successfully.",
                'item' => $item,
            ]);
        }

        return redirect()->route('admin.sidebar.index')->with('success', "Sidebar item '{$item->label}' updated successfully.");
    }

    /**
     * Reorder sidebar items (Drag-and-drop or batch reordering).
     */
    public function reorder(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'items' => ['required', 'array'],
            'items.*.id' => ['required', 'integer', 'exists:sidebar_items,id'],
            'items.*.sort_order' => ['required', 'integer'],
        ]);

        foreach ($request->items as $row) {
            SidebarItem::where('id', $row['id'])->update(['sort_order' => (int) $row['sort_order']]);
        }

        SidebarItem::clearCache();

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Navigation order updated successfully.']);
        }

        return back()->with('success', 'Navigation order updated successfully.');
    }

    /**
     * Reorder sidebar sections (Drag-and-drop sections batch reordering).
     */
    public function reorderSections(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'sections' => ['required', 'array'],
            'sections.*' => ['nullable', 'string'],
        ]);

        $sections = $request->input('sections');
        $order = 100;
        foreach ($sections as $sectionLabel) {
            $query = SidebarItem::query();
            if ($sectionLabel === null || $sectionLabel === '' || $sectionLabel === 'General Navigation') {
                $query->where(function ($q) {
                    $q->whereNull('section_label')
                        ->orWhere('section_label', '')
                        ->orWhere('section_label', 'General Navigation');
                });
            } else {
                $query->where('section_label', $sectionLabel);
            }

            $items = $query->orderBy('sort_order')->orderBy('id')->get();
            foreach ($items as $item) {
                $item->update(['sort_order' => $order]);
                $order += 10;
            }
        }

        SidebarItem::clearCache();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Section order updated successfully.',
            ]);
        }

        return back()->with('success', 'Section order updated successfully.');
    }

    /**
     * Toggle item active status.
     */
    public function toggle(int $id): RedirectResponse|JsonResponse
    {
        $item = SidebarItem::findOrFail($id);
        $item->update(['is_active' => ! $item->is_active]);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => $item->is_active,
                'message' => "Item '{$item->label}' is now ".($item->is_active ? 'active' : 'hidden').'.',
            ]);
        }

        return redirect()->route('admin.sidebar.index')->with('success', "Item '{$item->label}' updated.");
    }

    /**
     * Reset sidebar navigation to factory defaults.
     */
    public function reset(): RedirectResponse
    {
        SidebarItem::resetToDefaults();

        return redirect()->route('admin.sidebar.index')->with('success', 'Sidebar navigation has been reset to factory defaults.');
    }

    /**
     * Delete a custom sidebar item.
     */
    public function destroy(int $id): RedirectResponse
    {
        $item = SidebarItem::findOrFail($id);
        $label = $item->label;
        $item->delete();

        return redirect()->route('admin.sidebar.index')->with('success', "Sidebar item '{$label}' deleted successfully.");
    }
}
