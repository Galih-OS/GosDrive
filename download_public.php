<?php

require 'config/db.php';


$token = isset($_GET['token'])
    ? trim($_GET['token'])
    : '';


if ($token === '') {

    http_response_code(404);

    exit('File tidak ditemukan.');

}


$stmt = $pdo->prepare("
    SELECT *
    FROM files
    WHERE share_token = ?
    LIMIT 1
");

$stmt->execute([
    $token
]);

$file = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$file) {

    http_response_code(404);

    exit('File tidak ditemukan.');

}


$filePath = '';

if (isset($file['filepath'])) {

    $filePath = $file['filepath'];

}


$possiblePaths = [

    $filePath,

    __DIR__ . '/' . $filePath,

    __DIR__ . '/uploads/' . basename($filePath),

    __DIR__ . '/uploads/' . $file['filename']

];


$realPath = null;


foreach ($possiblePaths as $path) {

    if (
        !empty($path) &&
        file_exists($path)
    ) {

        $realPath = $path;

        break;

    }

}


if (!$realPath) {

    http_response_code(404);

    exit('File fisik tidak ditemukan.');

}


$mime = 'application/octet-stream';


if (function_exists('mime_content_type')) {

    $mime =
        mime_content_type($realPath);

}


header(
    'Content-Type: ' . $mime
);

header(
    'Content-Length: ' .
    filesize($realPath)
);

header(
    'Content-Disposition: attachment; filename="' .
    basename($file['filename']) .
    '"'
);


readfile($realPath);

exit;