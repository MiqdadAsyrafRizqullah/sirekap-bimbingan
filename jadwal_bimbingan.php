<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$error = "";
$success = "";

// Get Dosen ID if role is dosen
$dosen_id = null;
if ($role == 'dosen') {
    $dosen_data = $conn->query("SELECT id FROM dosen WHERE user_id = $user_id")->fetch_assoc();
    if ($dosen_data) $dosen_id = $dosen_data['id'];
}

// Get Mahasiswa ID if role is mahasiswa
$current_mhs_id = null;
if ($role == 'mahasiswa') {
    $mhs = $conn->query("SELECT id FROM mahasiswa WHERE user_id = $user_id")->fetch_assoc();
    if ($mhs) $current_mhs_id = $mhs['id'];
}

// Handle POST Actions
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $action = $_POST['action'];
    $jadwal_id = intval($_POST['jadwal_id'] ?? $_POST['booking_id'] ?? 0);

    // MAHASISWA: Hanya bisa book dan cancel
    if ($role == 'mahasiswa' && $current_mhs_id) {
        if ($action == 'book') {
            $check_quota = $conn->query("SELECT kuota, (SELECT COUNT(*) FROM booking_list WHERE jadwal_id = $jadwal_id) as booked FROM jadwal_bimbingan WHERE id = $jadwal_id")->fetch_assoc();
            if ($check_quota['booked'] >= ($check_quota['kuota'] ?? 5)) {
                $error = "Kuota jadwal ini sudah penuh.";
            } else {
                $check_me = $conn->query("SELECT id FROM booking_list WHERE jadwal_id = $jadwal_id AND mahasiswa_id = $current_mhs_id");
                if ($check_me->num_rows > 0) {
                    $error = "Anda sudah membooking jadwal ini.";
                } else {
                    $stmt = $conn->prepare("INSERT INTO booking_list (jadwal_id, mahasiswa_id) VALUES (?, ?)");
                    $stmt->bind_param("ii", $jadwal_id, $current_mhs_id);
                    if ($stmt->execute()) {
                        $success = "Booking berhasil!";
                    }
                }
            }
        } elseif ($action == 'cancel') {
            $conn->query("DELETE FROM booking_list WHERE jadwal_id = $jadwal_id AND mahasiswa_id = $current_mhs_id");
            $success = "Booking dibatalkan.";
        }
    }

    // DOSEN: Bisa set mode, pindahkan jadwal mahasiswa
    if ($role == 'dosen' && $dosen_id) {
        if ($action == 'set_mode') {
            $mode = $_POST['mode'] ?? 'offline';
            $zoom_link = $_POST['zoom_link'] ?? '';
            $stmt = $conn->prepare("UPDATE jadwal_bimbingan SET mode = ?, zoom_link = ? WHERE id = ? AND dosen_id = ?");
            $stmt->bind_param("ssii", $mode, $zoom_link, $jadwal_id, $dosen_id);
            if ($stmt->execute()) {
                $success = "Mode jadwal berhasil diubah.";
            }
        } elseif ($action == 'reschedule_mhs') {
            $mhs_id = intval($_POST['mahasiswa_id'] ?? 0);
            $new_jadwal_id = intval($_POST['new_jadwal_id'] ?? 0);
            
            // Check new jadwal quota
            $check = $conn->query("SELECT kuota, (SELECT COUNT(*) FROM booking_list WHERE jadwal_id = $new_jadwal_id) as booked FROM jadwal_bimbingan WHERE id = $new_jadwal_id")->fetch_assoc();
            if ($check['booked'] >= ($check['kuota'] ?? 5)) {
                $error = "Jadwal tujuan sudah penuh.";
            } else {
                $conn->query("DELETE FROM booking_list WHERE jadwal_id = $jadwal_id AND mahasiswa_id = $mhs_id");
                $stmt = $conn->prepare("INSERT INTO booking_list (jadwal_id, mahasiswa_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $new_jadwal_id, $mhs_id);
                if ($stmt->execute()) {
                    $success = "Mahasiswa berhasil dipindahkan ke jadwal baru.";
                }
            }
        } elseif ($action == 'remove_mhs') {
            $mhs_id = intval($_POST['mahasiswa_id'] ?? 0);
            $conn->query("DELETE FROM booking_list WHERE jadwal_id = $jadwal_id AND mahasiswa_id = $mhs_id");
            $success = "Mahasiswa dihapus dari jadwal.";
        }
    }
}

