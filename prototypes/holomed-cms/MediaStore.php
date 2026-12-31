<?php
declare(strict_types=1);

/**
 * Private, immutable uploads. Callers hold the shared lock and must verify the
 * portal role or, on the store, the active page reference and shop session.
 */
final class MediaStore58
{
    private const MAX_BYTES = 2097152;
    private const MAX_LIBRARY = 25165824;
    private const MIME = ['JPEG' => 'image/jpeg', 'PNG' => 'image/png', 'WEBP' => 'image/webp'];

    private static function check(bool $ok, string $reason = 'Controleer je invoer.'): void
    {
        if (!$ok) throw new DomainException($reason);
    }

    private static function record(string $dir): array
    {
        $path = $dir . '/media.json';
        if (is_link($path)) throw new RuntimeException('Invalid path');
        if (!file_exists($path)) return ['version' => 0, 'changes' => [], 'uploads' => []];
        if (!is_file($path) || filesize($path) > 1048576) throw new RuntimeException('Invalid media index');
        $record = json_decode(file_get_contents($path), true, 12, JSON_THROW_ON_ERROR);
        if (!is_int($record['version'] ?? null) || !is_array($record['changes'] ?? null) ||
            !is_array($record['uploads'] ?? null)) throw new RuntimeException('Invalid media index');
        return $record;
    }

    private static function atomic(string $target, string $payload): void
    {
        if (is_link($target)) throw new RuntimeException('Invalid path');
        $temp = $target . '.' . bin2hex(random_bytes(12));
        if (file_put_contents($temp, $payload) !== strlen($payload) || !rename($temp, $target)) {
            @unlink($temp);
            throw new RuntimeException('Media unavailable');
        }
    }

    private static function combine(array $record, array $images): array
    {
        foreach ($record['uploads'] as $id => $file) {
            $images[$id] = [
                'src' => '/v5-8/picture.php?id=' . $id, 'kind' => 'upload', 'sku' => '',
                'width' => $file['width'], 'height' => $file['height'],
                'format' => $file['format'], 'bytes' => $file['bytes'],
            ];
        }
        foreach ($record['changes'] as $id => $change) {
            if (isset($images[$id])) {
                $images[$id]['label'] = $change['label'];
                $images[$id]['alt'] = $change['alt'];
            }
        }
        return $images;
    }

    public static function images(string $dir, array $baseImages): array
    {
        return self::combine(self::record($dir), $baseImages);
    }

    private static function fields(array $in, array $fields): void
    {
        self::check(count($in) === count($fields) && !array_diff($fields, array_keys($in)));
    }

    private static function description(array $input): array
    {
        $metadata = [];
        foreach (['label' => 'de naam', 'alt' => 'de alternatieve tekst'] as $field => $title) {
            self::check(is_array($input[$field]));
            self::fields($input[$field], ['nl','en']);
            foreach (['nl','en'] as $lang) {
                $v = $input[$field][$lang];
                self::check(is_string($v) && preg_match('/\A[^\p{C}<>]{1,220}\z/uD', trim($v)) === 1 &&
                    preg_match('/[^\p{Z}\s]/u', $v) === 1,
                    strtoupper($lang) . ' · Vul ' . $title . ' in met maximaal 220 tekens zonder HTML.');
                $metadata[$field][$lang] = trim($v);
            }
        }
        return $metadata;
    }

