<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'dosen', 'kaprodi'])) {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$student_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($student_id === 0) {
    echo "ID Mahasiswa tidak valid.";
    exit();
}

// Fetch Mahasiswa Data
$stmt = $conn->prepare("
    SELECT m.*, d1.nama as p1_nama, d1.nidn as p1_nidn, d2.nama as p2_nama, d2.nidn as p2_nidn 
    FROM mahasiswa m 
    LEFT JOIN dosen d1 ON m.dosen_pembimbing_1_id = d1.id 
    LEFT JOIN dosen d2 ON m.dosen_pembimbing_2_id = d2.id 
    WHERE m.id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$mhs = $stmt->get_result()->fetch_assoc();

if (!$mhs) {
    echo "Data mahasiswa tidak ditemukan.";
    exit();
}

// Fetch Bimbingan History
$sql = "SELECT rb.*, d.nama as dosen_nama 
        FROM riwayat_bimbingan rb 
        LEFT JOIN dosen d ON rb.dosen_id = d.id
        JOIN bimbingan b ON rb.bimbingan_id = b.id 
        WHERE b.mahasiswa_id = ?
        ORDER BY rb.tanggal DESC";
$stmt_logs = $conn->prepare($sql);
$stmt_logs->bind_param("i", $student_id);
$stmt_logs->execute();
$logs = $stmt_logs->get_result();

// Count approved by role
$stmt_counts = $conn->prepare("
    SELECT 
        COUNT(CASE WHEN rb.dosen_id = m.dosen_pembimbing_1_id AND rb.status = 'disetujui' THEN 1 END) as p1_acc,
        COUNT(CASE WHEN rb.dosen_id = m.dosen_pembimbing_2_id AND rb.status = 'disetujui' THEN 1 END) as p2_acc
    FROM riwayat_bimbingan rb 
    JOIN bimbingan b ON rb.bimbingan_id = b.id 
    JOIN mahasiswa m ON b.mahasiswa_id = m.id
    WHERE m.id = ?
");
$stmt_counts->bind_param("i", $student_id);
$stmt_counts->execute();
$counts = $stmt_counts->get_result()->fetch_assoc();

$total_approved = ($counts['p1_acc'] ?? 0) + ($counts['p2_acc'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Detail Mahasiswa - SI Rekap Bimbingan</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="hero-section" style="background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%); padding: 2rem 2rem 5rem;">
            <div style="margin-bottom: 1.5rem;">
                <button onclick="history.back()" class="btn" style="background: rgba(255,255,255,0.15); color: white; border: 1px solid rgba(255,255,255,0.2); padding: 0.6rem 1.25rem; font-size: 0.85rem; backdrop-filter: blur(4px);">
                    <i class="fas fa-arrow-left" style="margin-right: 0.5rem;"></i> Kembali
                </button>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: flex-end;">
                <div>
                    <h1 class="hero-title" style="color: white; margin-bottom: 0.25rem;"><?= htmlspecialchars($mhs['nama']) ?></h1>
                    <p style="color: rgba(255,255,255,0.8); font-weight: 500;"><?= htmlspecialchars($mhs['nim']) ?> • <?= htmlspecialchars($mhs['jurusan']) ?></p>
                </div>
                <div style="margin-bottom: 0.5rem;">
                    <span class="status-badge" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.3);"><?= ucfirst($mhs['status_skripsi']) ?></span>
                </div>
            </div>
        </div>

        <div class="content-wrapper">
            <!-- Info Cards Grid -->
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
                <!-- Left: Thesis & Supervisor Info -->
                <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                    <div class="card">
                        <h4 style="margin-bottom: 1rem;"><i class="fas fa-book-open" style="color: var(--primary-color); margin-right: 0.5rem;"></i> Informasi Skripsi</h4>
                        <div style="margin-bottom: 1rem;">
                            <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.25rem;">Judul Skripsi</div>
                            <div style="font-weight: 600; line-height: 1.5;"><?= htmlspecialchars($mhs['judul_skripsi'] ?: 'Belum diisi') ?></div>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div>
                                <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.25rem;">Bidang Penelitian</div>
                                <div style="font-weight: 500;"><?= htmlspecialchars($mhs['bidang_penelitian'] ?: '-') ?></div>
                            </div>
                            <div>
                                <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.25rem;">Status Judul</div>
                                <div><span class="status-badge status-active"><?= ucfirst($mhs['status_judul']) ?></span></div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <h4 style="margin-bottom: 1rem;"><i class="fas fa-user-tie" style="color: var(--primary-color); margin-right: 0.5rem;"></i> Tim Pembimbing</h4>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div style="padding: 1rem; background: var(--secondary-bg); border-radius: var(--radius-sm);">
                                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--text-muted); margin-bottom: 0.5rem;">Pembimbing 1</div>
                                <div style="font-weight: 600; display: block;"><?= htmlspecialchars($mhs['p1_nama'] ?: 'Belum ditetapkan') ?></div>
                                <div style="font-size: 0.8rem; color: var(--text-muted);">NIDN: <?= htmlspecialchars($mhs['p1_nidn'] ?: '-') ?></div>
                            </div>
                            <div style="padding: 1rem; background: var(--secondary-bg); border-radius: var(--radius-sm);">
                                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--text-muted); margin-bottom: 0.5rem;">Pembimbing 2</div>
                                <div style="font-weight: 600; display: block;"><?= htmlspecialchars($mhs['p2_nama'] ?: 'Belum ditetapkan') ?></div>
                                <div style="font-size: 0.8rem; color: var(--text-muted);">NIDN: <?= htmlspecialchars($mhs['p2_nidn'] ?: '-') ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Stats -->
                <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                    <div class="card" style="text-align: center;">
                        <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.5rem;">Total Konsultasi</div>
                        <div style="font-size: 3rem; font-weight: 800; color: var(--primary-color); line-height: 1;"><?= $logs->num_rows ?></div>
                        <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.5rem;">Sesi diajukan</div>
                    </div>
                    <div class="card orange-stats" style="background: linear-gradient(135deg, #f59e0b20, #fbbf2410); border: 1px solid #f59e0b30;">
                        <h5 style="margin-bottom: 1rem; color: #b45309;">Progress (ACC)</h5>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <span style="font-size: 0.9rem;">Pembimbing 1</span>
                            <span style="font-weight: 700; color: #b45309;"><?= $counts['p1_acc'] ?>x</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                            <span style="font-size: 0.9rem;">Pembimbing 2</span>
                            <span style="font-weight: 700; color: #b45309;"><?= $counts['p2_acc'] ?>x</span>
                        </div>
                        <div style="padding-top: 0.75rem; border-top: 1px solid #f59e0b30;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                <span style="font-weight: 600;">Total Efektif</span>
                                <span style="font-weight: 800; color: #b45309;"><?= $total_approved ?> / 8</span>
                            </div>
                            <div style="height: 8px; background: #fbbf2440; border-radius: 10px; overflow: hidden;">
                                <div style="height: 100%; width: <?= ($total_approved/8)*100 ?>%; background: #f59e0b;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed History Timeline -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <h4 style="margin: 0;"><i class="fas fa-history" style="color: var(--primary-color); margin-right: 0.5rem;"></i> Log Aktivitas Bimbingan</h4>
                </div>

                <?php if($logs->num_rows > 0): ?>
                    <div style="position: relative; padding-left: 2.5rem;">
                        <div style="position: absolute; left: 12px; top: 0; bottom: 0; width: 2px; background-color: #f1f5f9;"></div>
                        
                        <?php while($row = $logs->fetch_assoc()): ?>
                            <?php 
                                $status_color = '#94a3b8'; $status_bg = '#f8fafc'; $icon = 'fa-clock';
                                if($row['status'] == 'disetujui') { $status_color = '#10b981'; $status_bg = '#ecfdf5'; $icon = 'fa-check'; }
                                if($row['status'] == 'revisi') { $status_color = '#f59e0b'; $status_bg = '#fffbeb'; $icon = 'fa-redo'; }
                            ?>
                            <div style="position: relative; margin-bottom: 2rem;">
                                <!-- Timeline Dot -->
                                <div style="position: absolute; left: -2.5rem; top: 0; width: 26px; height: 26px; border-radius: 50%; background: white; border: 2px solid <?= $status_color ?>; display: flex; align-items: center; justify-content: center; z-index: 2;">
                                    <i class="fas <?= $icon ?>" style="font-size: 0.75rem; color: <?= $status_color ?>;"></i>
                                </div>

                                <div style="background: white; border: 1px solid #f1f5f9; border-radius: var(--radius-md); padding: 1.25rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                                        <div>
                                            <div style="font-weight: 700; color: var(--text-main);"><?= date('l, d F Y', strtotime($row['tanggal'])) ?></div>
                                            <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.2rem;">Oleh: <strong><?= htmlspecialchars($row['dosen_nama'] ?: '-') ?></strong></div>
                                        </div>
                                        <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; padding: 0.25rem 0.75rem; border-radius: 100px; background: <?= $status_bg ?>; color: <?= $status_color ?>;">
                                            <?= htmlspecialchars($row['status']) ?>
                                        </span>
                                    </div>
                                    <div style="font-size: 0.95rem; color: #475569; line-height: 1.7;">
                                        <?= nl2br(htmlspecialchars($row['catatan'])) ?>
                                    </div>
                                    <?php if($row['file_path']): ?>
                                        <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #f1f5f9;">
                                            <a href="assets/uploads/skripsi/<?= $row['file_path'] ?>" target="_blank" style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: var(--primary-color); font-weight: 600; text-decoration: none;">
                                                <i class="fas fa-file-pdf"></i> Draft Skripsi.pdf
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 4rem 2rem; color: var(--text-muted);">
                        <i class="fas fa-search" style="font-size: 3rem; margin-bottom: 1.5rem; opacity: 0.2;"></i>
                        <p style="font-size: 1.1rem;">Mahasiswa ini belum mengajukan catatan bimbingan apa pun.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
