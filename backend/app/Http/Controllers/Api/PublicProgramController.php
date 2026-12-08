<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProgramResource;
use App\Models\Program;
use App\Services\CacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicProgramController extends Controller
{
    public function __construct(
        private readonly CacheService $cacheService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $programs = $this->cacheService->rememberPublicPrograms(function () use ($request): array {
            $items = Program::query()
                ->active()
                ->orderBy('code')
                ->get();

            return ProgramResource::collection($items)->resolve($request);
        });

        return response()->json($programs);
    }
}
