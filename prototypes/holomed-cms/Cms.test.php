<?php
declare(strict_types=1);

use Holomed\Cms\Cms;
require_once __DIR__ . '/storefront.php';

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
    'paths' => array_fill_keys(['/shop/', '/nl/product/boek/', '/nl/over/', '/about/', '/nl/nieuws/',
        '/news/', '/help/', '/nl/categorie%C3%ABn/voorbeeld/', '/nl/attribute/Smaak/voorbeeld/'], true),
    'images' => [
        'portret' => ['src' => '/portret.jpg', 'alt' => 'Persoon'],
        'tweede' => ['src' => '/tweede.jpg', 'sku' => 'interne code'],
        'derde' => ['src' => '/derde.jpg'],
    ],
    'products' => [
        '1' => ['review' => false, 'paths' => ['en' => '/shop/', 'nl' => '/nl/product/boek/']],
        '2' => ['review' => true],
        '3' => ['review' => false, 'paths' => ['en' => '/shop/', 'nl' => '/nl/product/boek/']],
    ],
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
$source = [
    ['id' => 'src-1', 'type' => 'source', 'doc' => $doc],
    ['id' => 'src-2', 'type' => 'source', 'doc' => $doc],
];
$news = ['nl' => ['blocks' => $source] + $page, 'en' => ['blocks' => $source] + $page];
$single = ['en' => array_replace($page, ['blocks' => []])];
$items = [];
foreach ([
    ['about', ['nl' => '/nl/over/', 'en' => '/about/'], $pages],
    ['news', ['nl' => '/nl/nieuws/', 'en' => '/news/'], $news],
    ['help', ['en' => '/help/'], $single],
] as [$id, $paths, $pair]) {
    $items[$id] = ['id' => $id, 'label' => array_map(static fn($v) => $v['title'], $pair), 'kind' => 'page',
        'paths' => $paths, 'pages' => $pair];
}
$base = ['items' => $items, 'library' => $library, 'alias' => ['/old/' => '/help/']];
$catalog = [
    'g1' => ['review' => false, 'cents' => 1300, 'stock' => 1024],
    'g3' => ['review' => false, 'cents' => 500, 'stock' => 200],
];
$list = static fn() => Cms::request($dir, ['op' => 'list'], $base);
$shop = static fn() => Cms::published($dir, $base);
$read = static fn(string $id = 'about') => Cms::request($dir, ['op' => 'read', 'id' => $id], $base)['state'];
$send = static fn(array $post) => Cms::request($dir, $post + ['id' => 'about'], $base)['state'];
$alter = static fn(string $id, string $op, array $extra = []) =>
    $send(['id' => $id, 'op' => $op, 'version' => $read($id)['version']] + $extra);
