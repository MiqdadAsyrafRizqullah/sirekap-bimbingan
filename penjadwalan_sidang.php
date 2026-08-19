<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$success = "";
$error = "";

// Handle Add Schedule
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'add') {
    $mahasiswa_id = $_POST['mahasiswa_id'];
    $tanggal = $_POST['tanggal'];
    $jam = $_POST['jam'];
    $ruangan = $_POST['ruangan'];
    $penguji1 = $_POST['penguji1'];
    $penguji2 = $_POST['penguji2'];

    $stmt = $conn->prepare("INSERT INTO sidang (mahasiswa_id, tanggal, jam_mulai, ruangan, dosen_penguji_1_id, dosen_penguji_2_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssii", $mahasiswa_id, $tanggal, $jam, $ruangan, $penguji1, $penguji2);
    
    if($stmt->execute()) {
        $success = "Jadwal sidang berhasil ditambahkan.";
    } else {
        $error = "Error: " . $conn->error;
    }
}

// Fetch Schedules
$sql = "SELECT s.*, m.nama as mhs_nama, m.judul_skripsi, d1.nama as penguji1, d2.nama as penguji2 
        FROM sidang s 
        JOIN mahasiswa m ON s.mahasiswa_id = m.id
        LEFT JOIN dosen d1 ON s.dosen_penguji_1_id = d1.id
        LEFT JOIN dosen d2 ON s.dosen_penguji_2_id = d2.id
        ORDER BY s.tanggal DESC";
$schedules = $conn->query($sql);

// Fetch Lists for Form
$students = $conn->query("SELECT id, nama, judul_skripsi FROM mahasiswa WHERE status_skripsi = 'bimbingan'"); // Assuming 'bimbingan' status implies ready if approved
$lecturers = $conn->query("SELECT id, nama FROM dosen");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Penjadwalan Sidang - SI Rekap Bimbingan</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="hero-section">
            <h1 class="hero-title">Penjadwalan Sidang Skripsi</h1>
            <p style="color: var(--text-muted);">Kelola jadwal sidang mahasiswa.</p>
        </div>

        <div class="content-wrapper">
             <?php if($success): ?>
                <div style="background-color: var(--success-bg); color: var(--success-text); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem;">
                    <?= $success ?>
                </div>
            <?php endif; ?>

            <!-- Add Schedule Form -->
            <div class="card" style="margin-bottom: 2rem;">
                <h4 style="margin-bottom: 1rem; color: var(--primary-color);">Tambah Jadwal Baru</h4>
                <form method="POST" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label">Mahasiswa</label>
                        <select name="mahasiswa_id" class="form-control" required>
                            <option value="">Pilih Mahasiswa...</option>
                            <?php while($s = $students->fetch_assoc()): ?>
                                <option value="<?= $s['id'] ?>"><?= $s['nama'] ?> - <?= substr($s['judul_skripsi'], 0, 50) ?>...</option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Jam</label>
                        <input type="time" name="jam" class="form-control" required>
                    </div>

                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label">Ruangan</label>
                        <input type="text" name="ruangan" class="form-control" placeholder="Contoh: Ruang Sidang 1, Gedung A" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Dosen Penguji 1</label>
                        <select name="penguji1" class="form-control" required>
                            <option value="">Pilih Dosen...</option>
                            <?php 
                            $lecturers->data_seek(0);
                            while($d = $lecturers->fetch_assoc()): ?>
                                <option value="<?= $d['id'] ?>"><?= $d['nama'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Dosen Penguji 2</label>
                        <select name="penguji2" class="form-control">
                            <option value="">Pilih Dosen (Opsional)...</option>
                            <?php 
                            $lecturers->data_seek(0);
                            while($d = $lecturers->fetch_assoc()): ?>
                                <option value="<?= $d['id'] ?>"><?= $d['nama'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div style="grid-column: 1 / -1; margin-top: 1rem;">
                        <button type="submit" class="btn btn-primary">Simpan Jadwal</button>
                    </div>
                </form>
            </div>

            <!-- List Table -->
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal & Jam</th>
                            <th>Mahasiswa</th>
                            <th>Judul</th>
                            <th>Penguji</th>
                            <th>Ruangan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($schedules->num_rows > 0): ?>
                            <?php while($row = $schedules->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 600;"><?= date('d M Y', strtotime($row['tanggal'])) ?></div>
                                        <div style="font-size: 0.85rem; color: var(--text-muted);"><?= date('H:i', strtotime($row['jam_mulai'])) ?></div>
                                    </td>
                                    <td><?= $row['mhs_nama'] ?></td>
                                    <td><?= substr($row['judul_skripsi'], 0, 40) ?>...</td>
                                    <td>
                                        <div>1. <?= $row['penguji1'] ?></div>
                                        <?php if($row['penguji2']): ?><div>2. <?= $row['penguji2'] ?></div><?php endif; ?>
                                    </td>
                                    <td><?= $row['ruangan'] ?></td>
                                    <td><span class="status-badge status-active"><?= ucfirst($row['status']) ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align: center;">Belum ada jadwal sidang.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
