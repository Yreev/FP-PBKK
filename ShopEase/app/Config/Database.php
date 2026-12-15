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
        'DBDebug'      => (ENVIRONMENT !== 'production'),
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

        // Auto-configure from DATABASE_URL (Supabase / Neon / Render / Railway)
        // Menggunakan regex greedy sampai '@' terakhir agar password dengan karakter khusus (#, @, :, ?, /) tetap terbaca.
        $databaseUrl = trim((string) (getenv('DATABASE_URL') ?: ($_ENV['DATABASE_URL'] ?? ($_SERVER['DATABASE_URL'] ?? ''))));
        if ($databaseUrl !== '') {
            $parsed = null;
            if (preg_match('#^(postgres(?:ql)?|mysql)://([^:@/]+):(.+)@([^@:/?\#]+)(?::(\d+))?/([^?\#]+)(?:\?(.*))?$#i', $databaseUrl, $m) === 1) {
                $parsed = [
                    'scheme' => strtolower($m[1]),
                    'user'   => rawurldecode($m[2]),
                    'pass'   => rawurldecode($m[3]),
                    'host'   => $m[4],
                    'port'   => $m[5] !== '' ? (int) $m[5] : null,
                    'db'     => ltrim($m[6], '/'),
                    'query'  => $m[7] ?? '',
                ];
            } else {
                $parts = parse_url($databaseUrl);
                if (is_array($parts) && isset($parts['scheme'], $parts['host'])) {
                    $parsed = [
                        'scheme' => strtolower((string) $parts['scheme']),
                        'user'   => isset($parts['user']) ? urldecode((string) $parts['user']) : '',
                        'pass'   => isset($parts['pass']) ? urldecode((string) $parts['pass']) : '',
                        'host'   => (string) $parts['host'],
                        'port'   => isset($parts['port']) ? (int) $parts['port'] : null,
                        'db'     => ltrim((string) ($parts['path'] ?? ''), '/'),
                        'query'  => (string) ($parts['query'] ?? ''),
                    ];
                }
            }

            if ($parsed !== null) {
                $scheme = $parsed['scheme'];
                if (in_array($scheme, ['postgres', 'postgresql'], true)) {
                    $queryParams = [];
                    if ($parsed['query'] !== '') {
                        parse_str($parsed['query'], $queryParams);
                    }
                    $host = strtolower($parsed['host']);
                    $isInternal = str_ends_with($host, '.railway.internal')
                        || str_ends_with($host, '.internal')
                        || in_array($host, ['localhost', '127.0.0.1', 'postgres', 'db'], true);
                    $sslMode = is_string($queryParams['sslmode'] ?? null)
                        ? $queryParams['sslmode']
                        : ($isInternal ? 'prefer' : 'require');

                    $pgHost = $parsed['host'];
                    $pgPort = $parsed['port'] ?? 5432;
                    $pgUser = $parsed['user'];
                    $pgPass = $parsed['pass'];
                    $pgDb   = $parsed['db'] !== '' ? $parsed['db'] : 'postgres';

                    $esc = static fn (string $v): string => str_replace(['\\', "'"], ['\\\\', "\\'"], $v);

                    $this->default['DBDriver'] = 'Postgre';
                    $this->default['hostname'] = $pgHost;
                    $this->default['port']     = $pgPort;
                    $this->default['username'] = $pgUser;
                    $this->default['password'] = $pgPass;
                    $this->default['database'] = $pgDb;
                    $this->default['schema']   = 'public';
                    $this->default['charset']  = 'utf8';
                    $this->default['DBCollat'] = '';
                    $this->default['encrypt']  = false;
                    $this->default['DSN']      = sprintf(
                        "host='%s' port=%d dbname='%s' user='%s' password='%s' sslmode='%s' connect_timeout=10",
                        $esc($pgHost),
                        $pgPort,
                        $esc($pgDb),
                        $esc($pgUser),
                        $esc($pgPass),
                        $esc($sslMode)
                    );
                } elseif ($scheme === 'mysql') {
                    $this->default['DBDriver'] = 'MySQLi';
                    $this->default['hostname'] = $parsed['host'];
                    $this->default['port']     = $parsed['port'] ?? 3306;
                    $this->default['username'] = $parsed['user'];
                    $this->default['password'] = $parsed['pass'];
                    $this->default['database'] = $parsed['db'] !== '' ? $parsed['db'] : 'db_shopease';
                }
            }
        }
    }
}
