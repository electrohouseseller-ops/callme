<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $q = ActivityLog::with('user')->latest('id');
        if ($action = $request->query('action')) {
            $q->where('action', 'like', $action.'%');
        }
        if ($type = $request->query('subject_type')) {
            $q->where('subject_type', $type)->when($request->query('subject_id'), fn ($q, $id) => $q->where('subject_id', $id));
        }

        return view('admin.activity', ['logs' => $q->paginate(100)->withQueryString()]);
    }
}
