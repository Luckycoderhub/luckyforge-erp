<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomSvgIcon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomIconController extends Controller
{
    public function index(): View
    {
        $icons = CustomSvgIcon::orderBy('name')->get();

        return view('admin.sidebar.icons', compact('icons'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => [
                'required',
                'string',
                'max:50',
                'regex:/^custom-[a-z0-9-]+$/',
                'unique:custom_svg_icons,slug',
            ],
            'path_data' => ['required', 'string', 'max:2000', 'regex:/^[MmZzLlHhVvCcSsQqTtAa0-9eE.,+\\-\\s]+$/'],
        ]);

        CustomSvgIcon::create($validated);

        return back()->with('success', 'Shared SVG icon added.');
    }

    public function update(Request $request, CustomSvgIcon $icon): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => [
                'required',
                'string',
                'max:50',
                'regex:/^custom-[a-z0-9-]+$/',
                Rule::unique('custom_svg_icons', 'slug')->ignore($icon->id),
            ],
            'path_data' => ['required', 'string', 'max:2000', 'regex:/^[MmZzLlHhVvCcSsQqTtAa0-9eE.,+\\-\\s]+$/'],
        ]);

        $icon->update($validated);

        return back()->with('success', 'Shared SVG icon updated.');
    }

    public function destroy(CustomSvgIcon $icon): RedirectResponse
    {
        $icon->delete();

        return back()->with('success', 'Shared SVG icon deleted.');
    }
}
