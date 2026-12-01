<?php

namespace App\Models;

use App\Notifications\ResetPassword as ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['uuid', 'name', 'email', 'phone', 'date_of_birth', 'gender', 'marital_status', 'password', 'role', 'status', 'photo_url', 'fcm_token', 'must_change_password', 'otp_verified_at'])]
#[Hidden(['password', 'remember_token', 'fcm_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'uuid',
        'name',
        'email',
        'phone',
        'date_of_birth',
        'gender',
        'marital_status',
        'password',
        'role',
        'status',
        'photo_url',
        'fcm_token',
        'must_change_password',
        'otp_verified_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'date_of_birth' => 'date',
        ];
    }

    protected function photoUrl(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (empty($value)) return null;

                $val = trim((string) $value);
                $forceHttps = str_starts_with((string) config('app.url'), 'https://');

                // Jika URL eksternal penuh (mis. Hub Auth) atau URL lokal penuh
                if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://')) {
                    $parsedPath = parse_url($val, PHP_URL_PATH) ?: '';
                    $basename = basename($parsedPath);

                    // Self-healing: jika merujuk ke /uploads/profile-photos/ atau /storage/profile-photos/
                    if ($basename !== '' && (str_contains($parsedPath, '/uploads/profile-photos/') || str_contains($parsedPath, '/storage/profile-photos/'))) {
                        $publicFile = public_path('uploads/profile-photos/' . $basename);
                        $storageFile = storage_path('app/public/profile-photos/' . $basename);

                        if (!file_exists($publicFile) && file_exists($storageFile)) {
                            @mkdir(dirname($publicFile), 0755, true);
                            @copy($storageFile, $publicFile);
                        }
                    }

                    if ($forceHttps && str_starts_with($val, 'http://')) {
                        return 'https://' . substr($val, 7);
                    }
                    return $val;
                }

                $clean = ltrim($val, '/');
                $basename = basename($clean);
                $publicFile = public_path('uploads/profile-photos/' . $basename);
                $storageFile = storage_path('app/public/profile-photos/' . $basename);

                if (!file_exists($publicFile) && file_exists($storageFile)) {
                    @mkdir(dirname($publicFile), 0755, true);
                    @copy($storageFile, $publicFile);
                }

                if (str_starts_with($clean, 'uploads/')) {
                    $resolved = url($clean);
                } elseif (file_exists($publicFile)) {
                    $resolved = url('uploads/profile-photos/' . $basename);
                } else {
                    $resolved = asset('storage/' . $clean);
                }

                if ($forceHttps && str_starts_with($resolved, 'http://')) {
                    return 'https://' . substr($resolved, 7);
                }

                return $resolved;
            },
            set: fn ($value) => $value,
        );
    }

    public function customerProfile(): HasOne
    {
        return $this->hasOne(CustomerProfile::class);
    }

    public function barberProfile(): HasOne
    {
        return $this->hasOne(BarberProfile::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class, 'customer_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function loyaltyTransactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class, 'customer_id');
    }

    public function feeSettlements(): HasMany
    {
        return $this->hasMany(FeeSettlement::class, 'barber_id');
    }

    public function disputesRaised(): HasMany
    {
        return $this->hasMany(Dispute::class, 'raised_by');
    }

    public function disputesResolved(): HasMany
    {
        return $this->hasMany(Dispute::class, 'resolved_by');
    }

    public function barberReviews(): HasMany
    {
        return $this->hasMany(BarberReview::class, 'barber_id');
    }

    public function activeMembership(): HasOne
    {
        return $this->hasOne(UserMembership::class)->where('status', 'active')->where('expires_at', '>', now())->latest();
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(UserMembership::class);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
