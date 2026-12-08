<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\Applicant;
use App\Models\AuditLog;
use App\Models\Examination;
use App\Models\ExaminationResult;
use App\Services\CacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(
        private readonly CacheService $cacheService,
    ) {}

    public function stats(Request $request): JsonResponse
    {
        $payload = $this->cacheService->rememberDashboardStats(function () use ($request): array {
            $statusCounts = ExaminationResult::query()
                ->select('status', DB::raw('COUNT(*) as aggregate'))
                ->groupBy('status')
                ->pluck('aggregate', 'status');

            $passedCount = (int) ($statusCounts[ExaminationResult::STATUS_PASSED] ?? 0);
            $failedCount = (int) ($statusCounts[ExaminationResult::STATUS_FAILED] ?? 0);
            $pendingCount = (int) ($statusCounts[ExaminationResult::STATUS_PENDING] ?? 0);
            $onHoldCount = (int) ($statusCounts[ExaminationResult::STATUS_ON_HOLD] ?? 0);

            $recentActivities = AuditLog::query()
                ->latest('created_at')
                ->limit(10)
                ->get();

            return [
                'total_applicants' => Applicant::query()->count(),
                'total_examinations' => Examination::query()->count(),
                'passed_count' => $passedCount,
                'failed_count' => $failedCount,
                'pending_count' => $pendingCount,
                'on_hold_count' => $onHoldCount,
                'results_by_status' => [
                    ['status' => ExaminationResult::STATUS_PASSED, 'count' => $passedCount],
                    ['status' => ExaminationResult::STATUS_FAILED, 'count' => $failedCount],
                    ['status' => ExaminationResult::STATUS_PENDING, 'count' => $pendingCount],
                    ['status' => ExaminationResult::STATUS_ON_HOLD, 'count' => $onHoldCount],
                ],
                'recent_activities' => AuditLogResource::collection($recentActivities)->resolve($request),
            ];
        });

        return response()->json($payload);
    }
}
