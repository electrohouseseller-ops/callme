<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CallAttempt;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use InvalidArgumentException;

class OrderWorkflow
{
    public const AGENT_ACTIONS = ['confirmed', 'no_answer', 'call_back_later', 'cancelled'];

    /** Tries to lock the order for this user. Returns false when another agent holds it. */
    public static function lock(Order $order, User $user): bool
    {
        if ($order->isLockedFor($user)) {
            return false;
        }
        $order->forceFill([
            'locked_by' => $user->id,
            'locked_until' => now()->addMinutes((int) Setting::get('lock_minutes', 10)),
            'first_opened_at' => $order->first_opened_at ?? now(),
            'assigned_to' => $order->assigned_to ?? ($user->isAgent() ? $user->id : null),
        ])->save();

        return true;
    }

    public static function unlock(Order $order, User $user): void
    {
        if ($order->locked_by === $user->id) {
            $order->forceFill(['locked_by' => null, 'locked_until' => null])->save();
        }
    }

    /**
     * Applies an agent action. $action: confirmed | no_answer | call_back_later | cancelled.
     */
    public static function apply(Order $order, User $user, string $action, array $input = [], ?int $handleSeconds = null): Order
    {
        if (! in_array($action, self::AGENT_ACTIONS, true)) {
            throw new InvalidArgumentException("Unknown action $action");
        }
        $from = $order->status;
        $changes = ['cancel_reason' => null, 'callback_at' => null];

        switch ($action) {
            case 'no_answer':
                $attempts = $order->attempts + 1;
                $max = max(1, (int) Setting::get('max_attempts', 3));
                $changes['attempts'] = $attempts;
                $changes['status'] = $attempts >= $max ? 'no_answer_final' : "no_answer_$attempts";
                break;
            case 'call_back_later':
                if (empty($input['callback_at'])) {
                    throw new InvalidArgumentException('callback_at is required');
                }
                $changes['status'] = 'call_back_later';
                $changes['callback_at'] = Carbon::parse($input['callback_at']);
                break;
            case 'cancelled':
                $changes['status'] = 'cancelled';
                $changes['cancel_reason'] = $input['cancel_reason'] ?? 'other';
                break;
            case 'confirmed':
                $changes['status'] = 'confirmed';
                $changes['confirmed_at'] = now();
                $changes['confirmed_by'] = $user->id;
                break;
        }

        $changes['locked_by'] = null;
        $changes['locked_until'] = null;
        if ($handleSeconds !== null) {
            $changes['handle_seconds'] = $order->handle_seconds + max(0, min($handleSeconds, 3600));
        }
        if ($user->isAgent() && ! $order->assigned_to) {
            $changes['assigned_to'] = $user->id;
        }

        $order->forceFill($changes)->save();

        CallAttempt::create([
            'order_id' => $order->id, 'user_id' => $user->id, 'channel' => $input['channel'] ?? 'call',
            'result' => $order->status, 'created_at' => now(),
        ]);
        self::history($order, $from, $order->status, $user, $input['comment'] ?? ($changes['cancel_reason'] ?? null));

        return $order;
    }

    /** Admin moves an order back from the fake / duplicate list to the agents' queue. */
    public static function restoreToQueue(Order $order, User $user): Order
    {
        $from = $order->status;
        $order->forceFill(['is_fake' => false, 'status' => 'new', 'duplicate_of_id' => null])->save();
        self::history($order, $from, 'new', $user, 'restored');
        AssignmentService::assign($order);

        return $order;
    }

    /** Admin sets any status directly (for corrections). */
    public static function setStatus(Order $order, User $user, string $status, ?string $comment = null): Order
    {
        $from = $order->status;
        $order->forceFill([
            'status' => $status,
            'is_fake' => $status === 'fake',
        ])->save();
        self::history($order, $from, $status, $user, $comment);

        return $order;
    }

    private static function history(Order $order, ?string $from, string $to, User $user, ?string $comment): void
    {
        OrderStatusHistory::create([
            'order_id' => $order->id, 'from_status' => $from, 'to_status' => $to,
            'user_id' => $user->id, 'comment' => $comment, 'created_at' => now(),
        ]);
        ActivityLog::record('order.status', $order, ['status' => $from], ['status' => $to, 'comment' => $comment]);
    }
}
