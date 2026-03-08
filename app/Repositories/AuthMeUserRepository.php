<?php

namespace App\Repositories;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Models\AuthMeUser;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class AuthMeUserRepository implements UserRepositoryInterface
{
    public function findById(int $id): ?AuthMeUser
    {
        return AuthMeUser::find($id);
    }

    public function findByUsername(string $username): ?AuthMeUser
    {
        return AuthMeUser::where('username', strtolower($username))->first();
    }

    public function findByEmail(string $email): ?AuthMeUser
    {
        return AuthMeUser::where('email', $email)->first();
    }

    public function exists(string $username): bool
    {
        return AuthMeUser::where('username', strtolower($username))->exists();
    }

    public function create(array $data): AuthMeUser
    {
        return AuthMeUser::create($data);
    }

    public function update(AuthMeUser $user, array $data): bool
    {
        return $user->update($data);
    }

    public function delete(AuthMeUser $user): bool
    {
        return $user->delete();
    }

    public function getPaginated(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = AuthMeUser::query();

        if (!empty($filters['username'])) {
            $query->where('username', 'like', '%' . $filters['username'] . '%');
        }

        if (!empty($filters['email'])) {
            $query->where('email', 'like', '%' . $filters['email'] . '%');
        }

        if (isset($filters['is_online'])) {
            $query->where('isLogged', $filters['is_online']);
        }

        if (!empty($filters['world'])) {
            $query->where('world', $filters['world']);
        }

        if (!empty($filters['registered_from'])) {
            $query->where('regdate', '>=', Carbon::parse($filters['registered_from'])->timestamp * 1000);
        }

        if (!empty($filters['registered_to'])) {
            $query->where('regdate', '<=', Carbon::parse($filters['registered_to'])->timestamp * 1000);
        }

        return $query->orderBy('regdate', 'desc')->paginate($perPage);
    }

    public function search(string $query, int $limit = 10): Collection
    {
        return AuthMeUser::where('username', 'like', "%{$query}%")
            ->orWhere('realname', 'like', "%{$query}%")
            ->orWhere('email', 'like', "%{$query}%")
            ->limit($limit)
            ->get();
    }

    public function getLatestRegistered(int $limit = 10): Collection
    {
        return AuthMeUser::orderBy('regdate', 'desc')
            ->limit($limit)
            ->get();
    }

    public function getUsersByWorld(string $world): Collection
    {
        return AuthMeUser::where('world', $world)->get();
    }

    public function getUsersByIp(string $ip): Collection
    {
        return AuthMeUser::where('ip', $ip)
            ->orWhere('regip', $ip)
            ->get();
    }

    public function getUniqueWorlds(): array
    {
        return AuthMeUser::distinct()
            ->whereNotNull('world')
            ->pluck('world')
            ->filter()
            ->values()
            ->toArray();
    }

    public function bulkUpdate(array $userIds, array $data): int
    {
        return AuthMeUser::whereIn('id', $userIds)->update($data);
    }
}