$change = static fn(string $op, array $extra = []) => $send(['op' => $op, 'version' => $read()['version']] + $extra);
$save = static fn(array $pages) => $change('save', ['pages' => $pages]);
$reject = static function (callable $fn) use ($read, $check, $list): void {
    $before = [$read(), $list()];
    try {
        $fn();
    } catch (DomainException $e) {
        $check($before === [$read(), $list()], 'Ongewijzigde staat na afwijzing');
        return;
    }
    throw new RuntimeException('Verwachtte een afwijzing.');
};
try {
    $start = $shop();
    $check(array_keys($start) === ['/nl/over/', '/about/'] && $start['/about/']['revision'] === 0, 'Ongewijzigde basis');
    $initial = $read();
    $check(!isset($initial['previous']) && $initial['draft'] === null && !$initial['undo'], 'Schone start');
    $check(!file_exists($dir . '/cms-about.json'), 'Geen opslag bij alleen lezen');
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
        [5, 'group', 1], [5, 'group', '4'], [5, 'stock', 1], [5, 'price', 30],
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
    $check($shop() === $start, 'Winkel ziet geen concept');
    $reject(fn() => $send(['op' => 'publish', 'version' => $draft['version'] - 1]));
    $published = $change('publish');
    $check($list()['items'][0]['custom'], 'Afwijkende publicatie in overzicht');
    $check($published['revision'] === 1 && $published['active'] === $draft['draft'], 'Publicatie beide talen');
    $check($shop()['/about/'] === ['id' => 'about', 'revision' => 1, 'kind' => 'page', 'page' => $published['active']['en']], 'Geen interne gegevens');
    $pages['en']['title'] = 'Next';
    $save($pages);
    $reject(fn() => $change('undo'));
    $check($shop()['/about/']['page'] === $published['active']['en'], 'Geen conceptlek');
    $restored = $change('discard');
    $check($restored['undo'] && !$restored['draft'], 'Herstelpunt na weggooien');
    $change('undo');
    $check(!$list()['items'][0]['custom'], 'Terug naar de basis in het paginaoverzicht');
    $check($shop()['/about/']['revision'] === 2 && $shop()['/about/']['page'] === $start['/about/']['page'], 'Herstel basis');
    $save($pages);
    $change('publish');
    $pages['nl']['title'] = 'Derde publicatie';
    $save($pages);
    $change('publish');
    $restored = $change('undo');
    $check($shop()['/nl/over/']['page']['title'] === 'Test', 'Herstel eerdere publicatie');
    $check($restored['revision'] === 5 && !$restored['undo'] && count($restored['history']) === 30, 'Revisie en grens van 30 gebeurtenissen');
    $check($restored['history'][0]['action'] === 'undo', 'Nieuwste gebeurtenis vooraan');
    $reject(fn() => $change('undo'));

    // The catalog is server-defined. Pair IDs never come from a file path supplied by the editor.
    $overview = $list();
    $check(array_keys($overview) === ['items', 'alias'] && $overview['alias'] === $base['alias'], 'Oude paden alleen in het beheer');
    $check(array_column($overview['items'], 'id') === ['about', 'news', 'help'], 'Vaste paginavolgorde');
    $check(array_keys($overview['items'][0]) === ['id', 'kind', 'label', 'paths', 'revision', 'version', 'draft', 'custom'], 'Samenvatting zonder pagina-inhoud');
    $check(array_column($overview['items'], 'revision') === [5, 0, 0], 'Onafhankelijke revisies in het overzicht');
    $pair = Cms::request($dir, ['op' => 'read', 'id' => 'news'], $base);
    $check(array_keys($pair['library']) === ['images', 'products'] && $pair['state']['version'] === 0, 'Alleen de bewerkbare bibliotheek');
    $reject(fn() => Cms::request($dir, ['op' => 'read'], $base));
    $reject(fn() => Cms::request($dir, ['op' => 'list', 'id' => 'about'], $base));
    $reject(fn() => Cms::request($dir, ['op' => 'read', 'id' => 'about', 'host' => 'x'], $base));
    foreach (['../news', 'news.json', 'NEWS', '', str_repeat('x', 49), 'unknown', 0, [], null] as $id) {
        $reject(fn() => Cms::request($dir, ['op' => 'read', 'id' => $id], $base));
    }

    $aboutBefore = $read();
    $shopBefore = $shop();
    $newsInitial = $read('news')['active'];
    $adjusted = $newsInitial;
    $adjusted['nl']['title'] = 'Gewijzigde kop';
    $n = $alter('news', 'save', ['pages' => $adjusted]);
    $check($n['version'] === 1 && $n['revision'] === 0 && $n['active'] === $newsInitial, 'Concept per paginapaar');
    $check($list()['items'][1]['draft'] === true && $list()['items'][0]['draft'] === false, 'Conceptstatus per paar');
    $check($shop() === $shopBefore && $read() === $aboutBefore, 'Los concept buiten de winkel');
    $h = $alter('help', 'save', ['pages' => $single]);
    $check($h['version'] === 1 && $read('news') === $n, 'Twee gelijktijdige concepten');
    $reject(fn() => $send(['id' => 'news', 'op' => 'publish', 'version' => 0]));
    $reject(fn() => $alter('help', 'save', ['pages' => $news]));
    $reject(fn() => $alter('news', 'save', ['pages' => $single]));
    $alter('help', 'publish');
    $check(!isset($shop()['/help/']) && $read('news') === $n, 'Eéntalige lege basis zonder onnodige winkelpagina');
    $alter('news', 'publish');
    $routes = $shop();
    $check(array_keys($routes) === ['/nl/over/', '/about/', '/nl/nieuws/'], 'Alleen gewijzigde taalpaden en beide basistalen');
    $check($routes['/nl/nieuws/']['page']['blocks'] === [
        ['id' => 'src-1', 'type' => 'source', 'unchanged' => true],
        ['id' => 'src-2', 'type' => 'source', 'unchanged' => true],
    ], 'Geen herbouw van ongewijzigde brontekst');
    $check($routes['/nl/nieuws/']['revision'] === 1 && $routes['/nl/nieuws/']['page']['title'] === 'Gewijzigde kop',
        'Paginatitel afzonderlijk gepubliceerd');
    $next = $adjusted;
    $next['en']['blocks'][1]['doc']['content'][0]['content'][0]['text'] = 'Changed';
    array_splice($next['en']['blocks'], 1, 0, [['type' => 'quote', 'id' => 'q', 'text' => 'Between']]);
    $alter('news', 'save', ['pages' => $next]);
    $alter('news', 'publish');
    $en = $shop()['/news/']['page']['blocks'];
    $check($en[0]['unchanged'] === true && $en[1]['text'] === 'Between' && $en[2]['doc'] === $next['en']['blocks'][2]['doc'],
        'Alleen gewijzigd bronblok verstuurd naast invoeging');
    $alter('news', 'undo');
    $check(!isset($shop()['/news/']) && $shop()['/nl/nieuws/']['revision'] === 3, 'Herstel per paar');
    $check($read() === $aboutBefore && $read('help')['revision'] === 1, 'Ongewijzigde andere paren bij herstel');
    $alter('help', 'undo');
    $check($read('help')['active'] === $single && $read('help')['revision'] === 2, 'Eéntalige basis hersteld');

    foreach (['src-x', 'src-2'] as $unknown) {
        $bad = $newsInitial;
        $bad['nl']['blocks'][0]['id'] = $unknown;
        $reject(fn() => $alter('news', 'save', ['pages' => $bad]));
    }
    foreach ([[], [$source[1]], array_reverse($source)] as $blocks) {
        $bad = $newsInitial;
        $bad['nl']['blocks'] = $blocks;
        $alter('news', 'save', ['pages' => $bad]);
        $reject(fn() => $alter('news', 'publish'));
        $alter('news', 'discard');
    }
    $bad = $newsInitial;
    $bad['en']['blocks'][0] = ['id' => 'src-1', 'type' => 'quote', 'text' => 'Replacement'];
    $reject(fn() => $alter('news', 'save', ['pages' => $bad]));
    $bad = $newsInitial;
    $bad['en']['blocks'][0]['doc'] = $emptyDoc;
    $alter('news', 'save', ['pages' => $bad]);
    $reject(fn() => $alter('news', 'publish'));
    $alter('news', 'discard');
    $bad = $pages;
    $bad['nl']['blocks'][] = $source[0];
    $reject(fn() => $save($bad));

    $suite = $single;
    $blocks = [
        ['type' => 'hero', 'heading' => 'Hero', 'text' => 'Inleiding', 'image' => 'portret', 'alt' => 'Portret',
            'label' => 'Meer', 'href' => '/nl/categorie%C3%ABn/voorbeeld/', 'tone' => 'forest'],
        ['type' => 'split', 'heading' => 'Kop', 'doc' => $doc, 'image' => 'portret', 'alt' => 'Foto', 'side' => 'left'],
        ['type' => 'banner', 'heading' => 'Banner', 'text' => 'Tekst', 'label' => 'Lees', 'href' => '/nl/attribute/Smaak/voorbeeld/', 'tone' => 'sage'],
        ['type' => 'columns', 'heading' => 'Kolom', 'text' => 'Een', 'second' => 'Volgende', 'body' => 'Twee'],
        ['type' => 'cards', 'heading' => 'Kaarten', 'items' => [
            ['heading' => 'Een', 'text' => 'Zonder link', 'label' => '', 'href' => ''],
            ['heading' => 'Twee', 'text' => 'Met link', 'label' => 'Winkel', 'href' => '/shop/'],
        ]],
        ['type' => 'gallery', 'items' => [['image' => 'tweede', 'alt' => 'Foto', 'caption' => '']]],
        ['type' => 'faq', 'heading' => 'Vragen', 'items' => [['heading' => 'Vraag', 'text' => 'Antwoord']]],
        ['type' => 'products', 'heading' => 'Producten', 'items' => [['group' => '3']]],
        ['type' => 'note', 'heading' => 'Let op', 'text' => 'Belangrijk', 'tone' => 'sand'],
        ['type' => 'heading', 'heading' => 'Titel'],
        ['type' => 'divider', 'space' => 'large'],
    ];
    foreach ($blocks as $k => $block) {
        $suite['en']['blocks'][] = ['id' => 'item-' . $k] + $block;
    }
    $helpSave = static fn(array $p) => $alter('help', 'save', ['pages' => $p]);
    $helpSave($suite);
    $snap = cmsProjection55($dir, $catalog, $base);
    $check(!isset($snap['routes']['/help/']) && !isset($snap['library']['images']->tweede) &&
        !isset($snap['library']['products']->{'3'}), 'Afgeschermde conceptverwijzingen');
    $alter('help', 'publish');
    $snap = cmsProjection55($dir, $catalog, $base);
    $check(array_column($snap['routes']['/help/']['page']['blocks'], 'type') === array_column($blocks, 'type'), 'Alle elf extra soorten');
    $check((array) $snap['library']['images'] === ['portret' => ['src' => '/portret.jpg'], 'tweede' => ['src' => '/tweede.jpg']],
        'Ook galerijfoto, geen interne gegevens of ongebruikte afbeelding');
    $check($snap['library']['products']->{'3'}['cents'] === 500 &&
        !isset($snap['library']['products']->{'3'}['stock']), 'Geneste producten met prijs zonder hoeveelheid');
    $held = $catalog;
    $held['g3']['review'] = true;
    $check(!isset(cmsProjection55($dir, $held, $base)['library']['products']->{'3'}), 'Blokkering op actuele productstatus');
    $alter('help', 'undo');
    $check(!isset($shop()['/help/']), 'Herstel naar de oorspronkelijke winkelpagina');

    foreach ([
        [0, 'tone', 'blue'], [0, 'alt', true], [0, 'href', '/bad/%252F/'], [0, 'href', '/%ab/'],
        [0, 'href', '/%2f/'], [0, 'href', '/%2E%2e/'], [0, 'href', '/%5C/'], [0, 'href', '/%AA%/'],
        [0, 'image', 'onbekend'], [1, 'side', 'center'], [1, 'doc', []], [2, 'tone', null],
        [3, 'second', str_repeat('x', 161)], [4, 'items', []], [4, 'items', [['heading' => 'Kop']]],
        [5, 'items', [['image' => 'unknown', 'alt' => 'Alt', 'caption' => '']]],
        [6, 'items', [['heading' => 'Titel', 'text' => 'Tekst', 'extra' => 'X']]],
        [7, 'items', [['group' => '5']]], [7, 'items', [['group' => '1', 'cents' => 1]]],
        [8, 'tone', []], [9, 'heading', false], [10, 'space', 'xl'], [10, 'type', 'video'],
    ] as [$i, $key, $value]) {
        $bad = $suite;
        $bad['en']['blocks'][$i][$key] = $value;
        $reject(fn() => $helpSave($bad));
    }
    foreach ([4 => 4, 5 => 8, 6 => 8, 7 => 4] as $i => $max) {
        $bad = $suite;
        $bad['en']['blocks'][$i]['items'] = array_fill(0, $max, $blocks[$i]['items'][0]);
        $helpSave($bad);
        $bad['en']['blocks'][$i]['items'][] = $blocks[$i]['items'][0];
        $reject(fn() => $helpSave($bad));
        $alter('help', 'discard');
    }
    foreach ([
        [0, 'alt', ''], [0, 'href', ''], [1, 'doc', $emptyDoc], [1, 'alt', ''], [2, 'label', ''],
        [2, 'href', '/onbekend/'], [3, 'second', ''], [3, 'body', ''],
        [4, 'items', [['heading' => 'Titel', 'text' => 'Tekst', 'label' => 'Link', 'href' => '']]],
        [4, 'items', [['heading' => 'Titel', 'text' => 'Tekst', 'label' => '', 'href' => '/shop/']]],
        [4, 'items', [['heading' => 'Titel', 'text' => 'Tekst', 'label' => 'Lees', 'href' => '/onbekend/']]],
        [5, 'items', [['image' => 'portret', 'alt' => '', 'caption' => 'Bijschrift']]],
        [6, 'items', [['heading' => 'Vraag', 'text' => '']]], [7, 'items', [['group' => '2']]],
        [8, 'text', ''], [9, 'heading', ''],
    ] as [$i, $key, $value]) {
        $bad = $suite;
        $bad['en']['blocks'][$i][$key] = $value;
        $helpSave($bad);
        $reject(fn() => $alter('help', 'publish'));
        $alter('help', 'discard');
    }
    $many = $single;
    for ($i = 1; $i <= 72; $i++) {
        $many['en']['blocks'][] = ['id' => 'blok-' . $i, 'type' => 'divider', 'space' => 'small'];
    }
    $helpSave($many);
    $many['en']['blocks'][] = ['id' => 'nog-een', 'type' => 'divider', 'space' => 'medium'];
    $reject(fn() => $helpSave($many));
    $alter('help', 'discard');
    $many['en']['blocks'] = array_slice($many['en']['blocks'], 0, 37);
    $reject(fn() => $save($many + ['nl' => $page]));
    $check($read() === $aboutBefore, 'Latere publicaties veranderen de overige paren nooit.');
    echo "CMS 5.5 · $count controles geslaagd.\n";
} finally {
    foreach (array_keys($items) as $key) {
        $file = $dir . '/cms-' . $key . '.json';
        if (is_file($file)) unlink($file);
    }
    rmdir($dir);
}
