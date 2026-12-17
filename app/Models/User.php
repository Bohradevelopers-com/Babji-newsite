<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_MANAGER = 'manager';

    public const ROLE_SITE_MANAGER = 'site_manager';

    public const ROLE_ACCOUNTANT = 'accountant';

    public const ROLES = [
        self::ROLE_ADMIN => 'Admin',
        self::ROLE_MANAGER => 'Manager',
        self::ROLE_SITE_MANAGER => 'Site Manager',
        self::ROLE_ACCOUNTANT => 'Accountant',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return array_key_exists($this->role ?? '', self::ROLES);
    }

    public function isAdmin(): bool
    {
        return ($this->role ?? '') === self::ROLE_ADMIN;
    }

    public function isManager(): bool
    {
        return in_array($this->role ?? '', [self::ROLE_ADMIN, self::ROLE_MANAGER], true);
    }

    /** Catalogue write access (products, brands, categories, tags). */
    public function canManageCatalogue(): bool
    {
        return in_array($this->role ?? '', [
            self::ROLE_ADMIN,
            self::ROLE_MANAGER,
        ], true);
    }

    /** Catalogue read access — Accountant can browse but not edit. */
    public function canViewCatalogue(): bool
    {
        return in_array($this->role ?? '', [
            self::ROLE_ADMIN,
            self::ROLE_MANAGER,
            self::ROLE_ACCOUNTANT,
        ], true);
    }

    /** Customer records write access. */
    public function canManageCustomers(): bool
    {
        return in_array($this->role ?? '', [
            self::ROLE_ADMIN,
            self::ROLE_MANAGER,
        ], true);
    }

    /** CMS content: homepage, pages, media, testimonials, site settings. */
    public function canManageContent(): bool
    {
        return in_array($this->role ?? '', [
            self::ROLE_ADMIN,
            self::ROLE_MANAGER,
            self::ROLE_SITE_MANAGER,
        ], true);
    }

    /** Leads: inquiries + subscribers. */
    public function canManageLeads(): bool
    {
        return in_array($this->role ?? '', [
            self::ROLE_ADMIN,
            self::ROLE_MANAGER,
            self::ROLE_ACCOUNTANT,
        ], true);
    }

    public function canManageUsers(): bool
    {
        return $this->isAdmin();
    }

    /** Bank accounts used at checkout — Admin or Accountant only. */
    public function canManagePaymentBanks(): bool
    {
        return in_array($this->role ?? '', [
            self::ROLE_ADMIN,
            self::ROLE_ACCOUNTANT,
        ], true);
    }
}
