<?php

namespace App\Console\Commands;

use App\Support\Alerts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Daily: are backups running, is there disk space, is the database answering? */
class Health extends Command
{
    protected $signature = 'booksuite:health';
    protected $description = 'Check backups, disk space and the database; email if anything is wrong';

    public function handle(): int
    {
        $problems = [];
        $stamp = @file_get_contents('/var/backups/last-db-backup');
        $last = $stamp ? strtotime(trim($stamp)) : false;
        if (! $last || $last < time() - 30 * 3600) {
            $problems[] = 'The nightly database backup hasn’t succeeded since ' . ($last ? date('j M H:i', $last) . ' UTC' : 'it was set up') . '. Check /var/log/server-backup.log.';
        }
        $free = @disk_free_space('/');
        $total = @disk_total_space('/');
        if ($free && $total && $free / $total < 0.15) {
            $problems[] = 'Disk space is low: ' . round($free / 1073741824, 1) . ' GB free of ' . round($total / 1073741824, 1) . ' GB.';
        }
        try {
            DB::select('select 1');
        } catch (\Throwable $e) {
            $problems[] = 'The database isn’t answering: ' . $e->getMessage();
        }
        if ($problems) {
            Alerts::send('Server check: ' . count($problems) . ' problem' . (count($problems) > 1 ? 's' : ''), implode("\n\n", $problems), 'health');
            $this->error(implode("\n", $problems));
            return self::FAILURE;
        }
        $this->info('All good.');
        return self::SUCCESS;
    }
}
