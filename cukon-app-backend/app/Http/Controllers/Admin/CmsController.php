<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CmsController extends Controller
{
    public function index()
    {
        $settings = \App\Models\CmsSetting::all()->groupBy('group');
        return view('admin.cms', compact('settings'));
    }

    public function update(Request $request)
    {
        $settings = \App\Models\CmsSetting::all();
        foreach ($settings as $setting) {
            $key = $setting->key;
            if ($setting->type === 'file' && $request->hasFile($key)) {
                $path = $request->file($key)->store('cms', 'public');
                $setting->update(['value' => '/storage/' . $path]);
            } elseif ($request->has($key)) {
                $setting->update(['value' => $request->input($key)]);
            }
        }

        return redirect()->back()->with('success', 'CMS Settings updated successfully.');
    }
}
