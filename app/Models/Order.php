<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_CANCELLED = 'cancelled';

    /** @var array<string, string> */
    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_CONFIRMED => 'Confirmed',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    public const PAYMENT_COD = 'cod';

    public const PAYMENT_BANK_TRANSFER = 'bank_transfer';

    /** @var array<string, string> */
    public const PAYMENT_METHODS = [
        self::PAYMENT_COD => 'Cash on delivery',
        self::PAYMENT_BANK_TRANSFER => 'Bank transfer',
    ];

    public const PAYMENT_PENDING = 'pending';

    public const PAYMENT_AWAITING_TRANSFER = 'awaiting_transfer';

    public const PAYMENT_PAID = 'paid';

    /** @var array<string, string> */
    public const PAYMENT_STATUSES = [
        self::PAYMENT_PENDING => 'Pending',
        self::PAYMENT_AWAITING_TRANSFER => 'Awaiting transfer',
        self::PAYMENT_PAID => 'Paid',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'payment_bank' => 'array',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            if (blank($order->number)) {
                $order->number = static::generateNumber();
            }
        });
    }

    public static function generateNumber(): string
    {
        do {
            $number = 'BJ-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (static::query()->where('number', $number)->exists());

        return $number;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function paymentMethodLabel(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? (string) $this->payment_method;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }

    public function paymentStatusLabel(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status] ?? (string) $this->payment_status;
    }
}
