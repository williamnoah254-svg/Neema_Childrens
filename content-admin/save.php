<?php
declare(strict_types=1);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, max-age=0');
header('Content-Type: application/json; charset=UTF-8');

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// DirectAdmin's Password Protected Directories setting supplies REMOTE_USER.
if (empty($_SERVER['REMOTE_USER'])) {
    respond(403, ['success' => false, 'message' => 'Protect this folder with DirectAdmin Directory Privacy before editing.']);
}

$allowedPages = [
    'index.html', 'about.html', 'programmes.html', 'gallery.html',
    'get_involved.html', 'updates.html', 'donate.html', 'contact.html'
];
$dataFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'content-live.json';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    if (!is_file($dataFile)) {
        respond(200, ['pages' => new stdClass()]);
    }
    $saved = json_decode((string) file_get_contents($dataFile), true);
    respond(200, ['pages' => is_array($saved) ? $saved : new stdClass()]);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: GET, POST');
    respond(405, ['success' => false, 'message' => 'Method not allowed.']);
}

$raw = file_get_contents('php://input');
if (!is_string($raw) || strlen($raw) > 250000) {
    respond(413, ['success' => false, 'message' => 'The changes are too large to save.']);
}
$input = json_decode($raw, true);
if (!is_array($input) || !isset($input['pages']) || !is_array($input['pages'])) {
    respond(400, ['success' => false, 'message' => 'The submitted content could not be read.']);
}

$clean = [];
foreach ($input['pages'] as $page => $fields) {
    if (!is_string($page) || !in_array($page, $allowedPages, true) || !is_array($fields)) {
        respond(400, ['success' => false, 'message' => 'A page in the submission is not editable.']);
    }
    $clean[$page] = [];
    foreach ($fields as $key => $value) {
        if (!is_string($key) || !preg_match('/^(h1|h2|h3|h4|p):[0-9]{1,3}$/', $key) || !is_string($value)) {
            respond(400, ['success' => false, 'message' => 'A text field could not be saved.']);
        }
        $value = trim(strip_tags($value));
        if (function_exists('mb_strlen') && mb_strlen($value, 'UTF-8') > 1200) {
            respond(400, ['success' => false, 'message' => 'Keep each text field under 1,200 characters.']);
        }
        if (!function_exists('mb_strlen') && strlen($value) > 4800) {
            respond(400, ['success' => false, 'message' => 'Keep each text field under 1,200 characters.']);
        }
        $clean[$page][$key] = $value;
    }
}

$encoded = json_encode($clean, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
if (!is_string($encoded) || file_put_contents($dataFile, $encoded . PHP_EOL, LOCK_EX) === false) {
    respond(500, ['success' => false, 'message' => 'The server could not save the content file. Check its folder permissions with HostAfrica.']);
}
respond(200, ['success' => true, 'message' => 'Content saved.']);
?>