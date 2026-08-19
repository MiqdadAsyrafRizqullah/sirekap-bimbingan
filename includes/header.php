<?php
// Ensure session is started if not already
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Robust Avatar Logic
$header_avatar = null;
if (isset($_SESSION['user_id'])) {
    if (!isset($conn)) { require_once __DIR__ . '/../config/database.php'; }
    if (isset($conn)) {
        $stmt = $conn->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            if (!empty($row['avatar'])) {
                $check = 'assets/uploads/' . $row['avatar'];
                if (file_exists(__DIR__ . '/../' . $check)) { 
                    $header_avatar = $check; 
                }
            }
        }
    }
}

// Get notifications for current user
$notifications = [];
$unread_count = 0;
if (isset($_SESSION['user_id']) && isset($conn)) {
    $user_id = $_SESSION['user_id'];
    $role = $_SESSION['role'] ?? '';
    
    // Get mahasiswa/dosen specific ID
    if ($role == 'mahasiswa') {
        $mhs_stmt = $conn->prepare("SELECT id FROM mahasiswa WHERE user_id = ?");
        $mhs_stmt->bind_param("i", $user_id);
        $mhs_stmt->execute();
        $mhs_res = $mhs_stmt->get_result();
        if ($mhs_row = $mhs_res->fetch_assoc()) {
            $mahasiswa_id = $mhs_row['id'];
            
            // Get recent bimbingan validations for mahasiswa
            $notif_sql = "SELECT rb.*, rb.status as bimbingan_status, rb.tanggal as bimbingan_tanggal
                          FROM riwayat_bimbingan rb 
                          JOIN bimbingan b ON rb.bimbingan_id = b.id 
                          WHERE b.mahasiswa_id = ? 
                          AND rb.status IN ('disetujui', 'revisi')
                          ORDER BY rb.created_at DESC LIMIT 5";
            $notif_stmt = $conn->prepare($notif_sql);
            $notif_stmt->bind_param("i", $mahasiswa_id);
            $notif_stmt->execute();
            $notif_result = $notif_stmt->get_result();
            
            while ($notif = $notif_result->fetch_assoc()) {
                $notifications[] = [
                    'title' => $notif['bimbingan_status'] == 'disetujui' ? 'Bimbingan Disetujui' : 'Revisi Diperlukan',
                    'message' => 'Bimbingan tanggal ' . date('d M Y', strtotime($notif['bimbingan_tanggal'])) . ' telah di-review.',
                    'time' => $notif['created_at'],
                    'type' => $notif['bimbingan_status'] == 'disetujui' ? 'success' : 'warning'
                ];
            }
        }
    } elseif ($role == 'dosen') {
        $dsn_stmt = $conn->prepare("SELECT id FROM dosen WHERE user_id = ?");
        $dsn_stmt->bind_param("i", $user_id);
        $dsn_stmt->execute();
        $dsn_res = $dsn_stmt->get_result();
        if ($dsn_row = $dsn_res->fetch_assoc()) {
            $dosen_id = $dsn_row['id'];
            
            // Count pending validations
            $pending_sql = "SELECT COUNT(*) as total FROM riwayat_bimbingan rb 
                            JOIN bimbingan b ON rb.bimbingan_id = b.id 
                            JOIN mahasiswa m ON b.mahasiswa_id = m.id 
                            WHERE (m.dosen_pembimbing_1_id = ? OR m.dosen_pembimbing_2_id = ?) 
                            AND rb.status = 'menunggu'";
            $pending_stmt = $conn->prepare($pending_sql);
            $pending_stmt->bind_param("ii", $dosen_id, $dosen_id);
            $pending_stmt->execute();
            $pending_count = $pending_stmt->get_result()->fetch_assoc()['total'];
            
            if ($pending_count > 0) {
                $notifications[] = [
                    'title' => 'Menunggu Validasi',
                    'message' => $pending_count . ' bimbingan menunggu persetujuan Anda.',
                    'time' => date('Y-m-d H:i:s'),
                    'type' => 'warning'
                ];
            }
        }
    } elseif ($role == 'kaprodi') {
        // Check pending title submissions
        $pending_titles = $conn->query("SELECT COUNT(*) as total FROM mahasiswa WHERE status_judul = 'pengajuan'")->fetch_assoc()['total'];
        if ($pending_titles > 0) {
            $notifications[] = [
                'title' => 'Pengajuan Judul Baru',
                'message' => $pending_titles . ' judul menunggu persetujuan.',
                'time' => date('Y-m-d H:i:s'),
                'type' => 'info'
            ];
        }
        
        // Check students needing pembimbing
        $need_pembimbing = $conn->query("SELECT COUNT(*) as total FROM mahasiswa WHERE status_judul = 'disetujui' AND dosen_pembimbing_1_id IS NULL")->fetch_assoc()['total'];
        if ($need_pembimbing > 0) {
            $notifications[] = [
                'title' => 'Penetapan Pembimbing',
                'message' => $need_pembimbing . ' mahasiswa membutuhkan pembimbing.',
                'time' => date('Y-m-d H:i:s'),
                'type' => 'warning'
            ];
        }
    }
    
    $unread_count = count($notifications);
}

