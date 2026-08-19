<?php
session_start();
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'kaprodi'])) {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$success = "";
$error = "";

// Handle Add Dosen
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    if ($_POST['action'] == 'add') {
        $nip = trim($_POST['nip']);
        $nidn = trim($_POST['nidn'] ?? '-'); // Added NIDN with default '-'
        $nama = trim($_POST['nama']);
        $peminatan = trim($_POST['peminatan']);
        $kuota = intval($_POST['kuota']);
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);
        $jk = $_POST['jenis_kelamin'];
        
        try {
            // Check if NIP already exists (only if not '-')
            if ($nip !== '-') {
                $check = $conn->prepare("SELECT id FROM dosen WHERE nip = ?");
                $check->bind_param("s", $nip);
                $check->execute();
                if ($check->get_result()->num_rows > 0) {
                    throw new Exception("NIP sudah terdaftar!");
                }
                $check->close();
            }

            // Check if NIDN already exists (only if not '-')
            if ($nidn !== '-') {
                $check = $conn->prepare("SELECT id FROM dosen WHERE nidn = ?");
                $check->bind_param("s", $nidn);
                $check->execute();
                if ($check->get_result()->num_rows > 0) {
                    throw new Exception("NIDN sudah terdaftar!");
                }
                $check->close();
            }

            // Check username
            $check_user = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $check_user->bind_param("s", $username);
            $check_user->execute();
            if ($check_user->get_result()->num_rows > 0) {
                throw new Exception("Username sudah digunakan!");
            }
            $check_user->close();

            // Create user account
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, nama_lengkap, role, jenis_kelamin) VALUES (?, ?, ?, 'dosen', ?)");
            $stmt->bind_param("ssss", $username, $hashed_password, $nama, $jk);
            
            if ($stmt->execute()) {
                $user_id = $conn->insert_id;
                
                // Create dosen record
                $stmt2 = $conn->prepare("INSERT INTO dosen (user_id, nip, nidn, nama, peminatan, kuota_bimbingan) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt2->bind_param("issssi", $user_id, $nip, $nidn, $nama, $peminatan, $kuota);
                
                if ($stmt2->execute()) {
                    $success = "Dosen berhasil ditambahkan!";
                } else {
                    $error = "Gagal menambahkan dosen: " . $conn->error;
                }
                $stmt2->close();
            } else {
                $error = "Gagal membuat akun: " . $conn->error;
            }
            $stmt->close();
        } catch (Exception $e) {
            $error = $e->getMessage();
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $error = "Gagal: Data sudah digunakan!";
            } else {
                $error = "Terjadi kesalahan database: " . $e->getMessage();
            }
        }
    }
    
    if ($_POST['action'] == 'edit') {
        $id = intval($_POST['id']);
        $nip = trim($_POST['nip']);
        $nidn = trim($_POST['nidn'] ?? '-');
        $nama = trim($_POST['nama']);
        $peminatan = trim($_POST['peminatan']);
        $kuota = intval($_POST['kuota']);
        $jk = $_POST['jenis_kelamin'];
        
        $conn->begin_transaction();
        try {
            // Check uniqueness manually for non '-' values
            if ($nip !== '-') {
                $check = $conn->prepare("SELECT id FROM dosen WHERE nip = ? AND id != ?");
                $check->bind_param("si", $nip, $id);
                $check->execute();
                if ($check->get_result()->num_rows > 0) {
                    throw new Exception("NIP sudah digunakan oleh dosen lain!");
                }
                $check->close();
            }

            if ($nidn !== '-') {
                $check = $conn->prepare("SELECT id FROM dosen WHERE nidn = ? AND id != ?");
                $check->bind_param("si", $nidn, $id);
                $check->execute();
                if ($check->get_result()->num_rows > 0) {
                    throw new Exception("NIDN sudah digunakan oleh dosen lain!");
                }
                $check->close();
            }

            // Update Dosen table
            $stmt = $conn->prepare("UPDATE dosen SET nip = ?, nidn = ?, nama = ?, peminatan = ?, kuota_bimbingan = ? WHERE id = ?");
            $stmt->bind_param("ssssii", $nip, $nidn, $nama, $peminatan, $kuota, $id);
            $stmt->execute();

            // Update Users table
            $stmt_u = $conn->prepare("UPDATE users u JOIN dosen d ON u.id = d.user_id SET u.nama_lengkap = ?, u.jenis_kelamin = ? WHERE d.id = ?");
            $stmt_u->bind_param("ssi", $nama, $jk, $id);
            $stmt_u->execute();

            $conn->commit();
            $success = "Data dosen berhasil diperbarui!";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Gagal memperbarui data: " . $e->getMessage();
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            if ($e->getCode() == 1062) {
                $error = "Gagal: NIP atau NIDN sudah digunakan oleh dosen lain!";
            } else {
                $error = "Terjadi kesalahan database: " . $e->getMessage();
            }
        }
    }
    
    if ($_POST['action'] == 'delete') {
        $id = intval($_POST['id']);
        
        // Get user_id first
        $stmt_user = $conn->prepare("SELECT user_id FROM dosen WHERE id = ?");
        $stmt_user->bind_param("i", $id);
        $stmt_user->execute();
        $res_u = $stmt_user->get_result();
        $dosen = $res_u ? $res_u->fetch_assoc() : null;
        $stmt_user->close();
        
        // Check if dosen has active bimbingan
        $stmt_active = $conn->prepare("SELECT COUNT(*) as total FROM bimbingan WHERE dosen_pembimbing_id = ? OR dosen_penguji_id = ?");
        $stmt_active->bind_param("ii", $id, $id);
        $stmt_active->execute();
        $res_a = $stmt_active->get_result();
        $active_row = $res_a ? $res_a->fetch_assoc() : ['total' => 0];
        $active = $active_row['total'];
        $stmt_active->close();
        
        if ($active > 0) {
            $error = "Tidak dapat menghapus dosen yang masih memiliki mahasiswa bimbingan!";
        } else {
            // Delete dosen
            $stmt_del = $conn->prepare("DELETE FROM dosen WHERE id = ?");
            $stmt_del->bind_param("i", $id);
            
            if ($stmt_del->execute()) {
                // Delete user account too
                if ($dosen && $dosen['user_id']) {
                    $stmt_del_user = $conn->prepare("DELETE FROM users WHERE id = ?");
                    $stmt_del_user->bind_param("i", $dosen['user_id']);
                    $stmt_del_user->execute();
                    $stmt_del_user->close();
                }
                $success = "Dosen berhasil dihapus!";
            } else {
                $error = "Gagal menghapus dosen: " . $conn->error;
            }
            $stmt_del->close();
        }
    }
}

