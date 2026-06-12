<?php

namespace App\Console\Commands;

use App\Services\ClickHouse\ClickHouseClient;
use Illuminate\Console\Command;

/**
 * Creates the ClickHouse database and tables. Idempotent - safe to run on every
 * container boot (the Docker entrypoint calls it).
 */
class ClickHouseInstall extends Command
{
    protected $signature = 'clickhouse:install';

    protected $description = 'Create the ClickHouse database and analytics schema (idempotent).';

    public function handle(): int
    {
        // Create the database first, using a client bound to the default DB.
        $bootstrap = new ClickHouseClient(['database' => 'default']);

        try {
            $bootstrap->ping();
        } catch (\Throwable $e) {
            $this->error('Cannot reach ClickHouse: '.$e->getMessage());

            return self::FAILURE;
        }

        $bootstrap->createDatabaseIfNotExists();
        $this->info('Database ['.config('clickhouse.database').'] ready.');

        // Now create the tables inside the configured database.
        $client = app(ClickHouseClient::class);

        $schema = file_get_contents(database_path('clickhouse/schema.sql'));

        foreach ($this->statements($schema) as $statement) {
            $client->statement($statement);
        }

        $this->info('ClickHouse schema installed.');

        return self::SUCCESS;
    }

    /** Split a .sql file into individual statements, ignoring comments/blanks. */
    private function statements(string $sql): array
    {
        $withoutComments = preg_replace('/^\s*--.*$/m', '', $sql);

        return array_values(array_filter(array_map(
            fn (string $s) => trim($s),
            explode(';', $withoutComments),
        )));
    }
}
