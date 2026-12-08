<?php

namespace App\Models;

use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
       
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory;
    use Notifiable;
    use SoftDeletes;
    use HasApiTokens;

    /*
    |--------------------------------------------------------------------------
    | Attributes (属性)
    |--------------------------------------------------------------------------
    */

    /**
     * Allowlist of attributes for mass assignment (User::create / fill).
     * Must be named $fillable to match Eloquent's GuardsAttributes trait.
     */
    protected $fillable = [
        'email',
        'password',
        'phone',
        'first_name',
        'last_name',
        'default_shipping_address_id',
        'default_billing_address_id',
    ];

    /**
     * Attributes hidden when serializing the model to an array or JSON.
     * Prevents sensitive fields like password and remember_token from leaking to the client.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'role'              => 'string',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships (リレーション)
    |--------------------------------------------------------------------------
    */

    /**
     * Get all addresses belonging to the user.
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    /**
     * Get the default shipping address for the user.
     */
    public function defaultShippingAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'default_shipping_address_id');
    }

    /**
     * Get the default billing address for the user.
     */
    public function defaultBillingAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'default_billing_address_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Methods (メソッド)
    |--------------------------------------------------------------------------
    */

    /**
     * Send the email verification notification.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification());
    }
}