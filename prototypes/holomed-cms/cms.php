<?php
declare(strict_types=1);

use Holomed\Cms\Cms;
use Holomed\Cms\LayoutStore;

require __DIR__ . '/portal.php';
try {
    $cfg = require __DIR__ . '/settings.php';
    portalAuth53($cfg['host']);
    $post = portalPost53($cfg['host'], 528384);
    require_once __DIR__ . '/CmsStore.php';
    require_once __DIR__ . '/LayoutStore.php';

    $parent = dirname(__DIR__, 2);
    $proof = $parent . '/' . $cfg['store'] . '/zones.php';
    if (!is_file($proof) || is_link($proof) || realpath($proof) !== $proof ||
        !hash_equals($cfg['proof'], hash_file('sha256', $proof))) {
        throw new RuntimeException('Missing store reference');
    }

    foreach (['WebwinkelKeur.php', 'CmsStore.php', 'LayoutStore.php', 'MediaStore.php', 'content.php', 'blocks.js', 'blocks.css'] as $name) {
        $shared = dirname($proof) . '/' . $name;
        if (!is_file($shared) || is_link($shared) || realpath($shared) !== $shared ||
            !hash_equals(hash_file('sha256', __DIR__ . '/' . $name), hash_file('sha256', $shared))) {
            throw new RuntimeException('Incompatible editor and test shop');
        }
    }

    $dir = $parent . '/' . $cfg['directory'];
    if (!is_dir($dir) && !@mkdir($dir, 0700) && !is_dir($dir)) {
        throw new RuntimeException('Missing folder');
    }
    if (is_link($dir) || realpath($dir) !== $dir || (fileperms($dir) & 0077) || is_link($dir . '/guard')) {
        throw new RuntimeException('Isolation failure');
    }

    if (($post['section'] ?? '') === 'webwinkelkeur') {
        $mode = $post['op'] ?? '';
        if ($mode === 'status' && count($post) === 2) {
            require_once __DIR__ . '/WebwinkelKeur.php';
            portalReply53(\Holomed\Cms\WebwinkelKeur::status($dir));
        }
        if ($mode === 'connect' && count($post) === 3 && is_string($post['publicCode'] ?? null)) {
            require_once __DIR__ . '/WebwinkelKeur.php';
            portalReply53(\Holomed\Cms\WebwinkelKeur::connect($dir, trim($post['publicCode'])));
        }
        portalReply53(['error' => 'Ongeldige aanvraag.'], 400);
    }

    $lock = fopen($dir . '/guard', 'c+b');
    if (!$lock || !flock($lock, LOCK_EX)) {
        throw new RuntimeException('Missing lock');
    }
    try {
        $base = require __DIR__ . '/content.php';
        if (($post['op'] ?? null) !== 'list') {
            require_once __DIR__ . '/MediaStore.php';
            $base['library']['images'] = mediaLibrary58($dir, $base['library']['images']);
        }
        $result = ($post['section'] ?? null) === 'layout'
            ? LayoutStore::request($dir, $post, $base)
            : Cms::request($dir, $post, $base);
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
    portalReply53($result);
} catch (DomainException $e) {
    portalReply53(['error' => $e->getMessage()], 409);
} catch (Throwable $e) {
    portalReply53(['error' => 'De editor of de proefwinkel is tijdelijk niet bereikbaar.'], 503);
}
