<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'kaprodi') {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$success = "";
$error = "";

// Handle Assignment
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $mahasiswa_id = $_POST['mahasiswa_id'];
    $penguji1 = $_POST['penguji1'];
    $penguji2 = $_POST['penguji2'];
    $penguji3 = $_POST['penguji3'];
    
    // Update the bimbingan table for this mahasiswa
    $stmt = $conn->prepare("UPDATE bimbingan SET dosen_penguji_1_id = ?, dosen_penguji_2_id = ?, dosen_penguji_3_id = ? WHERE mahasiswa_id = ?");
    $stmt->bind_param("iiii", $penguji1, $penguji2, $penguji3, $mahasiswa_id);
    if($stmt->execute()) {
        $success = "Tim Dosen Penguji berhasil ditetapkan untuk mahasiswa tersebut.";
    } else {
        $error = "Terjadi kesalahan: " . $conn->error;
    }
}

// Fetch Students who have reached 50% progress (assuming >= 4 bimbingan sessions)
// but don't have all examiners assigned yet.
$query = "SELECT m.id as mahasiswa_id, m.nama, m.judul_skripsi, 
          (SELECT COUNT(*) FROM riwayat_bimbingan rb JOIN bimbingan b2 ON rb.bimbingan_id = b2.id WHERE b2.mahasiswa_id = m.id AND rb.status = 'disetujui') as total_bimbingan
          FROM mahasiswa m
          JOIN bimbingan b ON m.id = b.mahasiswa_id
          WHERE (b.dosen_penguji_1_id IS NULL OR b.dosen_penguji_2_id IS NULL OR b.dosen_penguji_3_id IS NULL)
          AND (SELECT COUNT(*) FROM riwayat_bimbingan rb JOIN bimbingan b2 ON rb.bimbingan_id = b2.id WHERE b2.mahasiswa_id = m.id AND rb.status = 'disetujui') >= 4";

$requests = $conn->query($query);
$lecturers = $conn->query("SELECT id, nama FROM dosen ORDER BY nama ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Penetapan Penguji - Kaprodi</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="hero-section">
            <h1 class="hero-title">Penetapan Penguji Sidang</h1>
            <p style="color: var(--text-muted);">Tentukan tim penguji (3 orang) untuk sidang skripsi.</p>
        </div>

        <div class="content-wrapper">
             <?php if($success): ?>
                <div style="background-color: var(--success-bg); color: var(--success-text); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem;">
                    <?= $success ?>
                </div>
            <?php endif; ?>

            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mahasiswa</th>
                            <th>Judul</th>
                            <th>Total Bimbingan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($requests->num_rows > 0): ?>
                            <?php while($row = $requests->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $row['nama'] ?></td>
                                    <td><?= substr($row['judul_skripsi'], 0, 40) ?>...</td>
                                    <td><span class="status-badge status-active"><?= $row['total_bimbingan'] ?> Sesi</span></td>
                                    <td>
                                        <form method="POST" style="display: flex; flex-direction: column; gap: 0.5rem;">
                                            <input type="hidden" name="mahasiswa_id" value="<?= $row['mahasiswa_id'] ?>">
                                            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                                <select name="penguji1" class="form-control" style="width: 180px; font-size: 0.8rem;" required>
                                                    <option value="">Pilih Penguji 1...</option>
                                                    <?php 
                                                    $lecturers->data_seek(0);
                                                    while($d = $lecturers->fetch_assoc()): ?>
                                                        <option value="<?= $d['id'] ?>"><?= $d['nama'] ?></option>
                                                    <?php endwhile; ?>
                                                </select>
                                                <select name="penguji2" class="form-control" style="width: 180px; font-size: 0.8rem;" required>
                                                    <option value="">Pilih Penguji 2...</option>
                                                    <?php 
                                                    $lecturers->data_seek(0);
                                                    while($d = $lecturers->fetch_assoc()): ?>
                                                        <option value="<?= $d['id'] ?>"><?= $d['nama'] ?></option>
                                                    <?php endwhile; ?>
                                                </select>
                                                <select name="penguji3" class="form-control" style="width: 180px; font-size: 0.8rem;" required>
                                                    <option value="">Pilih Penguji 3...</option>
                                                    <?php 
                                                    $lecturers->data_seek(0);
                                                    while($d = $lecturers->fetch_assoc()): ?>
                                                        <option value="<?= $d['id'] ?>"><?= $d['nama'] ?></option>
                                                    <?php endwhile; ?>
                                                </select>
                                                <button type="submit" class="btn btn-primary" style="font-size: 0.8rem; min-width: 100px;">Tetapkan Tim</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align: center;">Tidak ada mahasiswa dengan progress >= 50% yang membutuhkan penguji.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
