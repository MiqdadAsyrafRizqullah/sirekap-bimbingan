<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'kaprodi'])) {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$dosen_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$dosen_id) {
    header("Location: data_dosen.php");
    exit();
}

$dosen = $conn->query("SELECT * FROM dosen WHERE id = $dosen_id")->fetch_assoc();
if (!$dosen) {
    die("Dosen tidak ditemukan.");
}

$f_tahun = isset($_GET['f_tahun']) ? $_GET['f_tahun'] : '';
$f_semester = isset($_GET['f_semester']) ? $_GET['f_semester'] : '';

$where_clauses = [];
if ($f_tahun) {
    $where_clauses[] = "YEAR(tanggal_pengajuan) = " . intval($f_tahun);
}
if ($f_semester) {
    if ($f_semester == 'Ganjil') {
        $where_clauses[] = "(MONTH(tanggal_pengajuan) NOT BETWEEN 3 AND 8)";
    } else {
        $where_clauses[] = "(MONTH(tanggal_pengajuan) BETWEEN 3 AND 8)";
    }
}

$filter_sql = "";
if (!empty($where_clauses)) {
    $filter_sql = " AND " . implode(" AND ", $where_clauses);
}

$history_sql = "
    SELECT 
        tahun_akademik, 
        semester, 
        SUM(is_pembimbing) as total_pembimbing, 
        SUM(is_penguji) as total_penguji
    FROM (
        SELECT 
            CASE WHEN MONTH(tanggal_pengajuan) >= 9 THEN CONCAT(YEAR(tanggal_pengajuan), '/', YEAR(tanggal_pengajuan)+1) ELSE CONCAT(YEAR(tanggal_pengajuan)-1, '/', YEAR(tanggal_pengajuan)) END as tahun_akademik,
            CASE WHEN MONTH(tanggal_pengajuan) BETWEEN 3 AND 8 THEN 'Genap' ELSE 'Ganjil' END as semester,
            1 as is_pembimbing,
            0 as is_penguji
        FROM bimbingan
        WHERE dosen_pembimbing_id = ? $filter_sql
        
        UNION ALL
        
        SELECT 
            CASE WHEN MONTH(tanggal_pengajuan) >= 9 THEN CONCAT(YEAR(tanggal_pengajuan), '/', YEAR(tanggal_pengajuan)+1) ELSE CONCAT(YEAR(tanggal_pengajuan)-1, '/', YEAR(tanggal_pengajuan)) END as tahun_akademik,
            CASE WHEN MONTH(tanggal_pengajuan) BETWEEN 3 AND 8 THEN 'Genap' ELSE 'Ganjil' END as semester,
            0 as is_pembimbing,
            1 as is_penguji
        FROM bimbingan
        WHERE (dosen_penguji_1_id = ? OR dosen_penguji_2_id = ? OR dosen_penguji_3_id = ?) $filter_sql
    ) as combined
    GROUP BY tahun_akademik, semester
    ORDER BY tahun_akademik DESC, semester DESC";

