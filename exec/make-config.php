<?php

require 'utils/autoload.php';
require 'utils/format.php';
/**
 * Config files hold private keys: only for the user the web server runs as.
 */
function keepPrivate(string $path)
{
    chmod($path, is_dir($path) ? 0700 : 0600);
    $web = posix_getpwnam(getenv('NESS_WEB_USER') ?: 'www-data');
    if (0 === posix_geteuid() && false !== $web) {
        chown($path, $web['uid']);
        chgrp($path, $web['gid']);
    }
}

ini_set('display_errors', 'yes');
error_reporting(E_ALL);
$homedir = posix_getpwuid(getmyuid())['dir'];
if ('/root' === $homedir) {
    $directory = '/home/ness';
    if (!file_exists($directory)) {
        mkdir($directory);
        keepPrivate($directory);
    }
} else {
    $directory = $homedir . "/.ness";
}

file_put_contents(__DIR__ . '/../homedir', $directory);
if ($argc == 8) {
    $node_json = $argv[1];
    $wallet_id = $argv[2];
    $password = $argv[3];
    $emc_user = $argv[4];
    $emc_password = $argv[5];
    $user_slots = $argv[6];
    $disk_usage_quota = $argv[7];
    if (!file_exists($node_json)) {
        formatPrintLn(['red', 'b'], "File $node_json does not exist");
        exit(1);
    }

    if (!file_exists($directory)) {
        if (!mkdir($directory)) {
            formatPrintLn(['red', 'b'], "Error creating $directory directory");
            exit(1);
        } else {
            keepPrivate($directory);
            formatPrintLn(['green'], "Directory $directory created");
        }
    }

    $node_data = json_decode(file_get_contents($node_json), true);
// ness
    $filename = $directory . '/ness.json';
    $data = [
        "host" => "localhost",
        "password"  => $password,
        "port"  => 6660,
        "wallet_id"  => $wallet_id
    ];
    file_put_contents($filename, json_encode($data, JSON_PRETTY_PRINT));
    keepPrivate($filename);
// emer
    $filename = $directory . '/emer.json';
    $data = [
        "host" => "localhost",
        "password" => $emc_password,
        "port" => 6662,
        "user" => $emc_user
    ];
    file_put_contents($filename, json_encode($data, JSON_PRETTY_PRINT));
    keepPrivate($filename);
// node
    $filename = $directory . '/node.json';
    $data = [
        "services" => $node_data['services'],
        "delta" => "4",
        "master-user" => $node_data['master-user'],
        "nonce" => $node_data['nonce'],
        "period" => "24",
        "private" => $node_data['keys']['private'],
        "public" => $node_data['keys']['public'],
        "slots" => $user_slots,
        "tariff" => $node_data['tariff'],
        "url" => $node_data['url'],
        "network" => $node_data['network'],
        "verify" => $node_data['keys']['verify']
    ];
    file_put_contents($filename, json_encode($data, JSON_PRETTY_PRINT));
    keepPrivate($filename);
// files
    $filename = $directory . '/files.json';
    $data = [
        "dir" => "storage",
        "quota" => $disk_usage_quota,
        "salt" => base64_encode(random_bytes(32))
    ];
    file_put_contents($filename, json_encode($data, JSON_PRETTY_PRINT));
    keepPrivate($filename);
    $storage_dir = __DIR__ . "/../services/files/storage";
    if (!file_exists($storage_dir)) {
        mkdir($storage_dir);
        keepPrivate($storage_dir);
    }

    // prng
    $filename = $directory . '/prng.json';
    $data = [
        "numbers" => "/tmp/numbers.json",
        "numbers-big" => "/tmp/numbers-big.json",
        "numbers-i256" => "/tmp/i256.json",
        "numbers-h256" => "/tmp/h256.json",
        "seed" => "/tmp/seed.txt",
        "seed-big" => "/tmp/seed-big.txt"
    ];
    file_put_contents($filename, json_encode($data, JSON_PRETTY_PRINT));
    keepPrivate($filename);
    formatPrintLn(['green'], "Config files have been written to $directory");
} else {
    formatPrintLn(['green', 'b'], 'Usage: ');
    formatPrintLn(['green'], 'php make-config.php node.key.json wallet_id password emc_user emc_password user_slots disk_usage_quota');
}
