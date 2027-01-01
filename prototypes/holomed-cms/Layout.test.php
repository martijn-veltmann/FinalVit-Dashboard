<?php
declare(strict_types=1);

use Holomed\Cms\LayoutStore;

if (isset($_SERVER['HTTP_HOST'])) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/storefront.php';

// Standalone, synthetic test. Never include test files in the website build.
$dir = sys_get_temp_dir() . '/layout-' . bin2hex(random_bytes(12));
if (!mkdir($dir, 0700)) {
    throw new RuntimeException('Geen tijdelijke map.');
}
$checks = 0;
$check = static function (bool $ok, string $test) use (&$checks): void {
    if (!$ok) {
        throw new RuntimeException($test);
    }
    ++$checks;
};
$base = ['items' => [], 'alias' => [], 'library' => [
    'paths' => ['/nl/' => true, '/' => true, '/alternative/' => true],
    'images' => ['sample' => ['src' => '/image.png', 'width' => 80, 'height' => 40, 'label' => 'Private']],
]];
$base['items']['home'] = ['id' => 'home', 'label' => ['nl' => 'Start', 'en' => 'Home'],
    'paths' => ['nl' => '/nl/', 'en' => '/']];
foreach ($base['items']['home']['paths'] as $lang => $path) {
    $text = $base['items']['home']['label'][$lang];
    $item = ['label' => $text, 'path' => $path, 'children' => []];
    $group = ['label' => $text, 'path' => '', 'children' => [$item]];
    $base['layout'][$lang] = [
        'header' => [
            'logo' => '', 'alt' => $text, 'account' => $text, 'cart' => $text, 'search' => $text,
            'notice' => '', 'noticePath' => '', 'showAccount' => true, 'showSearch' => true, 'top' => [$item],
        ],
        'menu' => ['desktop' => [$group], 'mobile' => [$group]],
        'footer' => [
            'logo' => '', 'alt' => $text, 'newsletter' => $text, 'intro' => '', 'email' => $text, 'subscribe' => $text,
            'infoTitle' => $text, 'serviceTitle' => $text, 'member' => $text, 'copyright' => $text,
            'rights' => $text, 'showMember' => true, 'showPayments' => true, 'showNewsletter' => false,
            'info' => [], 'service' => [], 'legal' => [$item], 'social' => [],
        ],
    ];
}
$initial = $base['layout'];
$call = static fn(string $op, array $fields = []) => LayoutStore::request(
    $dir, ['section' => 'layout', 'op' => $op] + $fields, $base
);
$reject = static function (string $op, array $request) use ($call, $check): void {
    try {
        $call($op, $request);
        $check(false, 'Ongeldige aanvraag geaccepteerd bij ' . $op);
    } catch (DomainException $e) {
        $check($e->getMessage() !== '', 'Ontbrekende foutmelding');
    }
};
$shop = static fn() => cmsProjection60($dir, [], $base);

try {
    $before = $call('read');
    $check($before['pages'] === $initial && !$before['draft'] && !$before['canUndo'], 'Startwaarden');
    $check($before['version'] === 0 && $before['revision'] === 0, 'Startversie');
    $check($before['choices'] === [$base['items']['home']], 'Alleen primaire paden');
    $check($shop()['layout'] === $initial, 'Originele instellingen');
    $check((array)$shop()['library']['images'] === [], 'Privébeelden afgeschermd');
    foreach (['undo', 'discard', 'publish'] as $op) {
        $reject($op, ['version' => 0]);
    }
    foreach ([
        ['nl.header.top.0.path', '/'],
        ['en.header.noticePath', '/alternative/'],
        ['nl.menu.mobile.0.children.0.path', 'https://invalid.example/'],
        ['en.menu.desktop.0.children', []],
        ['en.menu.desktop.0.extra', true],
        ['nl.header.logo', 'unknown'],
        ['nl.footer.copyright', str_repeat('x', 201)],
        ['en.footer.info', [$group]],
        ['en.footer.service', array_fill(0, 17, $item)],
        ['en.footer.legal', []],
        ['nl.footer.legal.0.label', '<b>HTML</b>'],
        ['nl.footer.showMember', 1],
        ['en.footer.newsletter', '   '],
        ['en.footer.intro', str_repeat('a', 251)],
        ['en.header.noticePath', '@external'],
        ['fr', []],
    ] as [$path, $value]) {
        $bad = $initial;
        $cursor = &$bad;
        foreach (explode('.', $path) as $key) {
            $cursor = &$cursor[$key];
        }
        $cursor = $value;
        unset($cursor);
        $reject('save', ['version' => 0, 'pages' => $bad]);
    }
    $check($call('read') === $before, 'Geweigerde wijziging heeft geen effect');
    $pages = $initial;
    $pages['nl']['header']['logo'] = 'sample';
    $pages['en']['footer']['rights'] = 'Updated';
    $result = $call('save', ['version' => 0, 'pages' => $pages]);
    $check($result['draft'] && $result['version'] === 1 && $result['revision'] === 0, 'Concept');
    $check($shop()['layout'] === $initial && (array)$shop()['library']['images'] === [], 'Concept afgeschermd');
    $reject('publish', ['version' => 0]);
    $result = $call('publish', ['version' => 1]);
    $check(!$result['draft'] && $result['canUndo'] && $result['revision'] === 1, 'Vrijgave');
    $check($shop()['layout'] === $pages, 'Tweetalige publicatie');
    $check($shop()['library']['images']->sample === ['src' => '/image.png', 'width' => 80, 'height' => 40],
        'Geen privévelden in beeldverwijzing');
    $call('save', ['version' => 2, 'pages' => $initial]);
    $reject('undo', ['version' => 3]);
    $check($call('discard', ['version' => 3])['pages'] === $pages, 'Concept verwerpen');
    $result = $call('undo', ['version' => 4]);
    $check($result['pages'] === $initial && !$result['canUndo'] && $result['revision'] === 2, 'Herstel');
    $check($shop()['layout'] === $initial && (array)$shop()['library']['images'] === [], 'Herstel in winkel');
    $reject('undo', ['version' => 5]);
    echo 'Website-instellingen · ' . $checks . " controles geslaagd.\n";
} finally {
    foreach (glob($dir . '/*') as $file) {
        unlink($file);
    }
    rmdir($dir);
}
