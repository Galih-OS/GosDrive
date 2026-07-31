<?php
require 'config/db.php';

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];


/* ========================
   PAGINATION
======================== */

$limit = 12;

$page = isset($_GET['page'])
    ? (int)$_GET['page']
    : 1;

if($page < 1){
    $page = 1;
}

$offset = ($page - 1) * $limit;


/* ========================
   TOTAL FILES
======================== */

$stmtTotal = $pdo->prepare("
    SELECT COUNT(*)
    FROM files
    WHERE user_id=?
");

$stmtTotal->execute([$user_id]);

$totalFiles = (int)$stmtTotal->fetchColumn();

$totalPages = $totalFiles > 0
    ? ceil($totalFiles / $limit)
    : 1;


/* ========================
   FILES PER PAGE
======================== */

$stmt = $pdo->prepare("
    SELECT *
    FROM files
    WHERE user_id=?
    ORDER BY created_at DESC
    LIMIT $limit OFFSET $offset
");

$stmt->execute([$user_id]);

$files = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ========================
   STORAGE
======================== */

$stmtUser = $pdo->prepare("
    SELECT storage_quota
    FROM users
    WHERE id=?
");

$stmtUser->execute([$user_id]);

$userData = $stmtUser->fetch(PDO::FETCH_ASSOC);

$storageQuota = isset($userData['storage_quota'])
    ? (int)$userData['storage_quota']
    : 0;


/* ========================
   STORAGE USED
======================== */

$stmtStorage = $pdo->prepare("
    SELECT COALESCE(SUM(file_size),0)
    FROM files
    WHERE user_id=?
");

$stmtStorage->execute([$user_id]);

$storageUsed = (int)$stmtStorage->fetchColumn();


/* ========================
   STORAGE PERCENT
======================== */

$percent = 0;

if($storageQuota > 0){

    $percent =
        ($storageUsed / $storageQuota) * 100;
}

$percent = min($percent,100);

?>

<!DOCTYPE html>

<html>

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>GosDrive</title>


<!-- Bootstrap -->

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
rel="stylesheet">


<!-- Font Awesome -->

<link
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"
rel="stylesheet">


<style>

/* ========================================
   GLOBAL
======================================== */

body{

    background:#f4f6f9;

    font-family:'Segoe UI',sans-serif;

}


/* ========================================
   SIDEBAR
======================================== */

.sidebar{

    height:100vh;

    background:white;

    padding:20px;

    box-shadow:
        2px 0 10px rgba(0,0,0,0.05);

    position:fixed;

    top:0;
    left:0;

    width:230px;

    z-index:1000;

    box-sizing:border-box;

}


.sidebar h4{

    font-weight:600;

    margin-bottom:30px;

}


.sidebar a{

    display:block;

    padding:10px;

    color:#555;

    text-decoration:none;

    border-radius:10px;

    margin-bottom:5px;

}


.sidebar a:hover{

    background:#eef2ff;

    color:#4f46e5;

}


/* ========================================
   MAIN
======================================== */

.main{

    margin-left:250px;

    padding:30px;

}


/* ========================================
   UPLOAD BOX
======================================== */

.upload-box{

    background:white;

    padding:20px;

    border-radius:15px;

    box-shadow:
        0 3px 10px rgba(0,0,0,0.05);

}


/* ========================================
   FILE CARD
======================================== */

.file-card{

    border-radius:15px;

    padding:15px;

    background:white;

    transition:0.3s;

    box-shadow:
        0 3px 10px rgba(0,0,0,0.05);

    box-sizing:border-box;

}


.file-card:hover{

    transform:translateY(-5px);

    box-shadow:
        0 8px 20px rgba(0,0,0,0.1);

}


/* ========================================
   FILE ICON
======================================== */

.file-icon{

    font-size:40px;

    margin-bottom:10px;

}


/* ========================================
   FILE NAME
======================================== */

.file-name{

    display:-webkit-box;

    -webkit-line-clamp:2;

    -webkit-box-orient:vertical;

    overflow:hidden;

    text-overflow:ellipsis;

    min-height:40px;

    word-break:break-word;

}


/* ========================================
   GRID
======================================== */

#fileContainer.grid-view .file-item{

    display:block;

}


/* ========================================
   LIST VIEW
======================================== */

#fileContainer.list-view{
    display:block;
}


/* Setiap file 1 baris */

#fileContainer.list-view .file-item{
    width:100% !important;
    max-width:100% !important;
    flex:0 0 100% !important;
    margin-bottom:10px !important;
}


/* Card */

#fileContainer.list-view .file-card{
    display:flex;
    align-items:center;
    text-align:left !important;
    width:100%;
    min-height:65px;
    padding:12px 15px;
}