$stmt_h = $conn->prepare($history_sql);
$stmt_h->bind_param("iiii", $dosen_id, $dosen_id, $dosen_id, $dosen_id);
$stmt_h->execute();
$history_res = $stmt_h->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Riwayat Dosen - <?= htmlspecialchars($dosen['nama']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="hero-section">
            <h1 class="hero-title">Riwayat Dosen</h1>
            <p style="color: var(--text-muted);">Riwayat bimbingan dan pengujian: <strong><?= htmlspecialchars($dosen['nama']) ?></strong></p>
        </div>

        <div class="content-wrapper">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
                <a href="data_dosen.php" class="btn btn-secondary" style="width: auto;">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>

                <form method="GET" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
                    <input type="hidden" name="id" value="<?= $dosen_id ?>">
                    <select name="f_tahun" class="form-control" style="width: 150px; font-size: 0.875rem;">
                        <option value="">Semua Tahun</option>
                        <?php
                        $years_res = $conn->query("SELECT DISTINCT YEAR(tanggal_pengajuan) as y FROM bimbingan WHERE tanggal_pengajuan IS NOT NULL ORDER BY y DESC");
                        while($yr = $years_res->fetch_assoc()) {
                            $sel = (isset($_GET['f_tahun']) && $_GET['f_tahun'] == $yr['y']) ? 'selected' : '';
                            echo "<option value='{$yr['y']}' $sel>{$yr['y']}</option>";
                        }
                        ?>
                    </select>
                    <select name="f_semester" class="form-control" style="width: 150px; font-size: 0.875rem;">
                        <option value="">Semua Semester</option>
                        <option value="Ganjil" <?= (isset($_GET['f_semester']) && $_GET['f_semester'] == 'Ganjil') ? 'selected' : '' ?>>Ganjil</option>
                        <option value="Genap" <?= (isset($_GET['f_semester']) && $_GET['f_semester'] == 'Genap') ? 'selected' : '' ?>>Genap</option>
                    </select>
                    <button type="submit" class="btn btn-primary" style="width: auto; padding: 0.5rem 1rem; font-size: 0.875rem;">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </form>
            </div>

            <div class="table-container">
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
                                -- Pembimbing 1 (dari tabel mahasiswa)
                                SELECT 
                                    CASE 
                                        WHEN MONTH(created_at) >= 9 THEN CONCAT(YEAR(created_at), '/', YEAR(created_at)+1) 
                                        ELSE CONCAT(YEAR(created_at)-1, '/', YEAR(created_at)) 
                                    END as tahun_akademik,
                                    CASE WHEN MONTH(created_at) BETWEEN 3 AND 8 THEN 'Genap' ELSE 'Ganjil' END as semester,
                                    'pembimbing1' as role_type,
                                    nama as nama_mhs,
                                    created_at as ref_date
                                FROM mahasiswa
                                WHERE dosen_pembimbing_1_id = ?
                                
                                UNION ALL
                                
                                -- Pembimbing 2 (dari tabel mahasiswa)
                                SELECT 
                                    CASE 
                                        WHEN MONTH(created_at) >= 9 THEN CONCAT(YEAR(created_at), '/', YEAR(created_at)+1) 
                                        ELSE CONCAT(YEAR(created_at)-1, '/', YEAR(created_at)) 
                                    END as tahun_akademik,
                                    CASE WHEN MONTH(created_at) BETWEEN 3 AND 8 THEN 'Genap' ELSE 'Ganjil' END as semester,
                                    'pembimbing2' as role_type,
                                    nama as nama_mhs,
                                    created_at as ref_date
                                FROM mahasiswa
                                WHERE dosen_pembimbing_2_id = ?

                                UNION ALL
                                
                                -- Penguji 1 (dari tabel sidang)
                                SELECT 
                                    CASE 
                                        WHEN MONTH(s.tanggal) >= 9 THEN CONCAT(YEAR(s.tanggal), '/', YEAR(s.tanggal)+1) 
                                        ELSE CONCAT(YEAR(s.tanggal)-1, '/', YEAR(s.tanggal)) 
                                    END as tahun_akademik,
                                    CASE WHEN MONTH(s.tanggal) BETWEEN 3 AND 8 THEN 'Genap' ELSE 'Ganjil' END as semester,
                                    'penguji1' as role_type,
                                    m.nama as nama_mhs,
                                    s.tanggal as ref_date
                                FROM sidang s
                                JOIN mahasiswa m ON s.mahasiswa_id = m.id
                                WHERE s.dosen_penguji_1_id = ?

                                UNION ALL
                                
                                -- Penguji 2 (dari tabel sidang)
                                SELECT 
                                    CASE 
                                        WHEN MONTH(s.tanggal) >= 9 THEN CONCAT(YEAR(s.tanggal), '/', YEAR(s.tanggal)+1) 
                                        ELSE CONCAT(YEAR(s.tanggal)-1, '/', YEAR(s.tanggal)) 
                                    END as tahun_akademik,
                                    CASE WHEN MONTH(s.tanggal) BETWEEN 3 AND 8 THEN 'Genap' ELSE 'Ganjil' END as semester,
                                    'penguji2' as role_type,
                                    m.nama as nama_mhs,
                                    s.tanggal as ref_date
                                FROM sidang s
                                JOIN mahasiswa m ON s.mahasiswa_id = m.id
                                WHERE s.dosen_penguji_2_id = ?

                                UNION ALL
                                
                                -- Penguji 3 (dari tabel sidang)
                                SELECT 
                                    CASE 
                                        WHEN MONTH(s.tanggal) >= 9 THEN CONCAT(YEAR(s.tanggal), '/', YEAR(s.tanggal)+1) 
                                        ELSE CONCAT(YEAR(s.tanggal)-1, '/', YEAR(s.tanggal)) 
                                    END as tahun_akademik,
                                    CASE WHEN MONTH(s.tanggal) BETWEEN 3 AND 8 THEN 'Genap' ELSE 'Ganjil' END as semester,
                                    'penguji3' as role_type,
                                    m.nama as nama_mhs,
                                    s.tanggal as ref_date
                                FROM sidang s
                                JOIN mahasiswa m ON s.mahasiswa_id = m.id
                                WHERE s.dosen_penguji_3_id = ?
                            ) as combined
                            WHERE 1=1
                        ";

                        if ($f_tahun) {
                            $history_sql_detailed .= " AND YEAR(ref_date) = " . intval($f_tahun);
                        }
                        if ($f_semester) {
                            if ($f_semester == 'Ganjil') {
                                $history_sql_detailed .= " AND (MONTH(ref_date) NOT BETWEEN 3 AND 8)";
                            } else {
                                $history_sql_detailed .= " AND (MONTH(ref_date) BETWEEN 3 AND 8)";
                            }
                        }

                        $history_sql_detailed .= " GROUP BY tahun_akademik, semester ORDER BY tahun_akademik DESC, semester DESC";
                        
                        $stmt_hd = $conn->prepare($history_sql_detailed);
                        $stmt_hd->bind_param("iiiii", $dosen_id, $dosen_id, $dosen_id, $dosen_id, $dosen_id);
                        $stmt_hd->execute();
                        $res_hd = $stmt_hd->get_result();

                        if ($res_hd->num_rows > 0): 
                            while($h = $res_hd->fetch_assoc()): ?>
                            <tr>
                                <td style="vertical-align: top;">
                                    <div style="font-weight: 700; font-size: 1.1rem; color: var(--primary-color);"><?= $h['tahun_akademik'] ?></div>
                                </td>
                                <td style="vertical-align: top;">
                                    <span class="status-badge status-active" style="padding: 0.25rem 0.75rem;"><?= $h['semester'] ?></span>
                                </td>
                                <td style="padding: 1rem;">
                                    <div style="margin-bottom: 0.75rem; border-bottom: 1px dashed var(--border-color); padding-bottom: 0.5rem;">
                                        <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 700; margin-bottom: 0.25rem;"><span style="text-transform: uppercase;">Pembimbing 1</span> <span style="color: #059669;">(total : <?= $h['count_p1'] ?> kali berperan sebagai pembimbing)</span></div>
                                        <div style="font-size: 0.9rem; font-weight: 500;"><?= $h['list_p1'] ?: '-' ?></div>
                                    </div>
                                    <div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 700; margin-bottom: 0.25rem;"><span style="text-transform: uppercase;">Pembimbing 2</span> <span style="color: #059669;">(total : <?= $h['count_p2'] ?> kali berperan sebagai pembimbing)</span></div>
                                        <div style="font-size: 0.9rem; font-weight: 500;"><?= $h['list_p2'] ?: '-' ?></div>
                                    </div>
                                </td>
                                <td style="padding: 1rem;">
                                    <div style="margin-bottom: 0.75rem; border-bottom: 1px dashed var(--border-color); padding-bottom: 0.5rem;">
                                        <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 700; margin-bottom: 0.25rem;"><span style="text-transform: uppercase;">Penguji 1</span> <span style="color: #059669;">(total : <?= $h['count_u1'] ?> kali berperan sebagai penguji)</span></div>
                                        <div style="font-size: 0.9rem; font-weight: 500;"><?= $h['list_u1'] ?: '-' ?></div>
                                    </div>
                                    <div style="margin-bottom: 0.75rem; border-bottom: 1px dashed var(--border-color); padding-bottom: 0.5rem;">
                                        <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 700; margin-bottom: 0.25rem;"><span style="text-transform: uppercase;">Penguji 2</span> <span style="color: #059669;">(total : <?= $h['count_u2'] ?> kali berperan sebagai penguji)</span></div>
                                        <div style="font-size: 0.9rem; font-weight: 500;"><?= $h['list_u2'] ?: '-' ?></div>
                                    </div>
                                    <div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 700; margin-bottom: 0.25rem;"><span style="text-transform: uppercase;">Penguji 3</span> <span style="color: #059669;">(total : <?= $h['count_u3'] ?> kali berperan sebagai penguji)</span></div>
                                        <div style="font-size: 0.9rem; font-weight: 500;"><?= $h['list_u3'] ?: '-' ?></div>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; 
                        else: ?>
                            <tr><td colspan="4" style="text-align: center; padding: 3rem; color: var(--text-muted);">Belum ada riwayat bimbingan atau pengujian untuk periode ini.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
