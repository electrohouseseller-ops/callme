<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = ['reference', 'store_id', 'external_id', 'customer_id', 'customer_name', 'phone', 'phone_raw',
        'city', 'address', 'total_price', 'note', 'customer_note', 'status', 'cancel_reason', 'callback_at', 'attempts',
        'risk_flag', 'is_fake', 'duplicate_of_id', 'source', 'utm_source', 'utm_medium', 'utm_campaign', 'fbclid', 'ttclid',
        'ip', 'user_agent', 'created_via', 'assigned_to', 'locked_by', 'locked_until', 'first_opened_at', 'handle_seconds',
        'confirmed_at', 'confirmed_by'];

    protected $casts = [
        'total_price' => 'decimal:2',
        'is_fake' => 'boolean',
        'callback_at' => 'datetime',
        'locked_until' => 'datetime',
        'first_opened_at' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    public const SOURCES = ['tiktok' => 'TikTok', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'other' => 'Other'];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function history()
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }

    public function notes()
    {
        return $this->hasMany(OrderNote::class)->latest('id');
    }

    public function attemptsLog()
    {
        return $this->hasMany(CallAttempt::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function locker()
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function duplicateOf()
    {
        return $this->belongsTo(Order::class, 'duplicate_of_id');
    }

    /** Orders that an agent still has to handle, including call-backs whose time has come. */
    public function scopeInQueue(Builder $q): Builder
    {
        return $q->where('is_fake', false)
            ->where(function ($q) {
                $q->whereIn('status', array_diff(OrderStatus::queueKeys(), ['call_back_later']))
                    ->orWhere(fn ($q) => $q->where('status', 'call_back_later')->where('callback_at', '<=', now()));
            });
    }

    /** What a given user may see in the queue. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->isManager()) {
            return $q;
        }
        if ($user->isAgent()) {
            return $q->where(fn ($q) => $q->where('assigned_to', $user->id)->orWhereNull('assigned_to'));
        }

        return $q->whereRaw('1 = 0');
    }

    public function mainItem(): ?OrderItem
    {
        return $this->items->firstWhere('is_upsell', false) ?? $this->items->first();
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? 'Other';
    }

    public function storeLabel(): string
    {
        return trim(($this->store?->name ?? __('Manual')).' – '.$this->sourceLabel());
    }

    public function isLockedFor(User $user): bool
    {
        return $this->locked_by && $this->locked_by !== $user->id && $this->locked_until && $this->locked_until->isFuture();
    }

    public function productColor(): string
    {
        return $this->mainItem()?->product?->color ?? '#94a3b8';
    }

    public function whatsappNumber(): string
    {
        return ltrim($this->phone, '+');
    }
}
