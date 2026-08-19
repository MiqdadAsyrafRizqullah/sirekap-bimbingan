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
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['assign_pembimbing'])) {
    $mhs_id = $_POST['mahasiswa_id'];
    $pembimbing1 = $_POST['pembimbing1'];
    $pembimbing2 = !empty($_POST['pembimbing2']) ? $_POST['pembimbing2'] : NULL;

    // Update mahasiswa with pembimbing assignments (status_skripsi stays as 'pengajuan_judul' until bimbingan is approved)
    $stmt = $conn->prepare("UPDATE mahasiswa SET dosen_pembimbing_1_id = ?, dosen_pembimbing_2_id = ? WHERE id = ?");
    $stmt->bind_param("iii", $pembimbing1, $pembimbing2, $mhs_id);
    
    if($stmt->execute()) {
        // Create bimbingan record with 'pengajuan' status (needs approval from Kaprodi in Monitoring Bimbingan)
        $check = $conn->query("SELECT id FROM bimbingan WHERE mahasiswa_id = $mhs_id");
        if($check->num_rows == 0) {
            $stmt2 = $conn->prepare("INSERT INTO bimbingan (mahasiswa_id, dosen_pembimbing_id, status, tanggal_pengajuan) VALUES (?, ?, 'pengajuan', CURDATE())");
            $stmt2->bind_param("ii", $mhs_id, $pembimbing1);
            $stmt2->execute();
        } else {
            // Update existing bimbingan record
            $stmt2 = $conn->prepare("UPDATE bimbingan SET dosen_pembimbing_id = ?, status = 'pengajuan', tanggal_pengajuan = CURDATE() WHERE mahasiswa_id = ?");
            $stmt2->bind_param("ii", $pembimbing1, $mhs_id);
            $stmt2->execute();
        }
        $success = "Pembimbing berhasil ditetapkan! Menunggu persetujuan di Monitoring Bimbingan.";
    } else {
        $error = "Error: " . $conn->error;
    }
}

// Fetch Students: Judul Approved but no Pembimbing yet
$students = $conn->query("SELECT * FROM mahasiswa WHERE status_judul = 'disetujui' AND dosen_pembimbing_1_id IS NULL ORDER BY nama ASC");

// Fetch all lecturers with their current load
$lecturers = $conn->query("SELECT d.*, 
    (SELECT COUNT(*) FROM mahasiswa WHERE dosen_pembimbing_1_id = d.id OR dosen_pembimbing_2_id = d.id) as current_load
    FROM dosen d ORDER BY d.nama");
$lecturers_arr = [];
while($row = $lecturers->fetch_assoc()) {
    $lecturers_arr[] = $row;
}

// Fetch already assigned students for reference
$assigned = $conn->query("SELECT m.*, d1.nama as pembimbing1, d2.nama as pembimbing2 
    FROM mahasiswa m 
    LEFT JOIN dosen d1 ON m.dosen_pembimbing_1_id = d1.id
    LEFT JOIN dosen d2 ON m.dosen_pembimbing_2_id = d2.id
    WHERE m.dosen_pembimbing_1_id IS NOT NULL 
    ORDER BY m.nama");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Penetapan Pembimbing - Kaprodi</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="hero-section">
            <h1 class="hero-title">Penetapan Pembimbing</h1>
            <p style="color: var(--text-muted);">Tetapkan dosen pembimbing untuk mahasiswa yang judulnya telah disetujui.</p>
        </div>

        <div class="content-wrapper">
             <?php if($success): ?>
                <div style="background-color: var(--success-bg); color: var(--success-text); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem;">
                    <i class="fas fa-check-circle" style="margin-right: 0.5rem;"></i><?= $success ?>
                </div>
            <?php endif; ?>
            <?php if($error): ?>
                <div style="background-color: var(--danger-bg); color: var(--danger-text); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem;">
                    <i class="fas fa-exclamation-circle" style="margin-right: 0.5rem;"></i><?= $error ?>
                </div>
            <?php endif; ?>

            <!-- Pending Assignments -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="section-header" style="margin-bottom: 1rem;">
                    <h3><i class="fas fa-user-plus" style="margin-right: 0.5rem; color: var(--primary-color);"></i> Menunggu Penetapan</h3>
                </div>
                
                <?php if($students->num_rows > 0): ?>
                <div style="display: grid; gap: 1rem;">
                    <?php while($row = $students->fetch_assoc()): ?>
                    <div style="background: var(--secondary-bg); padding: 1.25rem; border-radius: var(--radius-md); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                        <div style="flex: 1; min-width: 200px;">
                            <div style="font-weight: 600; font-size: 1.1rem;"><?= $row['nama'] ?></div>
                            <div style="font-size: 0.85rem; color: var(--text-muted);"><?= $row['nim'] ?> - <?= $row['jurusan'] ?></div>
                            <div style="margin-top: 0.5rem; font-size: 0.9rem;"><?= $row['judul_skripsi'] ?></div>
                            <div style="font-size: 0.8rem; color: var(--primary-color); margin-top: 0.25rem;">Bidang: <?= $row['bidang_penelitian'] ?></div>
                        </div>
                        <form method="POST" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
                            <input type="hidden" name="assign_pembimbing" value="1">
                            <input type="hidden" name="mahasiswa_id" value="<?= $row['id'] ?>">
                            
                            <select name="pembimbing1" class="form-control" style="width: 180px;" required>
                                <option value="">Pembimbing 1...</option>
                                <?php foreach($lecturers_arr as $d): ?>
                                    <option value="<?= $d['id'] ?>"><?= $d['nama'] ?> (<?= $d['current_load'] ?>/<?= $d['kuota_bimbingan'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            
                            <select name="pembimbing2" class="form-control" style="width: 180px;">
                                <option value="">Pembimbing 2 (Opsional)</option>
                                <?php foreach($lecturers_arr as $d): ?>
                                    <option value="<?= $d['id'] ?>"><?= $d['nama'] ?></option>
                                <?php endforeach; ?>
                            </select>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-check"></i> Tetapkan
                            </button>
                        </form>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 2rem; color: var(--text-muted);">
                        <i class="fas fa-check-circle" style="font-size: 2rem; margin-bottom: 0.5rem; color: var(--success-text);"></i>
                        <p>Semua mahasiswa sudah memiliki pembimbing.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Already Assigned -->
            <div class="table-container">
                <div class="section-header">
                    <h3>Mahasiswa dengan Pembimbing</h3>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mahasiswa</th>
                            <th>Judul</th>
                            <th>Pembimbing 1</th>
                            <th>Pembimbing 2</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $assigned->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 600;"><?= $row['nama'] ?></div>
                                <div style="font-size: 0.8rem; color: var(--text-muted);"><?= $row['nim'] ?></div>
                            </td>
                            <td><?= substr($row['judul_skripsi'], 0, 40) ?>...</td>
                            <td><span style="color: var(--primary-color); font-weight: 500;"><?= $row['pembimbing1'] ?></span></td>
                            <td><?= $row['pembimbing2'] ?? '-' ?></td>
                            <td><span class="status-badge status-active"><?= ucfirst($row['status_skripsi']) ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
