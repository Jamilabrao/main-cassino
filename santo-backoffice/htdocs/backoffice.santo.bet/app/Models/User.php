<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Support\Facades\DB;
use Filament\Panel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class User extends Authenticatable implements FilamentUser, HasAvatar
{
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'address',
        'birth_date',
        'cpf',
        'email',
        'password',
        'phone',
        'wallet',
        'wallet_bonus',
        'rank',
        'banned',
        'affiliate',
        'code',
        'referPercent',
        'subPercent',
        'referFake',
        'value_cpa',
        'cpa_chance',
        'user_demo',
        'rollover',
        'baseline',
        'deleted_at',
        'inviter',
        'notes'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'referFake',
        'cpa_chance',
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected $casts = [
        'two_factor_confirmed_at' => 'datetime',
        'two_factor_secret' => 'encrypted',
        'two_factor_recovery_codes' => 'encrypted:array',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev', 'Support']);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    public function userPayments()
    {
        return $this->hasMany(PaymentHistory::class, 'user', 'email');
    }

    public function userWithdraws()
    {
        return $this->hasMany(Withdraw::class, 'email', 'email');
    }

    public function userBets()
    {
        return $this->hasMany(GamesHistory::class, 'user_id', 'id');
    }

    public function invitedUsers()
    {
        return $this->hasMany(User::class, 'inviter', 'email');
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inviter', 'email');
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

    public function getFilamentAvatarUrl(): ?string
    {
        return 'https://imagedelivery.net/OUTngZrupQp0X-PFiPzvuA/f1670893-4127-49c5-a2d1-ace22bb23f00/logo';
    }

    public function gamesHistory()
    {
        return $this->hasMany(GamesHistory::class, 'user_id');
    }

    public function getNameAttribute()
    {
        return $this->attributes['name'] ?? $this->attributes['email'];
    }


    public function getFirstDepositAttribute()
    {
        $firstDeposit = $this->userPayments()
            ->where('offer_state', 'paid')
            ->orderBy('created_at', 'asc')
            ->first();

        return $firstDeposit ? $firstDeposit->created_at : null;
    }
}
