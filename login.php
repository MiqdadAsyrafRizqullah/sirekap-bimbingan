<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $sql = "SELECT id, username, password, nama_lengkap, role, jenis_kelamin FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        // Verifikasi password (mendukung hash atau plain methods untuk testing)
        if (password_verify($password, $row['password']) || $password === $row['password']) { 
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
            $_SESSION['role'] = $row['role'];
            $_SESSION['jenis_kelamin'] = $row['jenis_kelamin'];
            header("Location: dashboard.php");
            exit();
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Login - SI Rekap Bimbingan Skripsi</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            overflow: hidden;
            background: #fff;
        }
        .login-wrapper {
            display: flex;
            height: 100vh;
            width: 100%;
        }
        .login-side {
            width: 50%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 4rem;
            background: #ffffff;
            position: relative;
            z-index: 2;
        }
        .image-side {
            width: 50%;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            position: relative;
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            color: white;
            text-align: center;
            padding: 2rem;
        }
        .image-side::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: url('https://images.unsplash.com/photo-1523050854058-8df90110c9f1?q=80&w=2070&auto=format&fit=crop') center/cover;
            opacity: 0.2;
            mix-blend-mode: overlay;
        }
        .circle-decoration {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }
        .circle-1 { width: 300px; height: 300px; top: -50px; right: -50px; }
        .circle-2 { width: 200px; height: 200px; bottom: 50px; left: 50px; }
        
        .login-card-modern {
            width: 100%;
            max-width: 420px;
        }
        .brand-text {
            font-size: 2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
            display: inline-block;
        }
        .welcome-text {
            color: #64748b;
            margin-bottom: 2.5rem;
            font-size: 1.1rem;
        }
        .input-group-modern {
            position: relative;
            margin-bottom: 1.5rem;
        }
        .input-group-modern i {
            position: absolute;
            left: 1.25rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            transition: 0.3s;
        }
        .input-modern {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            outline: none;
            background: #f8fafc;
        }
        .input-modern:focus {
            border-color: #4f46e5;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
        }
        .input-modern:focus + i {
            color: #4f46e5;
        }
        .btn-modern {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            padding: 1rem;
            border-radius: 12px;
            width: 100%;
            border: none;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 10px 20px -10px rgba(79, 70, 229, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
        }
        .btn-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px -10px rgba(79, 70, 229, 0.6);
        }
        .error-message {
            background: #fee2e2;
            color: #ef4444;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        @media (max-width: 900px) {
            .image-side { display: none; }
            .login-side { width: 100%; padding: 2rem; }
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-side">
            <div class="login-card-modern">
                <div style="margin-bottom: 2rem;">
                    <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #4f46e5, #7c3aed); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; margin-bottom: 1rem; font-size: 1.5rem;">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <h1 class="brand-text">SI Rekap Bimbingan</h1>
                    <p class="welcome-text">Selamat datang kembali! Silakan masuk ke akun Anda.</p>
                </div>

                <?php if($error): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <?= $error ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="input-group-modern">
                        <input type="text" name="username" class="input-modern" placeholder="Username" required>
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="input-group-modern">
                        <input type="password" name="password" class="input-modern" placeholder="Password" required>
                        <i class="fas fa-lock"></i>
                    </div>
                    
                    <button type="submit" class="btn-modern">
                        Masuk Sekarang <i class="fas fa-arrow-right"></i>
                    </button>
                    
                    <div style="margin-top: 1.5rem; text-align: center; font-size: 0.9rem; color: #94a3b8;">
                        <p>Lupa password? Hubungi Admin.</p>
                        <p style="margin-top: 0.5rem; font-size: 0.8rem; opacity: 0.7;">Default: admin / password</p>
                    </div>
                </form>
            </div>
        </div>
        <div class="image-side">
            <div class="circle-decoration circle-1"></div>
            <div class="circle-decoration circle-2"></div>
            <div style="position: relative; z-index: 10;">
                <h2 style="font-size: 2.5rem; margin-bottom: 1rem; font-weight: 800;">Rekap Bimbingan Skripsi</h2>
                <p style="font-size: 1.1rem; opacity: 0.9; max-width: 400px; line-height: 1.6;">Platform terintegrasi untuk manajemen bimbingan skripsi dosen dan mahasiswa yang efisien.</p>
            </div>
        </div>
    </div>
</body>
</html>