/* Checkbox */

#fileContainer.list-view .file-check{
    width:20px;
    height:20px;
    margin-right:15px;
    flex-shrink:0;
    cursor:pointer;
}


/* Nomor */

#fileContainer.list-view .file-number{
    width:45px;
    min-width:45px;
    font-weight:600;
    color:#555;
    text-align:left;
}


/* Icon */

#fileContainer.list-view .file-icon{
    font-size:28px;
    width:45px;
    min-width:45px;
    margin:0 15px 0 0;
}


/* Nama file */

#fileContainer.list-view .file-name{
    flex:1;
    margin:0 15px 0 0;
    min-height:auto;
    text-align:left !important;
    word-break:break-word;
}


/* Tombol */

#fileContainer.list-view .file-actions{
    display:flex;
    align-items:center;
    gap:6px;
    flex-shrink:0;
}


/* Header list */

.file-list-header{
    display:none;
}


/* Saat list aktif */

#fileContainer.list-view + .file-list-header{
    display:flex;
}


/* Mobile */

@media(max-width:768px){

    #fileContainer.list-view .file-card{
        padding:10px;
    }

    #fileContainer.list-view .file-number{
        width:30px;
        min-width:30px;
    }

    #fileContainer.list-view .file-icon{
        width:35px;
        min-width:35px;
        margin-right:8px;
    }

    #fileContainer.list-view .file-name{
        margin-right:8px;
        font-size:14px;
    }

    #fileContainer.list-view .file-actions{
        gap:2px;
    }

}


/* ========================================
   VIEW BUTTON
======================================== */

.view-toggle{

    flex-shrink:0;

}


.view-toggle button{

    width:45px;

    height:38px;

}


.view-toggle button.active{

    background:#4f46e5;

    border-color:#4f46e5;

    color:white;

}


/* ========================================
   PROGRESS
======================================== */

#progressContainer{

    display:none;

}


#progressBar{

    transition:width .2s ease;

}


/* ========================================
   RESPONSIVE
======================================== */

@media(max-width:768px){

    .sidebar{

        width:200px;

    }


    .main{

        margin-left:215px;

        padding:15px;

    }

}


@media(max-width:576px){

    .sidebar{

        position:relative;

        width:100%;

        height:auto;

    }


    .main{

        margin-left:0;

        padding:15px;

    }


    #fileContainer.list-view .file-card{

        padding:12px;

    }

}

</style>

</head>


<body>


<!-- =====================================
     SIDEBAR
===================================== -->

<div class="sidebar">

    <h4>GosDrive</h4>


    <a
        href="logout.php"
        class="text-danger"
        onclick="
            return confirm(
                'Apakah Anda yakin ingin logout dari GosDrive?'
            );
        "
    >

        <i class="fa fa-sign-out-alt"></i>

        Logout

    </a>


    <hr>


    <h2>Storage</h2>


    <div class="small text-muted mt-1">

        <h3>
            <?= round(
                $storageUsed / 1024 / 1024,
                2
            ) ?>
            MB
        </h3>

    </div>


    <!-- STORAGE PROGRESS -->

    <div class="progress mt-2"
         style="height:8px;">

        <div
            class="progress-bar"
            role="progressbar"
            style="width:<?= $percent ?>%;"
        ></div>

    </div>


    <small class="text-muted">

        <?= round($percent,2) ?>% digunakan

    </small>

</div>



<!-- =====================================
     MAIN
===================================== -->

<div class="main">


<h4 class="mb-4">

    Halo,
    <?= htmlspecialchars(
        $_SESSION['user']['username']
    ) ?>

</h4>



<!-- =====================================
     UPLOAD
===================================== -->

