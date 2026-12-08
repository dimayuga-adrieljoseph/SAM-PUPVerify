<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $users = User::query()
            ->orderBy('id')
            ->get();

        return response()->json(UserResource::collection($users)->resolve($request));
    }

    public function show(Request $request, User $user): JsonResponse
    {
        return response()->json((new UserResource($user))->resolve($request));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['email'] = strtolower(trim($data['email']));
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        $user = User::create($data);

        $this->auditLogService->record(
            request: $request,
            logCategory: 'USER',
            actionType: 'CREATE',
            moduleName: 'Users',
            description: sprintf('Created admin account: %s (%s).', $user->email, $user->role),
            auditable: $user,
            newValues: $user->toArray(),
        );

        return response()->json(
            (new UserResource($user))->resolve($request),
            Response::HTTP_CREATED,
        );
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        if ($actor->id === $user->id) {
            if (array_key_exists('is_active', $data) && ! (bool) $data['is_active']) {
                return response()->json([
                    'message' => 'You cannot deactivate your own account.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            if (isset($data['role']) && $data['role'] !== User::ROLE_SUPER_ADMIN) {
                return response()->json([
                    'message' => 'You cannot downgrade your own super_admin role.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        if (isset($data['email'])) {
            $data['email'] = strtolower(trim($data['email']));
        }

        if (array_key_exists('password', $data) && ($data['password'] === null || $data['password'] === '')) {
            unset($data['password']);
        }

        $oldValues = $user->toArray();
        $user->update($data);
        $user->refresh();

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        $this->auditLogService->record(
            request: $request,
            logCategory: 'USER',
            actionType: 'UPDATE',
            moduleName: 'Users',
            description: sprintf('Updated admin account: %s.', $user->email),
            auditable: $user,
            oldValues: $oldValues,
            newValues: $user->toArray(),
        );

        return response()->json((new UserResource($user))->resolve($request));
    }

    public function toggleActive(Request $request, User $user): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if ($actor->id === $user->id) {
            return response()->json([
                'message' => 'You cannot deactivate your own account.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $oldValues = $user->toArray();
        $user->forceFill(['is_active' => ! $user->is_active])->save();

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        $this->auditLogService->record(
            request: $request,
            logCategory: 'USER',
            actionType: 'TOGGLE_ACTIVE',
            moduleName: 'Users',
            description: sprintf(
                '%s account: %s.',
                $user->is_active ? 'Activated' : 'Deactivated',
                $user->email,
            ),
            auditable: $user,
            oldValues: $oldValues,
            newValues: $user->toArray(),
        );

        return response()->json((new UserResource($user))->resolve($request));
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if ($actor->id === $user->id) {
            return response()->json([
                'message' => 'You cannot delete your own account.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $oldValues = $user->toArray();
        $email = $user->email;

        $user->tokens()->delete();
        $user->delete();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'USER',
            actionType: 'DELETE',
            moduleName: 'Users',
            description: sprintf('Deleted admin account: %s.', $email),
            auditable: $user,
            oldValues: $oldValues,
        );

        return response()->json([
            'message' => 'User deleted successfully.',
        ]);
    }
}
