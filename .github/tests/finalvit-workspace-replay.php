<?php
declare(strict_types=1);
// Optional private browser test. Read presentation only via stdin, return test data via stdout.
if (PHP_SAPI!=='cli') exit(1);
require __DIR__.'/finalvit-workspace-lab.php';
$mapping=json_decode(stream_get_contents(STDIN),true,12,JSON_THROW_ON_ERROR);
if (!is_array($mapping)||count($mapping)!==5) throw new InvalidArgumentException('presentation');
echo json_encode(lab_replay(time(),$mapping),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