<div class="upload-box mb-4">

    <h5>Upload File</h5>


    <input
        type="file"
        id="fileInput"
        class="form-control mb-2"
        multiple
    >


    <div class="form-text mb-2">

        Anda dapat memilih beberapa file sekaligus.

    </div>


    <!-- PROGRESS -->

    <div
        class="progress mb-2"
        id="progressContainer"
        style="height:22px;"
    >

        <div
            id="progressBar"
            class="progress-bar
                   progress-bar-striped
                   progress-bar-animated"
            style="width:0%;"
        >

            0%

        </div>

    </div>


    <!-- STATUS -->

    <div
        id="uploadStatus"
        class="mt-2"
    ></div>


    <!-- BUTTON -->

    <button
        type="button"
        onclick="uploadFile()"
        class="btn btn-primary"
    >

        <i class="fa fa-upload"></i>

        Upload

    </button>

</div>



<!-- =====================================
     HEADER FILES
===================================== -->

<div class="d-flex justify-content-between align-items-center mb-3">

    <h5 class="mb-0">
        File Saya
    </h5>

    <div class="btn-group view-toggle">

        <button
            type="button"
            class="btn btn-outline-secondary active"
            onclick="setView('grid')"
            title="Grid View"
        >
            <i class="fa fa-th"></i>
        </button>

        <button
            type="button"
            class="btn btn-outline-secondary"
            onclick="setView('list')"
            title="List View"
        >
            <i class="fa fa-bars"></i>
        </button>

    </div>

</div>


<!-- =====================================
     BULK ACTION
===================================== -->

<div
    id="bulkActionBar"
    class="alert alert-light border
           d-flex align-items-center
           justify-content-between
           mb-3"
    style="display:none !important;"
>

    <div>

        <label
            class="mb-0"
            style="cursor:pointer;"
        >

            <input
                type="checkbox"
                id="selectAll"
                class="form-check-input me-2"
                onchange="toggleSelectAll(this)"
            >

            <strong>Pilih Semua</strong>

        </label>

        <span
            id="selectedCount"
            class="text-muted ms-2"
        >
            0 file dipilih
        </span>

    </div>


    <button
        type="button"
        class="btn btn-danger btn-sm"
        onclick="deleteSelected()"
    >

        <i class="fa fa-trash"></i>

        Hapus Terpilih

    </button>

</div>



<!-- =====================================
     FILE LIST HEADER
===================================== -->

<div
    class="file-list-header
           align-items-center
           bg-light
           rounded
           px-3 py-2
           mb-2"
>

    <div style="width:35px;">

        <input
            type="checkbox"
            class="form-check-input"
            onchange="toggleSelectAll(this)"
        >

    </div>

    <div style="width:45px;">
        <strong>No.</strong>
    </div>

    <div style="width:60px;">
        <strong>File</strong>
    </div>

    <div class="flex-grow-1">
        <strong>Nama File</strong>
    </div>

    <div style="width:190px;">
        <strong>Aksi</strong>
    </div>

</div>



<!-- =====================================
     FILES
===================================== -->

<div
    id="fileContainer"
    class="row grid-view"
>


