<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProgramRequest;
use App\Http\Requests\Admin\UpdateProgramRequest;
use App\Http\Resources\ProgramResource;
use App\Models\Program;
use App\Services\AuditLogService;
use App\Services\CacheService;
use App\Support\QueryHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProgramController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly CacheService $cacheService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $programs = Program::query()
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $like = '%'.QueryHelper::escapeLike($search).'%';
                $builder->where(function (Builder $nested) use ($like): void {
                    $nested->where('code', 'like', $like)
                        ->orWhere('name', 'like', $like)
                        ->orWhere('college', 'like', $like);
                });
            })
            ->when($request->filled('campus'), fn (Builder $q) => $q->where('campus', (string) $request->query('campus')))
            ->when($request->has('is_active'), fn (Builder $q) => $q->where('is_active', $request->boolean('is_active')))
            ->orderBy('code')
            ->get();

        return response()->json(ProgramResource::collection($programs)->resolve($request));
    }

    public function show(Request $request, Program $program): JsonResponse
    {
        return response()->json((new ProgramResource($program))->resolve($request));
    }

    public function store(StoreProgramRequest $request): JsonResponse
    {
        $program = Program::create($request->validated());

        $this->cacheService->invalidatePrograms();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'PROGRAM',
            actionType: 'CREATE',
            moduleName: 'Programs',
            description: sprintf('Created program %s (%s).', $program->code, $program->name),
            auditable: $program,
            newValues: $program->toArray(),
        );

        return response()->json(
            (new ProgramResource($program))->resolve($request),
            Response::HTTP_CREATED,
        );
    }

    public function update(UpdateProgramRequest $request, Program $program): JsonResponse
    {
        $oldValues = $program->toArray();

        $program->update($request->validated());
        $program->refresh();

        $this->cacheService->invalidatePrograms();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'PROGRAM',
            actionType: 'UPDATE',
            moduleName: 'Programs',
            description: sprintf('Updated program %s.', $program->code),
            auditable: $program,
            oldValues: $oldValues,
            newValues: $program->toArray(),
        );

        return response()->json((new ProgramResource($program))->resolve($request));
    }

    public function destroy(Request $request, Program $program): JsonResponse
    {
        $oldValues = $program->toArray();
        $code = $program->code;

        $program->delete();

        $this->cacheService->invalidatePrograms();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'PROGRAM',
            actionType: 'DELETE',
            moduleName: 'Programs',
            description: sprintf('Deleted program %s.', $code),
            auditable: $program,
            oldValues: $oldValues,
        );

        return response()->json([
            'message' => 'Program deleted successfully.',
        ]);
    }
}
