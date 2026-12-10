<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\OrderStatus;
use App\Models\Setting;
use App\Models\WhatsappTemplate;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings', [
            's' => Setting::allValues(),
            'statuses' => OrderStatus::orderBy('sort')->get(),
            'defaultTemplate' => WhatsappTemplate::defaultBody(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'company_name' => 'required|string|max:100',
            'company_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'default_language' => 'required|in:ar,fr,en',
            'currency' => 'required|string|max:10',
            'currency_label' => 'nullable|string|max:20',
            'default_country' => 'required|string|size:2',
            'queue_sort' => 'required|in:oldest,newest',
            'assignment_mode' => 'required|in:round_robin,manual',
            'max_attempts' => 'required|integer|min:1|max:20',
            'lock_minutes' => 'required|integer|min:1|max:120',
            'poll_seconds' => 'required|integer|min:5|max:300',
            'duplicate_window_hours' => 'required|integer|min:0|max:720',
            'duplicate_action' => 'required|in:flag,merge',
            'blacklist_threshold' => 'required|integer|min:1|max:50',
            'delivery_eta' => 'nullable|string|max:50',
            'cancel_reasons' => 'required|string|max:1000',
            'whatsapp_default' => 'required|string|max:2000',
        ]);
        $old = Setting::allValues();
        $data['default_country'] = strtoupper($data['default_country']);
        $data['fake_require_tracking'] = $request->boolean('fake_require_tracking');
        $data['cancel_reasons'] = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $data['cancel_reasons']))));
        WhatsappTemplate::updateOrCreate(['product_id' => null], ['body' => $data['whatsapp_default']]);
        unset($data['whatsapp_default']);

        foreach ($data as $key => $value) {
            Setting::set($key, $value);
        }
        ActivityLog::record('settings.updated', null, array_intersect_key($old, $data), $data);

        return back()->with('status', __('Settings saved.'));
    }

    public function updateStatuses(Request $request)
    {
        $data = $request->validate([
            'statuses' => 'required|array',
            'statuses.*.label_en' => 'required|string|max:60',
            'statuses.*.label_fr' => 'required|string|max:60',
            'statuses.*.label_ar' => 'required|string|max:60',
            'statuses.*.color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        foreach ($data['statuses'] as $id => $row) {
            if ($status = OrderStatus::find($id)) {
                $status->update($row);
            }
        }
        OrderStatus::flush();
        ActivityLog::record('settings.statuses', null, null, $data['statuses']);

        return back()->with('status', __('Statuses saved.'));
    }
}