<?php foreach($files as $index => $file): ?>

    <?php

    /*
       Nomor mengikuti pagination.

       Contoh:
       halaman 1 = 1,2,3...
       halaman 2 = 13,14,15...
    */

    $nomor =
        (($page - 1) * $limit)
        + $index
        + 1;


    $ext = strtolower(
        pathinfo(
            $file['filename'],
            PATHINFO_EXTENSION
        )
    );

    ?>


    <div
        class="col-md-3 mb-4 file-item"
    >


        <div
            class="file-card text-center"
        >


            <!-- CHECKBOX -->

            <input
                type="checkbox"
                class="form-check-input file-check"
                value="<?= (int)$file['id'] ?>"
                onchange="updateSelectedCount()"
            >


            <!-- NOMOR -->

            <span class="file-number">

                <?= $nomor ?>

            </span>


            <!-- ICON -->

            <?php

            if(
                in_array(
                    $ext,
                    [
                        'jpg',
                        'jpeg',
                        'png',
                        'gif',
                        'webp'
                    ]
                )
            ){

                echo '
                    <i class="
                        fa fa-image
                        file-icon
                        text-success
                    "></i>
                ';

            }

            elseif($ext === 'pdf'){

                echo '
                    <i class="
                        fa fa-file-pdf
                        file-icon
                        text-danger
                    "></i>
                ';

            }

            elseif(
                in_array(
                    $ext,
                    [
                        'mp3',
                        'wav',
                        'ogg'
                    ]
                )
            ){

                echo '
                    <i class="
                        fa fa-file-audio
                        file-icon
                        text-warning
                    "></i>
                ';

            }

            elseif(
                in_array(
                    $ext,
                    [
                        'mp4',
                        'avi',
                        'mkv',
                        'mov'
                    ]
                )
            ){

                echo '
                    <i class="
                        fa fa-file-video
                        file-icon
                        text-primary
                    "></i>
                ';

            }

            else{

                echo '
                    <i class="
                        fa fa-file
                        file-icon
                        text-secondary
                    "></i>
                ';

            }

            ?>


            <!-- FILE NAME -->

            <h6
                class="file-name"
                title="<?= htmlspecialchars(
                    $file['filename']
                ) ?>"
            >

                <?= htmlspecialchars(
                    $file['filename']
                ) ?>

            </h6>


            <!-- ACTION -->

            <div
                class="
                    file-actions
                    mt-2
                    d-flex
                    justify-content-center
                    gap-2
                    flex-wrap
                "
            >


                <!-- PREVIEW -->

                <a
                    href="preview.php?id=<?= (int)$file['id'] ?>"
                    target="_blank"
                    class="
                        btn
                        btn-sm
                        btn-outline-success
                    "
                    title="Preview"
                >

                    <i class="fa fa-eye"></i>

                </a>


                <!-- SHARE LINK -->

                <button
                    type="button"
                    class="
                        btn
                        btn-sm
                        btn-outline-info
                    "
                    title="Share Link"
                    onclick="
                        shareFile(
                            <?= (int)$file['id'] ?>,
                            '<?= htmlspecialchars(
                                $file['filename'],
                                ENT_QUOTES
                            ) ?>'
                        )
                    "
                >

                    <i class="fa fa-share-alt"></i>

                </button>



                <!-- DOWNLOAD -->

                <a
                    href="download.php?id=<?= (int)$file['id'] ?>"
                    class="
                        btn
                        btn-sm
                        btn-outline-primary
                    "
                    title="Download"
                >

                    <i class="fa fa-download"></i>

                </a>



                <!-- RENAME -->

                <button
                    type="button"
                    onclick="
                        renameFile(
                            <?= (int)$file['id'] ?>,
                            '<?= htmlspecialchars(
                                $file['filename'],
                                ENT_QUOTES
                            ) ?>'
                        )
                    "
                    class="
                        btn
                        btn-sm
                        btn-outline-warning
                    "
                    title="Rename"
                >

                    <i class="fa fa-pen"></i>

                </button>



                <!-- DELETE -->

                <button
                    type="button"
                    onclick="
                        deleteFile(
                            <?= (int)$file['id'] ?>
                        )
                    "
                    class="
                        btn
                        btn-sm
                        btn-outline-danger
                    "
                    title="Hapus"
                >

                    <i class="fa fa-trash"></i>

                </button>


            </div>


        </div>

    </div>


<?php endforeach; ?>


</div>



<!-- =====================================
     EMPTY
===================================== -->

<?php if(empty($files)): ?>

<div
    class="alert alert-light
           text-center"
>

    <i class="fa fa-folder-open fa-2x mb-2"></i>

    <br>

    Belum ada file.

</div>

<?php endif; ?>



<!-- =====================================
     PAGINATION
===================================== -->

<?php if($totalPages > 1): ?>

<nav class="mt-3">

<ul
    class="pagination
           justify-content-center"
>


<?php if($page > 1): ?>

<li class="page-item">

    <a
        class="page-link"
        href="?page=<?= $page - 1 ?>"
    >

        Previous

    </a>

</li>

<?php endif; ?>



<?php for(
    $i = 1;
    $i <= $totalPages;
    $i++
): ?>

<li
    class="
        page-item
        <?= ($i == $page)
            ? 'active'
            : ''
        ?>
    "
>

    <a
        class="page-link"
        href="?page=<?= $i ?>"
    >

        <?= $i ?>

    </a>

</li>

<?php endfor; ?>



<?php if($page < $totalPages): ?>

<li class="page-item">

    <a
        class="page-link"
        href="?page=<?= $page + 1 ?>"
    >

        Next

    </a>

</li>

<?php endif; ?>


</ul>

</nav>

<?php endif; ?>


</div>



<script>

