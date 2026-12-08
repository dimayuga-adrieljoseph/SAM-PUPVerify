<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreApplicantRequest;
use App\Http\Requests\Admin\UpdateApplicantRequest;
use App\Http\Resources\ApplicantResource;
use App\Models\Applicant;
use App\Services\AuditLogService;
use App\Services\CacheService;
use App\Support\QueryHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplicantController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly CacheService $cacheService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));

        $query = Applicant::query()
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $like = '%'.QueryHelper::escapeLike($search).'%';
                $builder->where(function (Builder $nested) use ($like): void {
                    $nested->where('examination_number', 'like', $like)
                        ->orWhere('reference_number', 'like', $like)
                        ->orWhere('surname', 'like', $like)
                        ->orWhere('first_name', 'like', $like)
                        ->orWhere('middle_name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->when($request->filled('strand'), fn (Builder $q) => $q->where('strand', (string) $request->query('strand')))
            ->when($request->filled('school_year'), fn (Builder $q) => $q->where('school_year', (string) $request->query('school_year')))
            ->when($request->filled('batch_number'), fn (Builder $q) => $q->where('batch_number', (string) $request->query('batch_number')))
            ->latest('id');

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => ApplicantResource::collection($paginator->items())->resolve($request),
            'total' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'last_page' => $paginator->lastPage(),
        ]);
    }

    public function show(Request $request, Applicant $applicant): JsonResponse
    {
        return response()->json((new ApplicantResource($applicant))->resolve($request));
    }

    public function store(StoreApplicantRequest $request): JsonResponse
    {
        $applicant = Applicant::create($request->validated());

        $this->cacheService->invalidateDashboardStats();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'APPLICANT',
            actionType: 'CREATE',
            moduleName: 'Applicants',
            description: sprintf('Added new applicant %s.', $applicant->examination_number),
            auditable: $applicant,
            newValues: $applicant->toArray(),
        );

        return response()->json(
            (new ApplicantResource($applicant))->resolve($request),
            Response::HTTP_CREATED,
        );
    }

    public function update(UpdateApplicantRequest $request, Applicant $applicant): JsonResponse
    {
        $oldValues = $applicant->toArray();
        $oldExamNumber = $applicant->examination_number;
        $oldDob = $applicant->date_of_birth?->toDateString();

        $applicant->update($request->validated());
        $applicant->refresh();

        if ($oldDob !== null) {
            $this->cacheService->forgetApplicantResult($oldExamNumber, $oldDob);
        }
        if ($applicant->date_of_birth !== null) {
            $this->cacheService->forgetApplicantResult(
                $applicant->examination_number,
                $applicant->date_of_birth->toDateString(),
            );
        }

        $this->auditLogService->record(
            request: $request,
            logCategory: 'APPLICANT',
            actionType: 'UPDATE',
            moduleName: 'Applicants',
            description: sprintf('Updated applicant %s.', $applicant->examination_number),
            auditable: $applicant,
            oldValues: $oldValues,
            newValues: $applicant->toArray(),
        );

        return response()->json((new ApplicantResource($applicant))->resolve($request));
    }

    public function destroy(Request $request, Applicant $applicant): JsonResponse
    {
        $oldValues = $applicant->toArray();
        $examNumber = $applicant->examination_number;
        $dob = $applicant->date_of_birth?->toDateString();

        $applicant->delete();

        if ($dob !== null) {
            $this->cacheService->forgetApplicantResult($examNumber, $dob);
        }
        $this->cacheService->invalidateDashboardStats();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'APPLICANT',
            actionType: 'DELETE',
            moduleName: 'Applicants',
            description: sprintf('Deleted applicant %s.', $examNumber),
            auditable: $applicant,
            oldValues: $oldValues,
        );

        return response()->json([
            'message' => 'Applicant deleted successfully.',
        ]);
    }
}
