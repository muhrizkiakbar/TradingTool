<?php

namespace App\Services;

use App\Models\GvzHistory;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Parses GVZ CSV files (Cboe or TradingView exports, with or without headers) and skips duplicate dates.
 */
class GvzCsvImporter
{
    public function import(UploadedFile $file): array
    {
        $content = file_get_contents($file->getRealPath());
        if ($content === false || trim($content) === '') {
            throw ValidationException::withMessages([
                'file' => ['File CSV kosong atau tidak dapat dibaca.'],
            ]);
        }

        $parsed = $this->parseCsv($content);

        if ($parsed['rows'] === []) {
            throw ValidationException::withMessages([
                'file' => ['Tidak ada baris tanggal dan nilai GVZ yang valid di file CSV.'],
            ]);
        }

        $candidateDates = array_keys($parsed['rows']);
        $existingDates = [];

        foreach (array_chunk($candidateDates, 500) as $dateChunk) {
            $found = GvzHistory::query()
                ->whereIn('market_date', $dateChunk)
                ->pluck('market_date')
                ->map(fn ($date) => $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : (string) $date)
                ->all();

            foreach ($found as $existingDate) {
                $existingDates[$existingDate] = true;
            }
        }

        $now = now()->utc()->format('Y-m-d H:i:s');
        $toInsert = [];
        $skippedDb = 0;

        foreach ($parsed['rows'] as $marketDate => $gvzValue) {
            if (isset($existingDates[$marketDate])) {
                $skippedDb++;
                continue;
            }

            $toInsert[] = [
                'market_date' => $marketDate,
                'gvz_value' => $gvzValue,
                'source' => 'csv',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $inserted = 0;
        foreach (array_chunk($toInsert, 100) as $chunk) {
            $inserted += GvzHistory::query()->insertOrIgnore($chunk);
        }

        $totalSkipped = $parsed['intra_file_duplicates'] + $skippedDb;

        return [
            'inserted' => $inserted,
            'skipped' => $totalSkipped,
            'invalid' => $parsed['invalid'],
            'total_parsed' => count($parsed['rows']),
        ];
    }

    /**
     * @return array{rows: array<string, float>, intra_file_duplicates: int, invalid: int}
     */
    private function parseCsv(string $content): array
    {
        $clean = ltrim($content, "\xEF\xBB\xBF");
        $lines = preg_split('/\r\n|\r|\n/', trim($clean));
        if (! is_array($lines) || $lines === []) {
            return ['rows' => [], 'intra_file_duplicates' => 0, 'invalid' => 0];
        }

        $delimiter = $this->detectDelimiter($lines[0]);
        $firstCols = str_getcsv($lines[0], $delimiter, escape: '');
        [$dateIdx, $valueIdx, $hasHeader] = $this->detectColumns($firstCols);

        if ($hasHeader) {
            array_shift($lines);
        }

        $rows = [];
        $intraDuplicates = 0;
        $invalid = 0;

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }

            $cols = str_getcsv($line, $delimiter, escape: '');
            $rawDate = isset($cols[$dateIdx]) ? trim((string) $cols[$dateIdx]) : '';
            $rawValue = isset($cols[$valueIdx]) ? trim((string) $cols[$valueIdx]) : '';

            if ($delimiter === ';') {
                $rawValue = str_replace(',', '.', $rawValue);
            }

            $isoDate = $this->parseDate($rawDate);
            if ($isoDate === null || ! is_numeric($rawValue) || ! is_finite((float) $rawValue)) {
                $invalid++;
                continue;
            }

            $numericValue = (float) $rawValue;
            if ($numericValue <= 0 || $numericValue > 1000) {
                $invalid++;
                continue;
            }

            if (isset($rows[$isoDate])) {
                $intraDuplicates++;
                continue;
            }

            $rows[$isoDate] = $numericValue;
        }

        return [
            'rows' => $rows,
            'intra_file_duplicates' => $intraDuplicates,
            'invalid' => $invalid,
        ];
    }

    private function detectDelimiter(string $sampleLine): string
    {
        return substr_count($sampleLine, ';') > substr_count($sampleLine, ',') ? ';' : ',';
    }

    /**
     * Supports headered Cboe (`DATE,GVZ`), TradingView (`time,...,close`), and headerless 2-column CSV.
     *
     * @param  array<int, string|null>  $firstCols
     * @return array{0: int, 1: int, 2: bool}
     */
    private function detectColumns(array $firstCols): array
    {
        $normalized = array_map(fn ($col) => strtolower(trim((string) $col)), $firstCols);

        $dateIdx = $this->findColumnIndex($normalized, ['date', 'time', 'tanggal']);
        $valueIdx = $this->findColumnIndex($normalized, ['gvz', 'close', 'value', 'nilai']);

        if ($dateIdx !== null && $valueIdx !== null) {
            return [$dateIdx, $valueIdx, true];
        }

        $firstText = $normalized[0] ?? '';
        if ($firstText !== '' && preg_match('/[a-z]/i', $firstText) === 1) {
            return [0, count($normalized) > 4 ? 4 : 1, true];
        }

        return [0, 1, false];
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, string>  $candidates
     */
    private function findColumnIndex(array $headers, array $candidates): ?int
    {
        foreach ($candidates as $candidate) {
            $idx = array_search($candidate, $headers, true);
            if ($idx !== false) {
                return (int) $idx;
            }
        }

        return null;
    }

    private function parseDate(string $raw): ?string
    {
        if ($raw === '') {
            return null;
        }

        if (is_numeric($raw) && (float) $raw > 100000000) {
            $seconds = (float) $raw > 100000000000 ? (int) floor(((float) $raw) / 1000) : (int) $raw;

            return CarbonImmutable::createFromTimestampUTC($seconds)
                ->setTimezone('America/New_York')
                ->format('Y-m-d');
        }

        foreach (['!m/d/Y', '!n/j/Y', '!Y-m-d', '!d/m/Y', '!j/n/Y'] as $format) {
            $parsed = \DateTimeImmutable::createFromFormat($format, $raw);
            if ($parsed && $parsed->format(ltrim($format, '!')) === $raw) {
                return $parsed->format('Y-m-d');
            }
        }

        return null;
    }
}
