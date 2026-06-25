<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\SftpFallback;
use App\Jobs\ImportInspectionXlsx;
use App\Models\ProcessedFile;
use Carbon\Carbon;

class SyncInspections extends Command
{
    protected $signature = 'inspections:sync {--force}';
    protected $description = 'Fetch inspection XLSX files from SFTP and import them';

    public function __construct(protected SftpFallback $sftpFallback)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        ini_set('memory_limit', '512M');

        $this->warn('Establishing SFTP connection...');

        try {
            $files = $this->sftpFallback->listFiles('');
        } catch (\Throwable $e) {
            $this->error('SFTP connection failed: ' . $e->getMessage());
            return;
        }

        if (empty($files)) {
            $this->info('No XLSC files found on SFTP.');
            return;
        }

        $this->info('Found ' . count($files) . ' file(s) on SFTP.');
        $this->newLine();

        $imported = 0;
        $skipped = 0;
        $errors = 0;
        $total = count($files);
        $force = $this->option('force');

        $localDir = storage_path('app/inspections');
        if (!is_dir($localDir)) mkdir($localDir, 0755, true);

        $remoteBase = rtrim(config('filesystems.disks.inspections_sftp.root', '/'));

        foreach ($files as $i => $file) {
            $filename = $file['name'];
            $remoteMtime = $file['mtime'];
            $remoteDate = $remoteMtime ? Carbon::createFromTimestamp($remoteMtime) : now();

            $processed = ProcessedFile::where('filename', $filename)->first();

            if (!$force && $processed && $processed->remote_last_modified && $processed->remote_last_modified->eq($remoteDate)) {
                $this->warn("  ⤷ Skipped (unchanged)");
                $skipped++;
                continue;
            }

            $mem = round(memory_get_usage(true) / 1024 / 1024, 1);
            $this->line("[" . ($i + 1) . "/{$total}] {$filename} ({$mem}MB)");

            try {
                $type = match (true) {
                    stripos($filename, 'overall') !== false => 'overall',
                    stripos($filename, 'question') !== false => 'question',
                    stripos($filename, 'report') !== false => 'report',
                    stripos($filename, 'audit') !== false => 'audit',
                    default => null,
                };

                if ($type === null) {
                    $this->warn("  ⤷ Skipped (unknown type)");
                    $skipped++;
                    continue;
                }

                $remotePath = $remoteBase . '/' . $filename;
                $safeName = str_replace([' ', ':'], '_', $filename); // ✅ FIXED COMMA HERE
                $localPath = $localDir . '/' . $safeName;

                $this->sftpFallback->downloadFile($remotePath, $localPath);

                ImportInspectionXlsx::dispatchSync($type, $localPath, $filename);

                ProcessedFile::updateOrCreate(
                    ['filename' => $filename],
                    [
                        'type' => $type,
                        'fingerprint' => null,
                        'remote_last_modified' => $remoteDate,
                    ]
                );

                $label = $processed ? 'Updated' : 'Imported';
                $this->info("  ⤷ {$label} as: {$type}");
                $imported++;

            } catch (\Throwable $e) {
                $this->error("  ⤷ Error: " . $this->shortError($e->getMessage()));
                $errors++;
            } finally {
                if (isset($localPath) && file_exists($localPath)) {
                    @unlink($localPath);
                }
            }

            unset($file);
            gc_collect_cycles();
        }

        $this->newLine();
        $mem = round(memory_get_usage(true) / 1024 / 1024, 1);
        $this->info("✅ Done: {$imported} new/updated, {$skipped} skipped (unchanged), {$errors} errors ({$mem}MB)");
    }

    private function shortError(string $msg): string
    {
        return strlen($msg) > 100 ? substr($msg, 0, 100) . '...' : $msg;
    }
}
 
// namespace App\Console\Commands;

// use Illuminate\Console\Command;
// use App\Services\SftpFallback;
// use App\Jobs\ImportInspectionXlsx;
// use App\Models\ProcessedFile;
// use Carbon\Carbon;

// class SyncInspections extends Command
// {
//     protected $signature = 'inspections:sync {--force}';
//     protected $description = 'Fetch inspection XLSX files from SFTP and import them';

//     public function __construct(protected SftpFallback $sftpFallback)
//     {
//         parent::__construct();
//     }

//     public function handle(): void
//     {
//         ini_set('memory_limit', '512M');

//         $this->warn('Establishing SFTP connection...');

//         try {
//             $files = $this->sftpFallback->fetchXlsx('');
//         } catch (\Throwable $e) {
//             $this->error('SFTP connection failed: ' . $e->getMessage());
//             return;
//         }

//         if (empty($files)) {
//             $this->info('No XLSX files found on SFTP.');
//             return;
//         }

//         $this->info('Found ' . count($files) . ' file(s) on SFTP.');
//         $this->newLine();

//         $imported = 0;
//         $skipped = 0;
//         $errors = 0;
//         $total = count($files);
//         $force = $this->option('force'); // --force to re-download everything

//         foreach ($files as $i => $file) {
//             $filename = $file['name'];
//             $localPath = $file['local'];
//             $remoteMtime = $file['mtime'];

//             $mem = round(memory_get_usage(true) / 1024 / 1024, 1);
//             $this->line("[" . ($i + 1) . "/{$total}] {$filename} ({$mem}MB)");

//             try {
//                 // 1. Determine type
//                 $type = match (true) {
//                     stripos($filename, 'overall') !== false => 'overall',
//                     stripos($filename, 'question') !== false => 'question',
//                     stripos($filename, 'report') !== false => 'report',
//                     stripos($filename, 'audit') !== false => 'audit',
//                     default => null,
//                 };

//                 if ($type === null) {
//                     $this->warn("  ⤷ Skipped (unknown type)");
//                     $skipped++;
//                     continue;
//                 }

//                 // 2. Check if file was already processed
//                 $processed = ProcessedFile::where('filename', $filename)->first();
//                 $remoteDate = $remoteMtime ? Carbon::createFromTimestamp($remoteMtime) : now();

//                 if (!$force && $processed && $processed->remote_last_modified && $processed->remote_last_modified->eq($remoteDate)) {
//                     $this->warn("  ⤷ Skipped (unchanged)");
//                     $skipped++;
//                     continue;
//                 }

//                 // 3. New or modified -> Import
//                 ImportInspectionXlsx::dispatchSync($type, $localPath, $filename);

//                 // 4. Save to processed_files table
//                 ProcessedFile::updateOrCreate(
//                 ['filename' => $filename],
//                 [
//                     'type' => $type,
//                     'fingerprint' => null,
//                     'remote_last_modified' => $remoteDate,
//                 ]
//             );

//                 $label = $processed ? 'Updated' : 'Imported';
//                 $this->info("  ⤷ {$label} as: {$type}");
//                 $imported++;

//             } catch (\Throwable $e) {
//                 $this->error("  ⤷ Error: " . $this->shortError($e->getMessage()));
//                 $errors++;
//             } finally {
//                 // Always delete local file
//                 if (file_exists($localPath)) {
//                     @unlink($localPath);
//                 }
//             }

//             unset($file);
//             gc_collect_cycles();
//         }

//         $this->newLine();
//         $mem = round(memory_get_usage(true) / 1024 / 1024, 1);
//         $this->info("✅ Done: {$imported} new/updated, {$skipped} skipped (unchanged), {$errors} errors ({$mem}MB)");
//     }

//     private function shortError(string $msg): string
//     {
//         return strlen($msg) > 100 ? substr($msg, 0, 100) . '...' : $msg;
//     }
// }

 