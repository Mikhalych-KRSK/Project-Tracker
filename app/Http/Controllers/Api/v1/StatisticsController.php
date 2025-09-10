<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ApiResponse;
use App\Http\Resources\StatisticsTotalResource;
use App\Services\StatisticsService;
use Illuminate\Http\Response;

class StatisticsController extends Controller
{
    public function __construct(private StatisticsService $statisticsService) {}

    public function index(): ApiResponse
    {
        $statistics = $this->statisticsService->getTotal();

        return new ApiResponse(
            StatisticsTotalResource::make($statistics),
            'Статистика получена',
            Response::HTTP_OK,
        );
    }
}
