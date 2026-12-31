<?php
declare(strict_types=1);

namespace Holomed\Cms;

use DomainException;
use RuntimeException;

/**
 * Independent page pairs in a host-selected, private trial directory.
 * Both callers already hold the same guard as the test shop's order service.
 */
final class Cms
{
    private const LIMIT = 524288;
    private const SHAPES = [
        'text' => ['doc'],
        'title' => [],
        'native' => ['key', 'label'],
        'table' => ['rows', 'header'],
        'image' => ['image', 'alt', 'caption'],
        'profile' => ['image', 'alt', 'heading', 'doc'],
        'product' => ['group'],
        'button' => ['label', 'href'],
        'quote' => ['text'],
        'hero' => ['heading', 'text', 'image', 'alt', 'label', 'href', 'tone'],
        'split' => ['heading', 'doc', 'image', 'alt', 'side'],
        'banner' => ['heading', 'text', 'label', 'href', 'tone'],
        'columns' => ['heading', 'text', 'second', 'body'],
        'cards' => ['heading', 'items'],
        'gallery' => ['items'],
        'faq' => ['heading', 'items'],
        'products' => ['heading', 'items'],
        'webwinkelkeur' => ['title', 'view', 'limit'],
        'note' => ['heading', 'text', 'tone'],
        'heading' => ['heading'],
        'divider' => ['space'],
    ];
    private const ITEMS = [
        'cards' => ['heading', 'text', 'label', 'href'],
        'gallery' => ['image', 'alt', 'caption'],
        'faq' => ['heading', 'text'],
        'products' => ['group'],
    ];
    private const OPTIONS = [
        'tone' => ['forest', 'sage', 'sand', 'white'],
        'side' => ['left', 'right'],
        'space' => ['small', 'medium', 'large'],
    ];

    private static function check(bool $valid, string $reason = 'Controleer de structuur van de pagina.'): void
    {
        if (!$valid) {
            throw new DomainException($reason);
        }
    }

    private static function fields(mixed $value, array $keys): void
    {
        self::check(is_array($value) && count($value) === count($keys) && !array_diff($keys, array_keys($value)));
    }

    private static function filled(string $text): bool
    {
        return preg_match('/[^\s\p{Z}\p{Cf}]/u', $text) === 1;
    }

