<?php
// Simple secure file proxy for uploads (profiles/items)
// Usage: serve_upload.php?type=profiles&file=user_7.jpg

$baseDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
$allowedTypes = ['profiles' => 'profiles', 'items' => 'items'];

$type = $_GET['type'] ?? '';
$file = $_GET['file'] ?? '';

if (!isset($allowedTypes[$type]) || empty($file)) {
    http_response_code(400);
    echo 'Bad Request';
    exit;
}

// sanitize filename
$filename = basename($file);
$allowedExt = ['jpg','jpeg','png','gif','svg'];
$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
if (!in_array($ext, $allowedExt)) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$fullPath = $baseDir . $allowedTypes[$type] . DIRECTORY_SEPARATOR . $filename;
if (!file_exists($fullPath)) {
    http_response_code(404);
    echo 'Not Found';
    exit;
}

// serve with correct headers
$mime = mime_content_type($fullPath);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fullPath));
// optional caching
header('Cache-Control: public, max-age=86400');
readfile($fullPath);
exit;