// Fetch all dosen with bimbingan count
$sql = "SELECT d.*, u.username, u.jenis_kelamin,
        (SELECT COUNT(*) FROM mahasiswa WHERE dosen_pembimbing_1_id = d.id OR dosen_pembimbing_2_id = d.id) as jumlah_bimbingan
        FROM dosen d JOIN users u ON d.user_id = u.id ORDER BY d.nama ASC";
$result = $conn->query($sql);

if (!$result) {
    die("Error fetching data: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Data Dosen - SI Rekap Bimbingan</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include 'includes/header.php'; ?>

        <div class="hero-section">
            <h1 class="hero-title">Data Dosen</h1>
            <p style="color: var(--text-muted);">Kelola data dosen pembimbing dan penguji skripsi.</p>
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
                    <h3>Daftar Dosen Pembimbing & Penguji</h3>
                    <?php if($_SESSION['role'] == 'admin'): ?>
                    <button class="btn btn-primary" onclick="openModal('addModal')" style="width: auto;">
                        <i class="fas fa-plus" style="margin-right: 0.5rem;"></i> Tambah Dosen
                    </button>
                    <?php endif; ?>
                </div>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>NIP</th>
                            <th>NIDN</th>
                            <th>Nama Lengkap</th>
                            <th>Peminatan</th>
                            <th>Kuota</th>
                            <th>Bimbingan Aktif</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td style="font-weight: 600;"><?= htmlspecialchars($row['nip']) ?></td>
                                <td><?= htmlspecialchars($row['nidn'] ?? '-') ?></td>
                                <td style="font-weight: 600;"><?= htmlspecialchars($row['nama']) ?></td>
                                <td><?= htmlspecialchars($row['peminatan']) ?></td>
                                <td><?= $row['kuota_bimbingan'] ?> Mhs</td>
                                <td>
                                    <span class="status-badge <?= $row['jumlah_bimbingan'] >= $row['kuota_bimbingan'] ? 'status-pending' : 'status-active' ?>">
                                        <?= $row['jumlah_bimbingan'] ?> / <?= $row['kuota_bimbingan'] ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="riwayat_dosen.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-primary" style="margin-right: 0.25rem;" title="Lihat Riwayat">
                                        <i class="fas fa-history"></i>
                                    </a>
                                    <?php if($_SESSION['role'] == 'admin'): ?>
                                    <button type="button" class="btn btn-sm btn-secondary" onclick='openEditModal(<?= htmlspecialchars(json_encode($row), ENT_QUOTES, "UTF-8") ?>)' style="margin-right: 0.25rem;">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete(<?= $row['id'] ?>, '<?= addslashes(htmlspecialchars($row['nama'])) ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" style="text-align: center;">Belum ada data dosen.</td></tr>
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
                <h3>Tambah Dosen Baru</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">NIP</label>
                        <input type="text" name="nip" class="form-control" placeholder="Masukkan NIP (gunakan - jika tidak ada)" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">NIDN</label>
                        <input type="text" name="nidn" class="form-control" placeholder="Masukkan NIDN (gunakan - jika tidak ada)" value="-">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" placeholder="Masukkan nama lengkap" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jenis Kelamin</label>
                        <select name="jenis_kelamin" class="form-control" required>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Peminatan</label>
                        <input type="text" name="peminatan" class="form-control" placeholder="Contoh: RPL, KBJ, KCV">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kuota Bimbingan</label>
                        <input type="number" name="kuota" class="form-control" value="10" min="1" max="50" required>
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
                <h3>Edit Data Dosen</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">NIP</label>
                        <input type="text" name="nip" id="edit_nip" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">NIDN</label>
                        <input type="text" name="nidn" id="edit_nidn" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jenis Kelamin</label>
                        <select name="jenis_kelamin" id="edit_jk" class="form-control" required>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Peminatan</label>
                        <input type="text" name="peminatan" id="edit_peminatan" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kuota Bimbingan</label>
                        <input type="number" name="kuota" id="edit_kuota" class="form-control" min="1" max="50" required>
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
        document.getElementById('edit_nip').value = data.nip;
        document.getElementById('edit_nidn').value = data.nidn || '';
        document.getElementById('edit_nama').value = data.nama;
        document.getElementById('edit_jk').value = data.jenis_kelamin || 'L';
        document.getElementById('edit_peminatan').value = data.peminatan || '';
        document.getElementById('edit_kuota').value = data.kuota_bimbingan;
        openModal('editModal');
    }
    
    function confirmDelete(id, name) {
        if (confirm('Apakah Anda yakin ingin menghapus dosen "' + name + '"?\n\nData yang dihapus tidak dapat dikembalikan.')) {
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
