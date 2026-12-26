<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\LotRequest;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use MustVerifyEmailTrait;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'role',
        'trade_role',
        'profile_type',
        'currency_code',
        'user_designation_metadata_id',
        'other_name',
        'created_by_user_id',
        'national_id',
        'qr_code',
        'telephone',
        'email',
        'google_id',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'name',
        'profile_photo_url',
    ];

    /**
     * Get the user's display name.
     */
    protected function name(): Attribute
    {
        return Attribute::get(function (mixed $value, array $attributes): string {
            $name = trim(
                implode(' ', array_filter([
                    $attributes['first_name'] ?? null,
                    $attributes['last_name'] ?? null,
                ]))
            );

            return $name !== '' ? $name : ($attributes['email'] ?? '');
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the user's extended profile record.
     */
    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    /**
     * Get the user's business profile record, if their account is a
     * business account.
     */
    public function businessProfile(): HasOne
    {
        return $this->hasOne(BusinessProfile::class);
    }

    /**
     * Businesses this user is a staff member of (separate from owning one).
     */
    public function businessMemberships(): HasMany
    {
        return $this->hasMany(BusinessMember::class);
    }

    public function sampleRequests(): HasMany
    {
        return $this->hasMany(SampleRequest::class, 'requester_user_id');
    }

    public function receivedSampleRequests(): HasMany
    {
        return $this->hasMany(SampleRequest::class, 'seller_user_id');
    }

    /**
     * Get the user's store, if they have one.
     */
    public function store(): HasOne
    {
        return $this->hasOne(Store::class);
    }

    public function inventory(): HasOne
    {
        return $this->hasOne(Inventory::class);
    }

    public function hasActiveInventory(): bool
    {
        return $this->inventory()
            ->where('status', Inventory::STATUS_ACTIVE)
            ->whereNotNull('activated_at')
            ->exists();
    }

    public function userRole(): HasOne
    {
        return $this->hasOne(UserRole::class);
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class);
    }

    public function buyerNegotiationConversations(): HasMany
    {
        return $this->hasMany(NegotiationConversation::class, 'buyer_user_id');
    }

    public function sellerNegotiationConversations(): HasMany
    {
        return $this->hasMany(NegotiationConversation::class, 'seller_user_id');
    }

    /** Return the selected coffee-trading role stored on the user record. */
    public function tradingRole(): ?string
    {
        if (in_array($this->trade_role, ['buyer', 'seller', 'buyer_seller'], true)) {
            return $this->trade_role;
        }

        // Keep legacy accounts working until the backfill migration is applied.
        if (in_array($this->role, ['buyer', 'seller', 'buyer_seller'], true)) {
            return $this->role;
        }

        if (in_array($this->role, ['farmer', 'exporter'], true)) {
            return 'seller';
        }

        return null;
    }

    public function canBuyCoffee(): bool
    {
        return in_array($this->tradingRole(), ['buyer', 'buyer_seller'], true);
    }

    public function canSellCoffee(): bool
    {
        return in_array($this->tradingRole(), ['seller', 'buyer_seller'], true);
    }

    public function lotRequests(): HasMany
    {
        return $this->hasMany(LotRequest::class);
    }

    public function lotRequestQuotes(): HasMany
    {
        return $this->hasMany(LotRequestQuote::class, 'seller_user_id');
    }

    /** Original farmer registrations performed by this administrator. */
    public function farmerRegistrations(): HasMany
    {
        return $this->hasMany(FarmerRegistration::class, 'admin_user_id');
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    /**
     * The user's preferred settlement currency.
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    /**
     * The user's designation (Farmer, Cooperative, Trader, etc.).
     */
    public function designation(): BelongsTo
    {
        return $this->belongsTo(UserDesignationMetadata::class, 'user_designation_metadata_id');
    }

    /**
     * The user who created this account, if it wasn't self-registered.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * Determine whether the user has the given role.
     */
    public function hasRole(string $role): bool
    {
        if ($role === 'buyer') {
            return $this->canBuyCoffee();
        }

        if ($role === 'seller') {
            return $this->canSellCoffee();
        }

        if ($role === 'buyer_seller') {
            return $this->tradingRole() === 'buyer_seller';
        }

        return Str::lower((string) $this->role) === Str::lower($role);
    }

    /**
     * Determine whether the user has any of the given roles.
     *
     * @param  array<int, string>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        return collect($roles)->contains(fn (string $role): bool => $this->hasRole($role));
    }

    /**
     * Determine whether the user is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }
}
