<?php

namespace Config;

use CodeIgniter\Database\Config;

/**
 * Database Configuration
 */
class Database extends Config
{
    /**
     * The directory that holds the Migrations and Seeds directories.
     */
    public string $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;

    /**
     * Lets you choose which connection group to use if no other is specified.
     */
    public string $defaultGroup = 'default';

    /**
     * The default database connection.
     *
     * @var array<string, mixed>
     */
    public array $default = [
        'DSN'          => '',
        'hostname'     => 'localhost',
        'username'     => '',
        'password'     => '',
        'database'     => '',
        'DBDriver'     => 'MySQLi',
        'DBPrefix'     => '',
        'pConnect'     => false,
        'DBDebug'      => ENVIRONMENT !== 'production',
        'charset'      => 'utf8mb4',
        'DBCollat'     => 'utf8mb4_general_ci',
        'swapPre'      => '',
        'encrypt'      => false,
        'compress'     => false,
        'strictOn'     => false,
        'failover'     => [],
        'port'         => 3306,
        'numberNative' => false,
        'foundRows'    => false,
        'dateFormat'   => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
        'schema'       => 'public',
    ];

    //    /**
    //     * Sample database connection for SQLite3.
    //     *
    //     * @var array<string, mixed>
    //     */
    //    public array $default = [
    //        'database'    => 'database.db',
    //        'DBDriver'    => 'SQLite3',
    //        'DBPrefix'    => '',
    //        'DBDebug'     => true,
    //        'swapPre'     => '',
    //        'failover'    => [],
    //        'foreignKeys' => true,
    //        'busyTimeout' => 1000,
    //        'synchronous' => null,
    //        'dateFormat'  => [
    //            'date'     => 'Y-m-d',
    //            'datetime' => 'Y-m-d H:i:s',
    //            'time'     => 'H:i:s',
    //        ],

    
    //    ];

    //    /**
    //     * Sample database connection for Postgre.
    //     *
    //     * @var array<string, mixed>
    //     */
    //    public array $default = [
    //        'DSN'        => '',
    //        'hostname'   => 'localhost',
    //        'username'   => 'root',
    //        'password'   => 'root',
    //        'database'   => 'ci4',
    //        'schema'     => 'public',
    //        'DBDriver'   => 'Postgre',
    //        'DBPrefix'   => '',
    //        'pConnect'   => false,
    //        'DBDebug'    => true,
    //        'charset'    => 'utf8',
    //        'swapPre'    => '',
    //        'failover'   => [],
    //        'port'       => 5432,
    //        'dateFormat' => [
    //            'date'     => 'Y-m-d',
    //            'datetime' => 'Y-m-d H:i:s',
    //            'time'     => 'H:i:s',
    //        ],
    //    ];

    //    /**
    //     * Sample database connection for SQLSRV.
    //     *
    //     * @var array<string, mixed>
    //     */
    //    public array $default = [
    //        'DSN'        => '',
    //        'hostname'   => 'localhost',
    //        'username'   => 'root',
    //        'password'   => 'root',
    //        'database'   => 'ci4',
    //        'schema'     => 'dbo',
    //        'DBDriver'   => 'SQLSRV',
    //        'DBPrefix'   => '',
    //        'pConnect'   => false,
    //        'DBDebug'    => true,
    //        'charset'    => 'utf8',
    //        'swapPre'    => '',
    //        'encrypt'    => false,
    //        'failover'   => [],
    //        'port'       => 1433,
    //        'dateFormat' => [
    //            'date'     => 'Y-m-d',
    //            'datetime' => 'Y-m-d H:i:s',
    //            'time'     => 'H:i:s',
    //        ],
    //    ];

    //    /**
    //     * Sample database connection for OCI8.
    //     *
    //     * You may need the following environment variables:
    //     *   NLS_LANG                = 'AMERICAN_AMERICA.UTF8'
    //     *   NLS_DATE_FORMAT         = 'YYYY-MM-DD HH24:MI:SS'
    //     *   NLS_TIMESTAMP_FORMAT    = 'YYYY-MM-DD HH24:MI:SS'
    //     *   NLS_TIMESTAMP_TZ_FORMAT = 'YYYY-MM-DD HH24:MI:SS'
    //     *
    //     * @var array<string, mixed>
    //     */
    //    public array $default = [
    //        'DSN'        => 'localhost:1521/FREEPDB1',
    //        'username'   => 'root',
    //        'password'   => 'root',
    //        'DBDriver'   => 'OCI8',
    //        'DBPrefix'   => '',
    //        'pConnect'   => false,
    //        'DBDebug'    => true,
    //        'charset'    => 'AL32UTF8',
    //        'swapPre'    => '',
    //        'failover'   => [],
    //        'dateFormat' => [
    //            'date'     => 'Y-m-d',
    //            'datetime' => 'Y-m-d H:i:s',
    //            'time'     => 'H:i:s',
    //        ],
    //    ];

