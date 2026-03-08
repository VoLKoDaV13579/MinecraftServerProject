<?php

namespace App\Contracts\Services;

interface StatsServiceInterface
{
    public function getGeneralStats(): array;

    public function getOnlineUsers(): array;

    public function getRegistrationStats(int $days = 30): array;

    public function getTopPlayers(int $limit = 10): array;

    public function getWorldStats(): array;

    public function getActivityStats(): array;
}
