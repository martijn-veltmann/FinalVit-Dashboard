<?php
declare(strict_types=1);

namespace Holomed\Cms;

use DomainException;
use RuntimeException;

/**
 * One paired NL/EN page in a host-selected, private trial directory.
 * Both callers already hold the same guard as the test shop's order service.
 */
final class Cms
{
    private const LIMIT = 131072;
    private const SHAPES = [
        'text' => ['doc'],
        'image' => ['image', 'alt', 'caption'],
        'profile' => ['image', 'alt', 'heading', 'doc'],
        'product' => ['group'],
        'button' => ['label', 'href'],
        'quote' => ['text'],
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
        self::check(preg_match_all('/./us', $v) <= $max, $name . ' mag maximaal ' . $max . ' tekens bevatten.');
        self::check(!$required || self::filled($v), 'Vul het veld ‘' . $name . '’ in vóór vrijgave.');
        return $v;
    }

    private static function href(mixed $v, bool $required): string
    {
        self::check(is_string($v) && strlen($v) <= 512 &&
            ((!$required && $v === '') || preg_match('~\A/(?:[a-z0-9-]+/)*\z~D', $v) === 1),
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

    private static function block(mixed $block, ?array $library, bool $release): array
    {
        $id = $block['id'] ?? null;
        $type = $block['type'] ?? null;
        self::check(is_string($type) && isset(self::SHAPES[$type]) && is_string($id) &&
            preg_match('/\A[a-z0-9-]{1,48}\z/D', $id) === 1);
        self::fields($block, ['id', 'type', ...self::SHAPES[$type]]);
        $result = ['id' => $id, 'type' => $type];
        foreach (self::SHAPES[$type] as $field) {
            $v = $block[$field];
            if ($field === 'doc') {
                $visible = false;
                $result['doc'] = self::node($v, ['doc'], 0, $visible);
                self::check(!$release || $visible, 'Vul de tekst in of verwijder het lege blok vóór vrijgave.');
            } elseif ($field === 'image' || $field === 'group') {
                $collection = $field === 'image' ? 'images' : 'products';
                self::check(is_string($v) && $v !== '' && ($library === null || isset($library[$collection][$v])),
                    'Kies een beschikbare afbeelding of een artikel uit de lijst.');
                if ($field === 'group' && $release && $library !== null) {
                    self::check(($library['products'][$v]['review'] ?? null) === false,
                        'Kies voor vrijgave een artikel dat niet meer op controle staat.');
                }
                $result[$field] = $v;
            } else {
                $result[$field] = match ($field) {
                    'alt' => self::text($v, 320, 'Alt-tekst', $release),
                    'caption' => self::text($v, 320, 'Bijschrift', false),
                    'heading' => self::text($v, 160, 'Kop', $release),
                    'label' => self::text($v, 120, 'Knoptekst', $release),
                    'href' => self::href($v, $release),
                    'text' => self::text($v, 2500, 'Citaat', $release),
                };
            }
        }
        return $result;
    }

    private static function links(array $node, array $library): void
    {
        foreach ($node as $field => $value) {
            if ($field === 'href') {
                self::check(isset($library['paths'][$value]), 'De interne link ' . $value . ' bestaat niet in deze proefwinkel.');
            } elseif (is_array($value)) {
                self::links($value, $library);
            }
        }
    }

    private static function pages(mixed $pages, ?array $library, bool $release): array
    {
        self::fields($pages, ['nl', 'en']);
        $output = [];
        foreach (['nl', 'en'] as $lang) {
            $p = $pages[$lang];
            try {
                self::fields($p, ['title', 'seoTitle', 'description', 'blocks']);
                $result = [
                    'title' => self::text($p['title'], 140, 'Paginatitel', $release),
                    'seoTitle' => self::text($p['seoTitle'], 120, 'SEO-titel', $release),
                    'description' => self::text($p['description'], 320, 'Omschrijving', $release),
                ];
                $blocks = $p['blocks'];
                self::check(is_array($blocks) && array_is_list($blocks) && count($blocks) >= 1 &&
                    count($blocks) <= 36, 'Een pagina bevat 1 tot 36 blokken.');
                $seen = [];
                foreach ($blocks as $block) {
                    $row = self::block($block, $library, $release);
                    self::check(!isset($seen[$row['id']]), 'Twee blokken hebben dezelfde identificatie.');
                    $seen[$row['id']] = true;
                    if ($release && $library !== null) {
                        self::links($row, $library);
                    }
                    $result['blocks'][] = $row;
                }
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
    private static function load(string $dir): array
    {
        $path = $dir . '/cms.json';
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
        self::fields($s, ['version', 'revision', 'active', 'draft', 'previous', 'undo', 'history']);
        if (!is_int($s['version']) || !is_int($s['revision']) || !is_bool($s['undo']) ||
            !is_array($s['history']) || !array_is_list($s['history']) || count($s['history']) > 30) {
            throw new RuntimeException('Invalid state');
        }
        return $s;
    }

    /** The store gets only this projection, even while a paired draft is saved. */
    public static function published(string $dir): array
    {
        $s = self::load($dir);
        return [
            'revision' => $s['revision'],
            'active' => $s['active'] === null ? null : self::pages($s['active'], null, true),
        ];
    }

    public static function request(string $dir, array $post, array $base): array
    {
        $s = self::load($dir);
        $op = $post['op'] ?? '';
        $library = $base['library'];
        $write = $op !== 'read';
        if ($write) {
            self::check(($post['version'] ?? null) === $s['version'],
                'Deze versie is verouderd. Bewaar je eigen tekst en laad de pagina opnieuw.');
            self::fields($post, $op === 'save' ? ['op', 'version', 'pages'] : ['op', 'version']);
            switch ($op) {
                case 'save':
                    $s['draft'] = self::pages($post['pages'], $library, false);
                    break;
                case 'publish':
                    self::check($s['draft'] !== null, 'Bewaar eerst een concept.');
                    $s['previous'] = $s['active'];
                    $s['active'] = self::pages($s['draft'], $library, true);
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
        $view['active'] = self::pages($s['active'] ?? $base['pages'], $library, true);
        if ($s['draft'] !== null) {
            $view['draft'] = self::pages($s['draft'], $library, false);
        }
        if (!$write) {
            return ['state' => $view, 'library' => $library];
        }
        $body = self::encode($s);
        $tmp = $dir . '/cms.' . bin2hex(random_bytes(16)) . '.tmp';
        if (file_put_contents($tmp, $body) !== strlen($body) || !rename($tmp, $dir . '/cms.json')) {
            @unlink($tmp);
            throw new RuntimeException('Storage error');
        }
        return ['state' => $view];
    }
}
