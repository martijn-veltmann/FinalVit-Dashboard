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
        if ($mode === 'productIndex' && count($post) === 2) {
            $local = __DIR__ . '/productmap.php';
            $shared = dirname($proof) . '/productmap.php';
            if (!is_file($local) || !is_file($shared) || realpath($local) !== $local || realpath($shared) !== $shared ||
                !hash_equals(hash_file('sha256', $local), hash_file('sha256', $shared))) {
                portalReply53(['error' => 'De productlijsten van het beheer en de proefwinkel komen niet overeen.'], 503);
            }
            require_once __DIR__ . '/WebwinkelKeur.php';
            $index = \Holomed\Cms\WebwinkelKeur::productIndex($dir);
            if ($index === null) {
                portalReply53(['error' => 'WebwinkelKeur kon de productbeoordelingen niet ophalen. Probeer het later opnieuw.'], 503);
            }
            $base = require __DIR__ . '/content.php';
            $catalogue = require $local;
            portalReply53(productReviewReport59($index, $catalogue, $base['items']));
        }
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
            $base['library']['images'] = mediaLibrary59($dir, $base['library']['images']);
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

/** Only return reviewed catalogue IDs and counts. Keep individual reviews and raw index data private. */
function productReviewReport59(array $index, array $catalogue, array $pages): array
{
    $matches = [];
    foreach ($catalogue as $group => $product) {
        $page = $product['page'] ?? '';
        if (!preg_match('/\Aproduct-[0-9]+\z/', $page) || ($pages[$page]['kind'] ?? '') !== 'product') {
            continue;
        }
        foreach (['product' => 'reviewIds', 'variant' => 'variants'] as $kind => $field) {
            // Multiple variants can share one parent page, and both languages can share one ID.
            $target = $kind === 'product' ? 'product:' . $page : 'variant:' . $group;
            foreach (['nl', 'en'] as $language) {
                $id = (string)($product[$field][$language] ?? '');
                if ($id === '' || !isset($index['counts'][$id]) || !isset($pages[$page]['paths'][$language])) {
                    continue;
                }
                $name = $kind === 'product' ? $pages[$page]['label'][$language] : $product['name'][$language];
                $matches[$id][$target] ??= compact('kind', 'page', 'name', 'language');
            }
        }
    }

    $report = ['total' => $index['total'], 'scanned' => $index['scanned'], 'complete' => $index['complete'],
        'matched' => 0, 'variants' => 0, 'unmatched' => 0, 'rows' => []];
    arsort($index['counts'], SORT_NUMERIC);
    foreach ($index['counts'] as $key => $count) {
        $id = (string)$key;
        $targets = $matches[$id] ?? [];
        if (count($targets) === 1) {
            $row = reset($targets);
            $report[$row['kind'] === 'product' ? 'matched' : 'variants'] += $count;
        } else {
            // Do not echo arbitrary third-party identifiers outside the catalogue.
            if (!preg_match('/\A[0-9]{1,8}\z/', $id)) {
                $id = null;
            }
            $row = ['kind' => 'unmatched', 'page' => null, 'name' => null, 'language' => null];
            $report['unmatched'] += $count;
        }
        $report['rows'][] = $row + compact('id', 'count');
    }
    return $report;
}
