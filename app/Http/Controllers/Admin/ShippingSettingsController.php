<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\Request;

class ShippingSettingsController extends Controller
{
    public function edit()
    {
        $settings = StoreSetting::current();

        return view('admin.settings.shipping', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'shipping_fee' => 'required|numeric|min:0|max:100000000',
        ]);

        StoreSetting::current()->update($validated);

        return back()->with('success', 'Ongkir tetap berhasil diperbarui.');
    }
}
