<?php

namespace App\Repositories;

use App\Contracts\Repositories\StatsRepositoryInterface;
use App\Models\AuthMeUser;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AuthMeStatsRepository implements StatsRepositoryInterface
{
    public function getTotalUsers(): int
    {
        return AuthMeUser::count();
    }

    public function getOnlineUsers(): Collection
    {
        return AuthMeUser::where('isLogged', true)
            ->orderBy('lastlogin', 'desc')
            ->get();
    }

    public function getOnlineUsersCount(): int
    {
        return AuthMeUser::where('isLogged', true)->count();
    }

    public function getRegisteredToday(): int
    {
        $todayStart = Carbon::today()->timestamp * 1000;
        $todayEnd = Carbon::tomorrow()->timestamp * 1000;

        return AuthMeUser::whereBetween('regdate', [$todayStart, $todayEnd])->count();
    }

    public function getRegisteredThisWeek(): int
    {
        $weekStart = Carbon::now()->startOfWeek()->timestamp * 1000;
        $weekEnd = Carbon::now()->endOfWeek()->timestamp * 1000;

        return AuthMeUser::whereBetween('regdate', [$weekStart, $weekEnd])->count();
    }

    public function getRegisteredThisMonth(): int
    {
        $monthStart = Carbon::now()->startOfMonth()->timestamp * 1000;
        $monthEnd = Carbon::now()->endOfMonth()->timestamp * 1000;

        return AuthMeUser::whereBetween('regdate', [$monthStart, $monthEnd])->count();
    }

    public function getActiveToday(): int
    {
        $todayStart = Carbon::today()->timestamp * 1000;
        $todayEnd = Carbon::tomorrow()->timestamp * 1000;

        return AuthMeUser::whereBetween('lastlogin', [$todayStart, $todayEnd])->count();
    }

    public function getActiveThisWeek(): int
    {
        $weekStart = Carbon::now()->startOfWeek()->timestamp * 1000;
        $weekEnd = Carbon::now()->endOfWeek()->timestamp * 1000;

        return AuthMeUser::whereBetween('lastlogin', [$weekStart, $weekEnd])->count();
    }

    /**
     * Получить статистику регистраций за период одним запросом (вместо N запросов)
     */
    public function getRegistrationsByDateRange(Carbon $startDate, Carbon $endDate): array
    {
        $startTs = $startDate->startOfDay()->timestamp * 1000;
        $endTs = $endDate->endOfDay()->timestamp * 1000;

        $results = AuthMeUser::whereBetween('regdate', [$startTs, $endTs])
            ->selectRaw('FROM_UNIXTIME(regdate / 1000, "%Y-%m-%d") as date')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date')
            ->toArray();

        return $results;
    }

    public function getTopPlayersByLastLogin(int $limit = 10): Collection
    {
        return AuthMeUser::where('lastlogin', '>', 0)
            ->orderBy('lastlogin', 'desc')
            ->limit($limit)
            ->get();
    }

    public function getWorldStats(): array
    {
        $totalUsers = $this->getTotalUsers();

        return AuthMeUser::select('world')
            ->selectRaw('COUNT(*) as user_count')
            ->selectRaw('SUM(CASE WHEN isLogged = 1 THEN 1 ELSE 0 END) as online_count')
            ->whereNotNull('world')
            ->groupBy('world')
            ->orderBy('user_count', 'desc')
            ->get()
            ->map(function ($item) use ($totalUsers) {
                return [
                    'world' => $item->world,
                    'total_users' => $item->user_count,
                    'online_users' => $item->online_count,
                    'percentage' => $totalUsers > 0 ? round(($item->user_count / $totalUsers) * 100, 2) : 0,
                ];
            })
            ->toArray();
    }
}
