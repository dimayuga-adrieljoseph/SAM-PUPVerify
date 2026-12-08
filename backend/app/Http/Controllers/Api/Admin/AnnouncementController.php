<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAnnouncementRequest;
use App\Http\Requests\Admin\UpdateAnnouncementRequest;
use App\Http\Resources\AnnouncementResource;
use App\Models\Announcement;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\CacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AnnouncementController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly CacheService $cacheService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $announcements = Announcement::query()
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->get();

        return response()->json(AnnouncementResource::collection($announcements)->resolve($request));
    }

    public function show(Request $request, Announcement $announcement): JsonResponse
    {
        return response()->json((new AnnouncementResource($announcement))->resolve($request));
    }

    public function store(StoreAnnouncementRequest $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $data['slug'] = $this->generateUniqueSlug($data['slug'] ?? $data['title']);
        $data['created_by'] = $actor->id;
        $data['is_pinned'] = (bool) ($data['is_pinned'] ?? false);
        $data['is_published'] = (bool) ($data['is_published'] ?? false);

        if ($data['is_published'] && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        $announcement = Announcement::create($data);

        $this->cacheService->invalidateAnnouncements();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'ANNOUNCEMENT',
            actionType: 'CREATE',
            moduleName: 'Announcements',
            description: sprintf('Created announcement: %s.', $announcement->title),
            auditable: $announcement,
            newValues: $announcement->toArray(),
        );

        return response()->json(
            (new AnnouncementResource($announcement))->resolve($request),
            Response::HTTP_CREATED,
        );
    }

    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): JsonResponse
    {
        $oldValues = $announcement->toArray();
        $data = $request->validated();

        $announcement->update($data);
        $announcement->refresh();

        $this->cacheService->invalidateAnnouncements();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'ANNOUNCEMENT',
            actionType: 'UPDATE',
            moduleName: 'Announcements',
            description: sprintf('Updated announcement: %s.', $announcement->title),
            auditable: $announcement,
            oldValues: $oldValues,
            newValues: $announcement->toArray(),
        );

        return response()->json((new AnnouncementResource($announcement))->resolve($request));
    }

    public function publish(Request $request, Announcement $announcement): JsonResponse
    {
        $oldValues = $announcement->toArray();

        $announcement->update([
            'is_published' => true,
            'published_at' => $announcement->published_at ?? now(),
        ]);
        $announcement->refresh();

        $this->cacheService->invalidateAnnouncements();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'ANNOUNCEMENT',
            actionType: 'PUBLISH',
            moduleName: 'Announcements',
            description: sprintf('Published announcement: %s.', $announcement->title),
            auditable: $announcement,
            oldValues: $oldValues,
            newValues: $announcement->toArray(),
        );

        return response()->json((new AnnouncementResource($announcement))->resolve($request));
    }

    public function unpublish(Request $request, Announcement $announcement): JsonResponse
    {
        $oldValues = $announcement->toArray();

        $announcement->update([
            'is_published' => false,
        ]);
        $announcement->refresh();

        $this->cacheService->invalidateAnnouncements();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'ANNOUNCEMENT',
            actionType: 'UNPUBLISH',
            moduleName: 'Announcements',
            description: sprintf('Unpublished announcement: %s.', $announcement->title),
            auditable: $announcement,
            oldValues: $oldValues,
            newValues: $announcement->toArray(),
        );

        return response()->json((new AnnouncementResource($announcement))->resolve($request));
    }

    public function destroy(Request $request, Announcement $announcement): JsonResponse
    {
        $oldValues = $announcement->toArray();
        $title = $announcement->title;

        $announcement->delete();

        $this->cacheService->invalidateAnnouncements();

        $this->auditLogService->record(
            request: $request,
            logCategory: 'ANNOUNCEMENT',
            actionType: 'DELETE',
            moduleName: 'Announcements',
            description: sprintf('Deleted announcement: %s.', $title),
            auditable: $announcement,
            oldValues: $oldValues,
        );

        return response()->json([
            'message' => 'Announcement deleted successfully.',
        ]);
    }

    private function generateUniqueSlug(string $source): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            $base = 'announcement';
        }

        $slug = $base;
        $counter = 2;

        while (Announcement::withTrashed()->where('slug', $slug)->exists()) {
            $slug = sprintf('%s-%d', $base, $counter);
            $counter++;
        }

        return $slug;
    }
}
