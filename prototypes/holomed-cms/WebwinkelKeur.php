<?php
declare(strict_types=1);

namespace Holomed\Cms;

use DomainException;
use RuntimeException;
use Throwable;

/**
 * FinalVit 5.8. The caller authenticates the visitor or administrator, chooses
 * the private trial directory and releases any shop lock before calling us.
 */
final class WebwinkelKeur
{
    private const API = 'https://dashboard.webwinkelkeur.nl/api/1.0/';
    private const SHOP = 1208183;
    private const TTL = 900;
    private const MAX_BYTES = 524288;
    private const FILE = '/webwinkelkeur-58.json';
    private const GUARD = '/webwinkelkeur-58.lock';

    private static function code(mixed $code): bool
    {
        return is_string($code) && preg_match('/\A[A-Za-z0-9_-]{16,256}\z/', $code) === 1;
    }

    private static function directory(string $dir): void
    {
        if (!is_dir($dir) || realpath($dir) !== $dir || is_link($dir) ||
            ($mode = @fileperms($dir)) === false || ($mode & 0077) ||
            is_link($dir . self::FILE) || is_link($dir . self::GUARD)) {
            throw new RuntimeException();
        }
    }

    private static function locked(string $dir, callable $work): mixed
    {
        self::directory($dir);
        $lock = @fopen($dir . self::GUARD, 'c+b');
        if (!$lock) {
            throw new RuntimeException();
        }
        try {
            if (!flock($lock, LOCK_EX | LOCK_NB)) {
                throw new RuntimeException();
            }
            return $work();
        } finally {
            fclose($lock);
        }
    }