    /**
     * This database connection is used when running PHPUnit database tests.
     *
     * @var array<string, mixed>
     */
    public array $tests = [
        'DSN'         => '',
        'hostname'    => '127.0.0.1',
        'username'    => '',
        'password'    => '',
        'database'    => ':memory:',
        'DBDriver'    => 'SQLite3',
        'DBPrefix'    => 'db_',  // Needed to ensure we're working correctly with prefixes live. DO NOT REMOVE FOR CI DEVS
        'pConnect'    => false,
        'DBDebug'     => true,
        'charset'     => 'utf8',
        'DBCollat'    => '',
        'swapPre'     => '',
        'encrypt'     => false,
        'compress'    => false,
        'strictOn'    => true,
        'failover'    => [],
        'port'        => 3306,
        'foreignKeys' => true,
        'busyTimeout' => 1000,
        'synchronous' => null,
        'dateFormat'  => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    public function __construct()
    {
        parent::__construct();

        // Ensure that we always set the database group to 'tests' if
        // we are currently running an automated test suite, so that
        // we don't overwrite live data on accident.
        if (ENVIRONMENT === 'testing') {
            $this->defaultGroup = 'tests';
            return;
        }

        $databaseUrl = $this->environmentValue('DATABASE_URL');

        if ($databaseUrl !== '') {
            $this->configureFromDatabaseUrl($databaseUrl);
            return;
        }

        $pgHost = $this->environmentValue('PGHOST');

        if ($pgHost !== '') {
            $this->default['DBDriver'] = 'Postgre';
            $this->default['hostname'] = $pgHost;
            $this->default['database'] = $this->environmentValue('PGDATABASE');
            $this->default['username'] = $this->environmentValue('PGUSER');
            $this->default['password'] = $this->environmentValue('PGPASSWORD');
            $this->default['port'] = (int) ($this->environmentValue('PGPORT') ?: 5432);
            $this->default['schema'] = $this->environmentValue('PGSCHEMA') ?: 'public';
            $this->default['charset'] = 'utf8';
            return;
        }

        $mysqlHost = $this->environmentValue('MYSQLHOST');

        if ($mysqlHost !== '') {
            $this->default['DBDriver'] = 'MySQLi';
            $this->default['hostname'] = $mysqlHost;
            $this->default['database'] = $this->environmentValue('MYSQLDATABASE');
            $this->default['username'] = $this->environmentValue('MYSQLUSER');
            $this->default['password'] = $this->environmentValue('MYSQLPASSWORD');
            $this->default['port'] = (int) ($this->environmentValue('MYSQLPORT') ?: 3306);
        }
    }

    private function configureFromDatabaseUrl(string $databaseUrl): void
    {
        $parts = parse_url($databaseUrl);

        if (! is_array($parts) || empty($parts['host']) || empty($parts['path'])) {
            throw new \RuntimeException('DATABASE_URL is not a valid database URL.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        if (in_array($scheme, ['postgres', 'postgresql'], true)) {
            $this->default['DBDriver'] = 'Postgre';
            $this->default['charset'] = 'utf8';
            $this->default['schema'] = 'public';
            $defaultPort = 5432;
        } elseif (in_array($scheme, ['mysql', 'mysqli'], true)) {
            $this->default['DBDriver'] = 'MySQLi';
            $defaultPort = 3306;
        } else {
            throw new \RuntimeException('DATABASE_URL must use PostgreSQL or MySQL.');
        }

        $this->default['hostname'] = $parts['host'];
        $this->default['database'] = rawurldecode(ltrim($parts['path'], '/'));
        $this->default['username'] = rawurldecode((string) ($parts['user'] ?? ''));
        $this->default['password'] = rawurldecode((string) ($parts['pass'] ?? ''));
        $this->default['port'] = (int) ($parts['port'] ?? $defaultPort);

        if ($this->default['DBDriver'] === 'Postgre') {
            $query = [];
            parse_str((string) ($parts['query'] ?? ''), $query);
            $sslMode = $query['sslmode'] ?? $this->environmentValue('DB_SSLMODE');

            if ($sslMode === '' && ENVIRONMENT === 'production') {
                $sslMode = 'require';
            }

            if ($sslMode !== '') {
                $validSslModes = ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full'];

                if (! is_string($sslMode) || ! in_array($sslMode, $validSslModes, true)) {
                    throw new \RuntimeException('PostgreSQL sslmode is invalid.');
                }

                $this->default['sslmode'] = $sslMode;
            }
        }
    }

    private function environmentValue(string $key): string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        return is_string($value) ? $value : '';
    }
}
