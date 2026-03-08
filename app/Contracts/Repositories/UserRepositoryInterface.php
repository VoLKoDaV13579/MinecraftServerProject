<?php

namespace App\Contracts\Repositories;

use App\Models\AuthMeUser;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface
{
    public function findById(int $id): ?AuthMeUser;

    public function findByUsername(string $username): ?AuthMeUser;

    public function findByEmail(string $email): ?AuthMeUser;

    public function exists(string $username): bool;

    public function create(array $data): AuthMeUser;

    public function update(AuthMeUser $user, array $data): bool;

    public function delete(AuthMeUser $user): bool;

    public function getPaginated(int $perPage = 15, array $filters = []): LengthAwarePaginator;

    public function search(string $query, int $limit = 10): Collection;

    public function getLatestRegistered(int $limit = 10): Collection;

    public function getUsersByWorld(string $world): Collection;

    public function getUsersByIp(string $ip): Collection;

    public function getUniqueWorlds(): array;

    public function bulkUpdate(array $userIds, array $data): int;
}