/* =========================================
   MULTI UPLOAD
========================================= */

async function uploadFile(){

    const fileInput =
        document.getElementById("fileInput");

    const files =
        Array.from(fileInput.files);


    const progressContainer =
        document.getElementById(
            "progressContainer"
        );


    const progressBar =
        document.getElementById(
            "progressBar"
        );


    const uploadStatus =
        document.getElementById(
            "uploadStatus"
        );


    if(files.length === 0){

        alert(
            "Pilih minimal satu file!"
        );

        return;

    }


    progressContainer.style.display =
        "block";


    progressBar.style.width =
        "0%";


    progressBar.innerHTML =
        "0%";


    let berhasil = 0;

    let gagal = 0;


    for(
        let i = 0;
        i < files.length;
        i++
    ){

        const file = files[i];


        uploadStatus.innerHTML = `

            <div class="alert alert-info">

                <i class="fa fa-upload"></i>

                Upload file
                ${i + 1}
                dari
                ${files.length}

                :

                <strong>
                    ${escapeHtml(file.name)}
                </strong>

            </div>

        `;


        try{

            await uploadSingleFile(
                file,
                i,
                files.length,
                progressBar
            );


            berhasil++;

        }

        catch(error){

            gagal++;

            console.error(
                "Gagal upload:",
                file.name,
                error
            );

        }

    }


    progressBar.style.width =
        "100%";


    progressBar.innerHTML =
        "100%";


    if(gagal === 0){

        uploadStatus.innerHTML = `

            <div class="alert alert-success">

                <i class="
                    fa fa-check-circle
                "></i>

                Semua
                ${berhasil}
                file berhasil diupload!

            </div>

        `;

    }

    else{

        uploadStatus.innerHTML = `

            <div class="alert alert-warning">

                <i class="
                    fa fa-exclamation-triangle
                "></i>

                Berhasil:
                ${berhasil}
                file

                |

                Gagal:
                ${gagal}
                file

            </div>

        `;

    }


    setTimeout(
        function(){

            location.reload();

        },
        1500
    );

}



/* =========================================
   UPLOAD SINGLE FILE
========================================= */

function uploadSingleFile(
    file,
    fileIndex,
    totalFiles,
    progressBar
){

    return new Promise(
        function(resolve,reject){

            const formData =
                new FormData();


            formData.append(
                "file",
                file
            );


            const xhr =
                new XMLHttpRequest();


            xhr.upload.addEventListener(
                "progress",
                function(e){

                    if(
                        e.lengthComputable
                    ){

                        const filePercent =
                            (
                                e.loaded /
                                e.total
                            ) * 100;


                        const overallPercent =
                            (
                                (
                                    fileIndex /
                                    totalFiles
                                ) * 100
                            )
                            +
                            (
                                filePercent /
                                totalFiles
                            );


                        const percent =
                            Math.round(
                                overallPercent
                            );


                        progressBar.style.width =
                            percent + "%";


                        progressBar.innerHTML =
                            percent + "%";

                    }

                }
            );


            xhr.onload =
                function(){

                    if(
                        xhr.status >= 200 &&
                        xhr.status < 300
                    ){

                        resolve();

                    }

                    else{

                        reject(
                            new Error(
                                "HTTP " +
                                xhr.status
                            )
                        );

                    }

                };


            xhr.onerror =
                function(){

                    reject(
                        new Error(
                            "Network Error"
                        )
                    );

                };


            xhr.open(
                "POST",
                "upload.php",
                true
            );


            xhr.send(
                formData
            );

        }
    );

}



/* =========================================
   GRID / LIST
========================================= */

function setView(mode){

    const container =
        document.getElementById(
            "fileContainer"
        );


    const buttons =
        document.querySelectorAll(
            ".view-toggle button"
        );


    buttons.forEach(
        function(btn){

            btn.classList.remove(
                "active"
            );

        }
    );


    if(mode === "grid"){

        container.classList.remove(
            "list-view"
        );


        container.classList.add(
            "grid-view"
        );


        if(buttons[0]){

            buttons[0].classList.add(
                "active"
            );

        }

    }

    else{

        container.classList.remove(
            "grid-view"
        );


        container.classList.add(
            "list-view"
        );


        if(buttons[1]){

            buttons[1].classList.add(
                "active"
            );

        }

    }


    localStorage.setItem(
        "viewMode",
        mode
    );

}



