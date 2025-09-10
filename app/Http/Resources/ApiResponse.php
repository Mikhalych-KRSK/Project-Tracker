<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

class ApiResponse extends JsonResource
{
    protected int $status = 200;

    protected ?string $message = null;

    public function __construct($resource = null, ?string $message = null, int $status = 200)
    {
        parent::__construct($resource);
        $this->message = $message;
        $this->status = $status;
    }

    public function toResponse($request): JsonResponse
    {
        $response = $this->toArray($request);

        return response()->json($response, $response['status']);
    }

    public function toArray($request): array
    {
        $data = $this->resource;

        $hasPagination = ($data?->resource ?? false)
            && $data->resource instanceof LengthAwarePaginator;

        if ($hasPagination) {
            return [
                'status' => $this->status,
                'message' => $this->message,
                'data' => $data->items(),
                'meta' => [
                    'current_page' => $data->currentPage(),
                    'last_page' => $data->lastPage(),
                    'per_page' => $data->perPage(),
                    'total' => $data->total(),
                ],
                'links' => [
                    'first' => $data->url(1),
                    'last' => $data->url($data->lastPage()),
                    'prev' => $data->previousPageUrl(),
                    'next' => $data->nextPageUrl(),
                ],
            ];
        }

        return [
            'status' => $this->status,
            'message' => $this->message,
            'data' => $data,
        ];
    }

    public function withResponse($request, $response): void
    {
        $response->setStatusCode($this->status);
    }
}
