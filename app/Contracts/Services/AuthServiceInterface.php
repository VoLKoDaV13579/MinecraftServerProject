<?php

namespace App\Contracts\Services;

use App\Models\AuthMeUser;
use Illuminate\Http\Request;

interface AuthServiceInterface
{
    public function register(array $data, Request $request): AuthMeUser;

    public function login(array $credentials, Request $request): array;

    public function updateProfile(AuthMeUser $user, array $data): AuthMeUser;

    public function changePassword(AuthMeUser $user, string $currentPassword, string $newPassword): bool;
}
