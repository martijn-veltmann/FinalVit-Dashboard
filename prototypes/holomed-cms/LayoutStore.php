<?php
declare(strict_types=1);

namespace Holomed\Cms;

use DomainException;
use RuntimeException;

/**
 * Bilingual, site-wide settings of a single test shop. The caller selects the
 * private directory after authentication and holds the shared shop lock.
 */
final class LayoutStore
{
    private const FILE = '/website-layout.json';
    private const LIMIT = 524288;
    private const FIELDS = [
        'header' => [
            'logo' => 'image', 'alt' => 120, 'search' => 120, 'account' => 120, 'cart' => 120,
            'notice' => 140, 'noticePath' => 'path', 'showSearch' => 'flag', 'showAccount' => 'flag',
            'top' => [8, 1, false],
        ],
        'menu' => [
            'desktop' => [8, 3, true], 'mobile' => [16, 3, true],
        ],
        'footer' => [
            'logo' => 'image', 'alt' => 120, 'newsletter' => 120, 'intro' => 250, 'email' => 120, 'subscribe' => 120,
            'infoTitle' => 120, 'serviceTitle' => 120, 'member' => 120, 'copyright' => 200, 'rights' => 120,
            'showNewsletter' => 'flag', 'showPayments' => 'flag', 'showMember' => 'flag',
            'info' => [16, 1, false], 'service' => [16, 1, false],
            'legal' => [8, 1, true], 'social' => [8, 1, false],
        ],
    ];

    private static function check(bool $valid, string $reason = 'Controleer de structuur van de website-instellingen.'): void
    {
        if (!$valid) {
            throw new DomainException($reason);
        }
    }

    private static function fields(mixed $value, array $keys): void
    {
        self::check(is_array($value) && count($value) === count($keys) && !array_diff($keys, array_keys($value)));
    }

