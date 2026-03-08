<?php

namespace App\Services;

use App\Contracts\Repositories\StatsRepositoryInterface;
use App\Contracts\Services\StatsServiceInterface;
use App\Http\Resources\OnlineUserResource;
use Carbon\Carbon;

class AuthMeStatsService implements StatsServiceInterface
{
    public function __construct(
        private StatsRepositoryInterface $statsRepository
    )
    {
    }

    public function getGeneralStats(): array
    {
        return [
            'total_users' => $this->statsRepository->getTotalUsers(),
            'online_users' => $this->statsRepository->getOnlineUsersCount(),
            'registered_today' => $this->statsRepository->getRegisteredToday(),
            'registered_this_week' => $this->statsRepository->getRegisteredThisWeek(),
            'registered_this_month' => $this->statsRepository->getRegisteredThisMonth(),
        ];
    }

    public function getOnlineUsers(): array
    {
        $onlineUsers = $this->statsRepository->getOnlineUsers();

        return OnlineUserResource::collection($onlineUsers)
            ->resolve();
    }

    /**
     * Получить статистику регистраций по дням (оптимизировано: 1 запрос вместо N)
     */
    public function getRegistrationStats(int $days = 30): array
    {
        $startDate = Carbon::now()->subDays($days);
        $endDate = Carbon::now();

        $registrations = $this->statsRepository->getRegistrationsByDateRange($startDate, $endDate);

        $stats = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $startDate->copy()->addDays($i)->format('Y-m-d');
            $stats[] = [
                'date' => $date,
                'count' => $registrations[$date] ?? 0,
            ];
        }

        return $stats;
    }

    public function getTopPlayers(int $limit = 10): array
    {
        return $this->statsRepository->getTopPlayersByLastLogin($limit)
            ->map(function ($user) {
                return [
                    'username' => $user->username,
                    'realname' => $user->realname,
                    'last_login' => $user->getFormattedLastLogin(),
                    'registered' => $user->getFormattedRegDate(),
                ];
            })
            ->toArray();
    }

    public function getWorldStats(): array
    {
        return $this->statsRepository->getWorldStats();
    }

    public function getActivityStats(): array
    {
        $totalUsers = $this->statsRepository->getTotalUsers();
        $onlineUsers = $this->statsRepository->getOnlineUsersCount();
        $activeToday = $this->statsRepository->getActiveToday();
        $activeThisWeek = $this->statsRepository->getActiveThisWeek();

        return [
            'total_users' => $totalUsers,
            'online_users' => $onlineUsers,
            'online_percentage' => $totalUsers > 0 ? round(($onlineUsers / $totalUsers) * 100, 2) : 0,
            'active_today' => $activeToday,
            'active_this_week' => $activeThisWeek,
            'activity_rate_today' => $totalUsers > 0 ? round(($activeToday / $totalUsers) * 100, 2) : 0,
            'activity_rate_week' => $totalUsers > 0 ? round(($activeThisWeek / $totalUsers) * 100, 2) : 0,
        ];
    }
}
