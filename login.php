<?php
require 'config/db.php';

if(isset($_POST['login'])){
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=?");
    $stmt->execute([$_POST['username']]);
    $user = $stmt->fetch();

    if($user && password_verify($_POST['password'], $user['password'])){
        $_SESSION['user'] = $user;
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Username atau password salah";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Mini Drive PRO</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body{
    height:100vh;
    background: linear-gradient(-45deg, #667eea, #764ba2, #6dd5fa, #2980b9);
    background-size: 400% 400%;
    animation: gradientMove 12s ease infinite;
    display:flex;
    justify-content:center;
    align-items:center;
    font-family:'Segoe UI',sans-serif;
}

@keyframes gradientMove{
    0%{background-position:0% 50%}
    50%{background-position:100% 50%}
    100%{background-position:0% 50%}
}

.glass-card{
    width:380px;
    padding:40px;
    border-radius:20px;
    backdrop-filter: blur(15px);
    background: rgba(255,255,255,0.15);
    box-shadow:0 8px 32px rgba(0,0,0,0.2);
    color:white;
}

.glass-card h2{
    text-align:center;
    font-weight:600;
    margin-bottom:30px;
}

.form-control{
    border-radius:12px;
    background:rgba(255,255,255,0.2);
    border:none;
    color:white;
}

.form-control::placeholder{
    color:#eee;
}

.form-control:focus{
    box-shadow:none;
    background:rgba(255,255,255,0.3);
    color:white;
}

.btn-login{
    border-radius:12px;
    padding:10px;
    font-weight:500;
    background:white;
    color:#333;
    transition:0.3s;
}

.btn-login:hover{
    transform:translateY(-2px);
    box-shadow:0 5px 15px rgba(0,0,0,0.3);
}

.footer-link{
    text-align:center;
    margin-top:15px;
}

.footer-link a{
    color:#fff;
    text-decoration:none;
    font-size:14px;
}

.footer-link a:hover{
    text-decoration:underline;
}
</style>
</head>

<body>

<div class="glass-card">

    <h2>Ghost Drive</h2>

    <?php if(isset($error)): ?>
        <div class="alert alert-danger text-dark">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success text-dark">
            Registrasi berhasil! Silakan login.
        </div>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="username" class="form-control mb-3" placeholder="Username" required>
        <input type="password" name="password" class="form-control mb-3" placeholder="Password" required>
        <button name="login" class="btn btn-login w-100">Login</button>
    </form>

    <div class="footer-link">

        <p class="mt-3">

            <a href="forgot_password.php">
                🔑 Lupa Password?
            </a>

        </p>

        <p>

            Belum punya akun?

            <a href="register.php">
                Daftar
            </a>

        </p>

    </div>

</div>

</body>
</html>