// Get all schedules for reschedule dropdown (dosen only)
$schedule_options = [];
if ($role == 'dosen' && $dosen_id) {
    $all_res = $conn->query("SELECT j.*, (SELECT COUNT(*) FROM booking_list WHERE jadwal_id = j.id) as booked FROM jadwal_bimbingan j WHERE j.dosen_id = $dosen_id ORDER BY FIELD(j.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'), j.jam_mulai");
    while ($s = $all_res->fetch_assoc()) {
        $schedule_options[] = $s;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Jadwal Bimbingan - Sistem Informasi Rekap Bimbingan</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .mode-badge { display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.75rem; font-weight: 600; }
        .mode-online { background: #dbeafe; color: #2563eb; }
        .mode-offline { background: #d1fae5; color: #059669; }
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: var(--primary-bg); padding: 1.5rem; border-radius: var(--radius-md); max-width: 400px; width: 90%; }
        .mhs-item { display: flex; align-items: center; justify-content: space-between; padding: 0.5rem; background: var(--secondary-bg); border-radius: 6px; margin-bottom: 0.5rem; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>

        <div class="content-wrapper" style="margin-top: 0;">
            <div class="table-container">
                <?php if($error): ?>
                    <div style="background-color: #fee2e2; color: #ef4444; padding: 0.75rem; border-radius: 8px; margin-bottom: 1rem;">
                        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                    </div>
                <?php endif; ?>
                <?php if($success): ?>
                    <div style="background-color: #d1fae5; color: #059669; padding: 0.75rem; border-radius: 8px; margin-bottom: 1rem;">
                        <i class="fas fa-check-circle"></i> <?= $success ?>
                    </div>
                <?php endif; ?>

                <div class="section-header">
                    <h3><?= $role == 'dosen' ? 'Jadwal Saya' : 'Jadwal Ketersediaan Dosen' ?></h3>
                </div>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>Dosen & Peran</th>
                            <th>Hari</th>
                            <th>Jam</th>
                            <th>Mode</th>
                            <th>Kuota</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Filter for students: Show their supervisors and examiners
                        $assigned_lecturers = [];
                        if ($role == 'mahasiswa' && $current_mhs_id) {
                            // Get supervisors
                            $m_data = $conn->query("SELECT dosen_pembimbing_1_id, dosen_pembimbing_2_id FROM mahasiswa WHERE id = $current_mhs_id")->fetch_assoc();
                            if ($m_data['dosen_pembimbing_1_id']) $assigned_lecturers[$m_data['dosen_pembimbing_1_id']] = 'Pembimbing 1';
                            if ($m_data['dosen_pembimbing_2_id']) $assigned_lecturers[$m_data['dosen_pembimbing_2_id']] = 'Pembimbing 2';
                            
                            // Get examiners
                            $b_data = $conn->query("SELECT dosen_penguji_1_id, dosen_penguji_2_id, dosen_penguji_3_id FROM bimbingan WHERE mahasiswa_id = $current_mhs_id")->fetch_assoc();
                            if ($b_data) {
                                if ($b_data['dosen_penguji_1_id']) $assigned_lecturers[$b_data['dosen_penguji_1_id']] = 'Penguji 1';
                                if ($b_data['dosen_penguji_2_id']) $assigned_lecturers[$b_data['dosen_penguji_2_id']] = 'Penguji 2';
                                if ($b_data['dosen_penguji_3_id']) $assigned_lecturers[$b_data['dosen_penguji_3_id']] = 'Penguji 3';
                            }
                        }

                        $where = "";
                        if ($role == 'dosen' && $dosen_id) {
                            $where = "WHERE d.id = $dosen_id";
                        } elseif ($role == 'mahasiswa' && !empty($assigned_lecturers)) {
                            $ids = implode(',', array_keys($assigned_lecturers));
                            $where = "WHERE d.id IN ($ids)";
                        }
                        
                        $sql = "SELECT d.id as dosen_id, d.nama as nama_dosen, d.nidn, d.peminatan,
                                GROUP_CONCAT(CONCAT(j.id, '|', j.hari, '|', j.jam_mulai, '|', j.jam_selesai, '|', j.mode, '|', j.kuota, '|', COALESCE(j.zoom_link, '')) SEPARATOR ';;') as slots
                                FROM dosen d
                                LEFT JOIN jadwal_bimbingan j ON d.id = j.dosen_id
                                $where
                                GROUP BY d.id
                                ORDER BY d.nama ASC";
                        $result = $conn->query($sql);

                        if ($result && $result->num_rows > 0):
                            while($row = $result->fetch_assoc()):
                                $role_label = $assigned_lecturers[$row['dosen_id']] ?? '';
                                $has_slots = !empty($row['slots']) && strpos($row['slots'], '|') !== false;
                                $slots = $has_slots ? explode(';;', $row['slots']) : [];
                        ?>
                        <tr>
                            <td style="vertical-align: top; width: 250px;">
                                <div style="font-weight: 600;"><?= htmlspecialchars($row['nama_dosen']) ?></div>
                                <?php if($role_label): ?>
                                    <div style="display: inline-block; padding: 2px 8px; background: #eff6ff; color: #3b82f6; border-radius: 4px; font-size: 0.7rem; font-weight: 600; margin-top: 4px;">
                                        <i class="fas fa-user-tag"></i> <?= $role_label ?>
                                    </div>
                                <?php endif; ?>
                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 4px;">NIDN: <?= htmlspecialchars($row['nidn'] ?? '-') ?></div>
                                <div style="font-size: 0.75rem; color: var(--primary-color); font-weight: 500; font-style: italic;"><?= htmlspecialchars($row['peminatan'] ?? '-') ?></div>
                            </td>
                            <td colspan="5" style="padding: 0;">
                                <?php if($has_slots): ?>
                                <table style="width: 100%; border-collapse: collapse; margin: 0;">
                                    <?php foreach($slots as $slot_str): 
                                        $s = explode('|', $slot_str);
                                        if(count($s) < 7) continue;
                                        $sid = $s[0]; $shari = $s[1]; $smulai = $s[2]; $sselesai = $s[3]; $smode = $s[4]; $skuota = intval($s[5]); $szoom = $s[6];
                                        
                                        $booked_res = $conn->query("SELECT COUNT(*) as total FROM booking_list WHERE jadwal_id = $sid");
                                        $booked = $booked_res ? $booked_res->fetch_assoc()['total'] : 0;
                                        $is_full = $booked >= $skuota;
                                        
                                        $booked_by_me = false;
                                        if ($current_mhs_id) {
                                            $chk = $conn->query("SELECT id FROM booking_list WHERE jadwal_id = $sid AND mahasiswa_id = $current_mhs_id");
                                            $booked_by_me = ($chk && $chk->num_rows > 0);
                                        }
                                    ?>
                                    <tr style="border-bottom: 1px solid var(--border-color);">
                                        <td style="width: 100px; padding: 0.75rem;"><strong><?= $shari ?></strong></td>
                                        <td style="width: 150px; padding: 0.75rem;"><?= date('H:i', strtotime($smulai)) ?> - <?= date('H:i', strtotime($sselesai)) ?></td>
                                        <td style="width: 120px; padding: 0.75rem;">
                                            <span class="mode-badge <?= $smode == 'online' ? 'mode-online' : 'mode-offline' ?>">
                                                <i class="fas <?= $smode == 'online' ? 'fa-video' : 'fa-building' ?>"></i>
                                                <?= ucfirst($smode) ?>
                                            </span>
                                            <?php if($smode == 'online' && $szoom && ($booked_by_me || $role == 'dosen')): ?>
                                                <a href="<?= $szoom ?>" target="_blank" style="color: #2563eb; font-size: 0.75rem; margin-left: 0.25rem;"><i class="fas fa-external-link-alt"></i></a>
                                            <?php endif; ?>
                                        </td>
                                        <td style="width: 100px; padding: 0.75rem;">
                                            <span class="status-badge <?= $is_full ? 'status-pending' : 'status-active' ?>"><?= $booked ?>/<?= $skuota ?></span>
                                        </td>
                                        <td style="padding: 0.75rem;">
                                            <?php if ($role == 'mahasiswa'): ?>
                                                <?php if ($booked_by_me): ?>
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="action" value="cancel">
                                                        <input type="hidden" name="jadwal_id" value="<?= $sid ?>">
                                                        <button type="submit" class="btn" style="padding: 0.35rem 0.75rem; font-size: 0.75rem; background: var(--danger-bg); color: var(--danger-text);">
                                                            <i class="fas fa-times"></i> Batal
                                                        </button>
                                                    </form>
                                                <?php elseif (!$is_full): ?>
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="action" value="book">
                                                        <input type="hidden" name="jadwal_id" value="<?= $sid ?>">
                                                        <button type="submit" class="btn btn-primary" style="padding: 0.35rem 0.75rem; font-size: 0.8rem;">Booking</button>
                                                    </form>
                                                <?php else: ?>
                                                    <span style="color: #cbd5e1; font-size: 0.8rem;">Penuh</span>
                                                <?php endif; ?>
                                            <?php elseif ($role == 'dosen'): ?>
                                                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                                    <button type="button" class="btn" style="padding: 0.35rem 0.6rem; font-size: 0.75rem; background: #e0e7ff; color: #4f46e5;" onclick="openModeModal(<?= $sid ?>, '<?= $smode ?>', '<?= htmlspecialchars($szoom) ?>')">
                                                        <i class="fas fa-cog"></i> Mode
                                                    </button>
                                                    <?php if($booked > 0): ?>
                                                        <button type="button" class="btn" style="padding: 0.35rem 0.6rem; font-size: 0.75rem; background: #fef3c7; color: #d97706;" onclick="openMhsList(<?= $sid ?>)">
                                                            <i class="fas fa-users"></i> <?= $booked ?> Mhs
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <?= $booked > 0 ? "$booked Mahasiswa" : "-" ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </table>
                                <?php else: ?>
                                    <div style="padding: 1rem; color: var(--text-muted); font-style: italic; font-size: 0.85rem;">
                                        <i class="fas fa-info-circle"></i> Dosen belum mengatur jadwal ketersediaan bimbingan.
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="6" style="text-align:center; padding: 2rem;">Belum ada jadwal yang tersedia untuk Anda.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal: Set Mode (Dosen) -->
    <div id="modeModal" class="modal-overlay">
        <div class="modal-box">
            <h4 style="margin-bottom: 1rem;"><i class="fas fa-cog"></i> Atur Mode Jadwal</h4>
            <form method="POST">
                <input type="hidden" name="action" value="set_mode">
                <input type="hidden" name="jadwal_id" id="mode_jadwal_id" value="">
                <div class="form-group">
                    <label class="form-label">Mode</label>
                    <select name="mode" id="mode_select" class="form-control" onchange="toggleZoomField()">
                        <option value="offline">🏢 Offline (Tatap Muka)</option>
                        <option value="online">📹 Online (Zoom)</option>
                    </select>
                </div>
                <div class="form-group" id="zoom_field" style="display: none;">
                    <label class="form-label">Link Zoom</label>
                    <input type="url" name="zoom_link" id="zoom_link_input" class="form-control" placeholder="https://zoom.us/j/...">
                </div>
                <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                    <button type="button" class="btn" style="flex: 1;" onclick="closeModeModal()">Batal</button>
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Daftar Mahasiswa (Dosen) -->
    <div id="mhsModal" class="modal-overlay">
        <div class="modal-box">
            <h4 style="margin-bottom: 1rem;"><i class="fas fa-users"></i> Mahasiswa Terdaftar</h4>
            <div id="mhsList"></div>
            <button type="button" class="btn" style="width: 100%; margin-top: 1rem;" onclick="closeMhsModal()">Tutup</button>
        </div>
    </div>

    <script>
        // Mode Modal
        function openModeModal(jadwalId, mode, zoomLink) {
            document.getElementById('mode_jadwal_id').value = jadwalId;
            document.getElementById('mode_select').value = mode;
            document.getElementById('zoom_link_input').value = zoomLink || '';
            toggleZoomField();
            document.getElementById('modeModal').classList.add('active');
        }
        function closeModeModal() {
            document.getElementById('modeModal').classList.remove('active');
        }
        function toggleZoomField() {
            var mode = document.getElementById('mode_select').value;
            document.getElementById('zoom_field').style.display = mode == 'online' ? 'block' : 'none';
        }

        // Mahasiswa List Modal
        const mhsData = {
            <?php
            if ($role == 'dosen' && $dosen_id) {
                $jadwals = $conn->query("SELECT id FROM jadwal_bimbingan WHERE dosen_id = $dosen_id");
                while ($j = $jadwals->fetch_assoc()) {
                    $mhs_list = $conn->query("SELECT bl.id as booking_id, bl.mahasiswa_id, m.nama FROM booking_list bl JOIN mahasiswa m ON bl.mahasiswa_id = m.id WHERE bl.jadwal_id = {$j['id']}");
                    $mhs_arr = [];
                    while ($m = $mhs_list->fetch_assoc()) {
                        $mhs_arr[] = $m;
                    }
                    echo $j['id'] . ": " . json_encode($mhs_arr) . ",\n";
                }
            }
            ?>
        };
        const scheduleOptions = <?= json_encode($schedule_options) ?>;

        function openMhsList(jadwalId) {
            var list = mhsData[jadwalId] || [];
            var html = '';
            if (list.length == 0) {
                html = '<p style="color: var(--text-muted);">Tidak ada mahasiswa.</p>';
            } else {
                list.forEach(function(m) {
                    html += '<div class="mhs-item">';
                    html += '<span>' + m.nama + '</span>';
                    html += '<div style="display: flex; gap: 0.25rem;">';
                    // Reschedule form
                    html += '<form method="POST" style="display:inline;">';
                    html += '<input type="hidden" name="action" value="reschedule_mhs">';
                    html += '<input type="hidden" name="jadwal_id" value="' + jadwalId + '">';
                    html += '<input type="hidden" name="mahasiswa_id" value="' + m.mahasiswa_id + '">';
                    html += '<select name="new_jadwal_id" style="font-size: 0.7rem; padding: 0.2rem;">';
                    scheduleOptions.forEach(function(s) {
                        var avail = (s.kuota || 5) - s.booked;
                        if (avail > 0 && s.id != jadwalId) {
                            html += '<option value="' + s.id + '">' + s.hari + ' ' + s.jam_mulai.substring(0,5) + '</option>';
                        }
                    });
                    html += '</select>';
                    html += '<button type="submit" class="btn" style="padding: 0.2rem 0.4rem; font-size: 0.7rem; background: #fef3c7; color: #d97706;" title="Pindah"><i class="fas fa-exchange-alt"></i></button>';
                    html += '</form>';
                    // Remove form
                    html += '<form method="POST" style="display:inline;" onsubmit="return confirm(\'Hapus mahasiswa ini?\');">';
                    html += '<input type="hidden" name="action" value="remove_mhs">';
                    html += '<input type="hidden" name="jadwal_id" value="' + jadwalId + '">';
                    html += '<input type="hidden" name="mahasiswa_id" value="' + m.mahasiswa_id + '">';
                    html += '<button type="submit" class="btn" style="padding: 0.2rem 0.4rem; font-size: 0.7rem; background: var(--danger-bg); color: var(--danger-text);" title="Hapus"><i class="fas fa-times"></i></button>';
                    html += '</form>';
                    html += '</div>';
                    html += '</div>';
                });
            }
            document.getElementById('mhsList').innerHTML = html;
            document.getElementById('mhsModal').classList.add('active');
        }
        function closeMhsModal() {
            document.getElementById('mhsModal').classList.remove('active');
        }

        // Close on overlay click
        document.querySelectorAll('.modal-overlay').forEach(function(modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === this) this.classList.remove('active');
            });
        });
    </script>
    <script src="assets/js/script.js"></script>
</body>
</html>
