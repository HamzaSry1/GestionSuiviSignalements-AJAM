<?php

namespace App\Services;

use App\Models\Report;
use App\Models\ReportOutcome;
use App\Models\SpreadsheetSubmission;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Turns the grid of a submitted spreadsheet into report records: every filled
 * row below the header row becomes one row of the reports table.
 */
class ReportExtractor
{
    /**
     * Report fields and the column headers they are read from (Arabic first, then French).
     *
     * @var array<string, list<string>>
     */
    public const FIELDS = [
        'outcome' => ['المآل المقترح تخصيصه للشكاية', 'Suite proposée'],
        'reference' => ['مراجع الشكاية', 'Référence'],
        'received_on' => ['تاريخ التوصل بها', 'Date de réception'],
        'subject' => ['موضوع الشكاية', 'Objet'],
        'concerned_body' => ['الجهاز المعني بها', 'Organisme concerné'],
    ];

    /**
     * Replace the reports of a submission with those found in its cells.
     *
     * @return int number of reports stored
     */
    public function store(SpreadsheetSubmission $submission): int
    {
        $rows = $this->extract($submission->cells ?? []);

        DB::transaction(function () use ($submission, $rows): void {
            $submission->reports()->delete();

            $outcomeIds = [];
            $now = now();
            $records = [];
            foreach ($rows as $row) {
                $outcomeId = null;
                if ($row['outcome'] !== null) {
                    $outcomeId = $outcomeIds[$row['outcome']] ??= ReportOutcome::query()->firstOrCreate(['label' => $row['outcome']])->id;
                }

                $records[] = [
                    'spreadsheet_submission_id' => $submission->id,
                    'row_number' => $row['row_number'],
                    'report_outcome_id' => $outcomeId,
                    'reference' => $row['reference'] === null ? null : Str::limit($row['reference'], 250, ''),
                    'received_on' => $row['received_on'],
                    'subject' => $row['subject'],
                    'concerned_body' => $row['concerned_body'],
                    'values' => json_encode($row['values'], JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // One insert per 200 rows instead of one per row (a 2,000-row grid: 10 queries instead of 2,000).
            foreach (array_chunk($records, 200) as $chunk) {
                Report::query()->insert($chunk);
            }
        });

        return count($rows);
    }

    /**
     * Read the reports of a grid. The header row is the first row holding one of
     * the known headers, or else the first filled row.
     *
     * @param  array<int, array<int, mixed>>  $cells
     * @return list<array{row_number: int, outcome: string|null, reference: string|null, received_on: string|null, subject: string|null, concerned_body: string|null, values: array<string, scalar|null>}>
     */
    public function extract(array $cells): array
    {
        $headerRow = $this->findHeaderRow($cells);
        if ($headerRow === null) {
            return [];
        }

        $headers = $this->headers($cells[$headerRow]);
        $columns = [];
        foreach (self::FIELDS as $field => $aliases) {
            $aliases = array_map(fn (string $alias): string => mb_strtolower($alias), $aliases);
            foreach ($headers as $column => $header) {
                if (in_array(mb_strtolower($header), $aliases, true)) {
                    $columns[$field] = $column;
                    break;
                }
            }
        }

        $reports = [];
        foreach ($cells as $index => $row) {
            if ($index <= $headerRow || ! $this->isFilled($row)) {
                continue;
            }

            $field = fn (string $name): ?string => isset($columns[$name]) ? $this->text($row[$columns[$name]] ?? null) : null;
            $values = [];
            foreach ($headers as $column => $header) {
                $values[$header] = $row[$column] ?? null;
            }

            $reports[] = [
                'row_number' => $index + 1,
                'outcome' => $field('outcome'),
                'reference' => $field('reference'),
                'received_on' => isset($columns['received_on']) ? $this->date($row[$columns['received_on']] ?? null) : null,
                'subject' => $field('subject'),
                'concerned_body' => $field('concerned_body'),
                'values' => $values,
            ];
        }

        return $reports;
    }

    /**
     * @param  array<int, array<int, mixed>>  $cells
     */
    private function findHeaderRow(array $cells): ?int
    {
        $known = array_map(fn (string $alias): string => mb_strtolower($alias), array_merge(...array_values(self::FIELDS)));
        foreach ($cells as $index => $row) {
            foreach ($row as $value) {
                if (in_array(mb_strtolower($this->text($value) ?? ''), $known, true)) {
                    return $index;
                }
            }
        }

        foreach ($cells as $index => $row) {
            if ($this->isFilled($row)) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Column headers keyed by column index; an empty header is named after its column letter.
     *
     * @param  array<int, mixed>  $row
     * @return array<int, string>
     */
    private function headers(array $row): array
    {
        $headers = [];
        foreach ($row as $column => $value) {
            $header = $this->text($value) ?? $this->columnLetter($column);
            while (in_array($header, $headers, true)) {
                $header .= ' ('.$this->columnLetter($column).')';
            }
            $headers[$column] = $header;
        }

        return $headers;
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function isFilled(array $row): bool
    {
        foreach ($row as $value) {
            if ($this->text($value) !== null) {
                return true;
            }
        }

        return false;
    }

    private function text(mixed $value): ?string
    {
        if ($value === null || is_array($value)) {
            return null;
        }
        $text = trim(preg_replace('/\s+/u', ' ', (string) $value));

        return $text === '' ? null : $text;
    }

    /**
     * A date typed as dd/mm/yyyy, dd-mm-yyyy or yyyy-mm-dd, or an Excel day number.
     */
    private function date(mixed $value): ?string
    {
        $text = $this->text($value);
        if ($text === null) {
            return null;
        }
        if (is_numeric($text) && $text > 20000 && $text < 80000) {
            return Carbon::create(1899, 12, 30)->addDays((int) $text)->toDateString();
        }

        foreach (['d/m/Y', 'j/n/Y', 'd-m-Y', 'j-n-Y', 'Y-m-d'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $text);
                if ($date !== null && $date->format($format) === $text) {
                    return $date->toDateString();
                }
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    private function columnLetter(int $index): string
    {
        $letters = '';
        for ($index++; $index > 0; $index = intdiv($index - 1, 26)) {
            $letters = chr(65 + ($index - 1) % 26).$letters;
        }

        return $letters;
    }
}