    private static function text(mixed $v, int $max, string $name, bool $required): string
    {
        self::check(is_string($v) && !preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $v));
        $length = preg_match_all('/./us', $v);
        self::check($length !== false && $length <= $max, $name . ' mag maximaal ' . $max . ' tekens bevatten.');
        self::check(!$required || self::filled($v), 'Vul het veld ‘' . $name . '’ in vóór vrijgave.');
        return $v;
    }

    private static function href(mixed $v, bool $required): string
    {
        self::check(is_string($v) && strlen($v) <= 512 &&
            ((!$required && $v === '') ||
            (preg_match('~\A/(?:(?:[a-zA-Z0-9-]|%[a-fA-F0-9]{2})+/)*\z~D', $v) === 1 &&
             !preg_match('/%2f/i', $v) &&
             preg_match('~\A/(?:[\p{L}\p{M}\p{N}-]+/)*\z~Du', rawurldecode($v)) === 1)),
            'Gebruik een intern adres dat begint en eindigt met een schuine streep.');
        return $v;
    }

    private static function marks(mixed $values): array
    {
        self::check(is_array($values) && array_is_list($values) && count($values) <= 5);
        $result = [];
        foreach ($values as $value) {
            $type = $value['type'] ?? null;
            self::check(in_array($type, ['bold', 'italic', 'underline', 'strike', 'link'], true) &&
                !isset($result[$type]), 'Deze tekstopmaak wordt niet ondersteund.');
            $result[$type] = ['type' => $type];
            if ($type === 'link') {
                $result[$type]['attrs'] = ['href' => self::href($value['attrs']['href'] ?? null, true)];
            }
        }
        return array_values($result);
    }

    /** Rebuild structured content from permitted fields. No HTML, CSS or URL attributes are copied. */
    private static function node(mixed $value, array $allowed, int $depth, bool &$visible): array
    {
        $type = $value['type'] ?? null;
        self::check(is_array($value) && $depth <= 10 && in_array($type, $allowed, true),
            'Deze tekststructuur wordt niet ondersteund.');
        $node = ['type' => $type];
        if ($type === 'hardBreak' || $type === 'text') {
            self::check(!array_key_exists('content', $value));
            if ($type === 'text') {
                $text = self::text($value['text'] ?? null, 2500, 'Tekstfragment', false);
                if ($text === '') {
                    return []; // ProseMirror represents an empty paragraph without text children.
                }
                $visible = $visible || self::filled($text);
                $node['text'] = $text;
            }
            $marks = self::marks($value['marks'] ?? []);
            if ($marks !== []) {
                $node['marks'] = $marks;
            }
            return $node;
        }

        $lists = ['bulletList', 'orderedList'];
        $inline = in_array($type, ['paragraph', 'heading'], true);
        $content = $value['content'] ?? [];
        self::check(is_array($content) && array_is_list($content) && ($inline || $content !== []));
        if ($type === 'heading') {
            $level = $value['attrs']['level'] ?? null;
            self::check(in_array($level, [2, 3], true), 'Gebruik kopniveau 2 of 3 binnen de tekst.');
            $node['attrs'] = ['level' => $level];
        }
        if ($type === 'orderedList') {
            $start = $value['attrs']['start'] ?? 1;
            self::check(is_int($start) && $start >= 1 && $start <= 99999);
            $node['attrs'] = ['start' => $start];
        }
        foreach ($content as $index => $child) {
            $permitted = match ($type) {
                'orderedList', 'bulletList' => ['listItem'],
                'paragraph', 'heading' => ['text', 'hardBreak'],
                'listItem' => $index === 0 ? ['paragraph'] : ['paragraph', 'heading', ...$lists],
                'doc' => ['paragraph', 'heading', ...$lists],
            };
            $part = self::node($child, $permitted, $depth + 1, $visible);
            if ($part !== []) {
                $node['content'][] = $part;
            }
        }
        return $node;
    }

    private static function block(mixed $block, array $library, bool $release): array
    {
        $id = $block['id'] ?? null;
        $type = $block['type'] ?? null;
        self::check(is_string($type) && isset(self::SHAPES[$type]) && is_string($id) &&
            preg_match('/\A[a-z0-9-]{1,48}\z/D', $id) === 1);
        self::fields($block, ['id', 'type', ...self::SHAPES[$type]]);
        $result = ['id' => $id, 'type' => $type];
        if ($type === 'native') {
            self::check(str_starts_with($id, 'fn-') && strlen($id) > 3 &&
                is_string($block['key']) && self::filled($block['key']) &&
                is_string($block['label']) && self::filled($block['label']));
            return $result + ['key' => $block['key'], 'label' => $block['label']];
        }
        if ($type === 'title') {
            self::check($id === 'page-title', 'Behoud het oorspronkelijke titelblok.');
            return $result;
        }
        if ($type === 'webwinkelkeur') {
            // Only layout belongs to the CMS. The shop supplies the profile, score and reviews.
            $heading = self::text($block['title'], 100, 'Kop van WebwinkelKeur', false);
            self::check(self::filled($heading) && !preg_match('/[<>\r\n\t]/', $heading),
                'Vul bij WebwinkelKeur een kop in als één regel gewone tekst.');
            self::check(in_array($block['view'], ['score', 'cards', 'list'], true),
                'Kies de winkelscore, kaarten of een lijst voor WebwinkelKeur.');
            self::check(is_int($block['limit']) && $block['limit'] >= 1 && $block['limit'] <= 6,
                'Kies 1 tot 6 beoordelingen voor WebwinkelKeur.');
            return $result + ['title' => $heading, 'view' => $block['view'], 'limit' => $block['limit']];
        }
        if ($type === 'table') {
            $rows = $block['rows'];
            self::check(is_bool($block['header']));
            self::check(is_array($rows) && array_is_list($rows) && count($rows) >= 1 && count($rows) <= 100,
                'Een tabel bevat 1 tot 100 rijen.');
            foreach ($rows as $row) {
                self::check(is_array($row) && array_is_list($row) && count($row) >= 1 && count($row) <= 20,
                    'Een tabelrij bevat 1 tot 20 cellen.');
                foreach ($row as $cell) {
                    self::text($cell, self::LIMIT, 'Tabelcel', false);
                }
            }
            return $result + ['rows' => $rows, 'header' => $block['header']];
        }
        return $result + self::values($type, $block, self::SHAPES[$type], $library, $release);
    }

    private static function values(string $type, array $block, array $fields, array $library, bool $release): array
    {
        $result = [];
        $linkRequired = $release && ($type !== 'cards' || ($block['label'] ?? '') !== '' || ($block['href'] ?? '') !== '');
        foreach ($fields as $field) {
            $v = $block[$field];
            if ($field === 'items') {
                $limit = in_array($type, ['cards', 'products'], true) ? 4 : 8;
                self::check(is_array($v) && array_is_list($v) && count($v) >= 1 && count($v) <= $limit,
                    'Dit blok heeft 1 tot ' . $limit . ' onderdelen nodig.');
                foreach ($v as $item) {
                    self::fields($item, self::ITEMS[$type]);
                    $result['items'][] = self::values($type, $item, self::ITEMS[$type], $library, $release);
                }
            } elseif (isset(self::OPTIONS[$field])) {
                self::check(in_array($v, self::OPTIONS[$field], true));
                $result[$field] = $v;
            } elseif ($field === 'doc') {
                $visible = false;
                $result['doc'] = self::node($v, ['doc'], 0, $visible);
                self::check(!$release || $visible, 'Vul de tekst in of verwijder het lege blok vóór vrijgave.');
            } elseif ($field === 'image' || $field === 'group') {
                $collection = $field === 'image' ? 'images' : 'products';
                self::check(is_string($v) && $v !== '' && isset($library[$collection][$v]),
                    'Kies een beschikbare afbeelding of een artikel uit de lijst.');
                if ($field === 'group' && $release) {
                    self::check(($library['products'][$v]['review'] ?? null) === false,
                        'Kies voor vrijgave een artikel dat niet meer op controle staat.');
                }
                $result[$field] = $v;
            } else {
                $result[$field] = match ($field) {
                    'alt' => self::text($v, 320, 'Alt-tekst', $release),
                    'caption' => self::text($v, 320, 'Bijschrift', false),
                    'heading', 'second' => self::text($v, 160, 'Kop', $release),
                    'label' => self::text($v, 120, 'Knoptekst', $linkRequired),
                    'href' => self::href($v, $linkRequired),
                    'text', 'body' => self::text($v, 2500, 'Tekst', $release),
                };
            }
        }
        return $result;
    }

    private static function links(array $node, array $library): void
    {
        foreach ($node as $field => $value) {
            if ($field === 'href' && $value !== '') {
                self::check(isset($library['paths'][$value]), 'De interne link ' . $value . ' bestaat niet in deze proefwinkel.');
            } elseif (is_array($value)) {
                self::links($value, $library);
            }
        }
    }

    /** Compare canonical fixed blocks by ID, never by their position in the page. */
    private static function requiredBlocks(array $original): array
    {
        $required = [];
        foreach ($original['blocks'] as $block) {
            if (in_array($block['type'], ['title', 'native'], true)) {
                $fixed = self::block($block, [], true);
                self::check(!isset($required[$fixed['id']]), 'Dubbel vast onderdeel in de basispagina.');
                $required[$fixed['id']] = $fixed;
            }
        }
        self::check(($required['page-title']['type'] ?? null) === 'title',
            'De basispagina mist het titelblok.');
        return $required;
    }

    private static function pages(mixed $pages, array $item, array $library, bool $release): array
    {
        $languages = array_keys($item['pages']);
        self::check($languages !== [] && !array_diff($languages, ['nl', 'en']));
        self::fields($pages, $languages);
        $output = [];
        foreach ($languages as $lang) {
            $p = $pages[$lang];
            try {
                self::fields($p, ['title', 'seoTitle', 'description', 'blocks']);
                $result = [
                    'title' => self::text($p['title'], 140, 'Paginatitel', $release),
                    'seoTitle' => self::text($p['seoTitle'], 120, 'SEO-titel', $release),
                    'description' => self::text($p['description'], 320, 'Omschrijving', $release),
                    'blocks' => [],
                ];
                $blocks = $p['blocks'];
                self::check(is_array($blocks) && array_is_list($blocks) && count($blocks) >= 1 &&
                    count($blocks) <= 240, 'Een pagina bevat 1 tot 240 blokken.');
                $required = self::requiredBlocks($item['pages'][$lang]);
                $seen = [];
                foreach ($blocks as $block) {
                    $row = self::block($block, $library, $release);
                    $id = $row['id'];
                    self::check(!isset($seen[$id]), 'Twee blokken hebben dezelfde identificatie.');
                    if (isset($required[$id]) || in_array($row['type'], ['title', 'native'], true)) {
                        self::check(($required[$id] ?? null) === $row,
                            'Gebruik uitsluitend de oorspronkelijke titel en vaste functies van deze pagina.');
                        unset($required[$id]);
                    }
                    $seen[$id] = true;
                    if ($release) {
                        self::links($row, $library);
                    }
                    $result['blocks'][] = $row;
                }
                self::check(!$required, 'Behoud de paginatitel en alle vaste functies.');
                $output[$lang] = $result;
            } catch (DomainException $e) {
                throw new DomainException(strtoupper($lang) . ' · ' . $e->getMessage());
            }
        }
        self::check(strlen(self::encode($output)) <= self::LIMIT, 'Verklein de pagina en probeer het opnieuw.');
        return $output;
    }

    private static function encode(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function item(array $base, mixed $id): array
    {
        self::check(is_string($id) && preg_match('/\A[a-z0-9-]{1,48}\z/D', $id) === 1 &&
            ($base['items'][$id]['id'] ?? null) === $id, 'Kies een bestaande pagina uit de lijst.');
        return $base['items'][$id];
    }

    private static function load(string $dir, string $id): array
    {
        $path = $dir . '/cms-' . $id . '.json';
        if (is_link($path)) {
            throw new RuntimeException('Invalid path');
        }
        if (!file_exists($path)) {
            return [
                'version' => 0, 'revision' => 0, 'active' => null, 'draft' => null,
                'previous' => null, 'undo' => false, 'history' => [],
            ];
        }
        if (!is_file($path) || filesize($path) > 4 * self::LIMIT) {
            throw new RuntimeException('Invalid storage');
        }
        $s = json_decode(file_get_contents($path), true, 48, JSON_THROW_ON_ERROR);
        self::fields($s, ['id', 'version', 'revision', 'active', 'draft', 'previous', 'undo', 'history']);
        if ($s['id'] !== $id || !is_int($s['version']) || !is_int($s['revision']) ||
            $s['revision'] < 0 || $s['version'] < $s['revision'] || !is_bool($s['undo']) ||
            !is_array($s['history']) || !array_is_list($s['history']) || count($s['history']) > 30) {
            throw new RuntimeException('Invalid state');
        }
        unset($s['id']);
        return $s;
    }

    /** One directory scan under the shared lock. Only read state for edited pairs. */
    private static function states(string $dir, array $base, bool $shop): iterable
    {
        $files = array_flip(scandir($dir, SCANDIR_SORT_NONE));
        foreach ($base['items'] as $key => $_) {
            $id = (string) $key;
            $item = self::item($base, $id);
            $state = null;
            if (isset($files['cms-' . $id . '.json'])) {
                $state = self::load($dir, $id);
            }
            if ($shop && $id !== 'about' && !isset($state['active'])) {
                continue;
            }
            yield [$item, $state];
        }
    }

    private static function overview(string $dir, array $base): array
    {
        $items = [];
        foreach (self::states($dir, $base, false) as [$item, $s]) {
            $items[] = [
                'id' => $item['id'], 'kind' => $item['kind'], 'label' => $item['label'],
                'paths' => $item['paths'], 'revision' => $s['revision'] ?? 0,
                'version' => $s['version'] ?? 0, 'draft' => isset($s['draft']),
                'custom' => isset($s['active']) && $s['active'] !== self::pages($item['pages'], $item, $base['library'], true),
            ];
        }
        return ['items' => $items, 'alias' => $base['alias']];
    }

    /** Publish complete blocks for changed language routes and both About pages only. */
    public static function published(string $dir, array $base): array
    {
        $routes = [];
        foreach (self::states($dir, $base, true) as [$item, $s]) {
            $original = self::pages($item['pages'], $item, $base['library'], true);
            $active = isset($s['active']) ? self::pages($s['active'], $item, $base['library'], true) : $original;
            foreach ($active as $language => $page) {
                if ($item['id'] !== 'about' && $page === $original[$language]) {
                    continue;
                }
                $path = $item['paths'][$language];
                self::check(isset($base['library']['paths'][$path]) && !isset($routes[$path]));
                $routes[$path] = ['id' => $item['id'], 'revision' => $s['revision'] ?? 0,
                    'kind' => $item['kind'], 'page' => $page];
            }
        }
        return $routes;
    }

    public static function request(string $dir, array $post, array $base): array
    {
        $op = $post['op'] ?? '';
        if ($op === 'list') {
            self::fields($post, ['op']);
            return self::overview($dir, $base);
        }
        $item = self::item($base, $post['id'] ?? null);
        $id = $item['id'];
        $s = self::load($dir, $id);
        $library = $base['library'];
        $write = $op !== 'read';
        if (!$write) {
            self::fields($post, ['op', 'id']);
        } else {
            self::check(($post['version'] ?? null) === $s['version'],
                'Deze versie is verouderd. Bewaar je eigen tekst en laad de pagina opnieuw.');
            self::fields($post, $op === 'save' ? ['op', 'id', 'version', 'pages'] : ['op', 'id', 'version']);
            switch ($op) {
                case 'save':
                    $s['draft'] = self::pages($post['pages'], $item, $library, false);
                    break;
                case 'publish':
                    self::check($s['draft'] !== null, 'Bewaar eerst een concept.');
                    $s['previous'] = $s['active'];
                    $s['active'] = self::pages($s['draft'], $item, $library, true);
                    $s['draft'] = null;
                    $s['undo'] = true;
                    ++$s['revision'];
                    break;
                case 'discard':
                    self::check($s['draft'] !== null, 'Er is geen concept.');
                    $s['draft'] = null;
                    break;
                case 'undo':
                    self::check($s['undo'] && $s['draft'] === null,
                        'Herstel vereist een vorige publicatie zonder openstaand concept.');
                    $s['active'] = $s['previous'];
                    $s['previous'] = null;
                    $s['undo'] = false;
                    ++$s['revision'];
                    break;
                default:
                    throw new DomainException('Onbekende paginabewerking.');
            }
            ++$s['version'];
            array_unshift($s['history'], ['action' => $op, 'time' => time(), 'revision' => $s['revision']]);
            $s['history'] = array_slice($s['history'], 0, 30);
        }
        $view = $s;
        unset($view['previous']);
        $view['active'] = self::pages($s['active'] ?? $item['pages'], $item, $library, true);
        if ($s['draft'] !== null) {
            $view['draft'] = self::pages($s['draft'], $item, $library, false);
        }
        if (!$write) {
            return ['state' => $view,
                'library' => ['images' => $library['images'], 'products' => $library['products']]];
        }
        $body = self::encode(['id' => $id] + $s);
        $tmp = $dir . '/cms.' . bin2hex(random_bytes(16)) . '.tmp';
        if (file_put_contents($tmp, $body) !== strlen($body) || !rename($tmp, $dir . '/cms-' . $id . '.json')) {
            @unlink($tmp);
            throw new RuntimeException('Storage error');
        }
        return ['state' => $view];
    }
}
