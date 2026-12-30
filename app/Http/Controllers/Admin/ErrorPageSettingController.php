<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ErrorPageSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ErrorPageSettingController extends Controller
{
    /**
     * Display a grid of all manageable error pages with preview cards.
     */
    public function index(): View
    {
        $settings = ErrorPageSetting::orderBy('status_code')->get();

        // If table was empty or missing codes, auto-seed defaults
        if ($settings->isEmpty()) {
            foreach (ErrorPageSetting::defaultDefinitions() as $code => $data) {
                ErrorPageSetting::firstOrCreate(['status_code' => $code], $data);
            }
            $settings = ErrorPageSetting::orderBy('status_code')->get();
        }

        return view('admin.settings.error_pages.index', compact('settings'));
    }

    /**
     * Show editor cockpit for a specific HTTP error page.
     */
    public function edit(int $code): View
    {
        $setting = ErrorPageSetting::where('status_code', $code)->first();

        if (!$setting) {
            $setting = ErrorPageSetting::makeDefault($code);
            $setting->save();
        }

        return view('admin.settings.error_pages.edit', compact('setting', 'code'));
    }

    /**
     * Update error page configuration, handling images, videos, and custom copy.
     */
    public function update(Request $request, int $code): RedirectResponse
    {
        $setting = ErrorPageSetting::where('status_code', $code)->firstOrFail();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'badge_text' => ['nullable', 'string', 'max:64'],
            'message' => ['required', 'string', 'max:2000'],
            'theme_color' => ['required', 'string', 'max:32'],
            'media_type' => ['required', 'in:image,video,none'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg,gif', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'video' => ['nullable', 'file', 'mimes:mp4,webm,ogg', 'max:25600'],
            'remove_video' => ['nullable', 'boolean'],
            'video_url' => ['nullable', 'string', 'max:1000'],
            'video_autoplay' => ['nullable', 'boolean'],
            'video_loop' => ['nullable', 'boolean'],
            'video_muted' => ['nullable', 'boolean'],
            'video_controls' => ['nullable', 'boolean'],
            'primary_button_text' => ['required', 'string', 'max:64'],
            'primary_button_url' => ['required', 'string', 'max:255'],
            'secondary_button_text' => ['nullable', 'string', 'max:64'],
            'secondary_button_url' => ['nullable', 'string', 'max:255'],
            'show_quick_links' => ['nullable', 'boolean'],
            'show_support_contact' => ['nullable', 'boolean'],
            'support_email' => ['nullable', 'email', 'max:128'],
            'is_active' => ['nullable', 'boolean'],
            'custom_html' => ['nullable', 'string', 'max:5000'],
        ]);

        // Process Image Upload or Removal
        if ($request->hasFile('image')) {
            if ($setting->image_path && Storage::disk('public')->exists($setting->image_path)) {
                Storage::disk('public')->delete($setting->image_path);
            }
            $validated['image_path'] = $request->file('image')->store('error-pages', 'public');
        } elseif ($request->boolean('remove_image')) {
            if ($setting->image_path && Storage::disk('public')->exists($setting->image_path)) {
                Storage::disk('public')->delete($setting->image_path);
            }
            $validated['image_path'] = null;
        }

        // Process Video Upload or Removal
        if ($request->hasFile('video')) {
            if ($setting->video_path && Storage::disk('public')->exists($setting->video_path)) {
                Storage::disk('public')->delete($setting->video_path);
            }
            $validated['video_path'] = $request->file('video')->store('error-videos', 'public');
        } elseif ($request->boolean('remove_video')) {
            if ($setting->video_path && Storage::disk('public')->exists($setting->video_path)) {
                Storage::disk('public')->delete($setting->video_path);
            }
            $validated['video_path'] = null;
        }

        // Boolean checkboxes
        $validated['video_autoplay'] = $request->boolean('video_autoplay');
        $validated['video_loop'] = $request->boolean('video_loop');
        $validated['video_muted'] = $request->boolean('video_muted');
        $validated['video_controls'] = $request->boolean('video_controls');
        $validated['show_quick_links'] = $request->boolean('show_quick_links');
        $validated['show_support_contact'] = $request->boolean('show_support_contact');
        $validated['is_active'] = $request->boolean('is_active');

        $setting->update($validated);

        // Invalidate cached config
        Cache::forget("error_page_setting_{$code}");

        return redirect()->route('admin.settings.error-pages.edit', $code)
            ->with('success', "Error page configuration for HTTP [{$code}] updated successfully.");
    }

    /**
     * Reset error page to factory defaults.
     */
    public function reset(int $code): RedirectResponse
    {
        $setting = ErrorPageSetting::where('status_code', $code)->first();
        $defs = ErrorPageSetting::defaultDefinitions();

        if (isset($defs[$code])) {
            if ($setting) {
                if ($setting->image_path && Storage::disk('public')->exists($setting->image_path)) {
                    Storage::disk('public')->delete($setting->image_path);
                }
                if ($setting->video_path && Storage::disk('public')->exists($setting->video_path)) {
                    Storage::disk('public')->delete($setting->video_path);
                }
                $setting->update($defs[$code]);
            } else {
                ErrorPageSetting::create($defs[$code]);
            }
            Cache::forget("error_page_setting_{$code}");
        }

        return redirect()->route('admin.settings.error-pages.edit', $code)
            ->with('success', "HTTP [{$code}] error page reset to enterprise defaults.");
    }

    /**
     * Standalone live preview of the error page.
     */
    public function preview(int $code): View
    {
        return view('errors.layout', ['code' => $code]);
    }
}
