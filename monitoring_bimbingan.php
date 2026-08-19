<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'kaprodi') {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$success = "";
$error = "";

// Handle Approval
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $bimbingan_id = $_POST['bimbingan_id'];
    $action = $_POST['action'];
    
    if ($action == 'approve') {
        // Get mahasiswa_id from bimbingan
        $get_mhs = $conn->query("SELECT mahasiswa_id FROM bimbingan WHERE id = $bimbingan_id")->fetch_assoc();
        
        // Update bimbingan status
        $stmt = $conn->prepare("UPDATE bimbingan SET status = 'disetujui' WHERE id = ?");
        $stmt->bind_param("i", $bimbingan_id);
        if ($stmt->execute()) {
            // Also update mahasiswa status_skripsi to 'bimbingan'
            if ($get_mhs) {
                $stmt2 = $conn->prepare("UPDATE mahasiswa SET status_skripsi = 'bimbingan' WHERE id = ?");
                $stmt2->bind_param("i", $get_mhs['mahasiswa_id']);
                $stmt2->execute();
            }
            $success = "Bimbingan berhasil disetujui! Mahasiswa sekarang dapat memulai bimbingan.";
        } else {
            $error = "Gagal menyetujui bimbingan.";
        }
    } elseif ($action == 'reject') {
        $stmt = $conn->prepare("DELETE FROM bimbingan WHERE id = ?");
        $stmt->bind_param("i", $bimbingan_id);
        if ($stmt->execute()) {
            $success = "Bimbingan ditolak dan dihapus.";
        } else {
            $error = "Gagal menolak bimbingan.";
        }
    }
}