    private static function save(string $dir, array $state): void
    {
        $path = $dir . self::FILE;
        $tmp = $path . '.' . bin2hex(random_bytes(12));
        $json = json_encode($state, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $fp = @fopen($tmp, 'xb');
        if (!$fp) {
            throw new RuntimeException();
        }
        try {
            if (!@chmod($tmp, 0600) || fwrite($fp, $json) !== strlen($json) || !fflush($fp) || !@rename($tmp, $path)) {
                throw new RuntimeException();
            }
        } finally {
            fclose($fp);
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }

    private static function load(string $dir): ?array
    {
        self::directory($dir);
        $path = $dir . self::FILE;
        if (!is_file($path) || ($mode = @fileperms($path)) === false || ($mode & 0077)) {
            return null;
        }
        $json = @file_get_contents($path, false, null, 0, self::MAX_BYTES + 1);
        if (!is_string($json) || strlen($json) > self::MAX_BYTES) {
            return null;
        }
        $state = json_decode($json, true, 12, JSON_THROW_ON_ERROR);
        if (($state['shop'] ?? null) !== self::SHOP || !self::code($state['code'] ?? null)
            || !is_int($state['attempt'] ?? null) || $state['attempt'] > time()) {
            return null;
        }
        return $state;
    }

    private static function get(string $resource, #[\SensitiveParameter] string $code, array $options): array
    {
        $query = http_build_query(['id' => self::SHOP, 'public_code' => $code] + $options, '', '&', PHP_QUERY_RFC3986);
        $curl = curl_init(self::API . $resource . '.json?' . $query);
        if (!$curl) {
            throw new RuntimeException();
        }
        $body = '';
        try {
            if (!curl_setopt_array($curl, [
                CURLOPT_HTTPGET => true,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT_MS => 1800,
                CURLOPT_TIMEOUT_MS => 4000,
                CURLOPT_WRITEFUNCTION => static function ($handle, string $part) use (&$body): int {
                    if (strlen($body) + strlen($part) > self::MAX_BYTES) {
                        return 0;
                    }
                    $body .= $part;
                    return strlen($part);
                },
            ]) || !curl_exec($curl) || curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 200) {
                throw new RuntimeException();
            }
        } finally {
            curl_close($curl);
        }
        $response = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
        if (($response['status'] ?? '') !== 'success') {
            throw new RuntimeException();
        }
        return $response;
    }

    private static function text(mixed $value): string
    {
        return is_string($value) && strlen($value) <= 12000 ? trim($value) : '';
    }

    // Only carry public review copy into the projection, never reviewer metadata.
    private static function reviews(array $rows): array
    {
        if (!array_is_list($rows)) {
            throw new RuntimeException();
        }
        $result = [];
        foreach ($rows as $item) {
            $comment = self::text($item['comment'] ?? null);
            $rating = $item['rating'] ?? null;
            $date = $item['date'] ?? null;
            if ($comment === '' || !empty($item['quarantine']) ||
                !is_numeric($rating) || $rating < 1 || $rating > 5 || (float)(int)$rating !== (float)$rating ||
                !is_string($date) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
                || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
                continue;
            }
            $translations = [];
            foreach (['nl', 'en'] as $lang) {
                $text = self::text($item['translations'][$lang] ?? null);
                if ($text !== '' && $text !== $comment) {
                    $translations[$lang] = $text;
                }
            }
            $result[] = ['rating' => (int)$rating, 'comment' => $comment, 'date' => $date, 'translations' => $translations];
            if (count($result) === 6) {
                break;
            }
        }
        return $result;
    }

    private static function project(mixed $score, mixed $count, array $reviews): array
    {
        if (!is_numeric($score) || !is_finite((float)$score) || $score < 0 || $score > 10
            || !(is_int($count) || (is_string($count) && preg_match('/^\d{1,9}$/D', $count)))
            || $count < 0 || ($count == 0 ? ($score != 0 || $reviews) : $score < 1)) {
            throw new RuntimeException();
        }
        return ['score' => (float)$score, 'count' => (int)$count, 'reviews' => self::reviews($reviews)];
    }

    private static function fetch(#[\SensitiveParameter] string $code): array
    {
        $summary = self::get('ratings_summary', $code, ['scale' => 10])['data'] ?? null;
        if ((int)($summary['scale'] ?? 10) !== 10) {
            throw new RuntimeException();
        }
        // The summary includes all enabled sources, not just the visible texts.
        $rows = self::get('ratings', $code, ['limit' => 24, 'offset' => 0]);
        return self::project($summary['rating_average'] ?? null, $summary['amount'] ?? null, $rows['ratings']);
    }

    private static function fresh(?array $state): ?array
    {
        $data = $state['data'] ?? null;
        if ($data === null || time() - $state['attempt'] >= self::TTL) {
            return null;
        }
        return self::project($data['score'] ?? null, $data['count'] ?? null, $data['reviews']);
    }

    private static function report(?array $state): array
    {
        $data = self::fresh($state);
        return [
            'connected' => $state !== null,
            'updated' => $state['updated'] ?? null,
            'score' => $data['score'] ?? null,
            'count' => $data['count'] ?? null,
            'available' => count($data['reviews'] ?? []),
        ];
    }

    public static function connect(string $dir, #[\SensitiveParameter] string $publicCode): array
    {
        $code = trim($publicCode);
        if (!self::code($code)) {
            throw new DomainException('Gebruik de openbare API-sleutel van FinalVit.com bij WebwinkelKeur.');
        }
        try {
            return self::locked($dir, static function () use ($dir, $code): array {
                $data = self::fetch($code);
                $now = time();
                $state = ['shop' => self::SHOP, 'code' => $code, 'attempt' => $now, 'updated' => $now, 'data' => $data];
                self::save($dir, $state);
                return self::report($state);
            });
        } catch (Throwable) {
            throw new DomainException('WebwinkelKeur kon de koppeling niet bevestigen. Controleer de openbare sleutel van FinalVit.com en probeer het opnieuw.');
        }
    }

    public static function status(string $dir): array
    {
        try {
            return self::report(self::load($dir));
        } catch (Throwable) {
            return self::report(null);
        }
    }

    public static function read(string $dir): ?array
    {
        try {
            $state = self::load($dir);
            if (!$state || time() - $state['attempt'] < self::TTL) {
                return self::fresh($state);
            }
            return self::locked($dir, static function () use ($dir): ?array {
                $state = self::load($dir);
                if (!$state || time() - $state['attempt'] < self::TTL) {
                    return self::fresh($state);
                }
                // Persist the retry window before I/O, even if a worker terminates.
                $state['attempt'] = time();
                $state['data'] = null;
                self::save($dir, $state);
                $state['data'] = self::fetch($state['code']);
                $state['updated'] = time();
                self::save($dir, $state);
                return $state['data'];
            });
        } catch (Throwable) {
            return null;
        }
    }
}
