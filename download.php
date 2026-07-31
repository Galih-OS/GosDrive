<?php
require 'config/db.php';

if(!isset($_SESSION['user'])) exit;

$user_id = $_SESSION['user']['id'];
$id = $_GET['id'] ?? null;

$stmt = $pdo->prepare("SELECT * FROM files 
                       WHERE id=? AND user_id=?");
$stmt->execute([$id, $user_id]);
$file = $stmt->fetch();

if(!$file || !file_exists($file['filepath'])){
    exit("File tidak ditemukan");
}

header("Content-Description: File Transfer");
header("Content-Type: application/octet-stream");
header("Content-Disposition: attachment; filename=\"" . $file['filename'] . "\"");
header("Content-Length: " . filesize($file['filepath']));

readfile($file['filepath']);
exit;
