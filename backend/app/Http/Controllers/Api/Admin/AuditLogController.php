<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use App\Support\QueryHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $query = AuditLog::query()
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $like = '%'.QueryHelper::escapeLike($search).'%';
                $builder->where(function (Builder $nested) use ($like): void {
                    $nested->where('username', 'like', $like)
                        ->orWhere('action_type', 'like', $like)
                        ->orWhere('module_name', 'like', $like)
                        ->orWhere('log_category', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('ip_address', 'like', $like);
                });
            })
            ->when($request->filled('action_type'), fn (Builder $q) => $q->where('action_type', strtoupper((string) $request->query('action_type'))))
            ->when($request->filled('module_name'), fn (Builder $q) => $q->where('module_name', (string) $request->query('module_name')))
            ->when($request->filled('log_category'), fn (Builder $q) => $q->where('log_category', strtoupper((string) $request->query('log_category'))))
            ->when($request->filled('user_id'), fn (Builder $q) => $q->where('user_id', $request->integer('user_id')))
            ->when($dateFrom !== '' && QueryHelper::isValidDate($dateFrom), fn (Builder $q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '' && QueryHelper::isValidDate($dateTo), fn (Builder $q) => $q->whereDate('created_at', '<=', $dateTo))
            ->latest('created_at')
            ->latest('id');

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => AuditLogResource::collection($paginator->items())->resolve($request),
            'total' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'last_page' => $paginator->lastPage(),
        ]);
    }

    public function show(Request $request, AuditLog $auditLog): JsonResponse
    {
        return response()->json((new AuditLogResource($auditLog))->resolve($request));
    }
}
