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

// Fetch All History Logs - using mahasiswa.dosen_pembimbing_1_id and dosen_pembimbing_2_id for more accurate results
$sql = "SELECT rb.*, m.nama as mhs_nama, m.judul_skripsi 
        FROM riwayat_bimbingan rb 
        JOIN bimbingan b ON rb.bimbingan_id = b.id 
        JOIN mahasiswa m ON b.mahasiswa_id = m.id 
        WHERE m.dosen_pembimbing_1_id = $dosen_id OR m.dosen_pembimbing_2_id = $dosen_id
        ORDER BY rb.tanggal DESC";
$logs = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Riwayat Bimbingan - Dosen</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="hero-section">
            <h1 class="hero-title">Riwayat Bimbingan</h1>
            <p style="color: var(--text-muted);">Arsip seluruh aktivitas bimbingan mahasiswa Anda.</p>
        </div>

        <div class="content-wrapper">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Mahasiswa</th>
                            <th>Catatan</th>
                            <th>Status</th>
                            <th>File</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($logs->num_rows > 0): ?>
                            <?php while($row = $logs->fetch_assoc()): ?>
                                <tr>
                                    <td><?= date('d M Y', strtotime($row['tanggal'])) ?></td>
                                    <td>
                                        <div style="font-weight: 600;"><?= $row['mhs_nama'] ?></div>
                                    </td>
                                    <td>
                                        <div style="font-size: 0.9rem; line-height: 1.4; max-width: 300px;">
                                            <?= nl2br($row['catatan']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php 
                                            $status_class = 'status-pending';
                                            if($row['status'] == 'disetujui') $status_class = 'status-active';
                                            if($row['status'] == 'revisi') $status_class = 'status-pending'; // Or danger
                                        ?>
                                        <span class="status-badge <?= $status_class ?>"><?= ucfirst($row['status']) ?></span>
                                    </td>
                                    <td>
                                        <?php if($row['file_path']): ?>
                                            <a href="assets/uploads/skripsi/<?= $row['file_path'] ?>" target="_blank" style="color: var(--primary-color);">
                                                <i class="fas fa-file-download"></i>
                                            </a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align: center;">Belum ada riwayat bimbingan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
