<?php
declare(strict_types=1);

use Holomed\Cms\Cms;
require_once __DIR__ . '/CmsStore.php';

// Standalone synthetic fixtures. This file must never be included in an upload.
if (isset($_SERVER['HTTP_HOST'])) {
    http_response_code(404);
    exit;
}
$dir = sys_get_temp_dir() . '/cms-' . bin2hex(random_bytes(12));
if (!mkdir($dir, 0700)) {
    throw new RuntimeException('Testmap ontbreekt.');
}
$count = 0;
$check = static function (bool $ok, string $test) use (&$count): void {
    if (!$ok) {
        throw new RuntimeException($test);
    }
    ++$count;
};
$library = [
    'paths' => ['/shop/' => true, '/nl/product/boek/' => true],
    'images' => ['portret' => ['alt' => 'Persoon']],
    'products' => ['1' => ['review' => false], '2' => ['review' => true]],
];
$text = ['type' => 'text', 'text' => 'Voorbeeld', 'marks' => [
    ['type' => 'italic'], ['type' => 'bold'], ['type' => 'underline'], ['type' => 'strike'],
    ['type' => 'link', 'attrs' => ['href' => '/shop/', 'target' => '_blank', 'rel' => 'nofollow', 'class' => 'foo']],
]];
$para = ['type' => 'paragraph', 'content' => [$text, ['type' => 'hardBreak']]];
$listItem = ['type' => 'listItem', 'content' => [$para]];
$doc = ['type' => 'doc', 'content' => [
    $para,
    ['type' => 'heading', 'attrs' => ['level' => 3], 'content' => [$text]],
    ['type' => 'bulletList', 'content' => [$listItem]],
    ['type' => 'orderedList', 'attrs' => ['start' => 2, 'type' => null], 'content' => [$listItem]],
]];
$page = ['title' => 'Titel', 'seoTitle' => 'Zoekresultaat', 'description' => 'Beschrijving', 'blocks' => [
    ['id' => 'b-1', 'type' => 'text', 'doc' => $doc],
    ['id' => 'b-2', 'type' => 'button', 'label' => 'Naar winkel', 'href' => '/nl/product/boek/'],
    ['id' => 'b-3', 'type' => 'quote', 'text' => 'Citaat'],
    ['id' => 'b-4', 'type' => 'image', 'image' => 'portret', 'alt' => 'Persoon', 'caption' => ''],
    ['id' => 'b-5', 'type' => 'profile', 'image' => 'portret', 'alt' => 'Wie', 'heading' => 'Naam', 'doc' => $doc],
    ['id' => 'b-6', 'type' => 'product', 'group' => '1'],
]];
$pages = ['nl' => $page, 'en' => ['title' => 'Title'] + $page];
$base = compact('library', 'pages');
$read = static fn() => Cms::request($dir, ['op' => 'read'], $base)['state'];
$send = static fn(array $post) => Cms::request($dir, $post, $base)['state'];
$change = static fn(string $op, array $extra = []) => $send(['op' => $op, 'version' => $read()['version']] + $extra);
$save = static fn(array $pages) => $change('save', ['pages' => $pages]);
$reject = static function (callable $fn) use ($read, $check): void {
    $before = $read();
    try {
        $fn();
    } catch (DomainException $e) {
        $check($before === $read(), 'Ongewijzigde staat na afwijzing');
        return;
    }
    throw new RuntimeException('Verwachtte een afwijzing.');
};
try {
    $check(Cms::published($dir) === ['revision' => 0, 'active' => null], 'Ongewijzigde basis');
    $initial = $read();
    $check(!isset($initial['previous']) && $initial['draft'] === null && !$initial['undo'], 'Schone start');
    $check(!file_exists($dir . '/cms.json'), 'Geen opslag bij alleen lezen');
    $check($initial['active']['nl']['blocks'][0]['doc']['content'][0]['content'][0]['marks'][4]['attrs']
        === ['href' => '/shop/'], 'Alleen de interne bestemming behouden');
    $reject(fn() => $change('unknown'));
    $reject(fn() => $change('undo'));
    $reject(fn() => $change('publish'));
    $reject(fn() => $change('discard'));
    $reject(fn() => $save(['nl' => $page]));
    $reject(fn() => $save($pages + ['de' => $page]));
    $reject(fn() => $change('save', ['channel' => 'other', 'pages' => $pages]));
    $reject(fn() => $send(['op' => 'save', 'version' => '0', 'pages' => $pages]));

    foreach (['http://elsewhere.invalid/', '//other/', '/?x=1', '/nl//pad/', '/abc%2F/', '/nl/../', '/x', '/x/1./', '/x/\\', 'javascript:void(0)', "/ok/\n"] as $path) {
        $bad = $pages;
        $bad['nl']['blocks'][1]['href'] = $path;
        $reject(fn() => $save($bad));
        $bad = $pages;
        $bad['en']['blocks'][0]['doc']['content'][0]['content'][0]['marks'][4]['attrs']['href'] = $path;
        $reject(fn() => $save($bad));
    }
    foreach ([
        [0, 'id', 'b-2'], [0, 'id', 'b.1'], [0, 'id', str_repeat('a', 49)],
        [0, 'type', 'html'], [0, 'doc', ['type' => 'paragraph']], [0, 'body', '<script>'],
        [3, 'image', 'unknown'], [3, 'image', '/image.png'], [3, 'caption', []],
        [5, 'group', 1], [5, 'group', '3'], [5, 'stock', 1], [5, 'price', 30],
    ] as [$i, $key, $val]) {
        $bad = $pages;
        $bad['nl']['blocks'][$i][$key] = $val;
        $reject(fn() => $save($bad));
    }
    foreach ([
        ['type' => 'rawHtml'], ['type' => 'text'], ['type' => 'heading', 'attrs' => ['level' => 1]],
        ['type' => 'bulletList', 'content' => [$para]],
        ['type' => 'paragraph', 'content' => [['type' => 'script']]],
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => str_repeat('é', 2501)]]],
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'x', 'marks' => [['type' => 'format']]]]],
    ] as $part) {
        $bad = $pages;
        $bad['nl']['blocks'][0]['doc']['content'][] = $part;
        $reject(fn() => $save($bad));
    }
    foreach (['title' => str_repeat('É', 141), 'seoTitle' => str_repeat('x', 121),
        'description' => str_repeat('x', 321), 'blocks' => []] as $key => $val) {
        $bad = $pages;
        $bad['nl'][$key] = $val;
        $reject(fn() => $save($bad));
    }
    $emptyDoc = ['type' => 'doc', 'content' => [['type' => 'paragraph']]];
    foreach ([[0, 'doc', $emptyDoc], [1, 'label', ''], [1, 'href', ''], [1, 'href', '/onbekend/'], [2, 'text', '  '],
        [3, 'alt', ''], [4, 'alt', ''], [4, 'heading', ''], [4, 'doc', $emptyDoc], [5, 'group', '2']] as [$i, $key, $val]) {
        $draft = $pages;
        $draft['nl']['blocks'][$i][$key] = $val;
        $save($draft);
        $reject(fn() => $change('publish'));
        $change('discard');
    }
    foreach (['title', 'seoTitle', 'description'] as $field) {
        $draft = $pages;
        $draft['en'][$field] = "\u{00a0}\u{200b}";
        $save($draft);
        $reject(fn() => $change('publish'));
        $change('discard');
    }
    $pages['nl']['title'] = 'Test';
    $pages['en']['title'] = 'Trial';
    $draft = $save($pages);
    $check($draft['revision'] === 0 && $draft['active'] === $initial['active'], 'Concept afgeschermd');
    $check(Cms::published($dir) === ['revision' => 0, 'active' => null], 'Winkel ziet geen concept');
    $reject(fn() => $send(['op' => 'publish', 'version' => $draft['version'] - 1]));
    $published = $change('publish');
    $check($published['revision'] === 1 && $published['active'] === $draft['draft'], 'Publicatie beide talen');
    $check(Cms::published($dir) === ['revision' => 1, 'active' => $published['active']], 'Geen interne gegevens');
    $pages['en']['title'] = 'Next';
    $save($pages);
    $reject(fn() => $change('undo'));
    $check(Cms::published($dir)['active'] === $published['active'], 'Geen conceptlek');
    $restored = $change('discard');
    $check($restored['undo'] && !$restored['draft'], 'Herstelpunt na weggooien');
    $change('undo');
    $check(Cms::published($dir) === ['revision' => 2, 'active' => null], 'Herstel basis');
    $save($pages);
    $change('publish');
    $pages['nl']['title'] = 'Derde publicatie';
    $save($pages);
    $change('publish');
    $restored = $change('undo');
    $check(Cms::published($dir)['active']['nl']['title'] === 'Test', 'Herstel eerdere publicatie');
    $check($restored['revision'] === 5 && !$restored['undo'] && count($restored['history']) === 30, 'Revisie en grens van 30 gebeurtenissen');
    $check($restored['history'][0]['action'] === 'undo', 'Nieuwste gebeurtenis vooraan');
    $reject(fn() => $change('undo'));
    echo "CMS 5.4 · $count controles geslaagd.\n";
} finally {
    if (is_file($dir . '/cms.json')) {
        unlink($dir . '/cms.json');
    }
    rmdir($dir);
}
