<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SiteSetting;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingsController extends Controller
{
    private const TEXT_FIELDS = ['site_name', 'site_tagline', 'site_description', 'contact_email', 'contact_instagram', 'footer_note'];

    public function edit(): View
    {
        Gate::authorize('manage-settings');

        return view('admin.settings.edit', ['values' => SiteSetting::allValues()]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:40'],
            'site_tagline' => ['nullable', 'string', 'max:160'],
            'site_description' => ['nullable', 'string', 'max:500'],
            'contact_email' => ['nullable', 'email:rfc', 'max:255'],
            'contact_instagram' => ['nullable', 'string', 'max:30', 'regex:/^@?[A-Za-z0-9._]{1,30}$/'],
            'footer_note' => ['nullable', 'string', 'max:200'],
            'community_require_approval' => ['boolean'],
            'logo' => ImageStore::rules(config('reed.uploads.brand_max_kb')),
            'favicon' => ImageStore::rules(config('reed.uploads.brand_max_kb')),
            'remove_logo' => ['boolean'],
            'remove_favicon' => ['boolean'],
        ], [
            'contact_instagram.regex' => 'Enter an Instagram handle like @reed.manga.',
            'logo.max' => 'The logo must be 1 MB or smaller.',
            'favicon.max' => 'The favicon must be 1 MB or smaller.',
        ]);

        $before = SiteSetting::allValues();
        $values = array_intersect_key($data, array_flip(self::TEXT_FIELDS));
        if (! empty($values['contact_instagram'])) {
            $values['contact_instagram'] = '@'.ltrim($values['contact_instagram'], '@');
        }
        $values['community_require_approval'] = $request->boolean('community_require_approval') ? '1' : '0';

        $obsolete = [];
        foreach (['logo', 'favicon'] as $field) {
            if ($request->hasFile($field)) {
                $values[$field] = ImageStore::store($request->file($field), 'site')['path'];
                $obsolete[] = $before[$field] ?? null;
            } elseif ($request->boolean('remove_'.$field)) {
                $values[$field] = '';
                $obsolete[] = $before[$field] ?? null;
            }
        }

        SiteSetting::put($values);
        array_map([ImageStore::class, 'delete'], array_filter($obsolete));

        $changed = array_keys(array_filter($values, fn ($v, $k) => (string) ($before[$k] ?? '') !== (string) $v, ARRAY_FILTER_USE_BOTH));
        ActivityLog::record('settings.updated', 'Updated site settings', null, ['changed' => $changed]);

        return redirect()->route('admin.settings.edit')->with('status', 'Site settings saved.');
    }
}
