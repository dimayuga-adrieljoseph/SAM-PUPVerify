<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $email = strtolower(trim($validated['email']));

        $user = User::where('email', $email)->first();

        if ($user === null || ! Hash::check($validated['password'], $user->password)) {
            $this->auditLogService->record(
                request: $request,
                logCategory: 'AUTH',
                actionType: 'LOGIN_FAILED',
                moduleName: 'Authentication',
                description: sprintf('Failed login attempt for email: %s.', $email),
                user: $user,
                explicitUsername: $email,
            );

            return response()->json([
                'message' => 'Invalid email or password.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->is_active) {
            $this->auditLogService->record(
                request: $request,
                logCategory: 'AUTH',
                actionType: 'LOGIN_BLOCKED',
                moduleName: 'Authentication',
                description: sprintf('Blocked login attempt for inactive account: %s.', $user->email),
                user: $user,
            );

            return response()->json([
                'message' => 'Your account is currently deactivated. Please contact a super administrator.',
            ], Response::HTTP_FORBIDDEN);
        }

        $tokenName = $validated['device_name'] ?? 'admin-portal';
        $expirationMinutes = config('pupverify.auth.token_expiration_minutes');
        $expiresAt = $expirationMinutes !== null ? now()->addMinutes((int) $expirationMinutes) : null;

        $token = $user->createToken($tokenName, ['*'], $expiresAt)->plainTextToken;

        $user->forceFill(['last_login_at' => now()])->save();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'AUTH',
            actionType: 'LOGIN',
            moduleName: 'Authentication',
            description: 'Administrator logged in.',
            user: $user,
            auditable: $user,
        );

        return response()->json([
            'token' => $token,
            'user' => (new UserResource($user))->resolve($request),
        ], Response::HTTP_OK);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'AUTH',
            actionType: 'LOGOUT',
            moduleName: 'Authentication',
            description: 'Administrator logged out.',
            user: $user,
            auditable: $user,
        );

        $user->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ], Response::HTTP_OK);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'user' => (new UserResource($user))->resolve($request),
        ], Response::HTTP_OK);
    }
}
