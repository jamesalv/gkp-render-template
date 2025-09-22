<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use League\Csv\Reader;

class ImportNicknames extends Command
{
    protected $signature = 'import:nicknames {csv : Path to the CSV file}';
    protected $description = 'Merge nicknames from a CSV into the people table based on name';

    public function handle()
    {
        $path = $this->argument('csv');

        if (!file_exists($path)) {
            $this->error("File not found: $path");
            return 1;
        }

        // Read CSV (requires league/csv: composer require league/csv)
        $csv = Reader::createFromPath($path, 'r');
        $csv->setHeaderOffset(0); // first row as header

        $updated = 0;
        foreach ($csv as $row) {
            $name = trim($row['name'] ?? '');
            $nickname = trim($row['nickname'] ?? '');

            if (!$name || !$nickname) continue;

            $count = DB::table('members') // adjust if table name differs
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($name)])
                ->where(function($q) {
                    $q->whereNull('nickname')
                      ->orWhere('nickname', '');
                })
                ->update(['nickname' => $nickname]);

            $updated += $count;
        }

        $this->info("Done. Updated {$updated} rows.");
        return 0;
    }
}