/* =========================================
   LOAD VIEW
========================================= */

document.addEventListener(
    "DOMContentLoaded",
    function(){

        const saved =
            localStorage.getItem(
                "viewMode"
            );


        if(saved === "list"){

            setView("list");

        }

        else{

            setView("grid");

        }

    }
);



/* =========================================
   ESCAPE HTML
========================================= */

function escapeHtml(text){

    const div =
        document.createElement("div");

    div.textContent = text;

    return div.innerHTML;

}

/* =========================================
   RENAME FILE
========================================= */

function renameFile(id, oldName){

    const newName = prompt(
        "Masukkan nama file baru:",
        oldName
    );

    // Batal
    if(newName === null){
        return;
    }

    const name = newName.trim();

    // Kosong
    if(name === ""){

        alert("Nama file tidak boleh kosong.");

        return;
    }

    // Tidak berubah
    if(name === oldName){

        return;
    }


    fetch("rename.php", {

        method: "POST",

        headers:{
            "Content-Type":
                "application/x-www-form-urlencoded"
        },

        body:
            "id=" +
            encodeURIComponent(id) +
            "&new_name=" +
            encodeURIComponent(name)

    })

    .then(response => response.text())

    .then(result => {

        console.log("Rename:", result);

        if(result.trim() === "success"){

            alert("File berhasil diubah namanya.");

            location.reload();

        }

        else{

            alert(
                "Gagal mengubah nama file.\n\n" +
                result
            );

        }

    })

    .catch(error => {

        console.error(error);

        alert(
            "Terjadi kesalahan saat mengubah nama file."
        );

    });

}

/* =========================================
   DELETE FILE
========================================= */

function deleteFile(id){

    const yakin = confirm(
        "Apakah Anda yakin ingin menghapus file ini?"
    );

    if(!yakin){

        return;
    }


    fetch("delete.php", {

        method: "POST",

        headers:{
            "Content-Type":
                "application/x-www-form-urlencoded"
        },

        body:
            "id=" +
            encodeURIComponent(id)

    })

    .then(response => response.text())

    .then(result => {

        console.log("Delete:", result);

        if(result.trim() === "success"){

            alert("File berhasil dihapus.");

            location.reload();

        }

        else{

            alert(
                "Gagal menghapus file.\n\n" +
                result
            );

        }

    })

    .catch(error => {

        console.error(error);

        alert(
            "Terjadi kesalahan saat menghapus file."
        );

    });

}

/* =========================================
   BULK SELECT
========================================= */

function updateSelectedCount(){

    const checkboxes =
        document.querySelectorAll(
            ".file-check"
        );

    const selected =
        document.querySelectorAll(
            ".file-check:checked"
        );


    const count =
        selected.length;


    const countText =
        document.getElementById(
            "selectedCount"
        );


    const bulkBar =
        document.getElementById(
            "bulkActionBar"
        );


    const selectAll =
        document.getElementById(
            "selectAll"
        );


    countText.innerHTML =
        count + " file dipilih";


    /*
       Tampilkan toolbar jika
       ada file yang dipilih
    */

    if(count > 0){

        bulkBar.style.setProperty(
            "display",
            "flex",
            "important"
        );

    }

    else{

        bulkBar.style.setProperty(
            "display",
            "none",
            "important"
        );

    }


    /*
       Update checkbox Select All
    */

    if(
        checkboxes.length > 0 &&
        count === checkboxes.length
    ){

        selectAll.checked = true;

    }

    else{

        selectAll.checked = false;

    }

}



/* =========================================
   SELECT / UNSELECT ALL
========================================= */

function toggleSelectAll(source){

    const checkboxes =
        document.querySelectorAll(
            ".file-check"
        );


    checkboxes.forEach(
        function(checkbox){

            checkbox.checked =
                source.checked;

        }
    );


    updateSelectedCount();

}



/* =========================================
   DELETE SELECTED
========================================= */

