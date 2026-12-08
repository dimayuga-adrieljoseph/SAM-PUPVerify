<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\CheckResultRequest;
use App\Models\Applicant;
use App\Models\ExaminationResult;
use App\Services\CacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ResultVerificationController extends Controller
{
    private const NOT_FOUND_MESSAGE = 'No record found. Please verify your examination number and date of birth.';

    public function __construct(
        private readonly CacheService $cacheService,
    ) {}

    public function check(CheckResultRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $examNumber = trim($validated['examination_number']);
        $dateOfBirth = trim($validated['date_of_birth']);

        /** @var array<string, mixed>|null $payload */
        $payload = $this->cacheService->rememberResultVerification(
            $examNumber,
            $dateOfBirth,
            function () use ($examNumber, $dateOfBirth): ?array {
                $applicant = $this->findApplicant($examNumber, $dateOfBirth);

                if ($applicant === null) {
                    return null;
                }

                $result = ExaminationResult::query()
                    ->with(['examination', 'program'])
                    ->where('applicant_id', $applicant->id)
                    ->whereHas('examination', function (Builder $examQuery): void {
                        $examQuery->where('status', 'published')
                            ->where(function (Builder $releaseQuery): void {
                                $releaseQuery->whereNull('results_release_at')
                                    ->orWhere('results_release_at', '<=', now());
                            });
                    })
                    ->latest('id')
                    ->first();

                if ($result === null || $result->examination === null) {
                    return null;
                }

                return [
                    'applicant' => [
                        'full_name' => $applicant->full_name,
                        'examination_number' => $applicant->examination_number,
                    ],
                    'result' => [
                        'status' => $result->status,
                        'pupcet_total_score' => $result->pupcet_total_score !== null ? (float) $result->pupcet_total_score : null,
                        'remarks' => $result->remarks,
                        'released_at' => $result->released_at?->toIso8601String(),
                    ],
                    'examination' => [
                        'name' => $result->examination->name,
                        'exam_date' => $result->examination->exam_date?->toDateString(),
                        'school_year' => $result->examination->school_year,
                    ],
                    'program' => $result->program !== null ? [
                        'code' => $result->program->code,
                        'name' => $result->program->name,
                        'college' => $result->program->college,
                        'campus' => $result->program->campus,
                    ] : null,
                ];
            },
        );

        if ($payload === null) {
            return response()->json([
                'message' => self::NOT_FOUND_MESSAGE,
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json($payload, Response::HTTP_OK);
    }

    /**
     * Uses direct B-tree index lookup on MySQL/MariaDB (case-insensitive via utf8mb4_unicode_ci)
     * and falls back to LOWER/whereDate on SQLite so tests match production behavior.
     */
    private function findApplicant(string $examNumber, string $dateOfBirth): ?Applicant
    {
        $driver = DB::connection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            return Applicant::query()
                ->where('examination_number', $examNumber)
                ->where('date_of_birth', $dateOfBirth)
                ->first();
        }

        return Applicant::query()
            ->whereRaw('LOWER(examination_number) = ?', [strtolower($examNumber)])
            ->whereDate('date_of_birth', $dateOfBirth)
            ->first();
    }
}
