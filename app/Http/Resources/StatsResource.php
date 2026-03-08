<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StatsResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'total_users' => $this->resource['total_users'] ?? 0,
            'online_users' => $this->resource['online_users'] ?? 0,
            'registered_today' => $this->resource['registered_today'] ?? 0,
            'registered_this_week' => $this->resource['registered_this_week'] ?? 0,
            'registered_this_month' => $this->resource['registered_this_month'] ?? 0,
        ];
    }
}
