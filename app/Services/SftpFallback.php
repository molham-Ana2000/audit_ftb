<?php
 
namespace App\Services;

use phpseclib3\Net\SFTP;

class SftpFallback
{
    private ?SFTP $sftp = null;
    private string $root;

    public function __construct()
    {
        // Only get the root path here. DO NOT connect yet!
        $this->root = rtrim(config('filesystems.disks.inspections_sftp.root', '/'), '/');
    }

    /**
     * Lazy connection - only connects the very first time you list or download
     */
    private function connect(): void
    {
        if ($this->sftp !== null) {
            return; // Already connected
        }

        $host = config('filesystems.disks.inspections_sftp.host');
        $port = (int) config('filesystems.disks.inspections_sftp.port', 22);
        
        // ✅ FIXED TYPO HERE: was "filesystemswebs"
        $user = config('filesystems.disks.inspections_sftp.username'); 
        $pass = config('filesystems.disks.inspections_sftp.password');

        $this->sftp = new SFTP($host, $port, 30);
        
        if (! $this->sftp->login($user, $pass)) {
            throw new \RuntimeException('SFTP login failed');
        }
    }

    public function listFiles(string $subdir): array
    {
        $this->connect(); // <--- Connects right before doing work

        $dir = $this->root . '/' . trim($subdir, '/');

        if (! $this->sftp->chdir($dir)) {
            throw new \RuntimeException("Cannot cd to {$dir}");
        }

        $raw = $this->sftp->rawlist('.', false);
        if ($raw === false) return [];

        $files = [];
        foreach ($raw as $name => $info) {
            if ($name === '.' || $name === '..') continue;
            if (preg_match('/\.xlsx$/i', $name)) {
                $files[] = [
                    'name' => $name,
                    'mtime' => $info['mtime'] ?? null,
                ];
            }
        }

        return $files;
    }

    public function downloadFile(string $remotePath, string $localPath): bool
    {
        $this->connect(); // <--- Connects right before doing work

        $tmpPath = $localPath . '.tmp';
        if (!$this->sftp->get($remotePath, $tmpPath)) {
            return false;
        }
        return rename($tmpPath, $localPath);
    }
}

// namespace App\Services;

// use phpseclib3\Net\SFTP;


// class SftpFallback
// {
//     private SFTP $sftp;
//     private string $root;

//     public function __construct()
//     {
//         $host = config('filesystems.disks.inspections_sftp.host');
//         $port = (int) config('filesystems.disks.inspections_sftp.port', 22);
//         $user = config('filesystems.disks.inspections_sftp.username');
//         $pass = config('filesystems.disks.inspections_sftp.password');
//         $this->root = rtrim(config('filesystems.disks.inspections_sftp.root'), '/');

//         $this->sftp = new SFTP($host, $port, 30);
//         if (! $this->sftp->login($user, $pass)) {
//             throw new \RuntimeException('SFTP login failed');
//         }
//     }

//     /**
//      * Download all XLSX files from SFTP to local storage
//      */
//     public function fetchXlsx(string $subdir): array
//     {
//         $dir = $this->root . '/' . trim($subdir, '/'); 

//         if (! $this->sftp->chdir($dir)) {
//             throw new \RuntimeException("Cannot cd to {$dir}");
//         }

//         $raw = $this->sftp->rawlist('.', false); 
//         if ($raw === false) return [];

//         $files = [];
//         foreach ($raw as $name => $info) {
//             if ($name === '.' || $name === '..') continue;
//             if (preg_match('/\.xlsx$/i', $name)) {
//                 $files[] = ['name' => $name, 'mtime' => $info['mtime'] ?? null];
//             }
//         }

//         // ✅ Ensure directory exists ONCE before the loop
//         $localDir = storage_path('app/inspections');
//         if (!is_dir($localDir)) {
//             mkdir($localDir, 0775, true);
//         }

//         $locals = [];
//         foreach ($files as $f) {
//             $remote = $dir . '/' . $f['name'];
            
//             // ✅ Safe filename for Windows (no spaces or colons)
//             $safeName = str_replace([' ', ':'], '_', $f['name']);
//             $localPath  = $localDir . '/' . $safeName;
//             $tmpPath    = $localPath . '.tmp';

//             // ✅ Download to a .tmp file first (prevents Windows lock errors)
//             if (! $this->sftp->get($remote, $tmpPath)) {
//                 continue;
//             }

//             // ✅ Rename .tmp to real file
//             rename($tmpPath, $localPath);
            
//             $locals[] = [
//                 'name'  => $f['name'],    // Original name for type detection
//                 'local' => $localPath,    // Safe local path
//                 'mtime' => $f['mtime'],
//             ];
//         }

//         return $locals;
//     }
// }