function deleteSelected(){

    const selected =
        Array.from(
            document.querySelectorAll(
                ".file-check:checked"
            )
        );


    if(selected.length === 0){

        alert(
            "Silakan pilih minimal satu file."
        );

        return;

    }


    const ids =
        selected.map(
            function(item){

                return item.value;

            }
        );


    const yakin =
        confirm(
            "Apakah Anda yakin ingin menghapus " +
            ids.length +
            " file sekaligus?"
        );


    if(!yakin){

        return;

    }


    /*
       Disable tombol supaya
       tidak diklik berkali-kali
    */

    const bulkButton =
        document.querySelector(
            "#bulkActionBar button"
        );


    if(bulkButton){

        bulkButton.disabled = true;

        bulkButton.innerHTML =
            '<i class="fa fa-spinner fa-spin"></i> Menghapus...';

    }


    fetch(
        "delete.php",
        {

            method:"POST",

            headers:{
                "Content-Type":
                    "application/x-www-form-urlencoded"
            },

            body:
                "ids[]=" +
                ids.join(
                    "&ids[]="
                )

        }
    )

    .then(
        response =>
            response.text()
    )

    .then(
        result => {

            console.log(
                "Bulk Delete:",
                result
            );


            if(
                result.trim() ===
                "success"
            ){

                alert(
                    ids.length +
                    " file berhasil dihapus."
                );


                location.reload();

            }

            else{

                alert(
                    "Gagal menghapus file.\n\n" +
                    result
                );


                if(bulkButton){

                    bulkButton.disabled =
                        false;

                    bulkButton.innerHTML =
                        '<i class="fa fa-trash"></i> Hapus Terpilih';

                }

            }

        }
    )

    .catch(
        error => {

            console.error(error);

            alert(
                "Terjadi kesalahan saat menghapus file."
            );


            if(bulkButton){

                bulkButton.disabled =
                    false;

                bulkButton.innerHTML =
                    '<i class="fa fa-trash"></i> Hapus Terpilih';

            }

        }
    );

}

/* =========================================
   SHARE FILE
========================================= */

async function shareFile(id, fileName){

    /*
       Link yang akan dibagikan
    */

    const shareUrl =
        window.location.origin +
        window.location.pathname.replace(
            "dashboard.php",
            "preview.php"
        ) +
        "?id=" + encodeURIComponent(id);


    /*
       Jika browser mendukung Web Share API
    */

    if(
        navigator.share
    ){

        try{

            await navigator.share({

                title: fileName,

                text:
                    "Bagikan file: " +
                    fileName,

                url: shareUrl

            });

            return;

        }

        catch(error){

            /*
               User menekan Cancel.
               Tidak perlu menampilkan error.
            */

            if(
                error.name ===
                "AbortError"
            ){

                return;

            }

        }

    }


    /*
       Jika Web Share tidak tersedia,
       copy link ke clipboard
    */

    try{

        await navigator.clipboard.writeText(
            shareUrl
        );


        alert(
            "Link file berhasil disalin!\n\n" +
            shareUrl
        );

    }

    catch(error){

        /*
           Fallback browser lama
        */

        const temp =
            document.createElement(
                "input"
            );


        temp.value =
            shareUrl;


        document.body.appendChild(
            temp
        );


        temp.select();


        document.execCommand(
            "copy"
        );


        document.body.removeChild(
            temp
        );


        alert(
            "Link file berhasil disalin!"
        );

    }

}

async function shareFile(id, fileName){

    try {

        const response = await fetch(
            "create_share.php",
            {
                method: "POST",

                headers: {
                    "Content-Type":
                        "application/x-www-form-urlencoded"
                },

                body:
                    "id=" +
                    encodeURIComponent(id)
            }
        );


        const result =
            await response.json();


        if(!result.success){

            alert(
                result.message ||
                "Gagal membuat link share."
            );

            return;

        }


        const shareUrl =
            result.url;


        /*
           Jika browser mendukung
           Share API
        */

        if(
            navigator.share
        ){

            try {

                await navigator.share({

                    title: fileName,

                    text:
                        "Berbagi file: " +
                        fileName,

                    url: shareUrl

                });

                return;

            }

            catch(error){

                if(
                    error.name ===
                    "AbortError"
                ){

                    return;

                }

            }

        }


        /*
           Jika tidak tersedia,
           copy ke clipboard
        */

        await navigator.clipboard.writeText(
            shareUrl
        );


        alert(
            "Link berhasil disalin!\n\n" +
            shareUrl
        );


    }

    catch(error){

        console.error(error);

        alert(
            "Gagal membuat link share."
        );

    }

}

</script>


</body>

</html>