<?php
declare(strict_types=1);

require __DIR__ . '/portal.php';
try {
    $cfg = require __DIR__ . '/settings.php';
    portalAuth53($cfg['host']);
    $post = portalPost53($cfg['host'], 2900000);
    require_once __DIR__ . '/MediaStore.php';
    $parent = dirname(__DIR__, 2);
    $proof = $parent . '/' . $cfg['store'] . '/zones.php';
    if (!is_file($proof) || is_link($proof) || realpath($proof) !== $proof ||
        !hash_equals($cfg['proof'], hash_file('sha256', $proof))) {
        throw new RuntimeException('Missing reference');
    }
    foreach (['MediaStore.php','content.php'] as $name) {
        $other = dirname($proof) . '/' . $name;
        if (!is_file($other) || is_link($other) || realpath($other) !== $other ||
            !hash_equals(hash_file('sha256', __DIR__ . '/' . $name), hash_file('sha256', $other))) {
            throw new RuntimeException('Incompatible store');
        }
    }
    $dir = $parent . '/' . $cfg['directory'];
    if (!is_dir($dir) && !@mkdir($dir, 0700) && !is_dir($dir)) throw new RuntimeException('Missing folder');
    if (is_link($dir) || realpath($dir) !== $dir || (fileperms($dir) & 0077) || is_link($dir . '/guard')) {
        throw new RuntimeException('Isolation failure');
    }
    $lock = fopen($dir . '/guard', 'c+b');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Missing lock');
    try {
        $base = require __DIR__ . '/content.php';
        $result = MediaStore58::request($dir, $post, $base['library']['images']);
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
    portalReply53($result);
} catch (DomainException $e) {
    portalReply53(['error'=>$e->getMessage()], 409);
} catch (Throwable $e) {
    portalReply53(['error'=>'De mediabibliotheek is tijdelijk niet bereikbaar.'], 503);
}
