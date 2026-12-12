<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;

class ImportSqliteDataToNeon extends Command
{
    protected $signature = 'db:import-sqlite-to-neon';

    protected $description = 'Copy users, bank accounts, and transactions from the local SQLite database to Neon';

    public function handle(): int
    {
        if (! extension_loaded('pdo_sqlite') || ! extension_loaded('pdo_pgsql')) {
            $this->error('This command requires the pdo_sqlite and pdo_pgsql PHP extensions.');

            return self::FAILURE;
        }

        $sourcePath = database_path('database.sqlite');

        if (! is_file($sourcePath)) {
            $this->error("The source SQLite database was not found at {$sourcePath}.");

            return self::FAILURE;
        }

        $source = new PDO('sqlite:'.$sourcePath, options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $destination = DB::connection('pgsql_direct');
        $tables = ['users', 'bank_accounts', 'bank_transactions'];

        foreach ($tables as $table) {
            if ($destination->table($table)->exists()) {
                $this->error("The Neon {$table} table is not empty; refusing to merge or overwrite data.");

                return self::FAILURE;
            }
        }

        $counts = [];

        $destination->transaction(function () use ($destination, $source, $tables, &$counts): void {
            foreach ($tables as $table) {
                $rows = $source->query("SELECT * FROM {$table}")->fetchAll(PDO::FETCH_ASSOC);

                foreach ($rows as $row) {
                    $destination->table($table)->insert($row);
                }

                $counts[$table] = count($rows);
                $destination->statement(
                    "SELECT setval(pg_get_serial_sequence('{$table}', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM {$table}"
                );
            }
        });

        foreach ($counts as $table => $count) {
            $this->line("Copied {$count} {$table}.");
        }

        return self::SUCCESS;
    }
}
