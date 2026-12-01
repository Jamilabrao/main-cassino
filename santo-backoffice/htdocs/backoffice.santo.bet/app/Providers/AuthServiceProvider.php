<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Policies\GgrPolicy;
use App\Policies\WebhooksPolicy;
use App\Policies\ThemingPolicy;
use App\Policies\SettingPolicy;
use App\Policies\SocialUrlPolicy;
use App\Policies\LogPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        User::class => UserPolicy::class,
        User::class => GgrPolicy::class,
        User::class => WebhooksPolicy::class,
        User::class => ThemingPolicy::class,
        User::class => SettingPolicy::class,
        User::class => SocialUrlPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

    }
}
