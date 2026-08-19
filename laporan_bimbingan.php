<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$error = null;
$success = null;

// Handle File Upload
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["laporan"])) {
    if ($role != 'mahasiswa') {
        $error = "Hanya mahasiswa yang dapat mengupload laporan.";
    } else {
        $mahasiswa = $conn->query("SELECT id FROM mahasiswa WHERE user_id = $user_id")->fetch_assoc();
        if ($mahasiswa) {
            $mahasiswa_id = $mahasiswa['id'];
            $judul = $_POST['judul'] ?? 'Laporan Tanpa Judul';
            $target_dir = "assets/uploads/laporan/";
            
            if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }

            $file_extension = strtolower(pathinfo($_FILES["laporan"]["name"], PATHINFO_EXTENSION));
            $new_filename = "laporan_" . $mahasiswa_id . "_" . time() . "." . $file_extension;
            $target_file = $target_dir . $new_filename;
            
            $allowed = ['pdf', 'doc', 'docx'];
            
            if (!in_array($file_extension, $allowed)) {
                $error = "Hanya file PDF, DOC, dan DOCX yang diizinkan.";
            } elseif ($_FILES["laporan"]["size"] > 10000000) { 
                $error = "Ukuran file terlalu besar (Max 10MB).";
            } else {
                if (move_uploaded_file($_FILES["laporan"]["tmp_name"], $target_file)) {
                    $stmt = $conn->prepare("INSERT INTO laporan_files (mahasiswa_id, judul, file_path) VALUES (?, ?, ?)");
                    $stmt->bind_param("iss", $mahasiswa_id, $judul, $new_filename);
                    if ($stmt->execute()) {
                        $success = "Laporan berhasil diupload!";
                    } else {
                        $error = "Database Error: " . $conn->error;
                    }
                } else {
                    $error = "Gagal upload file.";
                }
            }
        } else {
            $error = "Data mahasiswa tidak ditemukan.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Laporan Bimbingan</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Cache busting for CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include 'includes/header.php'; ?>

        <div class="content-wrapper" style="margin-top: 0;">
            <div class="table-container">
                 <?php if($error): ?>
                    <div style="background-color: #fee2e2; color: #ef4444; padding: 0.75rem; border-radius: 8px; margin-bottom: 1rem;">
                        <?= $error ?>
                    </div>
                <?php endif; ?>
                 <?php if($success): ?>
                    <div style="background-color: #d1fae5; color: #059669; padding: 0.75rem; border-radius: 8px; margin-bottom: 1rem;">
                        <?= $success ?>
                    </div>
                <?php endif; ?>

                 <div class="section-header">
                    <h3>Arsip Laporan Bimbingan</h3>
                     <?php if ($role == 'mahasiswa'): ?>
                     <!-- Manual inline onclick as the ultimate fallback -->
                     <button type="button" class="btn btn-primary" style="width: auto; cursor: pointer; position: relative; z-index: 10;" 
                        onclick="document.getElementById('uploadModal').style.display='block'; console.log('Button clicked');">
                        + Upload Laporan
                     </button>
                     <?php endif; ?>
                </div>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Judul Laporan</th>
                                <th>Tanggal Upload</th>
                                <th>Oleh</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT l.*, m.nama as nama_mhs FROM laporan_files l JOIN mahasiswa m ON l.mahasiswa_id = m.id ORDER BY l.tanggal_upload DESC";
                            $result = $conn->query($sql);
                            if ($result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    $icon = 'fa-file-alt';
                                    if (strpos($row['file_path'], '.pdf') !== false) { $icon = 'fa-file-pdf'; }
                                    elseif (strpos($row['file_path'], '.doc') !== false) { $icon = 'fa-file-word'; }
                                    echo "<tr>
                                            <td style='display: flex; align-items: center; gap: 0.5rem;'><i class='fas {$icon}'></i> {$row['judul']}</td>
                                            <td>" . date('d M Y', strtotime($row['tanggal_upload'])) . "</td>
                                            <td>{$row['nama_mhs']}</td>
                                            <td><a href='assets/uploads/laporan/{$row['file_path']}' target='_blank' style='color: var(--primary-color);'>Download</a></td>
                                          </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' style='text-align:center;'>Belum ada laporan.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal outside main content to prevent overflow issues -->
    <div id="uploadModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999;">
        <div style="background: white; width: 90%; max-width: 500px; margin: 10vh auto; padding: 2rem; border-radius: 12px; position: relative; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">
            <button type="button" onclick="document.getElementById('uploadModal').style.display='none'" 
                style="position: absolute; right: 1.5rem; top: 1.5rem; border: none; background: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            
            <h3 style="margin-bottom: 1.5rem;">Upload Laporan Baru</h3>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label class="form-label">Judul Laporan</label>
                    <input type="text" name="judul" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">File (PDF/DOCX)</label>
                    <input type="file" name="laporan" class="form-control" accept=".pdf,.doc,.docx" required>
                </div>
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-primary">Upload</button>
                    <button type="button" class="btn" onclick="document.getElementById('uploadModal').style.display='none'" style="background: #e2e8f0; color: #475569;">Batal</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
