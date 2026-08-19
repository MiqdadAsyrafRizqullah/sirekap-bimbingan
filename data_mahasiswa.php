<?php
session_start();
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$success = "";
$error = "";

// Handle Add Mahasiswa
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    if ($_POST['action'] == 'add') {
        $nim = trim($_POST['nim']);
        $nama = trim($_POST['nama']);
        $jurusan = trim($_POST['jurusan']);
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);
        
        try {
            // Check if NIM already exists
            $check = $conn->prepare("SELECT id FROM mahasiswa WHERE nim = ?");
            $check->bind_param("s", $nim);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $error = "NIM sudah terdaftar!";
            } else {
                // Check username
                $check_user = $conn->prepare("SELECT id FROM users WHERE username = ?");
                $check_user->bind_param("s", $username);
                $check_user->execute();
                if ($check_user->get_result()->num_rows > 0) {
                    $error = "Username sudah digunakan!";
                } else {
                    // Create user account first
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, 'mahasiswa')");
                    $stmt->bind_param("sss", $username, $hashed_password, $nama);
                    
                    if ($stmt->execute()) {
                        $user_id = $conn->insert_id;
                        
                        // Create mahasiswa record
                        $stmt2 = $conn->prepare("INSERT INTO mahasiswa (user_id, nim, nama, jurusan) VALUES (?, ?, ?, ?)");
                        $stmt2->bind_param("isss", $user_id, $nim, $nama, $jurusan);
                        
                        if ($stmt2->execute()) {
                            $success = "Mahasiswa berhasil ditambahkan!";
                        } else {
                            $error = "Gagal menambahkan mahasiswa: " . $conn->error;
                        }
                        $stmt2->close();
                    } else {
                        $error = "Gagal membuat akun: " . $conn->error;
                    }
                    $stmt->close();
                }
                $check_user->close();
            }
            $check->close();
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $error = "Gagal: NIM atau Username sudah digunakan!";
            } else {
                $error = "Terjadi kesalahan database: " . $e->getMessage();
            }
        }
    }
    
    if ($_POST['action'] == 'edit') {
        $id = intval($_POST['id']);
        $nim = trim($_POST['nim']);
        $nama = trim($_POST['nama']);
        $jurusan = trim($_POST['jurusan']);
        
        try {
            $stmt = $conn->prepare("UPDATE mahasiswa SET nim = ?, nama = ?, jurusan = ? WHERE id = ?");
            $stmt->bind_param("sssi", $nim, $nama, $jurusan, $id);
            
            if ($stmt->execute()) {
                // Also update user's nama_lengkap
                $stmt_user = $conn->prepare("SELECT user_id FROM mahasiswa WHERE id = ?");
                $stmt_user->bind_param("i", $id);
                $stmt_user->execute();
                $res_u = $stmt_user->get_result();
                $mhs = $res_u ? $res_u->fetch_assoc() : null;
                $stmt_user->close();
                
                if ($mhs && $mhs['user_id']) {
                    $stmt_upd = $conn->prepare("UPDATE users SET nama_lengkap = ? WHERE id = ?");
                    $stmt_upd->bind_param("si", $nama, $mhs['user_id']);
                    $stmt_upd->execute();
                    $stmt_upd->close();
                }
                $success = "Data mahasiswa berhasil diperbarui!";
            } else {
                $error = "Gagal memperbarui data: " . $conn->error;
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $error = "Gagal: NIM sudah digunakan oleh mahasiswa lain!";
            } else {
                $error = "Terjadi kesalahan database: " . $e->getMessage();
            }
        }
    }
    
    if ($_POST['action'] == 'delete') {
        $id = intval($_POST['id']);
        
        // Get user_id first
        $stmt_user = $conn->prepare("SELECT user_id FROM mahasiswa WHERE id = ?");
        $stmt_user->bind_param("i", $id);
        $stmt_user->execute();
        $res_u = $stmt_user->get_result();
        $mhs = $res_u ? $res_u->fetch_assoc() : null;
        $stmt_user->close();
        
        // Check if mahasiswa has active bimbingan
        $stmt_active = $conn->prepare("SELECT COUNT(*) as total FROM bimbingan WHERE mahasiswa_id = ?");
        $stmt_active->bind_param("i", $id);
        $stmt_active->execute();
        $res_a = $stmt_active->get_result();
        $active_row = $res_a ? $res_a->fetch_assoc() : ['total' => 0];
        $active = $active_row['total'];
        $stmt_active->close();
        
        if ($active > 0) {
            $error = "Tidak dapat menghapus mahasiswa yang masih dalam proses bimbingan!";
        } else {
            // Delete related records first
            $stmt_del_j = $conn->prepare("DELETE FROM jadwal_bimbingan WHERE booked_by_mahasiswa_id = ?");
            $stmt_del_j->bind_param("i", $id);
            $stmt_del_j->execute();
            $stmt_del_j->close();
            
            $stmt_del_f = $conn->prepare("DELETE FROM laporan_files WHERE mahasiswa_id = ?");
            $stmt_del_f->bind_param("i", $id);
            $stmt_del_f->execute();
            $stmt_del_f->close();
            
            // Delete mahasiswa
            $stmt_del = $conn->prepare("DELETE FROM mahasiswa WHERE id = ?");
            $stmt_del->bind_param("i", $id);
            if ($stmt_del->execute()) {
                // Delete user account too
                if ($mhs && $mhs['user_id']) {
                    $stmt_del_user = $conn->prepare("DELETE FROM users WHERE id = ?");
                    $stmt_del_user->bind_param("i", $mhs['user_id']);
                    $stmt_del_user->execute();
                    $stmt_del_user->close();
                }
                $success = "Mahasiswa berhasil dihapus!";
            } else {
                $error = "Gagal menghapus mahasiswa: " . $conn->error;
            }
            $stmt_del->close();
        }
    }
}

