<?php
declare(strict_types=1);

namespace Holomed\Cms;

use DomainException;
use RuntimeException;
use Throwable;

/**
 * FinalVit 6.0. The caller authenticates the visitor or administrator, chooses
 * the private trial directory and releases any shop lock before calling us.
 */
final class WebwinkelKeur
{
    private const API = 'https://dashboard.webwinkelkeur.nl/api/1.0/';
    private const SHOP = 1208183;
    private const TTL = 900;
    private const MAX_BYTES = 524288;
    private const FILE = '/webwinkelkeur-60.json';
    private const GUARD = '/webwinkelkeur-60.lock';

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

    private static function locked(string $dir, callable $work, string $guard = self::GUARD): mixed
    {
        self::directory($dir);
        if (is_link($dir . $guard)) {
            throw new RuntimeException();
        }
        $lock = @fopen($dir . $guard, 'c+b');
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

    private static function save(string $dir, array $state, string $file = self::FILE): void
    {
        $path = $dir . $file;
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

    private static function fileData(string $dir, string $file): ?array
    {
        $path = $dir . $file;
        if (is_link($path)) {
            throw new RuntimeException();
        }
        if (!is_file($path) || ($mode = @fileperms($path)) === false || ($mode & 0077)) {
            return null;
        }
        $json = @file_get_contents($path, false, null, 0, self::MAX_BYTES + 1);
        if (!is_string($json) || strlen($json) > self::MAX_BYTES) {
            return null;
        }
        return json_decode($json, true, 12, JSON_THROW_ON_ERROR);
    }

    private static function load(string $dir): ?array
    {
        self::directory($dir);
        $state = self::fileData($dir, self::FILE);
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
        // Product review lists return total and product_reviews, without a status field.
        if (!is_array($response) || (($response['status'] ?? '') !== 'success' &&
            ($resource !== 'product_reviews' || array_key_exists('status', $response)))) {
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

    /** Accept only catalogued, opaque IDs. Do not equate numerically similar SKUs. */
    private static function productId(mixed $id): string
    {
        if ((!is_int($id) && !is_string($id)) || !preg_match('/\A[A-Za-z0-9][A-Za-z0-9._:-]{0,127}\z/', (string)$id)) {
            throw new RuntimeException();
        }
        return (string)$id;
    }

    private static function amount(mixed $value): int
    {
        if ((!is_int($value) && !is_string($value)) || !preg_match('/\A[0-9]{1,9}\z/', (string)$value)) {
            throw new RuntimeException();
        }
        return (int)$value;
    }

    /** Paginated results must describe a single consistent set, with unique review IDs. */
    private static function productPage(
        #[\SensitiveParameter] string $code,
        ?string $product,
        int $offset,
        int $limit,
        array &$seen
    ): array {
        $params = ['only_valid' => 'true', 'offset' => $offset, 'limit' => $limit];
        if ($product !== null) {
            $params['product_id'] = $product;
        }
        $page = self::get('product_reviews', $code, $params);
        $total = self::amount($page['total'] ?? null);
        $rows = $page['product_reviews'] ?? null;
        if (!is_array($rows) || !array_is_list($rows) || count($rows) > $limit || $offset + count($rows) > $total ||
            (!$rows && $offset < $total)) {
            throw new RuntimeException();
        }
        foreach ($rows as $item) {
            $id = self::productId($item['id'] ?? null);
            $itemProduct = self::productId($item['product_id'] ?? null);
            if (isset($seen[$id]) || ($product !== null && $itemProduct !== $product) ||
                !empty($item['deleted']) || !empty($item['quarantine']) || !empty($item['moderated'])) {
                throw new RuntimeException();
            }
            $seen[$id] = true;
        }
        return [$total, $rows];
    }

    private static function productData(array $data): array
    {
        $count = self::amount($data['count'] ?? null);
        $result = self::project($data['score'] ?? null, $count, $data['reviews'] ?? null);
        if ($result['score'] > 5 || count($result['reviews']) > $count) {
            throw new RuntimeException();
        }
        return $result;
    }

    private static function fetchProduct(#[\SensitiveParameter] string $code, string $product): array
    {
        $summary = self::get('product_reviews_summary', $code, ['product_id' => $product])['data'] ?? null;
        if (self::productId($summary['product_id'] ?? null) !== $product) {
            throw new RuntimeException();
        }
        $result = self::productData(['score' => $summary['rating_average'] ?? null,
            'count' => $summary['amount'] ?? null, 'reviews' => []]);
        if ($result['count'] === 0) {
            return $result;
        }
        $seen = [];
        [, $items] = self::productPage($code, $product, 0, 24, $seen);
        $texts = [];
        foreach ($items as $item) {
            $created = $item['created'] ?? null;
            if (is_string($created) && preg_match('/^\d{4}-\d{2}-\d{2}(?:$|[ T])/', $created)) {
                $texts[] = ['rating' => $item['rating'] ?? null, 'comment' => $item['review'] ?? null,
                    'date' => substr($created, 0, 10), 'translations' => $item['translations'] ?? []];
            }
        }
        usort($texts, static fn(array $a, array $b) => strcmp($b['date'], $a['date']));
        $result['reviews'] = $texts;
        return self::productData($result);
    }

    private static function indexData(array $data): array
    {
        $total = self::amount($data['total'] ?? null);
        if (!is_array($data['counts'] ?? null)) {
            throw new RuntimeException();
        }
        $counts = [];
        foreach ($data['counts'] as $id => $count) {
            $counts[self::productId($id)] = self::amount($count);
        }
        $scanned = array_sum($counts);
        if ($scanned > min(800, $total)) {
            throw new RuntimeException();
        }
        return ['counts' => $counts, 'total' => $total, 'scanned' => $scanned, 'complete' => $scanned === $total];
    }

    private static function fetchIndex(#[\SensitiveParameter] string $code): array
    {
        $seen = $counts = [];
        $total = null;
        for ($i = 0; $i < 8; ++$i) {
            [$n, $rows] = self::productPage($code, null, count($seen), 100, $seen);
            if ($total !== null && $total !== $n) {
                throw new RuntimeException();
            }
            $total = $n;
            foreach ($rows as $item) {
                $id = (string)$item['product_id'];
                $counts[$id] = ($counts[$id] ?? 0) + 1;
            }
            if (count($seen) === $total) {
                break;
            }
        }
        return self::indexData(['total' => $total, 'counts' => $counts]);
    }

    /** No waiting for another refresh, no shared locks with orders, and no credentials in product files. */
    private static function cachedProduct(string $dir, ?string $id): ?array
    {
        $suffix = '/wwk-60-' . ($id === null ? 'index' : 'product-' . hash('sha256', $id));
        $file = $suffix . '.json';
        return self::locked($dir, static function () use ($dir, $file, $id): ?array {
            $state = self::load($dir);
            if (!$state) {
                return null;
            }
            $scope = ['shop' => self::SHOP, 'product' => $id,
                'connection' => $state['connection'] ?? hash('sha256', $state['code'])];
            $cached = self::fileData($dir, $file);
            if ($cached && ($cached['scope'] ?? null) === $scope && is_int($cached['attempt'] ?? null)
                && $cached['attempt'] <= time() && time() - $cached['attempt'] < self::TTL) {
                if (!isset($cached['data'])) {
                    return null;
                }
                return $id === null ? self::indexData($cached['data']) : self::productData($cached['data']);
            }
            $record = ['scope' => $scope, 'attempt' => time()];
            self::save($dir, $record, $file);
            $record['data'] = $id === null ? self::fetchIndex($state['code']) : self::fetchProduct($state['code'], $id);
            self::save($dir, $record, $file);
            return $record['data'];
        }, $suffix . '.lock');
    }

    /** The caller must match this ID against the FinalVit catalog before calling. */
    public static function product(string $dir, string $productId): ?array
    {
        try {
            return self::cachedProduct($dir, self::productId($productId));
        } catch (Throwable) {
            return null;
        }
    }

    /** Exact historical matches are read-only and can never change the invitation target. */
    public static function historicalIds(string $key, array $entry, bool $variant): array
    {
        $allowed = match ($key) {
            'g10719' => ['4946', 'ECO-PEC-C-POW-454GR', false, '18230', '10719', 'product-10719'],
            'g17946' => ['10687', 'GPR-FCLO-ORA-CAP-120', true, '18057', '17946', 'product-10684'],
            default => null,
        };
        if (!$allowed) {
            return [];
        }
        [$id, $sku, $isVariant, $nl, $en, $page] = $allowed;
        $pair = $entry[$variant ? 'variants' : 'reviewIds'] ?? [];
        return $isVariant === $variant && !empty($entry['variants']) === $variant
            && ($entry['page'] ?? null) === $page && ($entry['sku'] ?? null) === $sku
            && ($pair['nl'] ?? null) === $nl && ($pair['en'] ?? null) === $en
            && ($entry['historical'] ?? []) === [$id] ? [$id] : [];
    }

    public static function catalogueProduct(string $dir, string $key, array $entry, bool $variant): ?array
    {
        $ids = $entry[$variant ? 'variants' : 'reviewIds'] ?? [];
        return self::combine($dir, $ids, self::historicalIds($key, $entry, $variant));
    }

    /** Two language IDs represent a single sellable item. */
    public static function productPair(string $dir, array $ids): ?array
    {
        return self::combine($dir, $ids, []);
    }

    private static function combine(string $dir, array $ids, array $historical): ?array
    {
        if (!isset($ids['nl'], $ids['en']) || count($ids) !== 2 ||
            !is_string($ids['nl']) || !is_string($ids['en'])) {
            return null;
        }
        $index = self::productIndex($dir);
        $count = 0;
        $weighted = 0.0;
        $texts = [];
        foreach (array_unique([$ids['nl'], $ids['en'], ...$historical]) as $id) {
            if (($index['complete'] ?? false) && !isset($index['counts'][$id])) {
                continue;
            }
            $data = self::product($dir, $id);
            if ($data === null) {
                return null;
            }
            $weighted += $data['count'] * $data['score'];
            $count += $data['count'];
            array_push($texts, ...$data['reviews']);
        }
        usort($texts, static fn(array $a, array $b) => strcmp($b['date'], $a['date']));
        return ['count' => $count, 'score' => $count ? $weighted / $count : 0.0, 'reviews' => array_slice($texts, 0, 6)];
    }

    /** Admin only. Partial counts are evidence for reconciliation, never product scores. */
    public static function productIndex(string $dir): ?array
    {
        try {
            return self::cachedProduct($dir, null);
        } catch (Throwable) {
            return null;
        }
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
                $state = ['shop' => self::SHOP, 'code' => $code, 'attempt' => $now, 'updated' => $now,
                    'connection' => bin2hex(random_bytes(12)), 'data' => $data];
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
