<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class SiteSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.siteSettings.edit', [
            'googleAnalyticsId'   => SiteSetting::get('google_analytics_id'),
            'googleTagManagerId'  => SiteSetting::get('google_tag_manager_id'),
        ]);
    }

    public function update(Request $request)
    {
        // Strict formats: the IDs are printed into a <script> on every page.
        $validated = $request->validate([
            'google_analytics_id'   => ['nullable', 'regex:/^G-[A-Z0-9]{4,20}$/'],
            'google_tag_manager_id' => ['nullable', 'regex:/^GTM-[A-Z0-9]{4,12}$/'],
        ], [
            'google_analytics_id.regex'   => 'Google Analytics ID looks like G-XXXXXXXXXX.',
            'google_tag_manager_id.regex' => 'Google Tag Manager ID looks like GTM-XXXXXXX.',
        ]);

        foreach ($validated as $key => $value) {
            SiteSetting::set($key, $value);
        }

        return redirect()->route('admin.site-settings.edit')->with('message', 'Site settings saved.');
    }
}
