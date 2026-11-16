<?php

/* ========================================================================= */
/* LOAD CONFIG
============================================================================ */
require_once __DIR__ . '/../../inc/config.php';

/* CONFIGURATION
---------------------------------------------------------------------------- */
if (!defined('SHRINK_SECRET')) {
    error_log('Video sync: SHRINK_SECRET not configured');
    http_response_code(500);
    exit;
}
$secret = SHRINK_SECRET;

/* RESPONSE HELPER
---------------------------------------------------------------------------- */
$respond = function(int $status, array $data): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
};

/* AUTHENTICATION
---------------------------------------------------------------------------- */
$provided = $_SERVER['HTTP_X_VIDEO_SECRET'] ?? '';
if (!$secret || !hash_equals($secret, $provided)) {
    $respond(403, ['error' => 'Unauthorized']);
}

/* PATHS
---------------------------------------------------------------------------- */
$root = realpath($_SERVER['DOCUMENT_ROOT']);
if (!$root) {
    $respond(500, ['error' => 'WEBROOT unavailable']);
}
$shrink = $root . '/.shrink';
if (!is_dir($shrink) || !is_writable($shrink)) {
    $respond(500, ['error' => 'Shrink directory unavailable']);
}

/* GET: RETURN PENDING TASKS
---------------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    if (($_GET['action'] ?? '') !== 'tasks') {
        $respond(400, ['error' => 'Unknown action']);
    }
    $tasks = [];
    foreach (glob($shrink . '/*.json') as $file) {
       $hash = basename($file, '.json');
       if (!preg_match('/^[a-f0-9]{64}$/', $hash)) {
           continue;
       }
       $task = json_decode(file_get_contents($file), true);
       if (!is_array($task) ||
           ($task['hash'] ?? '') !== $hash ||
           ($task['status'] ?? '') !== 'pending') {
           continue;
       }
       // VERIFY SOURCE PATH
       $relative = $task['source'] ?? '';
       if (!$relative || str_starts_with($relative, '/') ||
           str_contains($relative, '..')) {
           continue;
       }
       $source = realpath($root . '/' . $relative);
       if (!$source ||
           !str_starts_with($source, $root . DIRECTORY_SEPARATOR) ||
           !is_file($source)) {
           continue;
       }
       $tasks[] = $task;
    }
    $respond(200, ['tasks' => $tasks]);
}

/* POST: UPLOAD VIDEO VARIANTS AND POSTER
---------------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (($_POST['action'] ?? '') !== 'upload') {
        $respond(400, ['error' => 'Unknown action']);
    }
    $hash = $_POST['hash'] ?? '';
    if (!preg_match('/^[a-f0-9]{64}$/', $hash)) {
        $respond(400, ['error' => 'Invalid hash']);
    }
    $taskFile = $shrink . '/' . $hash . '.json';
    if (!is_file($taskFile)) {
        $respond(404, ['error' => 'Task not found']);
    }
    $task = json_decode(file_get_contents($taskFile), true);
    if (!is_array($task) || ($task['hash'] ?? '') !== $hash) {
        $respond(400, ['error' => 'Invalid task']);
    }
    // VERIFY ORIGINAL SOURCE
    $relative = $task['source'] ?? '';
    if (!$relative || str_starts_with($relative, '/') ||
        str_contains($relative, '..')) {
        $respond(400, ['error' => 'Invalid source path']);
    }
    $real = realpath($root . '/' . $relative);
    if (!$real ||
        !str_starts_with($real, $root . DIRECTORY_SEPARATOR) ||
        !is_file($real) ||
        !hash_equals($hash, hash_file('sha256', $real))) {
        $respond(409, ['error' => 'Original video changed or missing']);
    }
    // EXPECTED UPLOADS
    $files = [
        'mp4_720'  => $hash . '-0720.mp4',
        'mp4_1280' => $hash . '-1280.mp4',
        'mp4_1920' => $hash . '-1920.mp4',
        'poster'   => $hash . '.webp'
    ];
    // VERIFY ALL UPLOADS BEFORE MOVING ANY
    foreach ($files as $field => $filename) {
       $upload = $_FILES[$field] ?? null;
       if (!$upload || $upload['error'] !== UPLOAD_ERR_OK ||
           !is_uploaded_file($upload['tmp_name'])) {
           $respond(400, ['error' => 'Missing upload: ' . $field]);
       }
       if ($field === 'poster') {
           $handle = fopen($upload['tmp_name'], 'rb');
           $signature = $handle ? fread($handle, 12) : '';
           if ($handle) fclose($handle);
           if (strlen($signature) < 12 ||
               substr($signature, 0, 4) !== 'RIFF' ||
               substr($signature, 8, 4) !== 'WEBP') {
               $respond(400, ['error' => 'Invalid WebP']);
           }
       } else {
           $handle = fopen($upload['tmp_name'], 'rb');
           $signature = $handle ? fread($handle, 12) : '';
           if ($handle) fclose($handle);
           if (strlen($signature) < 12 ||
               substr($signature, 4, 4) !== 'ftyp') {
               $respond(400, ['error' => 'Invalid MP4: ' . $field]);
           }
       }
    }
    // MOVE UPLOADS TO TEMPORARY FILES
    $temporary = [];
    foreach ($files as $field => $filename) {
       $tmp = $shrink . '/.' . $filename . '.tmp';
       if (!move_uploaded_file($_FILES[$field]['tmp_name'], $tmp)) {
           foreach ($temporary as $file) {
              @unlink($file);
           }
           $respond(500, ['error' => 'Upload failed: ' . $field]);
       }
       $temporary[$field] = $tmp;
    }
    // PUBLISH ALL FILES
    foreach ($files as $field => $filename) {
       $target = $shrink . '/' . $filename;
       if (!rename($temporary[$field], $target)) {
           foreach ($temporary as $file) {
              @unlink($file);
           }
           $respond(500, ['error' => 'Could not publish: ' . $filename]);
       }
    }
    // DELETE COMPLETED TASK
    unlink($taskFile);
    $respond(200, [
        'success' => true,
        'hash' => $hash
    ]);
}

/*
---------------------------------------------------------------------------- */
$respond(405, ['error' => 'Method not allowed']);

