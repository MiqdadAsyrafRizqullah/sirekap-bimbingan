<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'dosen') {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$user_id = $_SESSION['user_id'];
$success = "";

// Get Dosen ID
$dosen = $conn->query("SELECT id, nama FROM dosen WHERE user_id = $user_id")->fetch_assoc();

if (!$dosen) {
    // Dosen record doesn't exist
    echo "<script>alert('Data dosen tidak ditemukan. Hubungi administrator.'); window.location='dashboard.php';</script>";
    exit();
}
$dosen_id = $dosen['id'];

// Handling Approval/Rejection
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $log_id = $_POST['log_id'];
    $action = $_POST['action'];
    $status = ($action == 'approve') ? 'disetujui' : 'revisi';
    
    $stmt = $conn->prepare("UPDATE riwayat_bimbingan SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $log_id);
    if($stmt->execute()) {
        $success = ($action == 'approve') ? "Bimbingan berhasil disetujui." : "Bimbingan ditandai untuk revisi.";
    }
}

// Fetch Pending Logs for this Dosen
$sql = "SELECT rb.*, m.nama as mhs_nama, m.nim, m.judul_skripsi 
        FROM riwayat_bimbingan rb 
        JOIN bimbingan b ON rb.bimbingan_id = b.id 
        JOIN mahasiswa m ON b.mahasiswa_id = m.id 
        WHERE rb.dosen_id = ? 
        AND rb.status = 'menunggu'
        ORDER BY rb.tanggal ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $dosen_id);
$stmt->execute();
$logs = $stmt->get_result();

// Count total approved by this dosen
$stmt_app = $conn->prepare("SELECT COUNT(*) as total FROM riwayat_bimbingan WHERE dosen_id = ? AND status = 'disetujui'");
$stmt_app->bind_param("i", $dosen_id);
$stmt_app->execute();
$approved_count = $stmt_app->get_result()->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Validasi Bimbingan - Dosen</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="hero-section">
            <h1 class="hero-title">Validasi Bimbingan</h1>
            <p style="color: var(--text-muted);">Tinjau dan validasi catatan bimbingan mahasiswa.</p>
        </div>

        <div class="content-wrapper">
            <?php if($success): ?>
                <div style="background-color: var(--success-bg); color: var(--success-text); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem;">
                    <i class="fas fa-check-circle" style="margin-right: 0.5rem;"></i><?= $success ?>
                </div>
            <?php endif; ?>

            <div class="stats-grid" style="margin-bottom: 2rem;">
                <div class="stat-card">
                    <div>
                        <div class="stat-label">Menunggu Validasi</div>
                        <div class="stat-value"><?= $logs->num_rows ?></div>
                    </div>
                    <div class="stat-icon" style="background-color: #fef3c7; color: #d97706;">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
                <div class="stat-card">
                    <div>
                        <div class="stat-label">Total Disetujui</div>
                        <div class="stat-value"><?= $approved_count ?></div>
                    </div>
                    <div class="stat-icon" style="background-color: #d1fae5; color: #059669;">
                        <i class="fas fa-check"></i>
                    </div>
                </div>
            </div>

            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Mahasiswa</th>
                            <th>Catatan Progress</th>
                            <th>File</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($logs->num_rows > 0): ?>
                            <?php while($row = $logs->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 600;"><?= date('d M Y', strtotime($row['tanggal'])) ?></div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600;"><?= $row['mhs_nama'] ?></div>
                                        <div style="font-size: 0.8rem; color: var(--text-muted);"><?= $row['nim'] ?></div>
                                    </td>
                                    <td>
                                        <div style="font-size: 0.9rem; line-height: 1.5; max-width: 350px;">
                                            <?= nl2br(htmlspecialchars($row['catatan'])) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if($row['file_path']): ?>
                                            <a href="assets/uploads/skripsi/<?= $row['file_path'] ?>" target="_blank" class="btn" style="padding: 0.4rem 0.8rem; font-size: 0.8rem; background: var(--secondary-bg); color: var(--text-main);">
                                                <i class="fas fa-file-pdf"></i> Lihat
                                            </a>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted);">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: flex; gap: 0.5rem;">
                                            <input type="hidden" name="log_id" value="<?= $row['id'] ?>">
                                            <button type="submit" name="action" value="approve" class="btn" style="padding: 0.5rem 1rem; background: var(--success-bg); color: var(--success-text);" title="Setujui">
                                                <i class="fas fa-check"></i> ACC
                                            </button>
                                            <button type="submit" name="action" value="reject" class="btn" style="padding: 0.5rem 1rem; background: var(--warning-bg); color: var(--warning-text);" title="Minta Revisi">
                                                <i class="fas fa-undo"></i> Revisi
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 3rem;">
                                    <i class="fas fa-inbox" style="font-size: 2rem; color: var(--text-muted); margin-bottom: 1rem; display: block;"></i>
                                    Tidak ada bimbingan yang menunggu validasi.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
