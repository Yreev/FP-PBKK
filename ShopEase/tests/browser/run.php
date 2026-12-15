<?php

declare(strict_types=1);

use Tests\Support\Fixture;

chdir(dirname(__DIR__, 2));
require 'vendor/codeigniter4/framework/system/Test/bootstrap.php';

$chrome = getenv('SHOPEASE_CHROME') ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
if (! is_file($chrome) || ! extension_loaded('sqlite3') || ! extension_loaded('curl')) {
    fwrite(STDERR, "Set SHOPEASE_CHROME to Chrome/Chromium and enable SQLite3 and cURL.\n");
    exit(1);
}

$fixture = new Fixture();
$status  = 1;

try {
    $child = proc_open(
        ['node', 'tests/browser/smoke.cjs', $fixture->url, $fixture->directory],
        [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR],
        $pipes,
        ROOTPATH,
        array_replace(getenv(), [
            'SHOPEASE_CHROME'   => $chrome,
            'SHOPEASE_ACCOUNTS' => json_encode($fixture->accounts, JSON_THROW_ON_ERROR),
            'SHOPEASE_CAPTURE'  => in_array('--capture', $argv, true) ? '1' : '0',
        ])
    );

    if (! is_resource($child)) {
        throw new RuntimeException('Could not start Chrome smoke test.');
    }

    fclose($pipes[0]);
    $status = proc_close($child);
} finally {
    $fixture->close();
}

exit($status);