// Fetch all mahasiswa
$sql = "SELECT m.*, 
        d1.nama as pembimbing1, d2.nama as pembimbing2,
        (SELECT COUNT(*) FROM riwayat_bimbingan rb JOIN bimbingan b ON rb.bimbingan_id = b.id WHERE b.mahasiswa_id = m.id) as total_bimbingan
        FROM mahasiswa m 
        LEFT JOIN dosen d1 ON m.dosen_pembimbing_1_id = d1.id
        LEFT JOIN dosen d2 ON m.dosen_pembimbing_2_id = d2.id
        ORDER BY m.nama ASC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Data Mahasiswa - SI Rekap Bimbingan</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include 'includes/header.php'; ?>

        <div class="hero-section">
            <h1 class="hero-title">Data Mahasiswa</h1>
            <p style="color: var(--text-muted);">Kelola data mahasiswa bimbingan skripsi.</p>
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

            <div class="table-container">
                <div class="section-header">
                    <h3>Daftar Mahasiswa Bimbingan</h3>
                    <button class="btn btn-primary" onclick="openModal('addModal')" style="width: auto;">
                        <i class="fas fa-plus" style="margin-right: 0.5rem;"></i> Tambah Mahasiswa
                    </button>
                </div>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>NIM</th>
                            <th>Nama</th>
                            <th>Jurusan</th>
                            <th>Status</th>
                            <th>Pembimbing</th>
                            <th>Bimbingan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): 
                                $status_class = 'status-pending';
                                if ($row['status_skripsi'] == 'bimbingan') $status_class = 'status-active';
                                if ($row['status_skripsi'] == 'sidang' || $row['status_skripsi'] == 'lulus') $status_class = 'status-active';
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($row['nim']) ?></td>
                                <td>
                                    <div style="font-weight: 600;"><?= htmlspecialchars($row['nama']) ?></div>
                                    <?php if($row['judul_skripsi']): ?>
                                    <div style="font-size: 0.8rem; color: var(--text-muted);"><?= substr($row['judul_skripsi'], 0, 30) ?>...</div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($row['jurusan']) ?></td>
                                <td><span class="status-badge <?= $status_class ?>"><?= ucfirst($row['status_skripsi']) ?></span></td>
                                <td>
                                    <?php if($row['pembimbing1']): ?>
                                        <div style="font-size: 0.85rem;">1. <?= $row['pembimbing1'] ?></div>
                                        <?php if($row['pembimbing2']): ?>
                                        <div style="font-size: 0.85rem;">2. <?= $row['pembimbing2'] ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge <?= $row['total_bimbingan'] >= 8 ? 'status-active' : 'status-pending' ?>">
                                        <?= $row['total_bimbingan'] ?> Kali
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-secondary" onclick='openEditModal(<?= htmlspecialchars(json_encode($row), ENT_QUOTES, "UTF-8") ?>)' style="margin-right: 0.25rem;">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete(<?= $row['id'] ?>, '<?= addslashes(htmlspecialchars($row['nama'])) ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" style="text-align: center;">Belum ada data mahasiswa.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Add Modal -->
    <div class="modal-overlay" id="addModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Tambah Mahasiswa Baru</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">NIM</label>
                        <input type="text" name="nim" class="form-control" placeholder="Contoh: E1E124001" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" placeholder="Masukkan nama lengkap" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jurusan / Program Studi</label>
                        <input type="text" name="jurusan" class="form-control" placeholder="Contoh: Teknik Informatika" value="Teknik Informatika">
                    </div>
                    <hr style="margin: 1.5rem 0; border-color: var(--border-color);">
                    <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 1rem;">
                        <i class="fas fa-info-circle"></i> Akun login akan dibuat otomatis
                    </p>
                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" placeholder="Username untuk login" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Password untuk login" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Edit Data Mahasiswa</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">NIM</label>
                        <input type="text" name="nim" id="edit_nim" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jurusan / Program Studi</label>
                        <input type="text" name="jurusan" id="edit_jurusan" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Form (Hidden) -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="delete_id">
    </form>

    <script>
    function openModal(id) {
        document.getElementById(id).classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeModal(id) {
        document.getElementById(id).classList.remove('active');
        document.body.style.overflow = '';
    }
    
    function openEditModal(data) {
        document.getElementById('edit_id').value = data.id;
        document.getElementById('edit_nim').value = data.nim;
        document.getElementById('edit_nama').value = data.nama;
        document.getElementById('edit_jurusan').value = data.jurusan || '';
        openModal('editModal');
    }
    
    function confirmDelete(id, name) {
        if (confirm('Apakah Anda yakin ingin menghapus mahasiswa "' + name + '"?\n\nData yang dihapus tidak dapat dikembalikan.')) {
            document.getElementById('delete_id').value = id;
            document.getElementById('deleteForm').submit();
        }
    }
    
    // Close modal on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.active').forEach(m => {
                m.classList.remove('active');
            });
            document.body.style.overflow = '';
        }
    });
    
    // Close modal on overlay click
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });
    </script>
</body>
</html>
