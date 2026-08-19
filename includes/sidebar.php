<?php
$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? '';
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div style="width: 36px; height: 36px; background: linear-gradient(135deg, #4f46e5, #7c3aed); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white; flex-shrink: 0;">
            <i class="fas fa-graduation-cap"></i>
        </div>
        <a href="dashboard.php" class="brand-logo">SI Rekap Bimbingan</a>
        <!-- Close button for mobile -->
        <button type="button" class="sidebar-close-btn" id="closeSidebarBtn" aria-label="Close sidebar">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <ul class="nav-menu">
        <li class="nav-header">Menu Utama</li>
        <li class="nav-item">
            <a href="dashboard.php" class="nav-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i> Beranda
            </a>
        </li>
        
        <?php if ($role == 'admin'): ?>
        <li class="nav-header">Data Master</li>
        <li class="nav-item">
            <a href="data_dosen.php" class="nav-link <?= $current_page == 'data_dosen.php' ? 'active' : '' ?>">
                <i class="fas fa-chalkboard-teacher"></i> Data Dosen
            </a>
        </li>
        <li class="nav-item">
            <a href="data_mahasiswa.php" class="nav-link <?= $current_page == 'data_mahasiswa.php' ? 'active' : '' ?>">
                <i class="fas fa-user-graduate"></i> Data Mahasiswa
            </a>
        </li>

        <li class="nav-header">Administrasi</li>
        <li class="nav-item">
            <a href="penjadwalan_sidang.php" class="nav-link <?= $current_page == 'penjadwalan_sidang.php' ? 'active' : '' ?>">
                <i class="fas fa-calendar-alt"></i> Penjadwalan Sidang
            </a>
        </li>
        <li class="nav-item">
            <a href="rekap_bimbingan.php" class="nav-link <?= $current_page == 'rekap_bimbingan.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i> Rekap Bimbingan
            </a>
        </li>
        <li class="nav-item">
            <a href="cetak_arsip.php" class="nav-link <?= $current_page == 'cetak_arsip.php' ? 'active' : '' ?>">
                <i class="fas fa-print"></i> Cetak & Arsip
            </a>
        </li>
        <?php endif; ?>

        <!-- MENU KAPRODI -->
        <?php if ($role == 'kaprodi'): ?>
        <li class="nav-header">Akademik</li>
        <li class="nav-item">
            <a href="data_dosen.php" class="nav-link <?= $current_page == 'data_dosen.php' ? 'active' : '' ?>">
                <i class="fas fa-chalkboard-teacher"></i> Data Dosen
            </a>
        </li>
        <li class="nav-item">
            <a href="pengajuan_judul.php" class="nav-link <?= $current_page == 'pengajuan_judul.php' ? 'active' : '' ?>">
                <i class="fas fa-file-signature"></i> Persetujuan Judul
            </a>
        </li>
        <li class="nav-item">
            <a href="penetapan_pembimbing.php" class="nav-link <?= $current_page == 'penetapan_pembimbing.php' ? 'active' : '' ?>">
                <i class="fas fa-user-check"></i> Penetapan Pembimbing
            </a>
        </li>
        <li class="nav-item">
            <a href="penetapan_penguji.php" class="nav-link <?= $current_page == 'penetapan_penguji.php' ? 'active' : '' ?>">
                <i class="fas fa-gavel"></i> Penetapan Penguji
            </a>
        </li>
        <li class="nav-item">
            <a href="monitoring_bimbingan.php" class="nav-link <?= $current_page == 'monitoring_bimbingan.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i> Monitoring Bimbingan
            </a>
        </li>
        <?php endif; ?>

        <!-- MENU DOSEN -->
        <?php if ($role == 'dosen'): ?>
        <li class="nav-header">Bimbingan</li>
        <li class="nav-item">
            <a href="mahasiswa_bimbingan.php" class="nav-link <?= $current_page == 'mahasiswa_bimbingan.php' ? 'active' : '' ?>">
                <i class="fas fa-users"></i> Daftar Mahasiswa
            </a>
        </li>
        <li class="nav-item">
            <a href="validasi_bimbingan.php" class="nav-link <?= $current_page == 'validasi_bimbingan.php' ? 'active' : '' ?>">
                <i class="fas fa-check-circle"></i> Validasi Bimbingan
            </a>
        </li>
        <li class="nav-item">
            <a href="riwayat_bimbingan_dosen.php" class="nav-link <?= $current_page == 'riwayat_bimbingan_dosen.php' ? 'active' : '' ?>">
                <i class="fas fa-history"></i> Riwayat Bimbingan
            </a>
        </li>
        <li class="nav-item">
            <a href="jadwal_bimbingan.php" class="nav-link <?= $current_page == 'jadwal_bimbingan.php' ? 'active' : '' ?>">
                <i class="fas fa-clock"></i> Jadwal Saya
            </a>
        </li>
        <?php endif; ?>

        <!-- MENU MAHASISWA -->
        <?php if ($role == 'mahasiswa'): ?>
        <li class="nav-header">Skripsi</li>
        <li class="nav-item">
            <a href="pengajuan_judul.php" class="nav-link <?= $current_page == 'pengajuan_judul.php' ? 'active' : '' ?>">
                <i class="fas fa-file-alt"></i> Pengajuan Judul
            </a>
        </li>
        <li class="nav-item">
            <a href="jadwal_bimbingan.php" class="nav-link <?= $current_page == 'jadwal_bimbingan.php' ? 'active' : '' ?>">
                <i class="fas fa-calendar-check"></i> Jadwal & Booking
            </a>
        </li>
        <li class="nav-item">
            <a href="pengajuan_bimbingan.php" class="nav-link <?= $current_page == 'pengajuan_bimbingan.php' ? 'active' : '' ?>">
                <i class="fas fa-edit"></i> Pengajuan Bimbingan
            </a>
        </li>
        <li class="nav-item">
            <a href="riwayat_bimbingan.php" class="nav-link <?= $current_page == 'riwayat_bimbingan.php' ? 'active' : '' ?>">
                <i class="fas fa-history"></i> Riwayat Bimbingan
            </a>
        </li>
        <li class="nav-item">
            <a href="status_sidang.php" class="nav-link <?= $current_page == 'status_sidang.php' ? 'active' : '' ?>">
                <i class="fas fa-graduation-cap"></i> Status Kelayakan
            </a>
        </li>
        <?php endif; ?>

        <li class="nav-header">Pengaturan</li>
        <li class="nav-item">
            <a href="profil.php" class="nav-link <?= $current_page == 'profil.php' ? 'active' : '' ?>">
                <i class="fas fa-user-circle"></i> Profil Saya
            </a>
        </li>
        <li class="nav-item">
            <a href="logout.php" class="nav-link" style="color: #ef4444;">
                <i class="fas fa-sign-out-alt"></i> Keluar
            </a>
        </li>
    </ul>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<style>
/* Sidebar Close Button */
.sidebar-close-btn {
    display: none;
    background: none;
    border: none;
    color: #94a3b8;
    font-size: 1.25rem;
    cursor: pointer;
    padding: 0.5rem;
    margin-left: auto;
    transition: all 0.3s ease;
    -webkit-tap-highlight-color: transparent;
}

.sidebar-close-btn:hover,
.sidebar-close-btn:active {
    color: #ef4444;
}

@media (max-width: 992px) {
    .sidebar-close-btn {
        display: flex;
        align-items: center;
        justify-content: center;
    }
}
</style>
