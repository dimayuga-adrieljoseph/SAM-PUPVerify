<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreExaminationRequest;
use App\Http\Requests\Admin\UpdateExaminationRequest;
use App\Http\Resources\ExaminationResource;
use App\Models\Examination;
use App\Models\ExaminationResult;
use App\Services\AuditLogService;
use App\Services\CacheService;
use App\Support\QueryHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ExaminationController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly CacheService $cacheService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $examinations = Examination::query()
            ->withCount('results')
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $like = '%'.QueryHelper::escapeLike($search).'%';
                $builder->where(function (Builder $nested) use ($like): void {
                    $nested->where('code', 'like', $like)
                        ->orWhere('name', 'like', $like)
                        ->orWhere('school_year', 'like', $like);
                });
            })
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', (string) $request->query('status')))
            ->when($request->filled('school_year'), fn (Builder $q) => $q->where('school_year', (string) $request->query('school_year')))
            ->orderByDesc('exam_date')
            ->orderByDesc('id')
            ->get();

        return response()->json(ExaminationResource::collection($examinations)->resolve($request));
    }

    public function show(Request $request, Examination $examination): JsonResponse
    {
        $examination->loadCount('results');

        return response()->json((new ExaminationResource($examination))->resolve($request));
    }

    public function store(StoreExaminationRequest $request): JsonResponse
    {
        $examination = Examination::create($request->validated());

        $this->cacheService->invalidateDashboardStats();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'EXAM',
            actionType: 'CREATE',
            moduleName: 'Examinations',
            description: sprintf('Created examination %s.', $examination->code),
            auditable: $examination,
            newValues: $examination->toArray(),
        );

        return response()->json(
            (new ExaminationResource($examination))->resolve($request),
            Response::HTTP_CREATED,
        );
    }

    public function update(UpdateExaminationRequest $request, Examination $examination): JsonResponse
    {
        $oldValues = $examination->toArray();

        $examination->update($request->validated());
        $examination->refresh();

        $this->cacheService->invalidateAllResults();
        $this->cacheService->invalidateDashboardStats();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'EXAM',
            actionType: 'UPDATE',
            moduleName: 'Examinations',
            description: sprintf('Updated examination %s (status: %s).', $examination->code, $examination->status),
            auditable: $examination,
            oldValues: $oldValues,
            newValues: $examination->toArray(),
        );

        return response()->json((new ExaminationResource($examination))->resolve($request));
    }

    public function release(Request $request, Examination $examination): JsonResponse
    {
        $oldValues = $examination->toArray();
        $releasedAt = now();

        $releasedResultsCount = DB::transaction(function () use ($examination, $releasedAt): int {
            $examination->update([
                'status' => 'published',
                'results_release_at' => $releasedAt,
            ]);

            return $examination->results()
                ->whereIn('status', [ExaminationResult::STATUS_PASSED, ExaminationResult::STATUS_FAILED])
                ->whereNull('released_at')
                ->update(['released_at' => $releasedAt]);
        });

        $examination->refresh();
        $this->cacheService->invalidateAllResults();
        $this->cacheService->invalidateDashboardStats();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'RESULTS',
            actionType: 'RESULTS_RELEASE',
            moduleName: 'Examinations',
            description: sprintf(
                'Released results for examination %s (%d results timestamped).',
                $examination->code,
                $releasedResultsCount,
            ),
            auditable: $examination,
            oldValues: $oldValues,
            newValues: $examination->toArray(),
        );

        return response()->json([
            'message' => 'Examination results released successfully.',
            'released_results_count' => $releasedResultsCount,
            'examination' => (new ExaminationResource($examination))->resolve($request),
        ]);
    }

    public function destroy(Request $request, Examination $examination): JsonResponse
    {
        $oldValues = $examination->toArray();
        $code = $examination->code;

        $examination->delete();

        $this->cacheService->invalidateAllResults();
        $this->cacheService->invalidateDashboardStats();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'EXAM',
            actionType: 'DELETE',
            moduleName: 'Examinations',
            description: sprintf('Deleted examination %s.', $code),
            auditable: $examination,
            oldValues: $oldValues,
        );

        return response()->json([
            'message' => 'Examination deleted successfully.',
        ]);
    }
}
