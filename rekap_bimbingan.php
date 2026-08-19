<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Access Control
// Removed block that restricted Mahasiswa

$specific_id = null;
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

// Build Query
$sql = "SELECT b.*, m.nama as mhs_nama, m.judul_skripsi, 
               d1.nama as pembimbing_nama, d1.nidn as pembimbing_nidn, 
               u1.nama as penguji1_nama, u1.nidn as penguji1_nidn,
               u2.nama as penguji2_nama, u2.nidn as penguji2_nidn,
               u3.nama as penguji3_nama, u3.nidn as penguji3_nidn
        FROM bimbingan b
        LEFT JOIN mahasiswa m ON b.mahasiswa_id = m.id
        LEFT JOIN dosen d1 ON b.dosen_pembimbing_id = d1.id
        LEFT JOIN dosen u1 ON b.dosen_penguji_1_id = u1.id
        LEFT JOIN dosen u2 ON b.dosen_penguji_2_id = u2.id
        LEFT JOIN dosen u3 ON b.dosen_penguji_3_id = u3.id";

if ($role == 'dosen') {
    $sql .= " WHERE b.dosen_pembimbing_id = ? OR b.dosen_penguji_1_id = ? OR b.dosen_penguji_2_id = ? OR b.dosen_penguji_3_id = ?";
} elseif ($role == 'mahasiswa') {
    $sql .= " WHERE b.mahasiswa_id = ?";
}

// Export Logic
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=rekap_bimbingan.xls");
    
    echo '<table border="1">';
    echo '<thead><tr><th>Mahasiswa</th><th>Judul Skripsi</th><th>Pembimbing</th><th>Penguji</th><th>Status</th></tr></thead>';
    echo '<tbody>';
    
    $stmt = $conn->prepare($sql);
    if ($role == 'dosen' || $role == 'mahasiswa') {
        // Both use a single integer param in specific_id for the WHERE clause structure above
        // Dosen uses 'ii' in previous code? Wait.
        // My previous code for Dosen was: WHERE ... = ? OR ... = ? (Needs 2 params)
        // Mahasiswa uses: WHERE ... = ? (Needs 1 param)
        
        if ($role == 'dosen') {
            $stmt->bind_param("iiii", $specific_id, $specific_id, $specific_id, $specific_id);
        } else {
            $stmt->bind_param("i", $specific_id);
        }
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['mhs_nama']}</td>";
        echo "<td>{$row['judul_skripsi']}</td>";
        echo "<td>{$row['pembimbing_nama']}</td>";
        echo "<td>{$row['penguji_nama']}</td>";
        echo "<td>{$row['status']}</td>";
        echo "</tr>";
    }
    echo '</tbody></table>';
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Rekap Bimbingan - SI Rekap Bimbingan</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media print {
            .sidebar, .top-header, .btn, .section-header div { display: none !important; }
            .main-content { margin-left: 0 !important; }
            .content-wrapper { margin-top: 0 !important; }
            .table-container { box-shadow: none !important; border: none !important; }
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include 'includes/header.php'; ?>

        <div class="hero-section">
            <h1 class="hero-title">Rekap Bimbingan</h1>
            <p style="color: var(--text-muted);">Kelola dan monitoring data bimbingan mahasiswa.</p>
        </div>

        <div class="content-wrapper">
            <div class="table-container">
                <div class="section-header">
                    <div>
                        <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.25rem;">Data Rekap Bimbingan</h3>
                        <p style="color: var(--text-muted); font-size: 0.875rem;">
                            <?= $role == 'admin' ? 'Semua data bimbingan mahasiswa.' : 'Data bimbingan di bawah bimbingan/pengujian Anda.' ?>
                        </p>
                    </div>
                    <div style="display: flex; gap: 0.75rem;">
                        <a href="?export=excel" class="btn btn-primary" style="background-color: var(--success-bg); color: var(--success-text);">
                            <i class="fas fa-file-excel" style="margin-right:0.5rem"></i> Excel
                        </a>
                        <button onclick="window.print()" class="btn btn-primary" style="background-color: var(--danger-bg); color: var(--danger-text);">
                            <i class="fas fa-print" style="margin-right:0.5rem"></i> Print
                        </button>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Judul Skripsi</th>
                                <th>Pembimbing</th>
                                <th>Penguji</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare($sql);
                            if ($role == 'dosen') {
                                $stmt->bind_param("iiii", $specific_id, $specific_id, $specific_id, $specific_id);
                            } elseif ($role == 'mahasiswa') {
                                $stmt->bind_param("i", $specific_id);
                            }
                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            if ($result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    $status_class = '';
                                    if($row['status'] == 'pengajuan') $status_class = 'status-pending';
                                    elseif($row['status'] == 'disetujui') $status_class = 'status-active'; // Or another color
                                    else $status_class = 'status-active'; // selesai
                                    
                                    echo "<tr>";
                                    echo "<td style='font-weight: 500;'>{$row['mhs_nama']}</td>";
                                    echo "<td>" . substr($row['judul_skripsi'], 0, 40) . (strlen($row['judul_skripsi']) > 40 ? "..." : "") . "</td>";
                                    echo "<td>
                                            <div style='font-weight: 600;'>".htmlspecialchars($row['pembimbing_nama'] ?? '-')."</div>
                                            <div style='font-size: 0.7rem; color: var(--text-muted);'>NIDN: ".htmlspecialchars($row['pembimbing_nidn'] ?? '-')."</div>
                                          </td>";
                                    echo "<td>
                                            ".($row['penguji1_nama'] ? "
                                            <div style='margin-bottom: 0.5rem;'>
                                                <div style='font-size: 0.7rem; color: var(--text-muted); font-weight: 700;'>PENGUJI 1</div>
                                                <div style='font-weight: 600;'>".htmlspecialchars($row['penguji1_nama'])."</div>
                                                <div style='font-size: 0.7rem; color: var(--text-muted);'>NIDN: ".htmlspecialchars($row['penguji1_nidn'])."</div>
                                            </div>" : "")."
                                            ".($row['penguji2_nama'] ? "
                                            <div style='margin-bottom: 0.5rem;'>
                                                <div style='font-size: 0.7rem; color: var(--text-muted); font-weight: 700;'>PENGUJI 2</div>
                                                <div style='font-weight: 600;'>".htmlspecialchars($row['penguji2_nama'])."</div>
                                                <div style='font-size: 0.7rem; color: var(--text-muted);'>NIDN: ".htmlspecialchars($row['penguji2_nidn'])."</div>
                                            </div>" : "")."
                                            ".($row['penguji3_nama'] ? "
                                            <div>
                                                <div style='font-size: 0.7rem; color: var(--text-muted); font-weight: 700;'>PENGUJI 3</div>
                                                <div style='font-weight: 600;'>".htmlspecialchars($row['penguji3_nama'])."</div>
                                                <div style='font-size: 0.7rem; color: var(--text-muted);'>NIDN: ".htmlspecialchars($row['penguji3_nidn'])."</div>
                                            </div>" : "")."
                                            ".(!$row['penguji1_nama'] && !$row['penguji2_nama'] && !$row['penguji3_nama'] ? "-" : "")."
                                          </td>";
                                    echo "<td><span class='status-badge {$status_class}'>" . ucfirst($row['status']) . "</span></td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' style='text-align:center;'>Tidak ada data.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
