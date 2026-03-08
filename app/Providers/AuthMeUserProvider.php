<?php

namespace App\Providers;

use App\Contracts\Services\PasswordServiceInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use SensitiveParameter;

class AuthMeUserProvider implements UserProvider
{
    public function __construct(
        private PasswordServiceInterface $passwordService,
        private string $model
    )
    {
    }

    public function retrieveById($identifier): ?Authenticatable
    {
        return $this->createModel()->where('username', $identifier)->first();
    }

    public function retrieveByToken($identifier, $token): ?Authenticatable
    {
        return null;
    }

    public function updateRememberToken(Authenticatable $user, $token): void
    {
    }

    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        return $this->createModel()->where('username', strtolower($credentials['username']))->first();
    }

    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        return $this->passwordService->verify(
            $credentials['password'],
            $user->getAuthPassword(),
            $user->username
        );
    }

    public function rehashPasswordIfRequired(Authenticatable $user, #[SensitiveParameter] array $credentials, bool $force = false): void
    {
    }

    private function createModel()
    {
        return new $this->model;
    }
}
