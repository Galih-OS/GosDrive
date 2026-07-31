<?php

require 'config/db.php';

header('Content-Type: text/plain; charset=utf-8');


/* =================================
   CEK LOGIN
================================= */

if(!isset($_SESSION['user'])){

    echo "Anda belum login.";

    exit;

}


$user_id =
    (int)$_SESSION['user']['id'];



/* =================================
   AMBIL ID
================================= */

$ids = [];


/*
   Jika hapus satu file
*/

if(isset($_POST['id'])){

    $ids[] =
        (int)$_POST['id'];

}


/*
   Jika hapus banyak file
*/

if(isset($_POST['ids']) &&
   is_array($_POST['ids'])){

    foreach(
        $_POST['ids']
        as $id
    ){

        $id = (int)$id;


        if($id > 0){

            $ids[] = $id;

        }

    }

}


/*
   Hilangkan ID duplikat
*/

$ids =
    array_unique($ids);


if(empty($ids)){

    echo "Tidak ada file yang dipilih.";

    exit;

}



/* =================================
   HAPUS FILE
================================= */

try{

    $pdo->beginTransaction();


    $deleted = 0;


    foreach(
        $ids
        as $id
    ){


        /* =========================
           AMBIL FILE MILIK USER
        ========================= */

        $stmt =
            $pdo->prepare("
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


        $file =
            $stmt->fetch(
                PDO::FETCH_ASSOC
            );


        /*
           File tidak ditemukan
           atau bukan milik user
        */

        if(!$file){

            continue;

        }


        /* =========================
           HAPUS FILE FISIK
        ========================= */

        /*
           PERHATIAN:
           Sesuaikan nama kolom/path
           dengan upload.php Anda.
        */

        if(
            isset($file['filepath']) &&
            !empty($file['filepath'])
        ){

            $filePath =
                $file['filepath'];


            if(
                file_exists($filePath)
            ){

                @unlink($filePath);

            }

        }


        /* =========================
           HAPUS DATABASE
        ========================= */

        $stmt =
            $pdo->prepare("
                DELETE FROM files
                WHERE id = ?
                AND user_id = ?
            ");


        $stmt->execute([
            $id,
            $user_id
        ]);


        $deleted++;

    }


    $pdo->commit();


    if($deleted > 0){

        echo "success";

    }

    else{

        echo "Tidak ada file yang berhasil dihapus.";

    }


}

catch(Exception $e){

    if($pdo->inTransaction()){

        $pdo->rollBack();

    }


    echo "Database Error: " .
         $e->getMessage();

}