<?php

namespace App\Providers;

use App\Contracts\Repositories\StatsRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\AuthServiceInterface;
use App\Contracts\Services\PasswordServiceInterface;
use App\Contracts\Services\StatsServiceInterface;
use App\Models\AuthMeUser;
use App\Repositories\AuthMeStatsRepository;
use App\Repositories\AuthMeUserRepository;
use App\Services\AuthMeAuthService;
use App\Services\AuthMePasswordService;
use App\Services\AuthMeStatsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AuthMeServiceProvider extends ServiceProvider
{
    public array $singletons = [
        UserRepositoryInterface::class  => AuthMeUserRepository::class,
        StatsRepositoryInterface::class => AuthMeStatsRepository::class,
        PasswordServiceInterface::class => AuthMePasswordService::class,
    ];

    public function register(): void
    {
        $this->app->singleton(AuthServiceInterface::class, function ($app) {
            return new AuthMeAuthService(
                $app->make(UserRepositoryInterface::class),
                $app->make(PasswordServiceInterface::class)
            );
        });

        $this->app->singleton(StatsServiceInterface::class, function ($app) {
            return new AuthMeStatsService(
                $app->make(StatsRepositoryInterface::class)
            );
        });
    }

    public function boot(): void
    {
        Auth::provider('authme', function ($app, array $config) {
            return new AuthMeUserProvider(
                $app->make(PasswordServiceInterface::class),
                $config['model'] ?? AuthMeUser::class
            );
        });
    }
}
