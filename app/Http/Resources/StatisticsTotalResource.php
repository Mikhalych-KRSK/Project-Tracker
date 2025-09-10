<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StatisticsTotalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'total_projects_count' => $this['total_projects_count'],
            'total_tasks_count' => $this['total_tasks_count'],
            'overdue_tasks' => TaskResource::collection($this['overdue_tasks']),
            'top_5_users_by_created_tasks' => UserResource::collection($this['top_5_users_by_created_tasks']),
        ];
    }
}
