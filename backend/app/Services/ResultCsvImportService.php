<?php

namespace App\Services;

use App\Models\Applicant;
use App\Models\Examination;
use App\Models\ExaminationResult;
use App\Models\Program;
use App\Models\ResultImport;
use App\Models\User;
use App\Support\QueryHelper;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class ResultCsvImportService
{
    private const MAX_STORED_ERRORS = 100;

    public function __construct(
        private readonly CacheService $cacheService,
    ) {}

    public function import(UploadedFile $file, User $actor, ?int $defaultExaminationId = null): ResultImport
    {
        $disk = (string) config('pupverify.uploads_disk', 'local');
        $directory = trim((string) config('pupverify.csv_import.storage_directory', 'imports/results'), '/');
        $datedDirectory = sprintf('%s/%s', $directory, now()->format('Y/m'));
        $storedFilename = sprintf('%s.csv', Str::uuid());

        $storedPath = Storage::disk($disk)->putFileAs($datedDirectory, $file, $storedFilename);

        if ($storedPath === false) {
            throw new InvalidArgumentException('Failed to persist uploaded CSV file to shared storage.');
        }

        $stream = Storage::disk($disk)->readStream($storedPath);

        if (! is_resource($stream)) {
            throw new InvalidArgumentException('Unable to open uploaded CSV file from storage.');
        }

        $allExaminations = Examination::query()
            ->get(['id', 'code', 'school_year', 'batch_number', 'status', 'results_release_at']);

        $examinationsByCode = $allExaminations
            ->keyBy(static fn (Examination $exam): string => strtoupper(trim($exam->code)));

        $examinationsById = $allExaminations->keyBy('id');

        $defaultExamination = $defaultExaminationId !== null
            ? ($examinationsById->get($defaultExaminationId))
            : null;

        $programsByCode = Program::query()
            ->get(['id', 'code'])
            ->keyBy(static fn (Program $program): string => strtoupper(trim($program->code)));

        $totalRows = 0;
        $importedCount = 0;
        $updatedCount = 0;
        $failedCount = 0;
        /** @var list<array{row: int, examination_number: ?string, message: string}> $errors */
        $errors = [];

        try {
            $rawHeaders = fgetcsv($stream, 0, ',', '"', '');

            if (! is_array($rawHeaders) || count($rawHeaders) === 0) {
                throw new InvalidArgumentException('The CSV file is empty or missing a header row.');
            }

            $headers = $this->normalizeHeaders($rawHeaders);

            if (! in_array('examination_number', $headers, true) || ! in_array('status', $headers, true)) {
                throw new InvalidArgumentException(
                    'CSV must include at least "examination_number" and "status" columns.'
                );
            }

            if ($defaultExamination === null && ! in_array('examination_code', $headers, true) && ! in_array('examination_id', $headers, true)) {
                throw new InvalidArgumentException(
                    'Provide an "examination_id" parameter or include an "examination_code" column in the CSV.'
                );
            }

            $rowNumber = 1;
            $chunkSize = max(1, (int) config('pupverify.csv_import.chunk_size', 250));
            $pendingChunk = [];

            while (($rawRow = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                $rowNumber++;

                if ($this->isEmptyRow($rawRow)) {
                    continue;
                }

                $totalRows++;
                $pendingChunk[] = [
                    'row_number' => $rowNumber,
                    'data' => $this->combineRow($headers, $rawRow),
                ];

                if (count($pendingChunk) >= $chunkSize) {
                    $this->processChunk(
                        $pendingChunk,
                        $actor,
                        $defaultExamination,
                        $examinationsByCode->all(),
                        $examinationsById->all(),
                        $programsByCode->all(),
                        $importedCount,
                        $updatedCount,
                        $failedCount,
                        $errors,
                    );
                    $pendingChunk = [];
                }
            }

            if (count($pendingChunk) > 0) {
                $this->processChunk(
                    $pendingChunk,
                    $actor,
                    $defaultExamination,
                    $examinationsByCode->all(),
                    $examinationsById->all(),
                    $programsByCode->all(),
                    $importedCount,
                    $updatedCount,
                    $failedCount,
                    $errors,
                );
            }

            if ($totalRows === 0) {
                throw new InvalidArgumentException('The CSV file contains no data rows.');
            }
        } finally {
            fclose($stream);
        }

        $status = match (true) {
            $failedCount > 0 && ($importedCount + $updatedCount) === 0 => 'failed',
            $failedCount > 0 => 'completed_with_errors',
            default => 'completed',
        };

        $importRecord = ResultImport::create([
            'examination_id' => $defaultExamination?->id,
            'imported_by' => $actor->id,
            'original_filename' => $file->getClientOriginalName(),
            'stored_disk' => $disk,
            'stored_path' => $storedPath,
            'status' => $status,
            'total_rows' => $totalRows,
            'imported_count' => $importedCount,
            'updated_count' => $updatedCount,
            'failed_count' => $failedCount,
            'errors' => count($errors) > 0 ? $errors : null,
        ]);

        if (($importedCount + $updatedCount) > 0) {
            $this->cacheService->invalidateAllResults();
            $this->cacheService->invalidateDashboardStats();
        }

        return $importRecord;
    }

    /**
     * @param  list<array{row_number: int, data: array<string, string>}>  $chunk
     * @param  array<string, Examination>  $examinationsByCode
     * @param  array<int, Examination>  $examinationsById
     * @param  array<string, Program>  $programsByCode
     * @param  list<array{row: int, examination_number: ?string, message: string}>  $errors
     */
    private function processChunk(
        array $chunk,
        User $actor,
        ?Examination $defaultExamination,
        array $examinationsByCode,
        array $examinationsById,
        array $programsByCode,
        int &$importedCount,
        int &$updatedCount,
        int &$failedCount,
        array &$errors,
    ): void {
        $examNumbers = array_values(array_filter(array_map(
            static fn (array $item): string => strtolower(trim($item['data']['examination_number'] ?? '')),
            $chunk,
        )));

        $existingApplicants = Applicant::withTrashed()
            ->whereIn(DB::raw('LOWER(examination_number)'), $examNumbers)
            ->get()
            ->keyBy(static fn (Applicant $applicant): string => strtolower(trim($applicant->examination_number)));

        foreach ($chunk as $entry) {
            $rowNumber = $entry['row_number'];
            $row = $entry['data'];
            $examNumber = trim($row['examination_number'] ?? '');

            try {
                if ($examNumber === '') {
                    throw new InvalidArgumentException('Missing examination_number.');
                }

                $status = strtoupper(trim($row['status'] ?? ''));
                if (! in_array($status, ExaminationResult::STATUSES, true)) {
                    throw new InvalidArgumentException(sprintf(
                        'Invalid status "%s". Allowed values: %s.',
                        $status,
                        implode(', ', ExaminationResult::STATUSES)
                    ));
                }

                $examination = $this->resolveExamination($row, $defaultExamination, $examinationsByCode, $examinationsById);
                if ($examination === null) {
                    throw new InvalidArgumentException('Examination not found for row.');
                }

                $program = $this->resolveProgram($row, $programsByCode);
                $score = $this->parseScore($row['pupcet_total_score'] ?? $row['score'] ?? null);
                $releasedAt = $this->parseReleasedAt($row['released_at'] ?? null, $status);

                $applicantKey = strtolower($examNumber);
                /** @var Applicant|null $applicant */
                $applicant = $existingApplicants->get($applicantKey);

                if ($applicant !== null && $applicant->trashed()) {
                    throw new InvalidArgumentException(sprintf(
                        'Applicant "%s" is archived/deleted and cannot be updated via CSV import.',
                        $examNumber
                    ));
                }

                $isNew = DB::transaction(function () use (
                    &$applicant,
                    &$existingApplicants,
                    $applicantKey,
                    $examNumber,
                    $row,
                    $examination,
                    $program,
                    $status,
                    $score,
                    $actor,
                    $releasedAt,
                ): bool {
                    if ($applicant === null) {
                        $applicant = $this->createApplicantFromRow($examNumber, $row, $examination);
                        $existingApplicants->put($applicantKey, $applicant);
                    }

                    $result = ExaminationResult::query()->firstOrNew([
                        'applicant_id' => $applicant->id,
                        'examination_id' => $examination->id,
                    ]);

                    $created = ! $result->exists;

                    $result->fill([
                        'program_id' => $program?->id,
                        'status' => $status,
                        'pupcet_total_score' => $score,
                        'remarks' => ($row['remarks'] ?? '') !== '' ? trim($row['remarks']) : null,
                        'verified_by' => $actor->id,
                        'released_at' => $releasedAt,
                    ]);
                    $result->save();

                    return $created;
                });

                if ($isNew) {
                    $importedCount++;
                } else {
                    $updatedCount++;
                }
            } catch (Throwable $exception) {
                $failedCount++;
                if (count($errors) < self::MAX_STORED_ERRORS) {
                    $errors[] = [
                        'row' => $rowNumber,
                        'examination_number' => $examNumber !== '' ? $examNumber : null,
                        'message' => $exception->getMessage(),
                    ];
                }
            }
        }
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, Examination>  $examinationsByCode
     * @param  array<int, Examination>  $examinationsById
     */
    private function resolveExamination(
        array $row,
        ?Examination $defaultExamination,
        array $examinationsByCode,
        array $examinationsById,
    ): ?Examination {
        $examCode = strtoupper(trim($row['examination_code'] ?? ''));

        if ($examCode !== '') {
            return $examinationsByCode[$examCode] ?? null;
        }

        if (($row['examination_id'] ?? '') !== '' && ctype_digit(trim($row['examination_id']))) {
            return $examinationsById[(int) trim($row['examination_id'])] ?? null;
        }

        return $defaultExamination;
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, Program>  $programsByCode
     */
    private function resolveProgram(array $row, array $programsByCode): ?Program
    {
        $programCode = strtoupper(trim($row['program_code'] ?? ''));

        if ($programCode === '') {
            return null;
        }

        if (! isset($programsByCode[$programCode])) {
            throw new InvalidArgumentException(sprintf('Unknown program_code "%s".', $programCode));
        }

        return $programsByCode[$programCode];
    }

    private function parseScore(?string $rawScore): ?float
    {
        if ($rawScore === null || trim($rawScore) === '') {
            return null;
        }

        if (! is_numeric($rawScore)) {
            throw new InvalidArgumentException(sprintf('Invalid numeric score "%s".', $rawScore));
        }

        $score = (float) $rawScore;

        if ($score < 0 || $score > 100) {
            throw new InvalidArgumentException(sprintf('Score "%s" must be between 0 and 100.', $rawScore));
        }

        return round($score, 2);
    }

    private function parseReleasedAt(?string $rawDate, string $status): ?CarbonImmutable
    {
        if ($rawDate !== null && trim($rawDate) !== '') {
            try {
                return CarbonImmutable::parse(trim($rawDate));
            } catch (Throwable) {
                throw new InvalidArgumentException(sprintf('Invalid released_at timestamp "%s".', $rawDate));
            }
        }

        return in_array($status, [ExaminationResult::STATUS_PASSED, ExaminationResult::STATUS_FAILED], true)
            ? CarbonImmutable::now()
            : null;
    }

    /**
     * @param  array<string, string>  $row
     */
    private function createApplicantFromRow(string $examNumber, array $row, Examination $examination): Applicant
    {
        $surname = trim($row['surname'] ?? '');
        $firstName = trim($row['first_name'] ?? '');
        $dateOfBirth = trim($row['date_of_birth'] ?? '');

        if ($surname === '' || $firstName === '' || $dateOfBirth === '') {
            throw new InvalidArgumentException(sprintf(
                'Applicant "%s" does not exist. Provide surname, first_name, and date_of_birth columns to auto-create.',
                $examNumber
            ));
        }

        if (! QueryHelper::isValidDate($dateOfBirth)) {
            throw new InvalidArgumentException(sprintf('Invalid date_of_birth "%s" (expected valid YYYY-MM-DD calendar date).', $dateOfBirth));
        }

        $referenceNumber = ($row['reference_number'] ?? '') !== '' ? trim($row['reference_number']) : null;
        if ($referenceNumber !== null && Applicant::withTrashed()->where('reference_number', $referenceNumber)->exists()) {
            throw new InvalidArgumentException(sprintf('Duplicate reference_number "%s".', $referenceNumber));
        }

        return Applicant::create([
            'examination_number' => $examNumber,
            'reference_number' => $referenceNumber,
            'surname' => $surname,
            'first_name' => $firstName,
            'middle_name' => ($row['middle_name'] ?? '') !== '' ? trim($row['middle_name']) : null,
            'suffix' => ($row['suffix'] ?? '') !== '' ? trim($row['suffix']) : null,
            'date_of_birth' => $dateOfBirth,
            'email' => ($row['email'] ?? '') !== '' ? trim($row['email']) : null,
            'shs_school' => ($row['shs_school'] ?? '') !== '' ? trim($row['shs_school']) : null,
            'strand' => ($row['strand'] ?? '') !== '' ? trim($row['strand']) : null,
            'school_year' => ($row['school_year'] ?? '') !== '' ? trim($row['school_year']) : $examination->school_year,
            'batch_number' => ($row['batch_number'] ?? '') !== '' ? trim($row['batch_number']) : $examination->batch_number,
        ]);
    }

    /**
     * @param  list<string|null>  $rawHeaders
     * @return list<string>
     */
    private function normalizeHeaders(array $rawHeaders): array
    {
        $normalized = [];

        foreach ($rawHeaders as $index => $header) {
            $value = (string) ($header ?? '');
            if ($index === 0) {
                $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
            }
            $value = strtolower(trim($value));
            $value = preg_replace('/[\s\-]+/', '_', $value) ?? $value;
            $normalized[] = $value;
        }

        return $normalized;
    }

    /**
     * @param  list<string|null>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if ($cell !== null && trim($cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<string|null>  $rawRow
     * @return array<string, string>
     */
    private function combineRow(array $headers, array $rawRow): array
    {
        $combined = [];

        foreach ($headers as $index => $header) {
            if ($header === '') {
                continue;
            }
            $combined[$header] = trim((string) ($rawRow[$index] ?? ''));
        }

        return $combined;
    }
}