    private static function raster(mixed $data): array
    {
        self::check(is_string($data) && $data !== '' && strlen($data) <= 2796204, 'Gebruik een afbeelding van maximaal 2 MB.');
        $original = base64_decode($data, true);
        self::check($original !== false && $original !== '' && strlen($original) <= self::MAX_BYTES &&
            base64_encode($original) === $data, 'Ongeldige afbeelding of groter dan 2 MB.');
        $info = @getimagesizefromstring($original);
        $format = array_search($info['mime'] ?? '', self::MIME, true);
        self::check($format !== false, 'Kies een JPG-, PNG- of WebP-afbeelding.');
        [$width, $height] = $info;
        self::check($width > 0 && $height > 0 && max($width, $height) <= 4096 && $width * $height <= 6000000,
            'Gebruik maximaal 4.096 pixels per zijde en 6 megapixels.');
        $encode = ['JPEG'=>'imagejpeg', 'PNG'=>'imagepng', 'WEBP'=>'imagewebp'][$format];
        self::check(function_exists('imagecreatefromstring') && function_exists($encode),
            'De server kan dit formaat nog niet veilig verwerken.');
        $image = @imagecreatefromstring($original);
        self::check($image !== false && imagesx($image) === $width && imagesy($image) === $height,
            'Het beeld kan niet worden geopend.');
        imagesavealpha($image, true);
        // Only newly encoded pixels are retained. The source stream is never stored.
        ob_start();
        try {
            $ok = @$encode($image, null, $format === 'PNG' ? 6 : 91);
            $payload = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        self::check($ok && is_string($payload) && $payload !== '' && strlen($payload) <= self::MAX_BYTES,
            'Verklein de afbeelding. Na verwerking geldt een maximum van 2 MB.');
        $check = @getimagesizefromstring($payload);
        self::check($check && $check['mime'] === self::MIME[$format] && $check[0] === $width && $check[1] === $height);
        return [$payload, [
            'width' => $width, 'height' => $height, 'format' => $format,
            'bytes' => strlen($payload), 'sha' => hash('sha256', $payload),
        ]];
    }

    public static function request(string $dir, array $input, array $baseImages): array
    {
        $record = self::record($dir);
        $op = $input['op'] ?? '';
        if ($op === 'read') {
            self::fields($input, ['op']);
            return ['version'=>$record['version'], 'images'=>self::combine($record, $baseImages)];
        }
        self::check(in_array($op, ['update','upload'], true));
        self::fields($input, ['op','version','label','alt',$op === 'upload' ? 'data' : 'id']);
        self::check($input['version'] === $record['version'],
            'De mediabibliotheek is gewijzigd. Sluit het venster en open de bibliotheek opnieuw.');
        $details = self::description($input);
        if ($op === 'upload') {
            self::check(count($record['uploads']) < 60, 'Het maximum van 60 uploads is bereikt.');
            [$payload, $file] = self::raster($input['data']);
            self::check(array_sum(array_column($record['uploads'], 'bytes')) + $file['bytes'] <= self::MAX_LIBRARY,
                'De opslag van 24 MB voor de proef is vol.');
            self::check(!in_array($file['sha'], array_column($record['uploads'], 'sha'), true),
                'Dit bestand is al geüpload. Kies het bij Eigen uploads.');
            $id = 'upload-' . bin2hex(random_bytes(12));
            $target = $dir . '/' . $id . '.bin';
            if (file_exists($target) || is_link($target)) throw new RuntimeException('Invalid path');
            $record['uploads'][$id] = $file;
        } else {
            $id = $input['id'];
            self::check(is_string($id) && (isset($baseImages[$id]) || isset($record['uploads'][$id])),
                'Kies een afbeelding uit deze bibliotheek.');
        }
        $record['changes'][$id] = $details;
        ++$record['version'];
        $index = json_encode($record, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        self::check(strlen($index) <= 1048576, 'De bibliotheek is vol.');
        if (isset($target)) self::atomic($target, $payload);
        try {
            self::atomic($dir . '/media.json', $index);
        } catch (Throwable $e) {
            if (isset($target)) @unlink($target);
            throw $e;
        }
        return ['version'=>$record['version'], 'images'=>self::combine($record, $baseImages), 'id'=>$id];
    }

    public static function bytes(string $dir, string $id): never
    {
        header('Cache-Control: no-store, private, max-age=0');
        header('X-Content-Type-Options: nosniff');
        header('Cross-Origin-Resource-Policy: same-origin');
        header('Content-Security-Policy: default-src \'none\'; frame-ancestors \'none\'');
        header('X-Robots-Tag: noindex, nofollow, noarchive, noimageindex');
        try {
            if (!preg_match('/\Aupload-[a-f0-9]{24}\z/D', $id)) throw new RuntimeException();
            $file = self::record($dir)['uploads'][$id] ?? null;
            $mime = self::MIME[$file['format'] ?? ''] ?? null;
            $path = $dir . '/' . $id . '.bin';
            if (!$mime || is_link($path) || !is_file($path) || filesize($path) !== $file['bytes'] ||
                $file['bytes'] > self::MAX_BYTES) throw new RuntimeException();
            $payload = file_get_contents($path);
            if (!is_string($payload) || !hash_equals($file['sha'], hash('sha256', $payload))) throw new RuntimeException();
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . strlen($payload));
            echo $payload;
        } catch (Throwable $e) {
            http_response_code(404);
        }
        exit;
    }
}

function mediaLibrary58(string $dir, array $baseImages): array
{
    return MediaStore58::images($dir, $baseImages);
}

function mediaBytes58(string $dir, string $id): never
{
    MediaStore58::bytes($dir, $id);
}
