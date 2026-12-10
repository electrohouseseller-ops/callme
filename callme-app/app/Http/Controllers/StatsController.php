<?php

namespace App\Http\Controllers;

use App\Models\CallAttempt;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->date('from') ?? now()->startOfDay();
        $to = ($request->date('to') ?? now())->copy()->endOfDay();
        $user = $request->user();

        $agents = User::where('role', 'agent')->when(! $user->isManager(), fn ($q) => $q->where('id', $user->id))->orderBy('name')->get();

        $rows = $agents->map(function (User $agent) use ($from, $to) {
            $calls = CallAttempt::where('user_id', $agent->id)->whereBetween('created_at', [$from, $to])->count();
            $handled = Order::where('assigned_to', $agent->id)->whereBetween('updated_at', [$from, $to])
                ->whereIn('status', ['confirmed', 'cancelled', 'no_answer_final']);
            $decided = (clone $handled)->count();
            $confirmed = Order::where('confirmed_by', $agent->id)->whereBetween('confirmed_at', [$from, $to])->count();
            $avg = (clone $handled)->where('handle_seconds', '>', 0)->avg('handle_seconds');

            return [
                'agent' => $agent,
                'calls' => $calls,
                'confirmed' => $confirmed,
                'decided' => $decided,
                'rate' => $decided ? round($confirmed / $decided * 100, 1) : 0,
                'avg_seconds' => (int) round((float) $avg),
                'online' => $agent->isOnline(),
            ];
        });

        return view('stats', ['rows' => $rows, 'from' => $from, 'to' => $to]);
    }
}
