<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Blacklist;
use App\Models\Customer;
use App\Services\PhoneNormalizer;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BlacklistController extends Controller
{
    public function index()
    {
        return view('admin.blacklist', [
            'entries' => Blacklist::with('addedBy')->latest()->paginate(50),
            'frequentRefusers' => Customer::where('refused_count', '>', 0)->whereNotIn('phone', Blacklist::select('phone'))->orderByDesc('refused_count')->limit(20)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['phone' => 'required|string|max:40', 'reason' => 'nullable|string|max:255']);
        $phone = PhoneNormalizer::normalize($data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('This phone number is not valid.')]);
        }
        $entry = Blacklist::firstOrCreate(['phone' => $phone], ['reason' => $data['reason'] ?? null, 'added_by' => $request->user()->id]);
        ActivityLog::record('blacklist.added', $entry, null, ['phone' => $phone, 'reason' => $entry->reason]);

        return back()->with('status', __('Phone added to the blacklist.'));
    }

    public function destroy(Blacklist $entry)
    {
        ActivityLog::record('blacklist.removed', $entry, ['phone' => $entry->phone]);
        $entry->delete();

        return back()->with('status', __('Phone removed from the blacklist.'));
    }
}
