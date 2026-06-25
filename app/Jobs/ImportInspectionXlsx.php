<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use App\Models\{AuditCategory, OverallScore, QuestionResult, ReportCategory};
use Carbon\Carbon;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ImportInspectionXlsx implements ShouldQueue
{
    use Dispatchable, Queueable, SerializesModels;

    public function __construct(
        public string $type,
        public string $localPath,
        public string $filename
    ) {}

    public function handle(): void
    {
        // ✅ 1. Load spreadsheet with caching disabled to save memory
        $reader = IOFactory::createReaderForFile($this->localPath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($this->localPath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, false, false, false);

        // ✅ 2. Free spreadsheet from memory IMMEDIATELY
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $sheet, $reader);
        gc_collect_cycles();

        [$headerRow, $map] = $this->locateHeader($rows);
        if ($headerRow === null) {
            throw new \RuntimeException("Header not found in {$this->filename}");
        }

        \Log::info("Import {$this->filename}: type={$this->type}, columns=" . json_encode(array_keys($map)));

        $result = match ($this->type) {
            'overall' => $this->processOverall($rows, $headerRow, $map),
            'audit' => $this->processAudit($rows, $headerRow, $map),
            'report' => $this->processReport($rows, $headerRow, $map),
            'question' => $this->processQuestion($rows, $headerRow, $map),
            default => [],
        };

        // ✅ 3. Free rows array
        unset($rows);
        gc_collect_cycles();

        if (!empty($result)) {
            $this->upsertByType($this->type, $result);
            \Log::info("Import {$this->filename}: inserted " . count($result) . " records");
        }

        // ✅ 4. Free result
        unset($result);
        gc_collect_cycles();

        @unlink($this->localPath);
    }

    private function processOverall(array $rows, int $headerRow, array $map): array
    {
        $grouped = [];
        for ($r = $headerRow + 1; $r < count($rows); $r++) {
            $row = $rows[$r];
            if ($this->rowEmpty($row)) continue;

            $common = $this->common($row, $map);
            $key = $common['audit_result_id'] . '_' . $common['location_id'];

            if (!isset($grouped[$key])) {
                $grouped[$key] = $common + ['score_avg_pct' => null, 'score_pct' => null];
            }

            $metric = $this->getMetricValue($row, $map);
            $value = $this->getDataValue($row, $map);
            if ($metric === null || $value === null) continue;

            $metricLower = strtolower($metric);
            if (str_contains($metricLower, 'avg')) {
                $grouped[$key]['score_avg_pct'] = $this->pct($value);
            } elseif (str_contains($metricLower, 'earned') || str_contains($metricLower, 'possible') || str_contains($metricLower, 'score')) {
                $grouped[$key]['score_pct'] = $this->pct($value);
            }
        }

        return array_map(fn($r) => [...$r, 'created_at' => now(), 'updated_at' => now()], $grouped);
    }

    private function processAudit(array $rows, int $headerRow, array $map): array
    {
        $grouped = [];
        for ($r = $headerRow + 1; $r < count($rows); $r++) {
            $row = $rows[$r];
            if ($this->rowEmpty($row)) continue;

            $common = $this->common($row, $map);
            $category = $this->getCategoryValue($row, $map);
            if ($category === null) continue;

            $key = $common['audit_result_id'] . '_' . $common['location_id'] . '_' . $category;
            
            if (!isset($grouped[$key])) {
                $grouped[$key] = $common + [
                    'category_name' => $category,
                    'points_possible' => null, // ✅ ONLY keep what you need
                ];
            }

            $metric = $this->getMetricValue($row, $map);
            $value = $this->getDataValue($row, $map);
            if ($metric === null || $value === null) continue;

            $metricLower = strtolower($metric);

            // ✅ ONLY keep points_possible logic, remove score_pct and points_earned
            if (str_contains($metricLower, 'possible')) {
                $grouped[$key]['points_possible'] = $this->num($value);
            }
        }

        return array_map(fn($r) => [...$r, 'created_at' => now(), 'updated_at' => now()], $grouped);
    }

    private function processReport(array $rows, int $headerRow, array $map): array
    {
        $grouped = [];
        for ($r = $headerRow + 1; $r < count($rows); $r++) {
            $row = $rows[$r];
            if ($this->rowEmpty($row)) continue;

            $common = $this->common($row, $map);
            $category = $this->getCategoryValue($row, $map);
            if ($category === null) continue;

            $key = $common['audit_result_id'] . '_' . $common['location_id'] . '_' . $category;
            if (!isset($grouped[$key])) {
                $grouped[$key] = $common + ['category_name' => $category, 'score_pct' => null];
            }

            $metric = $this->getMetricValue($row, $map);
            $value = $this->getDataValue($row, $map);
            if ($metric === null || $value === null) continue;

            $metricLower = strtolower($metric);
            if (str_contains($metricLower, 'score') || str_contains($metricLower, '%') || str_contains($metricLower, 'earned')) {
                $grouped[$key]['score_pct'] = $this->pct($value);
            }
        }

        return array_map(fn($r) => [...$r, 'created_at' => now(), 'updated_at' => now()], $grouped);
    }

    private function processQuestion(array $rows, int $headerRow, array $map): array
    {
        $results = [];
        $chunks = [];  // ✅ Process in small chunks to save memory

        for ($r = $headerRow + 1; $r < count($rows); $r++) {
            $row = $rows[$r];
            if ($this->rowEmpty($row)) continue;

            $common = $this->common($row, $map);
            if (!$common['audit_result_id'] || !$common['location_id']) continue;

            $questionText = (string) ($this->get($row, $map, 'question') ?? '');

            // ✅ Skip garbage rows (like "Enter the Franchise-Restaurant #:")
            if (stripos($questionText, 'enter the franchise') !== false) continue;
            if (empty(trim($questionText))) continue;

            $chunks[] = [
                ...$common,
                'question_text' => $questionText,
                'answer' => (string) ($this->get($row, $map, 'answer') ?? ''),
                'points_earned' => $this->num($this->get($row, $map, 'question points earned (sum)')),
                'points_possible' => $this->num($this->get($row, $map, 'question points possible (sum)')),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // ✅ Flush every 100 rows instead of accumulating everything
            if (count($chunks) >= 100) {
                $this->upsertQuestions($chunks);
                $results = array_merge($results, $chunks);
                $chunks = [];
                gc_collect_cycles();
            }
        }

        // Flush remaining
        if (!empty($chunks)) {
            $this->upsertQuestions($chunks);
            $results = array_merge($results, $chunks);
            unset($chunks);
        }

        return $results;
    }

    /* ---------- Column Detection ---------- */

    private function getMetricValue(array $row, array $map): ?string
    {
        $metric = $this->get($row, $map, 'metrics')
               ?? $this->get($row, $map, 'metric');
        return $metric ? trim((string) $metric) : null;
    }

    private function getDataValue(array $row, array $map): mixed
    {
        $lastIdx = -1;
        $knownColumns = ['metrics', 'metric', 'leaf category', 'report category name', 's: datetime'];

        foreach ($knownColumns as $col) {
            $colNorm = strtolower(trim(preg_replace('/\s+/', ' ', $col)));
            if (isset($map[$colNorm])) {
                $lastIdx = max($lastIdx, $map[$colNorm]);
            }
        }

        if ($lastIdx >= 0) {
            $dataIdx = $lastIdx + 1;
            if (isset($row[$dataIdx]) && $row[$dataIdx] !== null && trim((string)$row[$dataIdx]) !== '') {
                return $row[$dataIdx];
            }
        }
        return null;
    }

    private function getCategoryValue(array $row, array $map): ?string
    {
        $category = $this->get($row, $map, 'leaf category')
                 ?? $this->get($row, $map, 'report category name');
        return $category ? trim((string) $category) : null;
    }

    /* ---------- Database Upsert ---------- */

    private function upsertByType(string $type, array $records): void
    {
        $chunks = array_chunk($records, 200);
        foreach ($chunks as $chunk) {
            match ($type) {
                'overall' => OverallScore::upsert($chunk, ['audit_result_id', 'location_id', 'form_id'], ['submitted_at', 'score_avg_pct', 'score_pct', 'updated_at']),
                
                // ✅ REMOVE score_pct and points_earned FROM HERE:
                'audit' => AuditCategory::upsert($chunk, ['audit_result_id', 'location_id', 'form_id', 'category_name'], ['submitted_at', 'points_possible', 'updated_at']),
                
                'report' => ReportCategory::upsert($chunk, ['audit_result_id', 'location_id', 'form_id', 'category_name'], ['submitted_at', 'score_pct', 'updated_at']),
                default => null,
            };
            unset($chunk);
            gc_collect_cycles();
        }
    }
    private function upsertQuestions(array $records): void
    {
        QuestionResult::upsert(
            $records,
            ['audit_result_id', 'location_id', 'form_id', 'question_text'],
            ['submitted_at', 'answer', 'points_earned', 'points_possible', 'updated_at']
        );
    }

    /* ---------- Helpers ---------- */

    private function locateHeader(array $rows): array
    {
        $norm = fn($s) => strtolower(trim(preg_replace('/\s+/', ' ', (string) $s)));
        $requiredColumns = ['audit result id', 'location id'];

        for ($i = 0; $i < min(30, count($rows)); $i++) {
            $hits = [];
            foreach ($rows[$i] as $idx => $cell) {
                $key = $norm($cell);
                if ($key !== '') $hits[$key] = $idx;
            }
            $found = 0;
            foreach ($requiredColumns as $req) {
                if (array_key_exists($req, $hits)) $found++;
            }
            if ($found >= 2) return [$i, $hits];
        }
        return [null, []];
    }

    private function get(array $row, array $map, string $label): mixed
    {
        $label = strtolower(trim(preg_replace('/\s+/', ' ', $label)));
        if (!array_key_exists($label, $map)) return null;
        return $row[$map[$label]] ?? null;
    }

    private function common(array $row, array $map): array
    {
        $audit = $this->num($this->get($row, $map, 'audit result id'));
        $loc = (string) ($this->get($row, $map, 'location id') ?? '');
        $form = (string) ($this->get($row, $map, 'form id') ?? '');
        $submitted = $this->get($row, $map, 's: datetime');

        if (is_numeric($submitted)) {
            $submitted = Carbon::createFromTimestamp(ExcelDate::excelToTimestamp($submitted));
        } elseif ($submitted) {
            $submitted = Carbon::parse($submitted);
        } else {
            $submitted = null;
        }

        return [
            'audit_result_id' => (int)$audit,
            'location_id' => $loc,
            'form_id' => $form ?: null,
            'submitted_at' => $submitted,
        ];
    }

    private function pct(mixed $v): ?float
    {
        if ($v === null || $v === '') return null;
        $s = trim((string)$v);
        $s = str_ends_with($s, '%') ? substr($s, 0, -1) : $s;
        return is_numeric($s) ? (float)$s : null;
    }

    private function num(mixed $v): ?float
    {
        if ($v === null || $v === '') return null;
        return is_numeric($v) ? (float)$v : null;
    }

    private function rowEmpty(array $row): bool
    {
        foreach ($row as $c) {
            if ($c !== null && trim((string)$c) !== '') return false;
        }
        return true;
    }
}