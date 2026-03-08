<?php

namespace App\Contracts\Repositories;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

interface StatsRepositoryInterface
{
    public function getTotalUsers(): int;

    public function getOnlineUsers(): Collection;

    public function getOnlineUsersCount(): int;

    public function getRegisteredToday(): int;

    public function getRegisteredThisWeek(): int;

    public function getRegisteredThisMonth(): int;

    public function getActiveToday(): int;

    public function getActiveThisWeek(): int;

    public function getRegistrationsByDateRange(Carbon $startDate, Carbon $endDate): array;

    public function getTopPlayersByLastLogin(int $limit = 10): Collection;

    public function getWorldStats(): array;
}
