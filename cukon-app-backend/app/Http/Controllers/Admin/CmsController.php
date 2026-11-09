<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CmsController extends Controller
{
    public function index()
    {
        if (\App\Models\CmsSetting::count() === 0) {
            (new \Database\Seeders\CmsSeeder())->run();
        }

        $settings = \App\Models\CmsSetting::all()->groupBy('group');
        $allSettings = \App\Models\CmsSetting::all()->keyBy('key');
        return view('admin.cms', compact('settings', 'allSettings'));
    }

    public function update(Request $request)
    {
        foreach ($request->except(['_token']) as $key => $val) {
            if ($request->hasFile($key)) {
                $path = $request->file($key)->store('cms', 'public');
                \App\Models\CmsSetting::updateOrCreate(
                    ['key' => $key],
                    ['value' => '/storage/' . $path, 'type' => 'image', 'group' => str_starts_with($key, 'slider_') ? 'slider' : 'general']
                );
            } elseif ($val !== null) {
                \App\Models\CmsSetting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $val, 'type' => 'text', 'group' => str_starts_with($key, 'slider_') ? 'slider' : 'general']
                );
            }
        }

        return redirect()->back()->with('success', 'CMS Settings updated successfully.');
    }
}