// Pending Bimbingan (need approval)
$pending_bimbingan = $conn->query("
    SELECT b.*, m.nama as nama_mhs, m.nim, m.judul_skripsi, d.nama as nama_dosen 
    FROM bimbingan b 
    JOIN mahasiswa m ON b.mahasiswa_id = m.id 
    JOIN dosen d ON b.dosen_pembimbing_id = d.id 
    WHERE b.status = 'pengajuan'
    ORDER BY b.tanggal_pengajuan DESC
");
$pending_count = $pending_bimbingan->num_rows;

// Overall Stats
$total_mhs = $conn->query("SELECT COUNT(*) as total FROM mahasiswa WHERE status_skripsi != 'belum'")->fetch_assoc()['total'];
$total_lulus = $conn->query("SELECT COUNT(*) as total FROM mahasiswa WHERE status_skripsi = 'lulus'")->fetch_assoc()['total'];
$avg_bimbingan = $conn->query("SELECT AVG(total) FROM (SELECT COUNT(*) as total FROM riwayat_bimbingan GROUP BY bimbingan_id) as sub")->fetch_row()[0];

// Detailed Progress
$students = $conn->query("
    SELECT m.*, 
           d1.nama as pembimbing1_nama, 
           d2.nama as pembimbing2_nama,
           (SELECT COUNT(*) FROM riwayat_bimbingan rb JOIN bimbingan b ON rb.bimbingan_id = b.id WHERE b.mahasiswa_id = m.id) as total_bimbingan 
    FROM mahasiswa m 
    LEFT JOIN dosen d1 ON m.dosen_pembimbing_1_id = d1.id 
    LEFT JOIN dosen d2 ON m.dosen_pembimbing_2_id = d2.id 
    WHERE m.status_skripsi != 'belum' 
    ORDER BY m.nama ASC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Monitoring Bimbingan - Kaprodi</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="hero-section">
            <h1 class="hero-title">Monitoring Bimbingan</h1>
            <p style="color: var(--text-muted);">Pantau aktivias dan progress skripsi mahasiswa.</p>
        </div>

        <div class="content-wrapper">
            <?php if($success): ?>
                <div style="background-color: var(--success-bg); color: var(--success-text); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem;">
                    <i class="fas fa-check-circle"></i> <?= $success ?>
                </div>
            <?php endif; ?>
            <?php if($error): ?>
                <div style="background-color: var(--danger-bg); color: var(--danger-text); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem;">
                    <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <!-- Pending Bimbingan Approval Section -->
            <?php if($pending_count > 0): ?>
            <div class="table-container" style="margin-bottom: 2rem; border: 2px solid var(--warning-text); border-radius: var(--radius-md);">
                <div style="padding: 1rem 1.5rem; background: var(--warning-bg); border-bottom: 1px solid var(--border-color);">
                    <h3 style="margin: 0; color: var(--warning-text); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-clock"></i> Menunggu Persetujuan Bimbingan (<?= $pending_count ?>)
                    </h3>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mahasiswa</th>
                            <th>Judul Skripsi</th>
                            <th>Dosen Pembimbing</th>
                            <th>Tanggal Pengajuan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $pending_bimbingan->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 600;"><?= $row['nama_mhs'] ?></div>
                                <div style="font-size: 0.8rem; color: var(--text-muted);"><?= $row['nim'] ?></div>
                            </td>
                            <td style="max-width: 250px;">
                                <div style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= $row['judul_skripsi'] ?>">
                                    <?= $row['judul_skripsi'] ? substr($row['judul_skripsi'], 0, 50) . '...' : '-' ?>
                                </div>
                            </td>
                            <td style="font-weight: 500;"><?= $row['nama_dosen'] ?></td>
                            <td><?= $row['tanggal_pengajuan'] ? date('d M Y', strtotime($row['tanggal_pengajuan'])) : '-' ?></td>
                            <td>
                                <div style="display: flex; gap: 0.5rem;">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="bimbingan_id" value="<?= $row['id'] ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn btn-primary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;">
                                            <i class="fas fa-check"></i> Setujui
                                        </button>
                                    </form>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin menolak bimbingan ini?');">
                                        <input type="hidden" name="bimbingan_id" value="<?= $row['id'] ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="btn" style="padding: 0.4rem 0.8rem; font-size: 0.8rem; background: var(--danger-bg); color: var(--danger-text);">
                                            <i class="fas fa-times"></i> Tolak
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <!-- Stats -->
             <div class="stats-grid">
                 <div class="stat-card">
                     <div>
                         <div class="stat-label">Total Mahasiswa Aktif</div>
                         <div class="stat-value"><?= $total_mhs ?></div>
                     </div>
                 </div>
                 <div class="stat-card">
                     <div>
                         <div class="stat-label">Rata-rata Bimbingan</div>
                         <div class="stat-value"><?= number_format($avg_bimbingan ?: 0, 1) ?>x</div>
                     </div>
                 </div>
                 <div class="stat-card">
                     <div>
                         <div class="stat-label">Total Lulus</div>
                         <div class="stat-value"><?= $total_lulus ?></div>
                     </div>
                 </div>
             </div>

            <!-- Active Students Progress -->
            <div class="table-container" style="margin-top: 1.5rem;">
                <div style="padding: 1rem 1.5rem; border-bottom: 1px solid var(--border-color);">
                    <h3 style="margin: 0;">Progress Mahasiswa Aktif</h3>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mahasiswa</th>
                            <th>Status Skripsi</th>
                            <th>Total Bimbingan</th>
                            <th>Progress (Est)</th>
                            <th>AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($students->num_rows > 0): ?>
                        <?php while($row = $students->fetch_assoc()): ?>
                            <?php 
                                // Fetch individual counts for Pembimbing 1 and 2
                                $stmt_count = $conn->prepare("
                                    SELECT 
                                        COUNT(CASE WHEN rb.dosen_id = m.dosen_pembimbing_1_id THEN 1 END) as p1_count,
                                        COUNT(CASE WHEN rb.dosen_id = m.dosen_pembimbing_2_id THEN 1 END) as p2_count
                                    FROM riwayat_bimbingan rb 
                                    JOIN bimbingan b ON rb.bimbingan_id = b.id 
                                    JOIN mahasiswa m ON b.mahasiswa_id = m.id
                                    WHERE m.id = ? AND rb.status = 'disetujui'
                                ");
                                $stmt_count->bind_param("i", $row['id']);
                                $stmt_count->execute();
                                $counts = $stmt_count->get_result()->fetch_assoc();
                                
                                $p1_count = $counts['p1_count'] ?? 0;
                                $p2_count = $counts['p2_count'] ?? 0;
                                $total_approved = $p1_count + $p2_count;
                                
                                $progress = 0;
                                if ($row['status_skripsi'] == 'pengajuan_judul') $progress = 5;
                                elseif ($row['status_skripsi'] == 'bimbingan') {
                                    // Start at 0%, increment by 12.5% per session (Goal: 8 sessions = 100%)
                                    $progress = $total_approved * 12.5; 
                                    if ($progress > 90) $progress = 90; // Cap at 90 until status is sidang
                                }
                                if ($row['status_skripsi'] == 'sidang') $progress = 95;
                                if ($row['status_skripsi'] == 'lulus') $progress = 100;
                                
                                $status_class = 'status-pending';
                                if ($row['status_skripsi'] == 'bimbingan') $status_class = 'status-active';
                                if ($row['status_skripsi'] == 'lulus') $status_class = 'status-active';
                            ?>
                        <tr>
                            <td>
                                <div style="font-weight: 600;"><?= $row['nama'] ?></div>
                                <div style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.5rem;"><?= $row['nim'] ?></div>
                                <div style="font-size: 0.75rem; color: var(--text-main); border-top: 1px solid #eee; padding-top: 0.4rem;">
                                    <div><strong>P1:</strong> <?= $row['pembimbing1_nama'] ?: '-' ?></div>
                                    <div><strong>P2:</strong> <?= $row['pembimbing2_nama'] ?: '-' ?></div>
                                </div>
                            </td>
                            <td><span class="status-badge <?= $status_class ?>"><?= ucfirst(str_replace('_', ' ', $row['status_skripsi'])) ?></span></td>
                            <td>
                                <div style="font-size: 0.9rem;">
                                    <strong>P1:</strong> <?= $p1_count ?>x | <strong>P2:</strong> <?= $p2_count ?>x
                                </div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">Total: <?= $total_approved ?> (Disetujui)</div>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <div style="flex: 1; height: 6px; background: #e2e8f0; border-radius: 10px; overflow: hidden; width: 100px;">
                                        <div style="height: 100%; width: <?= $progress ?>%; background: var(--primary-color);"></div>
                                    </div>
                                    <span style="font-size: 0.85rem; font-weight: 600; min-width: 35px;"><?= round($progress) ?>%</span>
                                </div>
                            </td>
                            <td>
                                <a href="detail_mahasiswa.php?id=<?= $row['id'] ?>" class="btn" style="padding: 0.4rem 0.6rem; font-size: 0.75rem; border: 1px solid var(--border-color);">
                                    <i class="fas fa-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php else: ?>
                        <tr><td colspan="5" style="text-align: center; padding: 2rem;">Belum ada mahasiswa aktif.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
