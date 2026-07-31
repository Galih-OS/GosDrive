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

$ext = strtolower(pathinfo($file['filename'], PATHINFO_EXTENSION));
$path = $file['filepath'];
?>

<!DOCTYPE html>
<html>
<head>
<title>Preview</title>
<style>
body{
    background:#111;
    color:white;
    text-align:center;
}
iframe, img, video{
    max-width:95%;
    max-height:90vh;
    margin-top:20px;
}
</style>
</head>
<body>

<h3><?= htmlspecialchars($file['filename']) ?></h3>

<?php
if(in_array($ext,['jpg','jpeg','png','gif','webp'])){
    echo "<img src='$path'>";
}elseif($ext === 'pdf'){
    echo "<iframe src='$path' width='100%' height='800px'></iframe>";
}elseif(in_array($ext,['mp4','webm','ogg'])){
    echo "<video controls src='$path'></video>";
}elseif(in_array($ext,['mp3','wav'])){
    echo "<audio controls src='$path'></audio>";
}else{
    echo "<p>Tidak bisa preview file ini.</p>";
}
?>

</body>
</html>
