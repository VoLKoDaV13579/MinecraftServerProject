<?php

namespace App\Contracts\Services;

interface PasswordServiceInterface
{
    public function hash(string $password, string $username): string;

    public function verify(string $password, string $hashedPassword, string $username): bool;

    public function isValidHash(string $hash): bool;
}
