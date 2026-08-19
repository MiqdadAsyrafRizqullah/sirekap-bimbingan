<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'mahasiswa') {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";

// Fetch Mahasiswa Data
$stmt = $conn->prepare("SELECT * FROM mahasiswa WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$mhs = $stmt->get_result()->fetch_assoc();

// Handle case when mahasiswa record doesn't exist
if (!$mhs) {
    $mhs = [
        'id' => null,
        'status_judul' => 'belum',
        'status_skripsi' => 'belum',
        'dosen_pembimbing_1_id' => null,
        'dosen_pembimbing_2_id' => null
    ];
    $mahasiswa_id = null;
    $bimbingan_count = 0;
} else {
    $mahasiswa_id = $mhs['id'];
    $bimbingan_count = $conn->query("SELECT COUNT(*) as total FROM riwayat_bimbingan rb JOIN bimbingan b ON rb.bimbingan_id = b.id WHERE b.mahasiswa_id = $mahasiswa_id AND rb.status = 'disetujui'")->fetch_assoc()['total'];
}

// Determine status
$status_steps = [
    'judul' => ($mhs['status_judul'] ?? 'belum') == 'disetujui',
    'bimbingan' => in_array($mhs['status_skripsi'] ?? 'belum', ['bimbingan', 'sidang', 'lulus']),
    'sidang' => in_array($mhs['status_skripsi'] ?? 'belum', ['sidang', 'lulus']),
    'lulus' => ($mhs['status_skripsi'] ?? 'belum') == 'lulus'
];

$min_bimbingan = 8; // Requirement
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Status Kelayakan Sidang - SI Rekap Bimbingan</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="hero-section">
            <h1 class="hero-title">Status Kelayakan Sidang</h1>
            <p style="color: var(--text-muted);">Pantau progress dan kesiapan Anda menuju sidang skripsi.</p>
        </div>

        <div class="content-wrapper">
             <div class="stats-grid">
                <!-- Step 1: Judul -->
                <div class="stat-card" style="opacity: <?= $status_steps['judul'] ? '1' : '0.5' ?>">
                    <div>
                        <div class="stat-label">Tahap 1</div>
                        <div class="stat-value" style="font-size: 1.25rem;">Judul Disetujui</div>
                        <div style="font-size: 0.9rem; margin-top: 0.5rem; color: <?= $status_steps['judul'] ? 'var(--success-text)' : 'var(--text-muted)' ?>">
                            <?= $status_steps['judul'] ? '<i class="fas fa-check-circle"></i> Selesai' : '<i class="fas fa-clock"></i> Belum Selesai' ?>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Bimbingan -->
                <div class="stat-card" style="opacity: <?= $status_steps['bimbingan'] ? '1' : '0.5' ?>">
                    <div>
                        <div class="stat-label">Tahap 2</div>
                        <div class="stat-value" style="font-size: 1.25rem;">Proses Bimbingan</div>
                        <div style="font-size: 0.9rem; margin-top: 0.5rem;">
                            Progress: <b><?= $bimbingan_count ?></b>/<?= $min_bimbingan ?> Pertemuan
                        </div>
                        <?php if($bimbingan_count >= $min_bimbingan): ?>
                            <div style="font-size: 0.8rem; color: var(--success-text); margin-top: 0.25rem;"><i class="fas fa-check"></i> Syarat Terpenuhi</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Step 3: Sidang -->
                <div class="stat-card" style="opacity: <?= $status_steps['sidang'] ? '1' : '0.5' ?>">
                    <div>
                        <div class="stat-label">Tahap 3</div>
                        <div class="stat-value" style="font-size: 1.25rem;">Daftar Sidang</div>
                        <div style="font-size: 0.9rem; margin-top: 0.5rem; color: <?= $status_steps['sidang'] ? 'var(--success-text)' : 'var(--text-muted)' ?>">
                             <?= $status_steps['sidang'] ? 'Dijadwalkan' : 'Menunggu Approval' ?>
                        </div>
                    </div>
                </div>
             </div>

             <div class="card">
                 <h4 style="margin-bottom: 1rem; color: var(--primary-color);">Detail Persyaratan</h4>
                 <ul style="list-style: none; padding: 0;">
                     <li style="padding: 0.75rem 0; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                         <span><i class="fas fa-file-alt" style="margin-right: 0.75rem; color: var(--text-muted);"></i> Judul Skripsi Disetujui</span>
                         <i class="fas <?= $status_steps['judul'] ? 'fa-check-circle' : 'fa-times-circle' ?>" style="color: <?= $status_steps['judul'] ? 'var(--success-text)' : '#e2e8f0' ?>"></i>
                     </li>
                     <li style="padding: 0.75rem 0; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                         <span><i class="fas fa-users" style="margin-right: 0.75rem; color: var(--text-muted);"></i> Memiliki Pembimbing (1 & 2)</span>
                         <i class="fas <?= ($mhs['dosen_pembimbing_1_id']) ? 'fa-check-circle' : 'fa-times-circle' ?>" style="color: <?= ($mhs['dosen_pembimbing_1_id']) ? 'var(--success-text)' : '#e2e8f0' ?>"></i>
                     </li>
                     <li style="padding: 0.75rem 0; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                         <span><i class="fas fa-comments" style="margin-right: 0.75rem; color: var(--text-muted);"></i> Minimal <?= $min_bimbingan ?>x Bimbingan</span>
                         <i class="fas <?= ($bimbingan_count >= $min_bimbingan) ? 'fa-check-circle' : 'fa-times-circle' ?>" style="color: <?= ($bimbingan_count >= $min_bimbingan) ? 'var(--success-text)' : '#e2e8f0' ?>"></i>
                     </li>
                     <li style="padding: 0.75rem 0; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                         <span><i class="fas fa-file-pdf" style="margin-right: 0.75rem; color: var(--text-muted);"></i> Dokumen Skripsi Lengkap</span>
                         <i class="fas fa-times-circle" style="color: #e2e8f0;"></i>
                     </li>
                 </ul>
                 
                 <?php if($status_steps['judul'] && $mhs['dosen_pembimbing_1_id'] && $bimbingan_count >= $min_bimbingan): ?>
                     <div style="margin-top: 2rem; text-align: center;">
                         <button class="btn btn-primary" style="width: 100%;">Daftar Sidang Sekarang</button>
                     </div>
                 <?php else: ?>
                     <div style="margin-top: 2rem; text-align: center; color: var(--text-muted); font-size: 0.9rem;">
                         Lengkapi semua persyaratan di atas untuk mendaftar sidang.
                     </div>
                 <?php endif; ?>
             </div>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
