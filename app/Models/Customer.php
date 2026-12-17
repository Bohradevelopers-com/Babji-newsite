<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Customer extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, MustVerifyEmailTrait, Notifiable;

    public const SEGMENT_WHOLESALE = 'wholesale';

    public const SEGMENT_B2B = 'b2b';

    public const SEGMENT_B2C = 'b2c';

    /** @var array<string, string> */
    public const SEGMENTS = [
        self::SEGMENT_WHOLESALE => 'Wholesale',
        self::SEGMENT_B2B => 'B2B',
        self::SEGMENT_B2C => 'B2C',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'company',
        'segment',
        'is_active',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'email_verified_at' => 'datetime',
        ];
    }

    /**
     * Maps customer segment to Product::priceFor() segment number.
     * Catalogue data stores the best (lowest) trade price in segment 3 and the
     * highest trade price in segment 1, so Wholesale → 3 and B2C → 1.
     */
    public function segmentNumber(): ?int
    {
        return match ($this->segment) {
            self::SEGMENT_WHOLESALE => 3,
            self::SEGMENT_B2B => 2,
            self::SEGMENT_B2C => 1,
            default => null,
        };
    }

    public function segmentLabel(): string
    {
        return self::SEGMENTS[$this->segment] ?? 'Guest pricing';
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }
}
