<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;

class User extends Authenticatable implements FilamentUser, HasAvatar
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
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
        ];
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inviter', 'email');
    }

    public function getRevenueTotalAttribute()
    {

        return $this->referPercent + $this->referFake;
    }

    public function getInvitedTotalAttribute()
    {
        return DB::table('users')->where(['inviter' => $this->email])->count();
    }

    public function getInvitedDepositAttribute()
    {
        return DB::table('users')
            ->where('inviter', $this->email)
            ->where('deposit_sum', '>', '0')
            ->count();
    }

    public function getInvitedDepositSumAttribute()
    {
        return DB::table('users')->where(['inviter' => $this->email])->sum('deposit_sum');
    }

    public function getCpaSumAttribute()
    {
        return DB::table('affiliate_transactions')
            ->where('affiliate_email', $this->email)
            ->where('affiliate_method', 'cpa')
            ->sum('affiliate_rewards');
    }


    public function getRevSumAttribute()
    {
        return DB::table('affiliate_transactions')
            ->where('affiliate_email', $this->email)
            ->where('affiliate_method', 'rev')
            ->sum('affiliate_rewards');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    public function getNameAttribute()
    {
        return $this->attributes['name'] ?? $this->attributes['email'];
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return '/images/perfil.png';
    }
}
