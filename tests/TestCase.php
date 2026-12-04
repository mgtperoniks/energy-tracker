<?php

namespace Tests;

use Illuminate\Database\Connection;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Env;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public const ISOLATED_TEST_DB = 'energy_tracker_test';

    /** @var array<int, string> */
    private const FORBIDDEN_DATABASES = [
        'energy_tracker',
        'energy_tracker_restore',
        'laravel',
    ];

    /** @var array<int, string> */
    private const ALLOWED_LOOPBACK_HOSTS = [
        '127.0.0.1',
        'localhost',
        '::1',
    ];

    /** @var array<int, string> */
    private const FORBIDDEN_HOSTS = [
        'db',
        'energy-tracker-db',
        '10.88.8.46',
    ];

    public function createApplication()
    {
        $this->enforceIsolatedEnvironmentVariables();

        $app = parent::createApplication();

        $this->lockNamedConnectionsConfiguration($app);
        $this->assertNoDestructiveMigrationTraits();
        $this->assertAllDatabaseConnectionsIsolated($app);
        $this->registerRuntimeDatabaseGuards($app);

        return $app;
    }

    protected function setUp(): void
    {
        $this->enforceIsolatedEnvironmentVariables();

        parent::setUp();

        if ($this->app !== null) {
            $this->assertNoDestructiveMigrationTraits();
            $this->assertAllDatabaseConnectionsIsolated($this->app);
        }
    }

    /**
     * Disable putenv() adapter, isolate bootstrap cache paths, and force $_SERVER / $_ENV
     * to the isolated test DB on loopback before Laravel loads configuration.
     */
    private function enforceIsolatedEnvironmentVariables(): void
    {
        Env::disablePutenv();

        $forced = [
            'APP_ENV'          => 'testing',
            'APP_CONFIG_CACHE' => 'bootstrap/cache/config.testing.php',
            'APP_ROUTES_CACHE' => 'bootstrap/cache/routes-v7.testing.php',
            'APP_EVENTS_CACHE' => 'bootstrap/cache/events.testing.php',
            'DB_CONNECTION'    => 'mysql',
            'DB_HOST'          => '127.0.0.1',
            'DB_PORT'          => '3306',
            'DB_DATABASE'      => self::ISOLATED_TEST_DB,
            'DB_URL'           => '',
        ];

        foreach ($forced as $key => $value) {
            $_SERVER[$key] = $value;
            $_ENV[$key] = $value;
        }
    }

    /**
     * Normalize auxiliary named connections (e.g. sqlite -> :memory:, empty URLs)
     * so no secondary connection can fall back to a file or URL pointing to energy_tracker.
     */
    private function lockNamedConnectionsConfiguration(Application $app): void
    {
        $config = $app['config'];
        $connections = $config->get('database.connections', []);

        foreach ($connections as $name => $settings) {
            $driver = strtolower((string) ($settings['driver'] ?? $name));
            $config->set("database.connections.{$name}.url", null);

            if (isset($settings['read']['url'])) {
                $config->set("database.connections.{$name}.read.url", null);
            }
            if (isset($settings['write']['url'])) {
                $config->set("database.connections.{$name}.write.url", null);
            }

            if ($driver === 'sqlite') {
                $config->set("database.connections.{$name}.database", ':memory:');
            }
        }
    }

    /**
     * Hard-block traits that run migrate:fresh, migrate:reset, or table truncation.
     */
    private function assertNoDestructiveMigrationTraits(): void
    {
        $used = $this->traitsUsedByTest ?? class_uses_recursive(static::class);

        $forbiddenTraits = [
            RefreshDatabase::class,
            DatabaseMigrations::class,
            DatabaseTruncation::class,
        ];

        foreach ($forbiddenTraits as $trait) {
            if (isset($used[$trait])) {
                throw new RuntimeException(
                    sprintf('FATAL TEST GUARD: Forbidden destructive trait [%s] detected on [%s]. Use DatabaseTransactions on [%s].', $trait, static::class, self::ISOLATED_TEST_DB)
                );
            }
        }
    }

    /**
     * Verify default connection, every configured named connection (including read/write hosts),
     * and every active PDO connection.
     */
    private function assertAllDatabaseConnectionsIsolated(Application $app): void
    {
        if (! $app->environment('testing')) {
            throw new RuntimeException(
                sprintf('FATAL TEST GUARD: Application environment must be [testing], got [%s].', (string) $app->environment())
            );
        }

        $cachedConfigPath = str_replace('\\', '/', $app->getCachedConfigPath());
        if (str_ends_with($cachedConfigPath, '/bootstrap/cache/config.php')) {
            throw new RuntimeException(
                'FATAL TEST GUARD: Cached configuration path points to primary [bootstrap/cache/config.php]. APP_CONFIG_CACHE isolation failed.'
            );
        }

        $config = $app['config'];
        $defaultConnection = (string) $config->get('database.default', '');
        $connections = $config->get('database.connections', []);

        if ($defaultConnection === '' || ! isset($connections[$defaultConnection])) {
            throw new RuntimeException(
                sprintf('FATAL TEST GUARD: Invalid default database connection [%s].', $defaultConnection)
            );
        }

        foreach ($connections as $name => $settings) {
            $driver = strtolower((string) ($settings['driver'] ?? $name));
            $database = trim((string) ($settings['database'] ?? ''));
            $url = trim((string) ($settings['url'] ?? ''));

            if ($url !== '') {
                throw new RuntimeException(
                    sprintf('FATAL TEST GUARD: Connection [%s] has non-empty DB_URL, which is forbidden during tests.', $name)
                );
            }

            foreach ($this->extractConfiguredHosts($settings) as $host) {
                $this->assertAllowedHost($host, (string) $name, $driver);
            }

            if (in_array(strtolower($database), self::FORBIDDEN_DATABASES, true)) {
                throw new RuntimeException(
                    sprintf('FATAL TEST GUARD: Connection [%s] targets forbidden database [%s].', $name, $database)
                );
            }

            if ($driver === 'sqlite') {
                if ($database !== ':memory:') {
                    throw new RuntimeException(
                        sprintf('FATAL TEST GUARD: SQLite connection [%s] must use [:memory:], got [%s].', $name, $database)
                    );
                }
                continue;
            }

            if ($database !== self::ISOLATED_TEST_DB) {
                throw new RuntimeException(
                    sprintf('FATAL TEST GUARD: Connection [%s] must use isolated database [%s], got [%s].', $name, self::ISOLATED_TEST_DB, $database)
                );
            }
        }

        foreach ($app['db']->getConnections() as $name => $connection) {
            $this->assertConnectionInstanceIsolated($connection, (string) $name);
        }
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<int, string>
     */
    private function extractConfiguredHosts(array $settings): array
    {
        $candidates = [];

        foreach ([$settings['host'] ?? null, $settings['read']['host'] ?? null, $settings['write']['host'] ?? null] as $raw) {
            if (is_array($raw)) {
                foreach ($raw as $item) {
                    if (is_string($item) && trim($item) !== '') {
                        $candidates[] = strtolower(trim($item));
                    }
                }
            } elseif (is_string($raw) && trim($raw) !== '') {
                $candidates[] = strtolower(trim($raw));
            }
        }

        return $candidates;
    }

    private function assertAllowedHost(string $host, string $connectionName, string $driver): void
    {
        if (in_array($host, self::FORBIDDEN_HOSTS, true)) {
            throw new RuntimeException(
                sprintf('FATAL TEST GUARD: Connection [%s] targets forbidden production/container host [%s].', $connectionName, $host)
            );
        }

        if ($driver !== 'sqlite' && ! in_array($host, self::ALLOWED_LOOPBACK_HOSTS, true)) {
            throw new RuntimeException(
                sprintf('FATAL TEST GUARD: Connection [%s] must use a loopback host (127.0.0.1/localhost/::1), got [%s].', $connectionName, $host)
            );
        }
    }

    /**
     * Attach runtime guards to every connection established during test execution,
     * checking both active database config and SQL statement patterns before PDO executes.
     */
    private function registerRuntimeDatabaseGuards(Application $app): void
    {
        $app['events']->listen(ConnectionEstablished::class, function (ConnectionEstablished $event): void {
            $this->assertConnectionInstanceIsolated($event->connection, (string) $event->connectionName);
            $this->attachQueryGuard($event->connection);
        });

        foreach ($app['db']->getConnections() as $name => $connection) {
            $this->assertConnectionInstanceIsolated($connection, (string) $name);
            $this->attachQueryGuard($connection);
        }
    }

    private function assertConnectionInstanceIsolated(Connection $connection, string $name): void
    {
        $driver = strtolower((string) $connection->getDriverName());
        $dbName = trim((string) $connection->getDatabaseName());
        $host = strtolower(trim((string) $connection->getConfig('host')));

        if ($host !== '') {
            try {
                $this->assertAllowedHost($host, $name, $driver);
            } catch (RuntimeException $e) {
                $connection->disconnect();
                throw $e;
            }
        }

        if (in_array(strtolower($dbName), self::FORBIDDEN_DATABASES, true)) {
            $connection->disconnect();
            throw new RuntimeException(
                sprintf('FATAL TEST GUARD: Active connection [%s] connected to forbidden primary database [%s].', $name, $dbName)
            );
        }

        if ($driver === 'sqlite' && $dbName !== ':memory:') {
            $connection->disconnect();
            throw new RuntimeException(
                sprintf('FATAL TEST GUARD: Active SQLite connection [%s] must use [:memory:], got [%s].', $name, $dbName)
            );
        }

        if ($driver !== 'sqlite' && $dbName !== self::ISOLATED_TEST_DB) {
            $connection->disconnect();
            throw new RuntimeException(
                sprintf('FATAL TEST GUARD: Active connection [%s] must target [%s], got [%s].', $name, self::ISOLATED_TEST_DB, $dbName)
            );
        }
    }

    private function attachQueryGuard(Connection $connection): void
    {
        $connection->beforeExecuting(function (string $query, array $bindings, Connection $conn): void {
            $this->assertConnectionInstanceIsolated($conn, (string) $conn->getName());
            self::assertSqlDoesNotReferencePrimaryDatabase($query);
        });
    }

    /**
     * Static SQL pattern guard inspected before Laravel dispatches any query to PDO.
     *
     * Blocks:
     *  - USE energy_tracker (unquoted, backticked, double-quoted, or bracketed)
     *  - CREATE / ALTER / DROP DATABASE|SCHEMA [IF [NOT] EXISTS] energy_tracker
     *  - Schema-qualified references: energy_tracker.tbl, `energy_tracker`.`tbl`,
     *    "energy_tracker"."tbl", [energy_tracker].[tbl] (including RENAME TABLE, JOIN, DDL, DML)
     *  - SHOW ... FROM|IN energy_tracker
     *
     * Limitation: Only inspects queries routed through Illuminate\Database\Connection::run().
     * Direct raw PDO calls ($conn->getPdo()->exec(...) or new \PDO(...)) bypass this callback
     * and require MySQL database-user privilege isolation (energy_test).
     */
    public static function assertSqlDoesNotReferencePrimaryDatabase(string $query): void
    {
        // Strip SQL comments (/*...*/, --..., #...) so comment injection cannot split tokens.
        $normalized = (string) preg_replace('/\/\*.*?\*\/|--[^\r\n]*|#[^\r\n]*/s', ' ', $query);

        $identifier = '(?:`energy_tracker(?:_restore)?`|"energy_tracker(?:_restore)?"|\[energy_tracker(?:_restore)?\]|\benergy_tracker(?:_restore)?\b(?!_test))';

        $patterns = [
            // 1. Database-switching & database-level DDL (handles zero-space quoting like USE`energy_tracker`)
            '/\b(?:USE|(?:DROP|CREATE|ALTER)\s+(?:DATABASE|SCHEMA)(?:\s+IF\s+(?:NOT\s+)?EXISTS)?)\b\s*' . $identifier . '/i',

            // 2. Schema-qualified table/object access (DML, DDL, RENAME TABLE ... TO ..., etc.)
            '/' . $identifier . '\s*\./i',

            // 3. Metadata / SHOW queries targeting the primary/restored schema
            '/\bSHOW\b[^;]*?\b(?:FROM|IN)\b\s*' . $identifier . '/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $normalized) === 1) {
                throw new RuntimeException(
                    'FATAL TEST GUARD: SQL query referencing primary/restored database [energy_tracker / energy_tracker_restore] was blocked.'
                );
            }
        }
    }
}
