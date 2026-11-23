<?php
declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Yaml\Yaml;

class SyncRulesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rules:sync {--force : Force sync even if errors occur}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize static YAML rules files into ref_* database tables';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $rulesDir = database_path('data/rules');
        if (!is_dir($rulesDir)) {
            $this->error("Rules data directory not found at $rulesDir");
            return 1;
        }

        $files = glob("$rulesDir/*.yaml");
        if (empty($files)) {
            $this->warn("No YAML rules files found in $rulesDir");
            return 0;
        }

        $this->info("Starting rules synchronization from YAML files...");
        $totalTables = 0;
        $totalRecords = 0;

        foreach ($files as $file) {
            $filename = basename($file);
            $this->line("<comment>Parsing $filename...</comment>");

            try {
                $yamlData = Yaml::parseFile($file);
            } catch (\Exception $e) {
                $this->error("Failed to parse $filename: " . $e->getMessage());
                if (!$this->option('force')) {
                    return 1;
                }
                continue;
            }

            if (!is_array($yamlData)) {
                continue;
            }

            foreach ($yamlData as $tableName => $records) {
                $refTable = "ref_" . $tableName;
                if (!Schema::hasTable($refTable)) {
                    $this->warn("  Table $refTable does not exist, skipping.");
                    continue;
                }

                if (empty($records) || !is_array($records)) {
                    continue;
                }

                $sample = $records[0];
                $hasId = isset($sample['ID']);

                $normalizeRow = function (array $row): array {
                    foreach ($row as $k => $v) {
                        if (is_bool($v)) {
                            $row[$k] = $v ? 1 : 0;
                        }
                    }
                    return $row;
                };

                // If the table does not have a single 'ID' primary key (e.g. ref_skillaccess), replace inside a transaction
                if (!$hasId) {
                    DB::transaction(function () use ($refTable, $records, $normalizeRow) {
                        DB::table($refTable)->delete();
                        foreach (array_chunk($records, 250) as $chunk) {
                            DB::table($refTable)->insert(array_map($normalizeRow, $chunk));
                        }
                    });
                } else {
                    $pk = 'ID';
                    // Collect union of all column keys across records so optional columns absent from row 0 aren't dropped
                    $allCols = [];
                    foreach ($records as $r) {
                        foreach (array_keys($r) as $colName) {
                            $allCols[$colName] = true;
                        }
                    }
                    $columns = array_keys($allCols);
                    $updateColumns = array_values(array_diff($columns, [$pk]));

                    $cleanRecords = array_map(function ($row) use ($columns, $normalizeRow) {
                        $row = $normalizeRow($row);
                        $padded = [];
                        foreach ($columns as $col) {
                            $padded[$col] = $row[$col] ?? null;
                        }
                        return $padded;
                    }, $records);

                    $upsertFailed = false;
                    try {
                        DB::transaction(function () use ($refTable, $cleanRecords, $pk, $updateColumns) {
                            foreach (array_chunk($cleanRecords, 100) as $chunk) {
                                DB::table($refTable)->upsert($chunk, [$pk], $updateColumns);
                            }
                        });
                    } catch (\Exception $e) {
                        $upsertFailed = true;
                    }

                    // Only fall back to full-table replace OUTSIDE the chunk loop so partial chunks never wipe prior chunks
                    if ($upsertFailed) {
                        try {
                            DB::transaction(function () use ($refTable, $cleanRecords) {
                                DB::table($refTable)->delete();
                                foreach (array_chunk($cleanRecords, 100) as $chunk) {
                                    DB::table($refTable)->insert($chunk);
                                }
                            });
                        } catch (\Exception $e2) {
                            $this->error("  Error syncing $refTable: " . $e2->getMessage());
                        }
                    }
                }

                $count = count($records);
                $this->info("  [✓] $refTable: synced $count records");
                $totalTables++;
                $totalRecords += $count;
            }
        }

        $this->info("<info>Rules synchronization completed successfully!</info> Synced $totalRecords records across $totalTables reference tables.");

        $this->line("<comment>Rebuilding application data cache (storage/framework/cache/app_data.php)...</comment>");
        try {
            $cacheFile = \App\Services\RulesCacheService::warm();
            $this->info("  [✓] Application cache written to $cacheFile (" . round(filesize($cacheFile) / 1024, 1) . " KB)");
        } catch (\Throwable $e) {
            $this->warn("  Failed to rebuild app_data cache: " . $e->getMessage());
        }

        return 0;
    }
}

