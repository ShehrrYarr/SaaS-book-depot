<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

/**
 * Dumps the whole database with mysqldump into a gzipped file in the backups
 * folder (storage/app/backups unless BACKUP_PATH says otherwise), then
 * removes backups older than the days to keep. The scheduler runs it every
 * night; copying the folder off the server is the deployment guide's job.
 */
class BackupDatabase extends Command
{
    protected $signature = 'bookdepot:backup {--keep= : Days of backups to keep (default: BACKUP_KEEP_DAYS, 14)}';

    protected $description = 'Save a compressed copy of the database and remove old copies';

    public function handle(): int
    {
        $config = config('database.connections.'.config('database.default'));
        if (! in_array($config['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            $this->error('Backups need a MySQL or MariaDB database.');

            return self::FAILURE;
        }

        $directory = (string) config('bookdepot.backups.path');
        File::ensureDirectoryExists($directory, 0750);
        $file = $directory.DIRECTORY_SEPARATOR.$config['database'].'-'.now()->format('Y-m-d-His').'.sql.gz';

        // The password goes in a private options file, never on the command
        // line, where other users of the server could see it.
        $options = tempnam(sys_get_temp_dir(), 'bdb');
        file_put_contents($options, $this->optionsFile($config));
        @chmod($options, 0600);

        $gzip = gzopen($file, 'wb6');
        $written = 0;

        try {
            $result = Process::timeout(3600)->run([
                (string) config('bookdepot.backups.mysqldump'),
                '--defaults-extra-file='.$options, // must come first
                '--single-transaction', '--quick', '--routines', '--triggers', '--hex-blob', '--no-tablespaces',
                '--default-character-set=utf8mb4',
                $config['database'],
            ], function (string $type, string $output) use ($gzip, &$written) {
                if ($type === 'out') {
                    $written += gzwrite($gzip, $output);
                }
            });

            // A faked process (tests) doesn't stream its output.
            if ($written === 0 && $result->successful()) {
                gzwrite($gzip, $result->output());
            }
        } finally {
            gzclose($gzip);
            @unlink($options);
        }

        if ($result->failed()) {
            @unlink($file);
            $message = 'Database backup failed: '.trim($result->errorOutput() ?: $result->output());
            Log::error($message);
            $this->error($message);

            return self::FAILURE;
        }

        $removed = $this->prune($directory, (int) ($this->option('keep') ?: config('bookdepot.backups.keep_days')), $file);

        $size = filesize($file);
        $this->info('Saved '.basename($file).' ('.($size < 1048576 ? round($size / 1024).' KB' : round($size / 1048576, 1).' MB').')'
            .($removed ? ", removed {$removed} older backup(s)" : '').'.');

        return self::SUCCESS;
    }

    /** @param  array<string, mixed>  $config */
    private function optionsFile(array $config): string
    {
        $quote = fn ($value) => '"'.addcslashes((string) $value, "\\\"").'"';

        $lines = ['[client]', 'user='.$quote($config['username'] ?? ''), 'password='.$quote($config['password'] ?? '')];
        if (! empty($config['unix_socket'])) {
            $lines[] = 'socket='.$quote($config['unix_socket']);
        } else {
            $lines[] = 'host='.$quote($config['host'] ?? '127.0.0.1');
            $lines[] = 'port='.(int) ($config['port'] ?? 3306);
        }

        return implode(PHP_EOL, $lines).PHP_EOL;
    }

    /** Removes backups older than $days, always keeping the newest one. */
    private function prune(string $directory, int $days, string $newest): int
    {
        if ($days < 1) {
            return 0;
        }

        $cutoff = now()->subDays($days)->getTimestamp();
        $removed = 0;
        foreach (File::glob($directory.DIRECTORY_SEPARATOR.'*.sql.gz') as $path) {
            if (realpath($path) !== realpath($newest) && File::lastModified($path) < $cutoff) {
                File::delete($path);
                $removed++;
            }
        }

        return $removed;
    }
}
