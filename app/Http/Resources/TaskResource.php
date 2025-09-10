<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status?->label() ?? $this->status,
            'priority' => $this->priority?->label() ?? $this->priority,
            'project' => new ProjectResource($this->project),
            'assigned_to' => new UserResource($this->assignee),
            'created_by' => new UserResource($this->creator),
            'due_date' => $this->due_date?->toDateTimeString(),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