    private static function encode(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function text(mixed $value, int $max, string $field, bool $optional = false): void
    {
        self::check(is_string($value) && preg_match('/[\p{C}<>]/u', $value) === 0,
            $field . ' mag alleen gewone tekst bevatten.');
        $size = preg_match_all('/./us', $value);
        self::check($size !== false && $size <= $max, $field . ' mag maximaal ' . $max . ' tekens bevatten.');
        self::check($optional || preg_match('/[^\p{Z}\s]/u', $value) === 1,
            $field . ' mag niet leeg zijn.');
    }

    private static function links(
        mixed $links,
        array $paths,
        string $field,
        int $max,
        int $levels,
        bool $required
    ): void {
        self::check(is_array($links) && array_is_list($links) && count($links) <= $max,
            $field . ' mag maximaal ' . $max . ' onderdelen bevatten.');
        self::check(!$required || $links !== [], $field . ' moet minimaal één onderdeel bevatten.');
        foreach ($links as $i => $item) {
            $name = $field . ' · ' . ($i + 1);
            self::fields($item, ['label', 'path', 'children']);
            self::text($item['label'], 100, $name);
            if ($levels > 1) {
                self::links($item['children'], $paths, $name, 24, $levels - 1, false);
            } else {
                self::check($item['children'] === [], $name . ' kan geen extra niveau bevatten.');
            }
            $path = $item['path'];
            self::check(is_string($path) && (isset($paths[$path]) || $path === '@external' ||
                ($path === '' && $item['children'] !== [])), $name . ' vereist een bestemming in de gekozen taal.');
        }
    }

    /** Validate paths against primary pages of this language, never arbitrary URLs or aliases. */
    private static function validate(mixed $pages, array $base): void
    {
        self::fields($pages, ['nl', 'en']);
        self::check(strlen(self::encode($pages)) <= self::LIMIT, 'Verklein de instellingen en probeer het opnieuw.');
        foreach (['nl', 'en'] as $lang) {
            $paths = array_fill_keys(array_column(array_column($base['items'], 'paths'), $lang), true);
            self::fields($pages[$lang], array_keys(self::FIELDS));
            foreach (self::FIELDS as $part => $rules) {
                $values = $pages[$lang][$part];
                self::fields($values, array_keys($rules));
                foreach ($rules as $field => $rule) {
                    $name = strtoupper($lang) . ' · ' . $part . ' · ' . $field;
                    $value = $values[$field];
                    if (is_int($rule)) {
                        self::text($value, $rule, $name, in_array($field, ['notice','intro'], true));
                    } elseif (is_array($rule)) {
                        self::links($value, $paths, $name, ...$rule);
                    } elseif ($rule === 'image') {
                        self::check(is_string($value) && ($value === '' || isset($base['library']['images'][$value])),
                            $name . ' moet verwijzen naar een afbeelding in de mediabibliotheek.');
                    } elseif ($rule === 'path') {
                        self::check(is_string($value) && ($value === '' || isset($paths[$value])),
                            $name . ' moet leeg zijn of verwijzen naar een pagina in de gekozen taal.');
                    } else {
                        self::check($rule === 'flag' && is_bool($value));
                    }
                }
            }
        }
    }

    private static function load(string $dir): array
    {
        $path = $dir . self::FILE;
        if (is_link($path)) {
            throw new RuntimeException('Invalid path');
        }
        if (!file_exists($path)) {
            return ['version' => 0, 'revision' => 0, 'active' => null, 'draft' => null, 'previous' => null, 'undo' => false];
        }
        if (!is_file($path) || filesize($path) > 4 * self::LIMIT) {
            throw new RuntimeException('Invalid storage');
        }
        $s = json_decode(file_get_contents($path), true, 32, JSON_THROW_ON_ERROR);
        self::fields($s, ['version', 'revision', 'active', 'draft', 'previous', 'undo']);
        if (!is_int($s['version']) || !is_int($s['revision']) || !is_bool($s['undo']) ||
            $s['revision'] < 0 || $s['version'] < $s['revision'] ||
            ($s['revision'] === 0 && $s['active'] !== null) ||
            ($s['undo'] && $s['active'] === null) || (!$s['undo'] && $s['previous'] !== null)) {
            throw new RuntimeException('Invalid layout state');
        }
        return $s;
    }

    private static function write(string $dir, array $s): void
    {
        $body = self::encode($s);
        $tmp = $dir . '/layout.' . bin2hex(random_bytes(16)) . '.tmp';
        if (file_put_contents($tmp, $body) !== strlen($body) || !rename($tmp, $dir . self::FILE)) {
            @unlink($tmp);
            throw new RuntimeException('Storage error');
        }
    }

    /** Only the active language pair crosses the shop boundary. */
    public static function published(string $dir, array $base): array
    {
        $active = self::load($dir)['active'] ?? $base['layout'];
        self::validate($active, $base);
        return $active;
    }

    public static function request(string $dir, array $post, array $base): array
    {
        self::check(($post['section'] ?? null) === 'layout');
        $op = $post['op'] ?? '';
        $s = self::load($dir);
        if ($op === 'read') {
            self::fields($post, ['section', 'op']);
        } else {
            self::fields($post, $op === 'save'
                ? ['section', 'op', 'version', 'pages']
                : ['section', 'op', 'version']);
            self::check($post['version'] === $s['version'],
                'De website-instellingen zijn intussen gewijzigd. Bewaar je eigen tekst en laad het beheer opnieuw.');
            switch ($op) {
                case 'save':
                    self::validate($post['pages'], $base);
                    $s['draft'] = $post['pages'];
                    break;
                case 'publish':
                    self::check($s['draft'] !== null, 'Bewaar eerst een concept.');
                    $s['previous'] = $s['active'];
                    $s['active'] = $s['draft'];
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
                    throw new DomainException('Onbekende bewerking voor de website.');
            }
            ++$s['version'];
        }
        self::validate($s['active'] ?? $base['layout'], $base);
        if ($s['draft'] !== null) {
            self::validate($s['draft'], $base);
        }
        if ($op !== 'read') {
            self::write($dir, $s);
        }
        $choices = [];
        foreach ($base['items'] as $item) {
            $choices[] = ['id' => $item['id'], 'label' => $item['label'], 'paths' => $item['paths']];
        }
        return [
            'version' => $s['version'], 'revision' => $s['revision'], 'draft' => $s['draft'] !== null,
            'canUndo' => $s['undo'] && $s['draft'] === null,
            'pages' => $s['draft'] ?? $s['active'] ?? $base['layout'],
            'library' => ['images' => $base['library']['images'], 'paths' => $base['library']['paths']],
            'choices' => $choices,
        ];
    }
}
