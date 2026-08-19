<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$specific_id = null;

// Resolve Entity ID for Dosen/Mahasiswa
if ($role == 'dosen') {
    $stmt = $conn->prepare("SELECT id FROM dosen WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if($res->num_rows > 0) $specific_id = $res->fetch_assoc()['id'];
} elseif ($role == 'mahasiswa') {
    $stmt = $conn->prepare("SELECT id FROM mahasiswa WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if($res->num_rows > 0) $specific_id = $res->fetch_assoc()['id'];
}

// --- STATS LOGIC ---
$stats = [];
if ($role == 'admin') {
    $stats['label1'] = 'Total Dosen';
    $stats['val1'] = $conn->query("SELECT COUNT(*) as total FROM dosen")->fetch_assoc()['total'];
    $stats['icon1'] = 'fas fa-chalkboard-teacher';
    $stats['color1'] = '#e0e7ff; color: #4f46e5';

    $stats['label2'] = 'Total Mahasiswa';
    $stats['val2'] = $conn->query("SELECT COUNT(*) as total FROM mahasiswa")->fetch_assoc()['total'];
    $stats['icon2'] = 'fas fa-user-graduate';
    $stats['color2'] = '#dbeafe; color: #2563eb';

    $stats['label3'] = 'Pengajuan Pending';
    $stats['val3'] = $conn->query("SELECT COUNT(*) as total FROM bimbingan WHERE status = 'pengajuan'")->fetch_assoc()['total'];
    $stats['icon3'] = 'fas fa-file-contract';
    $stats['color3'] = '#fef3c7; color: #d97706';

    $stats['label4'] = 'Bimbingan Selesai';
    $stats['val4'] = $conn->query("SELECT COUNT(*) as total FROM bimbingan WHERE status = 'selesai'")->fetch_assoc()['total'];
    $stats['icon4'] = 'fas fa-check-circle';
    $stats['color4'] = '#d1fae5; color: #059669';

} elseif ($role == 'dosen') {
    $stats['label1'] = 'Mhs. Bimbingan';
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM bimbingan WHERE dosen_pembimbing_id = ?");
    $stmt->bind_param("i", $specific_id);
    $stmt->execute();
    $stats['val1'] = $stmt->get_result()->fetch_assoc()['total'];
    $stats['icon1'] = 'fas fa-users';
    $stats['color1'] = '#e0e7ff; color: #4f46e5';

    $stats['label2'] = 'Mhs. Ujian';
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM bimbingan WHERE dosen_penguji_1_id = ? OR dosen_penguji_2_id = ? OR dosen_penguji_3_id = ?");
    $stmt->bind_param("iii", $specific_id, $specific_id, $specific_id);
    $stmt->execute();
    $stats['val2'] = $stmt->get_result()->fetch_assoc()['total'];
    $stats['icon2'] = 'fas fa-scroll';
    $stats['color2'] = '#dbeafe; color: #2563eb';

    $stats['label3'] = 'Menunggu Persetujuan';
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM bimbingan WHERE dosen_pembimbing_id = ? AND status='pengajuan'");
    $stmt->bind_param("i", $specific_id);
    $stmt->execute();
    $stats['val3'] = $stmt->get_result()->fetch_assoc()['total'];
    $stats['icon3'] = 'fas fa-clock';
    $stats['color3'] = '#fef3c7; color: #d97706';

    $stats['label4'] = 'Selesai';
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM bimbingan WHERE (dosen_pembimbing_id = ? OR dosen_penguji_1_id = ? OR dosen_penguji_2_id = ? OR dosen_penguji_3_id = ?) AND status='selesai'");
    $stmt->bind_param("iiii", $specific_id, $specific_id, $specific_id, $specific_id);
    $stmt->execute();
    $stats['val4'] = $stmt->get_result()->fetch_assoc()['total'];
    $stats['icon4'] = 'fas fa-check';
    $stats['color4'] = '#d1fae5; color: #059669';

} elseif ($role == 'kaprodi') {
    $stats['label1'] = 'Pengajuan Judul';
    $stats['val1'] = $conn->query("SELECT COUNT(*) as total FROM mahasiswa WHERE status_judul = 'pengajuan'")->fetch_assoc()['total'];
    $stats['icon1'] = 'fas fa-file-signature';
    $stats['color1'] = '#fef3c7; color: #d97706';

    $stats['label2'] = 'Persetujuan Bimbingan';
    $stats['val2'] = $conn->query("SELECT COUNT(*) as total FROM bimbingan WHERE status = 'pengajuan'")->fetch_assoc()['total'];
    $stats['icon2'] = 'fas fa-clock';
    $stats['color2'] = '#fef3c7; color: #d97706';

    $stats['label3'] = 'Mahasiswa Aktif';
    $stats['val3'] = $conn->query("SELECT COUNT(*) as total FROM mahasiswa WHERE status_skripsi = 'bimbingan'")->fetch_assoc()['total'];
    $stats['icon3'] = 'fas fa-users';
    $stats['color3'] = '#e0e7ff; color: #4f46e5';

    $stats['label4'] = 'Total Lulus';
    $stats['val4'] = $conn->query("SELECT COUNT(*) as total FROM mahasiswa WHERE status_skripsi = 'lulus'")->fetch_assoc()['total'];
    $stats['icon4'] = 'fas fa-graduation-cap';
    $stats['color4'] = '#d1fae5; color: #059669';

} elseif ($role == 'mahasiswa') {
    // Get full mahasiswa data
    $stmt = $conn->prepare("SELECT * FROM mahasiswa WHERE id = ?");
    $stmt->bind_param("i", $specific_id);
    $stmt->execute();
    $mhs_data = $stmt->get_result()->fetch_assoc();

    $stats['label1'] = 'Status Skripsi';
    $status_skripsi = $mhs_data['status_skripsi'] ?? 'belum';
    $stats['val1'] = ucwords(str_replace('_', ' ', $status_skripsi));
    $stats['icon1'] = 'fas fa-info-circle';
    $stats['color1'] = '#e0e7ff; color: #4f46e5';

    $stats['label2'] = 'Total Bimbingan';
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM riwayat_bimbingan rb JOIN bimbingan b ON rb.bimbingan_id = b.id WHERE b.mahasiswa_id = ?");
    $stmt->bind_param("i", $specific_id);
    $stmt->execute();
    $stats['val2'] = $stmt->get_result()->fetch_assoc()['total'];
    $stats['icon2'] = 'fas fa-comments';
    $stats['color2'] = '#dbeafe; color: #2563eb';

    $stats['label3'] = 'Status Judul';
    $status_judul = $mhs_data['status_judul'] ?? 'belum';
    $stats['val3'] = ucwords(str_replace('_', ' ', $status_judul));
    $stats['icon3'] = 'fas fa-file-alt';
    $stats['color3'] = '#fef3c7; color: #d97706';

    $stats['label4'] = 'Pembimbing';
    $stats['val4'] = $mhs_data['dosen_pembimbing_1_id'] ? 'Sudah Ada' : 'Belum Ada';
    $stats['icon4'] = 'fas fa-user-tie';
    $stats['color4'] = '#d1fae5; color: #059669';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Beranda - SI Rekap Bimbingan Skripsi</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <!-- Header -->
        <?php include 'includes/header.php'; ?>

        <!-- Hero -->
        <div class="hero-section">
            <?php 
                $greeting_name = $_SESSION['nama_lengkap'];
                $prefix = '';
                if (in_array($role, ['admin', 'dosen', 'kaprodi'])) {
                    $prefix = ($_SESSION['jenis_kelamin'] == 'P') ? 'Bu ' : 'Pak ';
                }
            ?>
            <h1 class="hero-title">Halo, <?= $prefix . $greeting_name ?>! 👋</h1>
            <p style="opacity: 0.9;">Anda login sebagai <strong><?= ucfirst($role) ?></strong>. Berikut ringkasan aktivitas Anda.</p>
        </div>

        <div class="content-wrapper">
            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div style="flex: 1; min-width: 0;">
                        <div class="stat-label"><?= $stats['label1'] ?></div>
                        <div class="stat-value"><?= $stats['val1'] ?></div>
                    </div>
                    <div class="stat-icon" style="background-color: <?= explode(';', $stats['color1'])[0] ?>; color: <?= explode('color:', $stats['color1'])[1] ?>;">
                        <i class="<?= $stats['icon1'] ?>"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div style="flex: 1; min-width: 0;">
                        <div class="stat-label"><?= $stats['label2'] ?></div>
                        <div class="stat-value"><?= $stats['val2'] ?></div>
                    </div>
                    <div class="stat-icon" style="background-color: <?= explode(';', $stats['color2'])[0] ?>; color: <?= explode('color:', $stats['color2'])[1] ?>;">
                        <i class="<?= $stats['icon2'] ?>"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div style="flex: 1; min-width: 0;">
                        <div class="stat-label"><?= $stats['label3'] ?></div>
                        <div class="stat-value"><?= $stats['val3'] ?></div>
                    </div>
                    <div class="stat-icon" style="background-color: <?= explode(';', $stats['color3'])[0] ?>; color: <?= explode('color:', $stats['color3'])[1] ?>;">
                        <i class="<?= $stats['icon3'] ?>"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div style="flex: 1; min-width: 0;">
                        <div class="stat-label"><?= $stats['label4'] ?></div>
                        <div class="stat-value"><?= $stats['val4'] ?></div>
                    </div>
                    <div class="stat-icon" style="background-color: <?= explode(';', $stats['color4'])[0] ?>; color: <?= explode('color:', $stats['color4'])[1] ?>;">
                        <i class="<?= $stats['icon4'] ?>"></i>
                    </div>
                </div>
            </div>

            <!-- Recent Activity Table (Only relevant for Admin and Dosen mostly, or simplified for Mhs) -->
            <?php if($role != 'mahasiswa'): ?>
            <div class="table-container">
                <div class="section-header">
                    <h3 style="font-size: 1.25rem; font-weight: 700;">Aktivitas Bimbingan Terbaru</h3>
                    <?php if($role == 'admin' || $role == 'dosen'): ?>
                        <a href="rekap_bimbingan.php" class="btn btn-primary" style="width: auto; padding: 0.5rem 1rem; font-size: 0.875rem;">Lihat Semua</a>
                    <?php endif; ?>
                </div>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mahasiswa</th>
                            <th>Judul Skripsi</th>
                            <th>Tanggal Pengajuan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql_recent = "";
                        if ($role == 'admin') {
                            $sql_recent = "SELECT b.*, m.nama as nama_mhs, m.judul_skripsi 
                                           FROM bimbingan b 
                                           JOIN mahasiswa m ON b.mahasiswa_id = m.id 
                                           ORDER BY b.tanggal_pengajuan DESC LIMIT 5";
                            $stmt = $conn->prepare($sql_recent);
                        } elseif ($role == 'dosen') {
                            $sql_recent = "SELECT b.*, m.nama as nama_mhs, m.judul_skripsi 
                                           FROM bimbingan b 
                                           JOIN mahasiswa m ON b.mahasiswa_id = m.id 
                                           WHERE b.dosen_pembimbing_id = ? OR b.dosen_penguji_1_id = ? OR b.dosen_penguji_2_id = ? OR b.dosen_penguji_3_id = ?
                                           ORDER BY b.tanggal_pengajuan DESC LIMIT 5";
                            $stmt = $conn->prepare($sql_recent);
                            $stmt->bind_param("iiii", $specific_id, $specific_id, $specific_id, $specific_id);
                        } elseif ($role == 'kaprodi') {
                            $sql_recent = "SELECT b.*, m.nama as nama_mhs, m.judul_skripsi 
                                           FROM bimbingan b 
                                           JOIN mahasiswa m ON b.mahasiswa_id = m.id 
                                           ORDER BY b.tanggal_pengajuan DESC LIMIT 5";
                            $stmt = $conn->prepare($sql_recent);
                        }
                        
                        $stmt->execute();
                        $result_recent = $stmt->get_result();
                        
                        if ($result_recent->num_rows > 0) {
                            while($row = $result_recent->fetch_assoc()) {
                                $status_class = '';
                                if($row['status'] == 'pengajuan') $status_class = 'status-pending';
                                elseif($row['status'] == 'disetujui') $status_class = 'status-active';
                                else $status_class = 'status-active'; // selesai
                                
                                echo "<tr>";
                                echo "<td style='font-weight: 500;'>{$row['nama_mhs']}</td>";
                                echo "<td style='color: var(--text-muted);'>" . substr($row['judul_skripsi'], 0, 40) . "...</td>";
                                echo "<td>{$row['tanggal_pengajuan']}</td>";
                                echo "<td><span class='status-badge {$status_class}'>" . ucfirst($row['status']) . "</span></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' style='text-align:center;'>Belum ada aktivitas.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <!-- Mahasiswa Specific View: Announcement or Guidelines -->
                <div class="table-container">
                    <div class="section-header">
                        <h3>Panduan Bimbingan</h3>
                    </div>
                    <p style="color: var(--text-muted);">Pastikan Anda selalu membawa Kartu Bimbingan saat menghadap Dosen Pembimbing.</p>
                </div>
            <?php endif; ?>

            <!-- Riwayat Pembimbing & Penguji (Dosen Only) -->
            <?php if ($role == 'dosen'): ?>
            <div class="table-container" style="margin-top: 2rem;">
                <div class="section-header" style="flex-direction: column; align-items: flex-start; gap: 1rem;">
                    <h3 style="font-size: 1.25rem; font-weight: 700;">Riwayat Pembimbing & Penguji</h3>
                    
                    <form method="GET" style="display: flex; gap: 0.75rem; width: 100%; flex-wrap: wrap;">
                        <div style="flex: 1; min-width: 150px;">
                            <select name="f_tahun" class="form-control" style="font-size: 0.875rem;">
                                <option value="">Semua Tahun</option>
                                <?php
                                $years_res = $conn->query("SELECT DISTINCT YEAR(tanggal_pengajuan) as y FROM bimbingan WHERE tanggal_pengajuan IS NOT NULL ORDER BY y DESC");
                                while($yr = $years_res->fetch_assoc()) {
                                    $sel = (isset($_GET['f_tahun']) && $_GET['f_tahun'] == $yr['y']) ? 'selected' : '';
                                    echo "<option value='{$yr['y']}' $sel>{$yr['y']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div style="flex: 1; min-width: 150px;">
                            <select name="f_semester" class="form-control" style="font-size: 0.875rem;">
                                <option value="">Semua Semester</option>
                                <option value="Ganjil" <?= (isset($_GET['f_semester']) && $_GET['f_semester'] == 'Ganjil') ? 'selected' : '' ?>>Ganjil</option>
                                <option value="Genap" <?= (isset($_GET['f_semester']) && $_GET['f_semester'] == 'Genap') ? 'selected' : '' ?>>Genap</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width: auto; padding: 0.5rem 1rem; font-size: 0.875rem;">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </form>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tahun Akademik</th>
                            <th>Semester</th>
                            <th style="text-align: center;">Sebagai Pembimbing</th>
                            <th style="text-align: center;">Sebagai Penguji</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $f_tahun = isset($_GET['f_tahun']) ? $_GET['f_tahun'] : '';
                        $f_semester = isset($_GET['f_semester']) ? $_GET['f_semester'] : '';

                        $history_sql_detailed = "
                            SELECT 
                                tahun_akademik, 
                                semester,
                                GROUP_CONCAT(CASE WHEN role_type = 'pembimbing1' THEN nama_mhs END ORDER BY nama_mhs SEPARATOR ', ') as list_p1,
                                GROUP_CONCAT(CASE WHEN role_type = 'pembimbing2' THEN nama_mhs END ORDER BY nama_mhs SEPARATOR ', ') as list_p2,
                                GROUP_CONCAT(CASE WHEN role_type = 'penguji1' THEN nama_mhs END ORDER BY nama_mhs SEPARATOR ', ') as list_u1,
                                GROUP_CONCAT(CASE WHEN role_type = 'penguji2' THEN nama_mhs END ORDER BY nama_mhs SEPARATOR ', ') as list_u2,
                                COUNT(CASE WHEN role_type = 'pembimbing1' THEN 1 END) as count_p1,
                                COUNT(CASE WHEN role_type = 'pembimbing2' THEN 1 END) as count_p2,
                                COUNT(CASE WHEN role_type = 'penguji1' THEN 1 END) as count_u1,
                                COUNT(CASE WHEN role_type = 'penguji2' THEN 1 END) as count_u2,
                                COUNT(CASE WHEN role_type = 'penguji3' THEN 1 END) as count_u3,
                                GROUP_CONCAT(CASE WHEN role_type = 'penguji3' THEN nama_mhs END ORDER BY nama_mhs SEPARATOR ', ') as list_u3
                            FROM (
                                -- Pembimbing 1
                                SELECT 
                                    CASE WHEN MONTH(created_at) >= 9 THEN CONCAT(YEAR(created_at), '/', YEAR(created_at)+1) ELSE CONCAT(YEAR(created_at)-1, '/', YEAR(created_at)) END as tahun_akademik,
                                    CASE WHEN MONTH(created_at) BETWEEN 3 AND 8 THEN 'Genap' ELSE 'Ganjil' END as semester,
                                    'pembimbing1' as role_type,
                                    nama as nama_mhs,
                                    created_at as ref_date
                                FROM mahasiswa WHERE dosen_pembimbing_1_id = ?
                                
                                UNION ALL
                                -- Pembimbing 2
                                SELECT 
                                    CASE WHEN MONTH(created_at) >= 9 THEN CONCAT(YEAR(created_at), '/', YEAR(created_at)+1) ELSE CONCAT(YEAR(created_at)-1, '/', YEAR(created_at)) END as tahun_akademik,
                                    CASE WHEN MONTH(created_at) BETWEEN 3 AND 8 THEN 'Genap' ELSE 'Ganjil' END as semester,
                                    'pembimbing2' as role_type,
                                    nama as nama_mhs,
                                    created_at as ref_date
                                FROM mahasiswa WHERE dosen_pembimbing_2_id = ?

                                UNION ALL
                                -- Penguji 1
                                SELECT 
                                    CASE WHEN MONTH(s.tanggal) >= 9 THEN CONCAT(YEAR(s.tanggal), '/', YEAR(s.tanggal)+1) ELSE CONCAT(YEAR(s.tanggal)-1, '/', YEAR(s.tanggal)) END as tahun_akademik,
                                    CASE WHEN MONTH(s.tanggal) BETWEEN 3 AND 8 THEN 'Genap' ELSE 'Ganjil' END as semester,
                                    'penguji1' as role_type,
                                    m.nama as nama_mhs,
                                    s.tanggal as ref_date
                                FROM sidang s JOIN mahasiswa m ON s.mahasiswa_id = m.id WHERE s.dosen_penguji_1_id = ?

                                UNION ALL
                                -- Penguji 2
                                SELECT 
                                    CASE WHEN MONTH(s.tanggal) >= 9 THEN CONCAT(YEAR(s.tanggal), '/', YEAR(s.tanggal)+1) ELSE CONCAT(YEAR(s.tanggal)-1, '/', YEAR(s.tanggal)) END as tahun_akademik,
                                    CASE WHEN MONTH(s.tanggal) BETWEEN 3 AND 8 THEN 'Genap' ELSE 'Ganjil' END as semester,
                                    'penguji2' as role_type,
                                    m.nama as nama_mhs,
                                    s.tanggal as ref_date
                                FROM sidang s JOIN mahasiswa m ON s.mahasiswa_id = m.id WHERE s.dosen_penguji_2_id = ?

                                UNION ALL
                                -- Penguji 3
                                SELECT 
                                    CASE WHEN MONTH(s.tanggal) >= 9 THEN CONCAT(YEAR(s.tanggal), '/', YEAR(s.tanggal)+1) ELSE CONCAT(YEAR(s.tanggal)-1, '/', YEAR(s.tanggal)) END as tahun_akademik,
                                    CASE WHEN MONTH(s.tanggal) BETWEEN 3 AND 8 THEN 'Genap' ELSE 'Ganjil' END as semester,
                                    'penguji3' as role_type,
                                    m.nama as nama_mhs,
                                    s.tanggal as ref_date
                                FROM sidang s JOIN mahasiswa m ON s.mahasiswa_id = m.id WHERE s.dosen_penguji_3_id = ?
                            ) as combined WHERE 1=1";

                        if ($f_tahun) $history_sql_detailed .= " AND YEAR(ref_date) = " . intval($f_tahun);
                        if ($f_semester) {
                            if ($f_semester == 'Ganjil') $history_sql_detailed .= " AND (MONTH(ref_date) NOT BETWEEN 3 AND 8)";
                            else $history_sql_detailed .= " AND (MONTH(ref_date) BETWEEN 3 AND 8)";
                        }

                        $history_sql_detailed .= " GROUP BY tahun_akademik, semester ORDER BY tahun_akademik DESC, semester DESC";
                        
                        $stmt_hd = $conn->prepare($history_sql_detailed);
                        $stmt_hd->bind_param("iiiii", $specific_id, $specific_id, $specific_id, $specific_id, $specific_id);
                        $stmt_hd->execute();
                        $res_hd = $stmt_hd->get_result();

                        if ($res_hd->num_rows > 0): 
                            while($h = $res_hd->fetch_assoc()): ?>
                            <tr>
                                <td style="vertical-align: top;"><div style="font-weight: 700; font-size: 1.1rem; color: var(--primary-color);"><?= $h['tahun_akademik'] ?></div></td>
                                <td style="vertical-align: top;"><span class="status-badge status-active"><?= $h['semester'] ?></span></td>
                                <td style="padding: 1rem;">
                                    <div style="margin-bottom: 0.75rem; border-bottom: 1px dashed var(--border-color); padding-bottom: 0.5rem;">
                                        <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 700;"><span style="text-transform: uppercase;">Pembimbing 1</span> <span style="color: #059669;">(total : <?= $h['count_p1'] ?> kali berperan sebagai pembimbing)</span></div>
                                        <div style="font-size: 0.85rem; font-weight: 500;"><?= $h['list_p1'] ?: '-' ?></div>
                                    </div>
                                    <div>
                                        <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 700;"><span style="text-transform: uppercase;">Pembimbing 2</span> <span style="color: #059669;">(total : <?= $h['count_p2'] ?> kali berperan sebagai pembimbing)</span></div>
                                        <div style="font-size: 0.85rem; font-weight: 500;"><?= $h['list_p2'] ?: '-' ?></div>
                                    </div>
                                </td>
                                <td style="padding: 1rem;">
                                    <div style="margin-bottom: 0.75rem; border-bottom: 1px dashed var(--border-color); padding-bottom: 0.5rem;">
                                        <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 700;"><span style="text-transform: uppercase;">Penguji 1</span> <span style="color: #059669;">(total : <?= $h['count_u1'] ?> kali berperan sebagai penguji)</span></div>
                                        <div style="font-size: 0.85rem; font-weight: 500;"><?= $h['list_u1'] ?: '-' ?></div>
                                    </div>
                                    <div style="margin-bottom: 0.75rem; border-bottom: 1px dashed var(--border-color); padding-bottom: 0.5rem;">
                                        <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 700;"><span style="text-transform: uppercase;">Penguji 2</span> <span style="color: #059669;">(total : <?= $h['count_u2'] ?> kali berperan sebagai penguji)</span></div>
                                        <div style="font-size: 0.85rem; font-weight: 500;"><?= $h['list_u2'] ?: '-' ?></div>
                                    </div>
                                    <div>
                                        <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 700;"><span style="text-transform: uppercase;">Penguji 3</span> <span style="color: #059669;">(total : <?= $h['count_u3'] ?> kali berperan sebagai penguji)</span></div>
                                        <div style="font-size: 0.85rem; font-weight: 500;"><?= $h['list_u3'] ?: '-' ?></div>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; 
                        else: ?>
                            <tr><td colspan="4" style="text-align: center; padding: 2rem; color: var(--text-muted);">Belum ada riwayat untuk periode ini.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <footer style="margin-top: 2rem; text-align: center; color: var(--text-muted); font-size: 0.875rem;">
                © <?= date('Y') ?> SI Rekap Bimbingan - Sistem Informasi Rekap Bimbingan Skripsi
            </footer>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
