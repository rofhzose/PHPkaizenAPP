<?php
session_start();
// Jika sudah login, lempar langsung ke index
if(isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
include 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $result = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username'");
    
    if (mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);
        // Cek kecocokan password yang dienkripsi
        if (password_verify($password, $user['password'])) {
            // Buat Sesi (Session)
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            
            header("Location: index.php");
            exit;
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Username tidak ditemukan!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sumitomo Patrol</title>
    <!-- Konfigurasi PWA -->
    <meta name="theme-color" content="#0d6efd">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="icon-192.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark d-flex align-items-center" style="height: 100vh;">
    <div class="container" style="max-width: 400px;">
        <div class="card border-0 shadow-lg">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <h4 class="fw-bold text-primary">SUMITOMO PATROL</h4>
                    <p class="text-muted small">Sistem Section Improvement</p>
                </div>
                
                <?php if($error) echo "<div class='alert alert-danger small'>$error</div>"; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Username</label>
                        <input type="text" name="username" class="form-control" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-bold">LOGIN</button>
                </form>
                <div class="text-center mt-3">
                    <small>Belum punya akun? <a href="register.php" class="text-decoration-none">Daftar</a></small>
                </div>
            </div>
        </div>
    </div>
</body>
</html>