<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnouncementResource;
use App\Models\Announcement;
use App\Services\CacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PublicAnnouncementController extends Controller
{
    public function __construct(
        private readonly CacheService $cacheService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $announcements = $this->cacheService->rememberPublicAnnouncements(function () use ($request): array {
            $items = Announcement::query()->publicVisible()->get();

            return AnnouncementResource::collection($items)->resolve($request);
        });

        return response()->json($announcements);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $announcement = Announcement::query()
            ->publicVisible()
            ->where('slug', $slug)
            ->first();

        if ($announcement === null) {
            return response()->json([
                'message' => 'Resource not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json((new AnnouncementResource($announcement))->resolve($request));
    }
}
