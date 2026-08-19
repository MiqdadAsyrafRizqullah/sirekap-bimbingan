<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Rekap Pembimbing - Sistem Informasi Rekap Bimbingan</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
    <?php include 'includes/header.php'; ?>

        <div class="content-wrapper" style="margin-top: 0;">
            <div class="stats-grid">
                 <div class="stat-card">
                    <div>
                        <div class="stat-label">Total Pembimbing</div>
                        <div class="stat-value">3</div>
                    </div>
                </div>
                 <div class="stat-card">
                    <div>
                        <div class="stat-label">Total Penguji</div>
                        <div class="stat-value">3</div>
                    </div>
                </div>
            </div>

            <div class="table-container">
                <div class="section-header">
                    <h3>Beban Kerja Dosen</h3>
                </div>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama Dosen</th>
                            <th>Jml Bimbingan</th>
                            <th>Jml Menguji</th>
                            <th>Total Beban</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Dummy logic for aggregation since table data is slim -->
                        <?php
                        $sql = "SELECT d.nama, 
                                (SELECT COUNT(*) FROM bimbingan WHERE dosen_pembimbing_id = d.id) as bimb,
                                (SELECT COUNT(*) FROM bimbingan WHERE dosen_penguji_id = d.id) as uji
                                FROM dosen d";
                        $result = $conn->query($sql);
                        while($row = $result->fetch_assoc()) {
                            $total = $row['bimb'] + $row['uji'];
                            echo "<tr>";
                            echo "<td style='font-weight: 500;'>{$row['nama']}</td>";
                            echo "<td>{$row['bimb']}</td>";
                            echo "<td>{$row['uji']}</td>";
                            echo "<td><span class='status-badge status-active'>{$total} Mahasiswa</span></td>";
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
