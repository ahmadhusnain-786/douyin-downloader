<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.settings', [
            'maintenance' => Setting::get('maintenance_mode', false),
            'rateLimit'   => Setting::get('rate_limit_resolve', 10),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'maintenance_mode'  => ['nullable', 'boolean'],
            'rate_limit_resolve'=> ['required', 'integer', 'min:1', 'max:100'],
        ]);

        Setting::put('maintenance_mode', $request->boolean('maintenance_mode'), 'bool');
        Setting::put('rate_limit_resolve', $data['rate_limit_resolve'], 'int');

        return back()->with('status', 'Settings saved successfully.');
    }
}