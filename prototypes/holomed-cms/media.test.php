<?php
declare(strict_types=1);
// Run with php media.test.php /local/path/to/a-small-owned-photo.webp
require_once __DIR__ . '/MediaStore.php';
$fixture = $argv[1] ?? '';
if (!is_file($fixture)) throw new RuntimeException('Geef het pad naar een lokale JPG-, PNG- of WebP-testfoto op.');
$dir = sys_get_temp_dir() . '/media-test-' . bin2hex(random_bytes(6));
if (!mkdir($dir, 0700)) throw new RuntimeException('Testmap');
$checks = 0;
$test = function (bool $ok) use (&$checks): void {
    if (!$ok) throw new RuntimeException('Controle mislukt op stap ' . ($checks + 1));
    ++$checks;
};
$base = ['original' => ['src'=>'/assets/control.webp','kind'=>'editorial','label'=>['nl'=>'Bron','en'=>'Source']]];
$request = static fn(array $input) => MediaStore60::request($dir, $input, $base);
$invalid = static function (array $input) use ($request, $test): void {
    try { $request($input); } catch (DomainException $e) { $test(true); return; }
    $test(false);
};
try {
    $values = ['label'=>['nl'=>'Testfoto','en'=>'Test photo'],'alt'=>['nl'=>'Voorbeeld','en'=>'Example']];
    $test($request(['op'=>'read']) === ['version'=>0,'images'=>$base]);
    $update = ['op'=>'update','id'=>'original','version'=>0] + $values;
    $invalid(['id'=>'other'] + $update);
    $invalid(['id'=>'../original'] + $update);
    $invalid(['src'=>'anything'] + $update);
    $invalid(['label'=>['nl'=>'Zonder Engels']] + $update);
    $invalid(['alt'=>['en'=>'missing','nl'=>' ']] + $update);
    $invalid(['alt'=>['en'=>'<input>','nl'=>'tekst']] + $update);
    $invalid(['label'=>['en'=>'X','nl'=>str_repeat('é',221)]] + $update);
    $test($request($update)['version'] === 1);
    $invalid($update);
    $test(mediaLibrary60($dir, $base)['original']['src'] === $base['original']['src']);
    $test(mediaLibrary60($dir, $base)['original']['alt'] === $values['alt']);
    $upload = ['op'=>'upload','version'=>1,'data'=>base64_encode(file_get_contents($fixture))] + $values;
    $invalid(['data'=>'not-base64'] + $upload);
    $invalid(['data'=>base64_encode('<svg></svg>')] + $upload);
    $invalid(['data'=>str_repeat('z',2800000)] + $upload);
    $invalid(['version'=>0] + $upload);
    $invalid(['id'=>'chosen-by-client'] + $upload);
    $added = $request($upload);
    $id = $added['id'];
    $image = $added['images'][$id];
    $test($added['version'] === 2);
    $test(preg_match('/^upload-[a-f0-9]{24}$/D', $id) === 1);
    $test($image['src'] === '/v6-0/picture.php?id=' . $id);
    $test($image['kind'] === 'upload' && !isset($image['sha']));
    $test($image['label'] === $values['label']);
    $bytes = file_get_contents($dir . '/' . $id . '.bin');
    $test(strlen($bytes) === $image['bytes']);
    $test(getimagesizefromstring($bytes)[0] === $image['width']);
    $test(getimagesizefromstring($bytes)[1] === $image['height']);
    $invalid(['version'=>2] + $upload);
    $changed = $request(['id'=>$id,'version'=>2,'label'=>['nl'=>'Nieuw','en'=>'New']] + $update);
    $test($changed['images'][$id]['label']['en'] === 'New');
    $test($changed['images'][$id]['src'] === $image['src']);
    $test($changed['version'] === 3);
    $test($changed['images'] === mediaLibrary60($dir, $base));
    $test(file_get_contents($dir . '/' . $id . '.bin') === $bytes);
    echo 'OK ', $checks, ' media checks · ', $image['format'], PHP_EOL;
} finally {
    foreach (glob($dir . '/*') as $path) unlink($path);
    rmdir($dir);
}
