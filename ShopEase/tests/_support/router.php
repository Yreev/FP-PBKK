<?php

declare(strict_types=1);

use CodeIgniter\Boot;
use Config\Paths;

$root      = dirname(__DIR__, 2);
$setting   = getenv('SHOPEASE_TEST_DIRECTORY');
$directory = $setting === false ? false : realpath($setting);
$url       = (string) getenv('SHOPEASE_TEST_URL');

if (
    PHP_SAPI !== 'cli-server'
    || $directory === false
    || dirname($directory) !== realpath(sys_get_temp_dir())
    || ! str_starts_with(basename($directory), 'shopease-fixture-')
    || ! is_file($directory . '/shopease.sqlite')
    || preg_match('~\Ahttp://127\.0\.0\.1:[0-9]+/\z~', $url) !== 1
) {
    http_response_code(503);
    exit;
}

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
if (
    is_string($requestPath)
    && ! str_contains($requestPath, '..')
    && preg_match('~\A/(?:assets|uploads/products)/(?:[a-z0-9_-]+/)*[a-z0-9._-]+\.(?:css|js|png|jpg|jpeg|webp|svg|ico|ttf|woff|woff2)\z~i', $requestPath) === 1
    && is_file($root . '/public' . $requestPath)
) {
    return false;
}

$_ENV = array_replace($_ENV, [
    'CI_ENVIRONMENT'           => 'development',
    'app.baseURL'              => $url,
    'app.indexPage'            => '',
    'database.defaultGroup'    => 'tests',
    'database.tests.DBDriver'  => 'SQLite3',
    'database.tests.database'  => $directory . '/shopease.sqlite',
    'database.tests.DBPrefix'  => '',
    'session.savePath'         => $directory,
    'cache.handler'            => 'file',
    'cache.file.storePath'     => $directory . '/',
    'logger.path'              => $directory . '/',
]);

$_SERVER['SCRIPT_NAME'] = '/index.php';

define('FCPATH', $root . '/public/');
chdir(FCPATH);
require $root . '/app/Config/Paths.php';

$paths                    = new Paths();
$paths->envDirectory      = $directory;
$paths->writableDirectory = $directory;
require $paths->systemDirectory . '/Boot.php';

exit(Boot::bootWeb($paths));
