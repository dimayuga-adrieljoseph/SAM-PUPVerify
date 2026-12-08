<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportResultsRequest;
use App\Http\Requests\Admin\StoreExaminationResultRequest;
use App\Http\Requests\Admin\UpdateExaminationResultRequest;
use App\Http\Resources\ExaminationResultResource;
use App\Http\Resources\ResultImportResource;
use App\Models\ExaminationResult;
use App\Models\ResultImport;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\CacheService;
use App\Services\ResultCsvImportService;
use App\Support\QueryHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class ExaminationResultController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly CacheService $cacheService,
        private readonly ResultCsvImportService $csvImportService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));

        $query = ExaminationResult::query()
            ->with(['applicant', 'examination', 'program'])
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $like = '%'.QueryHelper::escapeLike($search).'%';
                $builder->whereHas('applicant', function (Builder $applicantQuery) use ($like): void {
                    $applicantQuery->where('examination_number', 'like', $like)
                        ->orWhere('surname', 'like', $like)
                        ->orWhere('first_name', 'like', $like)
                        ->orWhere('middle_name', 'like', $like);
                });
            })
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', strtoupper((string) $request->query('status'))))
            ->when($request->filled('examination_id'), fn (Builder $q) => $q->where('examination_id', $request->integer('examination_id')))
            ->when($request->filled('program_id'), fn (Builder $q) => $q->where('program_id', $request->integer('program_id')))
            ->latest('id');

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => ExaminationResultResource::collection($paginator->items())->resolve($request),
            'total' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'last_page' => $paginator->lastPage(),
        ]);
    }

    public function show(Request $request, ExaminationResult $result): JsonResponse
    {
        $result->load(['applicant', 'examination', 'program']);

        return response()->json((new ExaminationResultResource($result))->resolve($request));
    }

    public function store(StoreExaminationResultRequest $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $data['verified_by'] = $actor->id;

        if (! array_key_exists('released_at', $data) && in_array($data['status'], [ExaminationResult::STATUS_PASSED, ExaminationResult::STATUS_FAILED], true)) {
            $data['released_at'] = now();
        }

        $result = ExaminationResult::create($data);
        $result->load(['applicant', 'examination', 'program']);

        if ($result->applicant !== null && $result->applicant->date_of_birth !== null) {
            $this->cacheService->forgetApplicantResult(
                $result->applicant->examination_number,
                $result->applicant->date_of_birth->toDateString(),
            );
        }
        $this->cacheService->invalidateDashboardStats();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'RESULTS',
            actionType: 'CREATE',
            moduleName: 'Results',
            description: sprintf(
                'Created result (%s) for applicant %s.',
                $result->status,
                $result->applicant?->examination_number ?? '#'.$result->applicant_id,
            ),
            auditable: $result,
            newValues: $result->toArray(),
        );

        return response()->json(
            (new ExaminationResultResource($result))->resolve($request),
            Response::HTTP_CREATED,
        );
    }

    public function update(UpdateExaminationResultRequest $request, ExaminationResult $result): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $result->load(['applicant', 'examination', 'program']);
        $oldValues = $result->getAttributes();

        $data = $request->validated();
        $data['verified_by'] = $actor->id;

        if (
            ! array_key_exists('released_at', $data)
            && isset($data['status'])
            && in_array($data['status'], [ExaminationResult::STATUS_PASSED, ExaminationResult::STATUS_FAILED], true)
            && $result->released_at === null
        ) {
            $data['released_at'] = now();
        }

        $result->update($data);
        $result->refresh()->load(['applicant', 'examination', 'program']);

        if ($result->applicant !== null && $result->applicant->date_of_birth !== null) {
            $this->cacheService->forgetApplicantResult(
                $result->applicant->examination_number,
                $result->applicant->date_of_birth->toDateString(),
            );
        }
        $this->cacheService->invalidateDashboardStats();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'RESULTS',
            actionType: 'UPDATE',
            moduleName: 'Results',
            description: sprintf(
                'Updated result status to %s for %s.',
                $result->status,
                $result->applicant?->examination_number ?? '#'.$result->applicant_id,
            ),
            auditable: $result,
            oldValues: $oldValues,
            newValues: $result->getAttributes(),
        );

        return response()->json((new ExaminationResultResource($result))->resolve($request));
    }

    public function destroy(Request $request, ExaminationResult $result): JsonResponse
    {
        $result->load('applicant');
        $oldValues = $result->getAttributes();
        $applicant = $result->applicant;

        $result->delete();

        if ($applicant !== null && $applicant->date_of_birth !== null) {
            $this->cacheService->forgetApplicantResult(
                $applicant->examination_number,
                $applicant->date_of_birth->toDateString(),
            );
        }
        $this->cacheService->invalidateDashboardStats();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'RESULTS',
            actionType: 'DELETE',
            moduleName: 'Results',
            description: sprintf(
                'Deleted examination result #%d for %s.',
                $result->id,
                $applicant?->examination_number ?? '#'.$result->applicant_id,
            ),
            auditable: $result,
            oldValues: $oldValues,
        );

        return response()->json([
            'message' => 'Examination result deleted successfully.',
        ]);
    }

    public function import(ImportResultsRequest $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('file');
        $examinationId = $request->filled('examination_id') ? $request->integer('examination_id') : null;

        try {
            $importRecord = $this->csvImportService->import($file, $actor, $examinationId);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => [
                    'file' => [$exception->getMessage()],
                ],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->auditLogService->record(
            request: $request,
            logCategory: 'RESULTS',
            actionType: 'IMPORT',
            moduleName: 'Results',
            description: sprintf(
                'Bulk imported CSV "%s": %d created, %d updated, %d failed (of %d rows).',
                $importRecord->original_filename,
                $importRecord->imported_count,
                $importRecord->updated_count,
                $importRecord->failed_count,
                $importRecord->total_rows,
            ),
            auditable: $importRecord,
            newValues: [
                'original_filename' => $importRecord->original_filename,
                'stored_disk' => $importRecord->stored_disk,
                'total_rows' => $importRecord->total_rows,
                'imported_count' => $importRecord->imported_count,
                'updated_count' => $importRecord->updated_count,
                'failed_count' => $importRecord->failed_count,
            ],
        );

        return response()->json([
            'message' => $importRecord->failed_count > 0
                ? 'CSV import completed with some row errors.'
                : 'CSV results imported successfully.',
            'import' => (new ResultImportResource($importRecord))->resolve($request),
        ], Response::HTTP_OK);
    }

    public function imports(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $paginator = ResultImport::query()->latest('id')->paginate($perPage);

        return response()->json([
            'data' => ResultImportResource::collection($paginator->items())->resolve($request),
            'total' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'last_page' => $paginator->lastPage(),
        ]);
    }
}
