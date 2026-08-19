<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'dosen') {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$user_id = $_SESSION['user_id'];
$dosen = $conn->query("SELECT id FROM dosen WHERE user_id = $user_id")->fetch_assoc();

if (!$dosen) {
    echo "<script>alert('Data dosen tidak ditemukan. Hubungi administrator.'); window.location='dashboard.php';</script>";
    exit();
}
$dosen_id = $dosen['id'];

// Get Students under this Dosen (Pembimbing 1 or 2)
$sql = "SELECT * FROM mahasiswa WHERE dosen_pembimbing_1_id = $dosen_id OR dosen_pembimbing_2_id = $dosen_id";
$students = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Mahasiswa Bimbingan - Dosen</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="hero-section">
            <h1 class="hero-title">Daftar Mahasiswa Bimbingan</h1>
            <p style="color: var(--text-muted);">Mahasiswa yang sedang dalam bimbingan Anda.</p>
        </div>

        <div class="content-wrapper">
             <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>NIM</th>
                            <th>Nama Mahasiswa</th>
                            <th>Judul Skripsi</th>
                            <th>Status Skripsi</th>
                            <th>Peran Anda</th>
                            <th style="text-align: center;">Bimbingan (ACC)</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($students->num_rows > 0): ?>
                            <?php while($row = $students->fetch_assoc()): ?>
                                <?php 
                                    $role_text = "";
                                    if($row['dosen_pembimbing_1_id'] == $dosen_id) $role_text = "Pembimbing 1";
                                    elseif($row['dosen_pembimbing_2_id'] == $dosen_id) $role_text = "Pembimbing 2";
                                    
                                    // Count approved sessions with THIS dosen
                                    $stmt_acc = $conn->prepare("SELECT COUNT(*) as total FROM riwayat_bimbingan rb JOIN bimbingan b ON rb.bimbingan_id = b.id WHERE b.mahasiswa_id = ? AND rb.dosen_id = ? AND rb.status = 'disetujui'");
                                    $stmt_acc->bind_param("ii", $row['id'], $dosen_id);
                                    $stmt_acc->execute();
                                    $acc_count = $stmt_acc->get_result()->fetch_assoc()['total'];
                                ?>
                                <tr>
                                    <td><?= $row['nim'] ?></td>
                                    <td style="font-weight: 500;"><?= $row['nama'] ?></td>
                                    <td><?= substr($row['judul_skripsi'], 0, 50) ?>...</td>
                                    <td><span class="status-badge status-active"><?= ucfirst($row['status_skripsi']) ?></span></td>
                                    <td><span style="font-size: 0.85rem; color: var(--primary-color); font-weight: 600;"><?= $role_text ?></span></td>
                                    <td style="text-align: center;"><span class="status-badge status-active"><?= $acc_count ?> Kali</span></td>
                                    <td>
                                        <a href="detail_mahasiswa.php?id=<?= $row['id'] ?>" class="btn" style="padding: 0.25rem 0.5rem; border: 1px solid var(--border-color);">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align: center;">Belum ada mahasiswa bimbingan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