// Get initials for avatar placeholder
$initials = '';
if (isset($_SESSION['nama_lengkap'])) {
    $names = explode(' ', $_SESSION['nama_lengkap']);
    $initials = strtoupper(substr($names[0], 0, 1));
    if (count($names) > 1) {
        $initials .= strtoupper(substr($names[count($names)-1], 0, 1));
    }
}
?>
<header class="top-header">
    <div style="display: flex; align-items: center; gap: 1rem;">
        <button type="button" class="toggle-sidebar-btn" id="toggleSidebarBtn" aria-label="Toggle sidebar">
            <i class="fas fa-bars"></i>
        </button>
        <div class="search-bar">
            <input type="text" placeholder="Cari data...">
        </div>
    </div>
    
    <div class="header-actions">
        <!-- Notification -->
        <div class="dropdown">
            <button type="button" class="dropdown-toggle notification-btn" onclick="toggleDropdown(this)" aria-label="Notifications">
                <i class="far fa-bell"></i>
                <?php if ($unread_count > 0): ?>
                <span class="notification-badge"><?= $unread_count > 9 ? '9+' : $unread_count ?></span>
                <?php endif; ?>
            </button>
            <div class="dropdown-menu">
                <div class="dropdown-header"><h6>Notifikasi</h6></div>
                <?php if (count($notifications) > 0): ?>
                    <?php foreach ($notifications as $notif): ?>
                    <div class="notification-item <?= isset($notif['unread']) && $notif['unread'] ? 'unread' : '' ?>">
                        <div class="notification-title">
                            <?php if ($notif['type'] == 'success'): ?>
                                <i class="fas fa-check-circle" style="color: var(--success-text); margin-right: 0.5rem;"></i>
                            <?php elseif ($notif['type'] == 'warning'): ?>
                                <i class="fas fa-exclamation-circle" style="color: var(--warning-text); margin-right: 0.5rem;"></i>
                            <?php else: ?>
                                <i class="fas fa-info-circle" style="color: var(--primary-color); margin-right: 0.5rem;"></i>
                            <?php endif; ?>
                            <?= htmlspecialchars($notif['title']) ?>
                        </div>
                        <div class="notification-text"><?= htmlspecialchars($notif['message']) ?></div>
                        <div class="notification-time"><?= date('d M Y, H:i', strtotime($notif['time'])) ?></div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="notification-item">
                        <div class="notification-text" style="text-align: center; padding: 1rem;">
                            <i class="fas fa-bell-slash" style="font-size: 1.5rem; color: var(--text-muted); display: block; margin-bottom: 0.5rem;"></i>
                            Tidak ada notifikasi baru
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- User Profile -->
        <div class="dropdown">
            <div class="dropdown-toggle user-profile" onclick="toggleDropdown(this)" style="cursor: pointer;">
                <div class="avatar" style="overflow: hidden;">
                    <?php if ($header_avatar): ?>
                        <img src="<?= $header_avatar ?>?v=<?= time() ?>" alt="User">
                    <?php else: ?>
                        <?= $initials ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="dropdown-menu">
                <div class="dropdown-header">
                    <?php 
                        $header_name = $_SESSION['nama_lengkap'] ?? 'User';
                        $header_prefix = '';
                        if (in_array($_SESSION['role'] ?? '', ['admin', 'dosen', 'kaprodi'])) {
                            $header_prefix = (($_SESSION['jenis_kelamin'] ?? 'L') == 'P') ? 'Bu ' : 'Pak ';
                        }
                    ?>
                    <h6><?= $header_prefix . $header_name ?></h6>
                    <small style="color: var(--text-muted); text-transform: capitalize;"><?= $_SESSION['role'] ?? '' ?></small>
                </div>
                <div class="dropdown-divider"></div>
                <a href="profil.php" class="dropdown-item"><i class="far fa-user"></i> Edit Profil</a>
                <a href="logout.php" class="dropdown-item" style="color: var(--danger-text);"><i class="fas fa-power-off"></i> Keluar</a>
            </div>
        </div>
    </div>
</header>

<!-- Load main JavaScript -->
<script src="assets/js/script.js"></script>
