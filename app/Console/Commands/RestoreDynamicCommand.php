<?php
declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Yaml\Yaml;

class RestoreDynamicCommand extends Command
{
    protected $signature = 'db:restore-dynamic {file : The path or filename of the backup YAML}';
    protected $description = 'Restore dynamic database tables from a backup YAML file';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (!file_exists($file)) {
            $fallback = storage_path("app/backups/$file");
            if (file_exists($fallback)) {
                $file = $fallback;
            } else {
                $this->error("Backup file not found: $file");
                return 1;
            }
        }

        $this->info("Restoring dynamic tables from $file...");
        $data = Yaml::parseFile($file);

        if (!is_array($data)) {
            $this->error("Invalid backup file format.");
            return 1;
        }

        $allowedTables = [
            'players',
            'campaigns',
            'characters',
            'campaign_locations',
            'campaign_adventures',
            'campaign_encounters',
        ];

        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($data, $allowedTables) {
                // Restore in parent-before-child order
                foreach ($allowedTables as $table) {
                    if (!array_key_exists($table, $data) || !Schema::hasTable($table)) {
                        continue;
                    }
                    $rows = is_array($data[$table]) ? $data[$table] : [];
                    DB::table($table)->delete();
                    if (!empty($rows)) {
                        $cleanRows = array_map(fn($row) => (array)$row, $rows);
                        // Chunk inserts (20 rows/chunk safely stays under SQLite's 999 parameter limit even for 45-col tables)
                        foreach (array_chunk($cleanRows, 20) as $chunk) {
                            DB::table($table)->insert($chunk);
                        }
                    }
                    $this->info("Restored $table (" . count($rows) . " records)");
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->info("<info>Dynamic data restored successfully!</info>");
        return 0;
    }
}
