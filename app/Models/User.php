<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => strtolower(trim($value)),
        );
    }

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token', 'token_version'];

    protected $attributes = [
        'role' => UserRole::User->value,
        'token_version' => 1,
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
            'password' => 'hashed',
            'role' => UserRole::class,
            'token_version' => 'integer',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function hasTokenVersion(int $version): bool
    {
        return (int) $this->token_version === $version;
    }

    public function assertTokenVersion(int $version): void
    {
        if (! $this->hasTokenVersion($version)) {
            throw new AuthenticationException('Token has been revoked. Please log in again.');
        }
    }

    public function rotatePassword(string $password): void
    {
        $this->forceFill([
            'password' => $password,
            'token_version' => ((int) $this->token_version) + 1,
            'remember_token' => Str::random(60),
        ])->save();
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'role' => $this->role->value,
            'ver' => (int) $this->token_version,
        ];
    }
}
