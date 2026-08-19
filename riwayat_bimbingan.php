<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'mahasiswa') {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$user_id = $_SESSION['user_id'];

// Get Mahasiswa ID
$stmt = $conn->prepare("SELECT id, nama, judul_skripsi, dosen_pembimbing_1_id, dosen_pembimbing_2_id FROM mahasiswa WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$mhs = $stmt->get_result()->fetch_assoc();

// Handle case when mahasiswa record doesn't exist
if (!$mhs) {
    $mhs = [
        'id' => null,
        'judul_skripsi' => null,
        'dosen_pembimbing_1_id' => null,
        'dosen_pembimbing_2_id' => null
    ];
    $mahasiswa_id = null;
    $logs = null;
    $pembimbing1 = null;
    $pembimbing2 = null;
} else {
    $mahasiswa_id = $mhs['id'];
    
    // Get Pembimbing Names
    $pembimbing1 = null;
    $pembimbing2 = null;
    if($mhs['dosen_pembimbing_1_id']) {
        $p1 = $conn->query("SELECT nama, nidn FROM dosen WHERE id = " . $mhs['dosen_pembimbing_1_id'])->fetch_assoc();
        $pembimbing1 = htmlspecialchars($p1['nama']) . " <small style='color: var(--text-muted); font-weight: normal;'>(NIDN: " . htmlspecialchars($p1['nidn'] ?? '-') . ")</small>";
    }
    if($mhs['dosen_pembimbing_2_id']) {
        $p2 = $conn->query("SELECT nama, nidn FROM dosen WHERE id = " . $mhs['dosen_pembimbing_2_id'])->fetch_assoc();
        $pembimbing2 = htmlspecialchars($p2['nama']) . " <small style='color: var(--text-muted); font-weight: normal;'>(NIDN: " . htmlspecialchars($p2['nidn'] ?? '-') . ")</small>";
    }

    // Get Bimbingan History
    $sql = "SELECT rb.* FROM riwayat_bimbingan rb 
            JOIN bimbingan b ON rb.bimbingan_id = b.id 
            WHERE b.mahasiswa_id = ?
            ORDER BY rb.tanggal DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $mahasiswa_id);
    $stmt->execute();
    $logs = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Riwayat Bimbingan - SI Rekap Bimbingan</title>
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
            <p style="color: var(--text-muted);">Catatan seluruh aktivitas bimbingan skripsi Anda.</p>
        </div>

        <div class="content-wrapper">
            <!-- Info Card -->
            <div class="card" style="margin-bottom: 2rem;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem;">
                    <div>
                        <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.25rem;">Judul Skripsi</div>
                        <div style="font-weight: 600;"><?= $mhs['judul_skripsi'] ?? 'Belum ada judul' ?></div>
                    </div>
                    <div>
                        <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.25rem;">Pembimbing 1</div>
                        <div style="font-weight: 600;"><?= $pembimbing1 ?? 'Belum ditetapkan' ?></div>
                    </div>
                    <div>
                        <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.25rem;">Pembimbing 2</div>
                        <div style="font-weight: 600;"><?= $pembimbing2 ?? 'Belum ditetapkan' ?></div>
                    </div>
                    <div>
                        <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.25rem;">Total Bimbingan</div>
                        <div style="font-weight: 600; font-size: 1.5rem; color: var(--primary-color);"><?= $logs->num_rows ?></div>
                    </div>
                </div>
            </div>

            <!-- Timeline -->
            <div class="card">
                <h4 style="margin-bottom: 1.5rem;">Timeline Konsultasi</h4>
                
                <?php if($logs->num_rows > 0): ?>
                    <div style="position: relative; padding-left: 2rem;">
                        <!-- Timeline Line -->
                        <div style="position: absolute; left: 8px; top: 0; bottom: 0; width: 2px; background: var(--border-color);"></div>
                        
                        <?php while($row = $logs->fetch_assoc()): ?>
                            <?php 
                                $status_color = 'var(--text-muted)';
                                $status_bg = '#f1f5f9';
                                if($row['status'] == 'disetujui') { $status_color = 'var(--success-text)'; $status_bg = 'var(--success-bg)'; }
                                if($row['status'] == 'revisi') { $status_color = 'var(--warning-text)'; $status_bg = 'var(--warning-bg)'; }
                            ?>
                            <div style="position: relative; padding-bottom: 1.5rem;"> 
                                <!-- Dot -->
                                <div style="position: absolute; left: -2rem; top: 4px; width: 16px; height: 16px; border-radius: 50%; background: <?= $status_bg ?>; border: 3px solid <?= $status_color ?>;"></div>
                                
                                <!-- Content -->
                                <div style="background: var(--secondary-bg); padding: 1rem 1.25rem; border-radius: var(--radius-md);">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                        <span style="font-weight: 600;"><?= date('d M Y', strtotime($row['tanggal'])) ?></span>
                                        <span class="status-badge" style="background: <?= $status_bg ?>; color: <?= $status_color ?>;"><?= ucfirst($row['status']) ?></span>
                                    </div>
                                    <p style="margin: 0; color: var(--text-main); line-height: 1.6;"><?= nl2br(htmlspecialchars($row['catatan'])) ?></p>
                                    
                                    <?php if($row['file_path']): ?>
                                        <div style="margin-top: 0.75rem;">
                                            <a href="assets/uploads/skripsi/<?= $row['file_path'] ?>" target="_blank" style="font-size: 0.85rem; color: var(--primary-color);">
                                                <i class="fas fa-paperclip"></i> <?= $row['file_path'] ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 3rem; color: var(--text-muted);">
                        <i class="fas fa-history" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                        <p>Belum ada riwayat bimbingan.</p>
                        <a href="pengajuan_bimbingan.php" class="btn btn-primary" style="margin-top: 1rem;">Ajukan Bimbingan Pertama</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
