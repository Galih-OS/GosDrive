<?php

require 'config/db.php';

header('Content-Type: text/plain; charset=utf-8');


/* =========================
   CEK LOGIN
========================= */

if(!isset($_SESSION['user'])){

    echo "Anda belum login.";

    exit;
}


$user_id = $_SESSION['user']['id'];


/* =========================
   AMBIL DATA
========================= */

$id = isset($_POST['id'])
    ? (int)$_POST['id']
    : 0;


$newName = isset($_POST['new_name'])
    ? trim($_POST['new_name'])
    : '';


/* =========================
   VALIDASI
========================= */

if($id <= 0){

    echo "ID file tidak valid.";

    exit;
}


if($newName === ''){

    echo "Nama file tidak boleh kosong.";

    exit;
}


/* =========================
   AMBIL FILE
========================= */

$stmt = $pdo->prepare("
    SELECT *
    FROM files
    WHERE id = ?
    AND user_id = ?
    LIMIT 1
");

$stmt->execute([
    $id,
    $user_id
]);

$file = $stmt->fetch(PDO::FETCH_ASSOC);


if(!$file){

    echo "File tidak ditemukan.";

    exit;
}


/* =========================
   PERTAHANKAN EXTENSION
========================= */

$oldName = $file['filename'];

$oldExt = pathinfo(
    $oldName,
    PATHINFO_EXTENSION
);


/*
   Kalau user mengetik tanpa extension,
   extension lama otomatis dipertahankan.
*/

$newExt = pathinfo(
    $newName,
    PATHINFO_EXTENSION
);


if($oldExt !== '' && $newExt === ''){

    $newName .= '.' . $oldExt;

}


/* =========================
   CEK NAMA FILE
========================= */

$invalidChars = [
    '/',
    '\\',
    ':',
    '*',
    '?',
    '"',
    '<',
    '>',
    '|'
];


foreach($invalidChars as $char){

    if(strpos($newName, $char) !== false){

        echo "Nama file mengandung karakter yang tidak diperbolehkan.";

        exit;
    }

}


/* =========================
   UPDATE DATABASE
========================= */

$stmt = $pdo->prepare("
    UPDATE files
    SET filename = ?
    WHERE id = ?
    AND user_id = ?
");


$success = $stmt->execute([
    $newName,
    $id,
    $user_id
]);


if($success){

    echo "success";

}

else{

    echo "Gagal mengubah nama file.";

}