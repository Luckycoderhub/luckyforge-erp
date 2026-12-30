<?php

namespace App\Http\Controllers;

use App\Models\SidebarItem;
use App\Models\UserSidebarPreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserSidebarPreferenceController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()->can('sidebar.customize.personal') || $request->user()->isAdmin(),
            403,
            'You are not allowed to personalize the sidebar.'
        );

        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.id' => ['required', 'integer', 'distinct', 'exists:sidebar_items,id'],
            'items.*.is_hidden' => ['required', 'boolean'],
            'items.*.custom_sort_order' => ['required', 'integer', 'min:0'],
        ]);

        $allowedIds = SidebarItem::getPersonalizableItems($request->user())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($validated['items'] as $item) {
            abort_unless(in_array((int) $item['id'], $allowedIds, true), 403, 'A sidebar item is not available to your account.');
        }

        DB::transaction(function () use ($validated, $request) {
            foreach ($validated['items'] as $item) {
                UserSidebarPreference::updateOrCreate(
                    [
                        'user_id' => $request->user()->id,
                        'sidebar_item_id' => $item['id'],
                    ],
                    [
                        'is_hidden' => $item['is_hidden'],
                        'custom_sort_order' => $item['custom_sort_order'],
                    ]
                );
            }
        });

        SidebarItem::clearCache($request->user());

        return back()->with('success', 'Your sidebar preferences have been saved.');
    }
}
