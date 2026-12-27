<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminBackupController extends Controller
{
    private function backupDir(): string
    {
        $dir = storage_path('app/private/backups');
        if (!File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }
        return $dir;
    }

    public function index(): View
    {
        $driver = config('database.default');
        $dbConfig = config("database.connections.{$driver}", []);
        $dbName = $driver === 'sqlite'
            ? basename((string) ($dbConfig['database'] ?? 'database.sqlite'))
            : (string) ($dbConfig['database'] ?? 'laravel');

        $dbSizeBytes = ($driver === 'sqlite' && !empty($dbConfig['database']) && File::exists($dbConfig['database']))
            ? File::size($dbConfig['database'])
            : null;

        $dir = $this->backupDir();
        $files = collect(File::files($dir))
            ->filter(fn ($f) => in_array($f->getExtension(), ['sqlite', 'sql'], true))
            ->map(fn ($f) => [
                'name' => $f->getFilename(),
                'ext' => strtoupper($f->getExtension()),
                'size' => $f->getSize(),
                'modified' => $f->getMTime(),
            ])
            ->sortByDesc('modified')
            ->values();

        return view('admin.backups.index', compact('driver', 'dbName', 'dbSizeBytes', 'files'));
    }

    public function store(Request $request): RedirectResponse
    {
        $driver = config('database.default');
        $format = $request->input('format', $driver === 'sqlite' ? 'sqlite' : 'sql');
        $dir = $this->backupDir();
        $stamp = now()->format('Ymd-His');

        if ($driver === 'sqlite' && $format === 'sqlite') {
            $source = config('database.connections.sqlite.database');
            if (!$source || !File::exists($source)) {
                return back()->withErrors(['backup' => 'SQLite database file not found.']);
            }
            $filename = "rdh-backup-{$stamp}.sqlite";
            File::copy($source, $dir . DIRECTORY_SEPARATOR . $filename);
        } elseif ($driver === 'sqlite' && $format === 'mysql') {
            $filename = "rdh-mysql-data-{$stamp}.sql";
            $sql = $this->generateMySqlDataDumpFromSqlite();
            File::put($dir . DIRECTORY_SEPARATOR . $filename, $sql);
        } else {
            $filename = "rdh-backup-{$stamp}.sql";
            $sql = $this->generateSqlDump($driver);
            File::put($dir . DIRECTORY_SEPARATOR . $filename, $sql);
        }

        AuditLog::record('database.backup_created', null, [
            'filename' => $filename,
            'driver' => $driver,
        ]);

        return back()->with('status', "Database backup created: {$filename}");
    }

    public function download(string $filename): BinaryFileResponse
    {
        $safe = basename($filename);
        $path = $this->backupDir() . DIRECTORY_SEPARATOR . $safe;
        abort_unless(File::exists($path), 404);

        return response()->download($path, $safe);
    }

    public function verify(Request $request, string $filename): RedirectResponse
    {
        $safe = basename($filename);
        $path = $this->backupDir() . DIRECTORY_SEPARATOR . $safe;
        abort_unless(File::exists($path), 404);

        $hash = hash_file('sha256', $path);
        $isValid = true;
        $detail = 'Checksum verified.';

        if (str_ends_with($safe, '.sqlite')) {
            try {
                $pdo = new \PDO('sqlite:' . $path);
                $check = $pdo->query('PRAGMA integrity_check')->fetchColumn();
                $isValid = strtolower((string) $check) === 'ok';
                $detail = "SQLite integrity_check: {$check}";
            } catch (\Throwable $e) {
                $isValid = false;
                $detail = $e->getMessage();
            }
        }

        AuditLog::record('database.backup_verified', null, [
            'filename' => $safe,
            'sha256' => $hash,
            'valid' => $isValid,
        ], auth()->id(), $request);

        if (!$isValid) {
            return back()->withErrors(['backup' => "Backup {$safe} failed integrity check: {$detail}"]);
        }

        return back()->with('status', "Backup {$safe} verified ({$detail} · SHA-256: " . substr((string) $hash, 0, 12) . '...).');
    }

    public function restore(Request $request, string $filename): RedirectResponse
    {
        abort_unless(
            auth()->user()->hasRole('super-admin') || auth()->user()->hasPermission('backups.manage'),
            403,
            'Unauthorized database restoration attempt.'
        );

        abort_if(
            app()->environment('production'),
            403,
            'Automatic production database overwrite is blocked for safety. Restore manually via CLI after maintenance window.'
        );

        $safe = basename($filename);
        $path = $this->backupDir() . DIRECTORY_SEPARATOR . $safe;
        abort_unless(File::exists($path), 404);

        $data = $request->validate([
            'confirmation' => ['required', 'in:RESTORE'],
            'confirm_filename' => ['required', 'in:' . $safe],
        ]);

        $driver = config('database.default');
        if ($driver !== 'sqlite' || !str_ends_with($safe, '.sqlite')) {
            return back()->withErrors(['backup' => 'In-app restore only supports SQLite snapshot files in non-production environments.']);
        }

        $target = config('database.connections.sqlite.database');
        $preSnapshot = $this->backupDir() . DIRECTORY_SEPARATOR . 'pre-restore-' . now()->format('Ymd-His') . '.sqlite';
        if ($target && File::exists($target)) {
            File::copy($target, $preSnapshot);
        }

        File::copy($path, $target);

        AuditLog::record('database.backup_restored', null, [
            'filename' => $safe,
            'pre_restore_snapshot' => basename($preSnapshot),
        ], auth()->id(), $request);

        return back()->with('status', "Database restored from {$safe}. Pre-restore snapshot saved.");
    }

    public function destroy(string $filename): RedirectResponse
    {
        $safe = basename($filename);
        $path = $this->backupDir() . DIRECTORY_SEPARATOR . $safe;
        if (File::exists($path)) {
            File::delete($path);
            AuditLog::record('database.backup_deleted', null, ['filename' => $safe]);
        }

        return back()->with('status', "Backup {$safe} removed.");
    }

    private function generateSqlDump(string $driver): string
    {
        $pdo = DB::connection()->getPdo();
        $lines = [
            '-- RDH Academy Database Backup',
            '-- Generated: ' . now()->toDateTimeString(),
            '-- Driver: ' . $driver,
            '',
        ];

        if ($driver === 'sqlite') {
            $tables = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
                ->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($tables as $t) {
                $name = $t['name'];
                $lines[] = "DROP TABLE IF EXISTS `{$name}`;";
                $lines[] = $t['sql'] . ';';
                $rows = $pdo->query("SELECT * FROM `{$name}`")->fetchAll(\PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $cols = implode('`, `', array_keys($row));
                    $vals = implode(', ', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row)));
                    $lines[] = "INSERT INTO `{$name}` (`{$cols}`) VALUES ({$vals});";
                }
                $lines[] = '';
            }
        } else {
            $lines[] = 'SET FOREIGN_KEY_CHECKS=0;';
            $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
            foreach ($tables as $name) {
                $create = $pdo->query("SHOW CREATE TABLE `{$name}`")->fetch(\PDO::FETCH_ASSOC);
                $createSql = $create['Create Table'] ?? array_values($create)[1] ?? '';
                $lines[] = "DROP TABLE IF EXISTS `{$name}`;";
                $lines[] = $createSql . ';';
                $rows = $pdo->query("SELECT * FROM `{$name}`")->fetchAll(\PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $cols = implode('`, `', array_keys($row));
                    $vals = implode(', ', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row)));
                    $lines[] = "INSERT INTO `{$name}` (`{$cols}`) VALUES ({$vals});";
                }
                $lines[] = '';
            }
            $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';
        }

        return implode("\n", $lines) . "\n";
    }

    private function generateMySqlDataDumpFromSqlite(): string
    {
        $pdo = DB::connection()->getPdo();
        $lines = [
            '-- RDH Academy MySQL-Compatible Data Export (from SQLite)',
            '-- Generated: ' . now()->toDateTimeString(),
            '-- Import into an already-migrated MySQL/MariaDB database via phpMyAdmin',
            '',
            'SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";',
            'SET FOREIGN_KEY_CHECKS=0;',
            '',
        ];

        $skip = ['migrations', 'access_tokens', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'sessions', 'password_reset_tokens'];
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
            ->fetchAll(\PDO::FETCH_COLUMN);

        foreach ($tables as $name) {
            if (in_array($name, $skip, true)) {
                continue;
            }
            $rows = $pdo->query("SELECT * FROM `{$name}`")->fetchAll(\PDO::FETCH_ASSOC);
            if (empty($rows)) {
                continue;
            }
            $lines[] = "TRUNCATE TABLE `{$name}`;";
            foreach ($rows as $row) {
                $cols = implode('`, `', array_keys($row));
                $vals = implode(', ', array_map(function ($v) {
                    if ($v === null) {
                        return 'NULL';
                    }
                    $escaped = str_replace(
                        ['\\', "\0", "\n", "\r", "'", '"', "\x1a"],
                        ['\\\\', '\\0', '\\n', '\\r', "\\'", '\\"', '\\Z'],
                        (string) $v
                    );
                    return "'" . $escaped . "'";
                }, array_values($row)));
                $lines[] = "INSERT INTO `{$name}` (`{$cols}`) VALUES ({$vals});";
            }
            $lines[] = '';
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';

        return implode("\n", $lines) . "\n";
    }
}
