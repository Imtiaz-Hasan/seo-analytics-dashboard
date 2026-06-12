<?php

namespace App\Services\ClickHouse;

use ClickHouseDB\Client;

/**
 * Thin wrapper around the smi2/phpclickhouse HTTP client, configured from
 * config/clickhouse.php. Centralises connection setup so the rest of the app
 * (repository, install command, demo generator) never touches the raw client.
 */
class ClickHouseClient
{
    private Client $client;

    private string $database;

    public function __construct(array $config = [])
    {
        $config = array_merge(config('clickhouse'), $config);

        $this->database = $config['database'];

        $this->client = new Client([
            'host' => $config['host'],
            'port' => $config['port'],
            'username' => $config['username'],
            'password' => $config['password'],
            'https' => $config['https'],
        ]);

        $this->client->setTimeout($config['timeout']);
        $this->client->setConnectTimeOut(5);
        $this->client->database($this->database);
    }

    public function database(): string
    {
        return $this->database;
    }

    /** Run a SELECT and return all rows as associative arrays. */
    public function select(string $sql, array $bindings = []): array
    {
        return $this->client->select($sql, $bindings)->rows();
    }

    /** Run a SELECT and return the first row (or null). */
    public function selectOne(string $sql, array $bindings = []): ?array
    {
        return $this->select($sql, $bindings)[0] ?? null;
    }

    /** Execute a DDL/DML statement that returns no rows (CREATE, ALTER, etc.). */
    public function statement(string $sql): void
    {
        $this->client->write($sql);
    }

    /**
     * Bulk insert rows.
     *
     * @param  array<int, array<int, mixed>>  $rows  positional values
     * @param  array<int, string>  $columns
     */
    public function insert(string $table, array $rows, array $columns): void
    {
        if ($rows === []) {
            return;
        }

        $this->client->insert($table, $rows, $columns);
    }

    /** Ensure the configured database exists (used by the install command). */
    public function createDatabaseIfNotExists(): void
    {
        // Issue against the server without a fixed database context.
        $this->client->write('CREATE DATABASE IF NOT EXISTS '.$this->database);
    }

    public function ping(): bool
    {
        return $this->client->ping();
    }
}
