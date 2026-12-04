<?php
declare(strict_types=1);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=60');
header('Content-Type: application/json; charset=UTF-8');

$dataFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'content-live.json';
if (!is_file($dataFile)) {
    echo json_encode(new stdClass());
    exit;
}

$saved = json_decode((string) file_get_contents($dataFile), true);
echo json_encode(is_array($saved) ? $saved : new stdClass(), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);