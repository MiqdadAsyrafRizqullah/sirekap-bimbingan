<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$success = "";
$error = "";

// Get students with supervisors for SK Pembimbing
$students_with_pembimbing = $conn->query("
    SELECT m.id, m.nim, m.nama, m.judul_skripsi,
           d1.nama as pembimbing1, d2.nama as pembimbing2
    FROM mahasiswa m
    LEFT JOIN dosen d1 ON m.dosen_pembimbing_1_id = d1.id
    LEFT JOIN dosen d2 ON m.dosen_pembimbing_2_id = d2.id
    WHERE m.dosen_pembimbing_1_id IS NOT NULL
    ORDER BY m.nama ASC
");

if (!$students_with_pembimbing) {
    echo "Error SK Query: " . $conn->error;
    exit;
}

// Get students who have completed sidang
$students_sidang = $conn->query("
    SELECT s.*, m.nim, m.nama, m.judul_skripsi,
           d1.nama as penguji1, d2.nama as penguji2
    FROM sidang s
    JOIN mahasiswa m ON s.mahasiswa_id = m.id
    LEFT JOIN dosen d1 ON s.dosen_penguji_1_id = d1.id
    LEFT JOIN dosen d2 ON s.dosen_penguji_2_id = d2.id
    WHERE s.status = 'selesai'
    ORDER BY s.tanggal DESC
");

if (!$students_sidang) {
    echo "Error BA Query: " . $conn->error;
    exit;
}

// Count documents
$total_sk = $students_with_pembimbing->num_rows;
$total_ba = $students_sidang->num_rows;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Cetak & Arsip - SI Rekap Bimbingan</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .print-content {
            display: none;
        }
        
        @media print {
            body * {
                visibility: hidden;
            }
            .print-content, .print-content * {
                visibility: visible;
            }
            .print-content {
                display: block;
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                padding: 2rem;
            }
            .no-print {
                display: none !important;
            }
        }
        
        .document-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            margin-bottom: 1.5rem;
        }
        
        .document-card h4 {
            margin-bottom: 1rem;
            color: var(--text-main);
        }
        
        .document-list {
            max-height: 300px;
            overflow-y: auto;
        }
        
        .document-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .document-item:last-child {
            border-bottom: none;
        }
        
        .document-info h5 {
            font-size: 0.95rem;
            margin-bottom: 0.25rem;
        }
        
        .document-info p {
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        
        /* Print Document Styles */
        .print-document {
            font-family: 'Times New Roman', Times, serif;
            padding: 2rem;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .print-document .header {
            text-align: center;
            border-bottom: 3px solid #000;
            padding-bottom: 1rem;
            margin-bottom: 2rem;
        }
        
        .print-document .header h2 {
            margin: 0;
            font-size: 1.2rem;
        }
        
        .print-document .header h3 {
            margin: 0.5rem 0;
            font-size: 1rem;
        }
        
        .print-document .title {
            text-align: center;
            margin: 2rem 0;
        }
        
        .print-document .title h1 {
            font-size: 1.3rem;
            text-decoration: underline;
        }
        
        .print-document .content {
            line-height: 1.8;
            text-align: justify;
        }
        
        .print-document table {
            width: 100%;
            margin: 1rem 0;
        }
        
        .print-document table td {
            padding: 0.25rem 0;
            vertical-align: top;
        }
        
        .print-document .signature {
            margin-top: 3rem;
            text-align: right;
        }
        
        .print-document .signature .sign-area {
            display: inline-block;
            text-align: center;
            min-width: 200px;
        }
        
        .print-document .signature .sign-space {
            height: 80px;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="hero-section">
            <h1 class="hero-title">Cetak & Arsip Dokumen</h1>
            <p style="color: var(--text-muted);">Pusat pencetakan dokumen resmi skripsi.</p>
        </div>

        <div class="content-wrapper">
            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div>
                        <div class="stat-label">SK Pembimbing</div>
                        <div class="stat-value"><?= $total_sk ?></div>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.5rem;">Dokumen tersedia</p>
                    </div>
                    <div class="stat-icon" style="background-color: #e0e7ff; color: #4f46e5;">
                        <i class="fas fa-file-contract"></i>
                    </div>
                </div>
                <div class="stat-card">
                    <div>
                        <div class="stat-label">Berita Acara</div>
                        <div class="stat-value"><?= $total_ba ?></div>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.5rem;">Sidang selesai</p>
                    </div>
                    <div class="stat-icon" style="background-color: #dcfce7; color: #15803d;">
                        <i class="fas fa-clipboard-check"></i>
                    </div>
                </div>
            </div>

            <!-- Tables Section -->
            <div class="row">
                <!-- Tabel SK Pembimbing -->
                <div class="col-12" style="margin-bottom: 2rem;">
                    <div class="card" style="background: var(--white); padding: 1.5rem; border-radius: var(--radius-lg); box-shadow: var(--shadow-sm);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                            <h4 style="margin: 0;"><i class="fas fa-file-contract" style="color: var(--primary-color); margin-right: 0.5rem;"></i> Daftar SK Penetapan Pembimbing</h4>
                            <div class="search-box">
                                <input type="text" id="searchSK" placeholder="Cari mahasiswa..." style="padding: 0.5rem 1rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.9rem;">
                            </div>
                        </div>
                        
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th width="5%">No</th>
                                        <th width="30%">Mahasiswa</th>
                                        <th width="40%">Dosen Pembimbing</th>
                                        <th width="15%">Status Judul</th>
                                        <th width="10%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $students_with_pembimbing->data_seek(0);
                                    if ($students_with_pembimbing->num_rows > 0): 
                                        $no = 1;
                                        while($row = $students_with_pembimbing->fetch_assoc()): 
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <div style="font-weight: 600;"><?= htmlspecialchars($row['nama']) ?></div>
                                            <div style="font-size: 0.8rem; color: var(--text-muted);"><?= htmlspecialchars($row['nim']) ?></div>
                                        </td>
                                        <td>
                                            <div style="font-size: 0.9rem;">
                                                <span style="display: inline-block; width: 20px; color: var(--primary-color);">1.</span> <?= htmlspecialchars($row['pembimbing1']) ?>
                                            </div>
                                            <div style="font-size: 0.9rem;">
                                                <span style="display: inline-block; width: 20px; color: var(--primary-color);">2.</span> <?= htmlspecialchars($row['pembimbing2'] ?? '-') ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status-badge status-success">Aktif</span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="printSK(<?= $row['id'] ?>, '<?= htmlspecialchars($row['nim']) ?>', '<?= htmlspecialchars($row['nama']) ?>', '<?= htmlspecialchars($row['judul_skripsi'] ?? '-') ?>', '<?= htmlspecialchars($row['pembimbing1']) ?>', '<?= htmlspecialchars($row['pembimbing2'] ?? '-') ?>')" title="Cetak SK">
                                                <i class="fas fa-print"></i> Cetak
                                            </button>
                                        </td>
                                    </tr>
                                    <?php 
                                        endwhile;
                                    else: 
                                    ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                            Belum ada data mahasiswa dengan pembimbing.
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Tabel Berita Acara -->
                <div class="col-12">
                    <div class="card" style="background: var(--white); padding: 1.5rem; border-radius: var(--radius-lg); box-shadow: var(--shadow-sm);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                            <h4 style="margin: 0;"><i class="fas fa-clipboard-check" style="color: #15803d; margin-right: 0.5rem;"></i> Daftar Berita Acara Sidang</h4>
                            <div class="search-box">
                                <input type="text" id="searchBA" placeholder="Cari data sidang..." style="padding: 0.5rem 1rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.9rem;">
                            </div>
                        </div>
                        
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th width="5%">No</th>
                                        <th width="25%">Mahasiswa</th>
                                        <th width="15%">Tanggal Sidang</th>
                                        <th width="35%">Dosen Penguji</th>
                                        <th width="10%">Status</th>
                                        <th width="10%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $students_sidang->data_seek(0);
                                    if ($students_sidang->num_rows > 0): 
                                        $no = 1;
                                        while($row = $students_sidang->fetch_assoc()): 
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <div style="font-weight: 600;"><?= htmlspecialchars($row['nama']) ?></div>
                                            <div style="font-size: 0.8rem; color: var(--text-muted);"><?= htmlspecialchars($row['nim']) ?></div>
                                        </td>
                                        <td>
                                            <?= date('d M Y', strtotime($row['tanggal'])) ?>
                                            <div style="font-size: 0.8rem; color: var(--text-muted);"><?= date('H:i', strtotime($row['jam_mulai'])) ?> WIB</div>
                                        </td>
                                        <td>
                                            <div style="font-size: 0.9rem;">
                                                <span style="display: inline-block; width: 20px; color: var(--primary-color);">1.</span> <?= htmlspecialchars($row['penguji1'] ?? '-') ?>
                                            </div>
                                            <div style="font-size: 0.9rem;">
                                                <span style="display: inline-block; width: 20px; color: var(--primary-color);">2.</span> <?= htmlspecialchars($row['penguji2'] ?? '-') ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status-badge status-success">Selesai</span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="printBA(<?= $row['id'] ?>, '<?= htmlspecialchars($row['nim']) ?>', '<?= htmlspecialchars($row['nama']) ?>', '<?= htmlspecialchars($row['judul_skripsi'] ?? '-') ?>', '<?= date('d F Y', strtotime($row['tanggal'])) ?>', '<?= htmlspecialchars($row['penguji1'] ?? '-') ?>', '<?= htmlspecialchars($row['penguji2'] ?? '-') ?>')" title="Cetak Berita Acara">
                                                <i class="fas fa-print"></i> Cetak
                                            </button>
                                        </td>
                                    </tr>
                                    <?php 
                                        endwhile;
                                    else: 
                                    ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                            Belum ada data sidang yang selesai.
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Print Section -->
            <div class="table-container" style="margin-top: 1.5rem;">
                <div class="section-header">
                    <h3>Panduan Cetak Dokumen</h3>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; padding: 1rem;">
                    <div style="text-align: center;">
                        <div style="width: 60px; height: 60px; background: var(--primary-light); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; color: var(--primary-color); font-size: 1.5rem;">
                            <i class="fas fa-mouse-pointer"></i>
                        </div>
                        <h4 style="margin-bottom: 0.5rem;">1. Pilih Dokumen</h4>
                        <p style="font-size: 0.875rem; color: var(--text-muted);">Klik tombol cetak pada dokumen yang ingin dicetak</p>
                    </div>
                    <div style="text-align: center;">
                        <div style="width: 60px; height: 60px; background: var(--success-bg); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; color: var(--success-text); font-size: 1.5rem;">
                            <i class="fas fa-eye"></i>
                        </div>
                        <h4 style="margin-bottom: 0.5rem;">2. Preview</h4>
                        <p style="font-size: 0.875rem; color: var(--text-muted);">Dokumen akan ditampilkan dalam format siap cetak</p>
                    </div>
                    <div style="text-align: center;">
                        <div style="width: 60px; height: 60px; background: var(--warning-bg); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; color: var(--warning-text); font-size: 1.5rem;">
                            <i class="fas fa-print"></i>
                        </div>
                        <h4 style="margin-bottom: 0.5rem;">3. Cetak</h4>
                        <p style="font-size: 0.875rem; color: var(--text-muted);">Klik Ctrl+P atau Cmd+P untuk mencetak</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Print Container -->
    <div id="printContainer" class="print-content"></div>

    <script src="assets/js/script.js"></script>
    <script>
    function printSK(id, nim, nama, judul, pembimbing1, pembimbing2) {
        var today = new Date();
        var dateStr = today.getDate() + ' ' + ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][today.getMonth()] + ' ' + today.getFullYear();
        var skNumber = 'SK/' + today.getFullYear() + '/' + String(today.getMonth()+1).padStart(2,'0') + '/' + String(id).padStart(3,'0');
        
        var content = `
            <div class="print-document">
                <div class="header">
                    <h2>KEMENTERIAN PENDIDIKAN, KEBUDAYAAN, RISET DAN TEKNOLOGI</h2>
                    <h3>UNIVERSITAS XYZ</h3>
                    <h3>FAKULTAS TEKNIK</h3>
                    <p>Jl. Pendidikan No. 1, Kota ABC 12345</p>
                </div>
                
                <div class="title">
                    <h1>SURAT KEPUTUSAN</h1>
                    <p>Nomor: ${skNumber}</p>
                    <p><strong>TENTANG</strong></p>
                    <p><strong>PENETAPAN DOSEN PEMBIMBING SKRIPSI</strong></p>
                </div>
                
                <div class="content">
                    <p><strong>DEKAN FAKULTAS TEKNIK UNIVERSITAS XYZ</strong></p>
                    <br>
                    <p>Menimbang:</p>
                    <ol style="margin-left: 2rem;">
                        <li>Bahwa dalam rangka pelaksanaan Tri Dharma Perguruan Tinggi di bidang pendidikan dan penelitian;</li>
                        <li>Bahwa mahasiswa yang bersangkutan telah memenuhi syarat untuk melaksanakan skripsi;</li>
                    </ol>
                    <br>
                    <p>Mengingat:</p>
                    <ol style="margin-left: 2rem;">
                        <li>Undang-Undang Nomor 20 Tahun 2003 tentang Sistem Pendidikan Nasional;</li>
                        <li>Peraturan Akademik Universitas XYZ;</li>
                    </ol>
                    <br>
                    <p style="text-align: center;"><strong>MEMUTUSKAN</strong></p>
                    <br>
                    <p>Menetapkan Dosen Pembimbing Skripsi untuk:</p>
                    <table>
                        <tr><td width="150">Nama</td><td width="20">:</td><td><strong>${nama}</strong></td></tr>
                        <tr><td>NIM</td><td>:</td><td>${nim}</td></tr>
                        <tr><td>Judul Skripsi</td><td>:</td><td>${judul}</td></tr>
                    </table>
                    <br>
                    <p>Dengan susunan Dosen Pembimbing sebagai berikut:</p>
                    <table>
                        <tr><td width="150">Pembimbing I</td><td width="20">:</td><td><strong>${pembimbing1}</strong></td></tr>
                        <tr><td>Pembimbing II</td><td>:</td><td><strong>${pembimbing2}</strong></td></tr>
                    </table>
                    <br>
                    <p>Demikian Surat Keputusan ini dibuat untuk dilaksanakan sebagaimana mestinya.</p>
                </div>
                
                <div class="signature">
                    <div class="sign-area">
                        <p>Ditetapkan di: Kota ABC</p>
                        <p>Pada tanggal: ${dateStr}</p>
                        <p>Dekan,</p>
                        <div class="sign-space"></div>
                        <p><strong><u>Dr. Nama Dekan, M.T.</u></strong></p>
                        <p>NIP. 19xxxxxxxxxxxxxx</p>
                    </div>
                </div>
            </div>
        `;
        
        document.getElementById('printContainer').innerHTML = content;
        window.print();
    }
    
    function printBA(id, nim, nama, judul, tanggal, penguji1, penguji2) {
        var today = new Date();
        var dateStr = today.getDate() + ' ' + ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][today.getMonth()] + ' ' + today.getFullYear();
        var baNumber = 'BA/' + today.getFullYear() + '/' + String(today.getMonth()+1).padStart(2,'0') + '/' + String(id).padStart(3,'0');
        
        var content = `
            <div class="print-document">
                <div class="header">
                    <h2>KEMENTERIAN PENDIDIKAN, KEBUDAYAAN, RISET DAN TEKNOLOGI</h2>
                    <h3>UNIVERSITAS XYZ</h3>
                    <h3>FAKULTAS TEKNIK</h3>
                    <p>Jl. Pendidikan No. 1, Kota ABC 12345</p>
                </div>
                
                <div class="title">
                    <h1>BERITA ACARA SIDANG SKRIPSI</h1>
                    <p>Nomor: ${baNumber}</p>
                </div>
                
                <div class="content">
                    <p>Pada hari ini, ${tanggal}, telah dilaksanakan Sidang Skripsi untuk:</p>
                    <br>
                    <table>
                        <tr><td width="150">Nama</td><td width="20">:</td><td><strong>${nama}</strong></td></tr>
                        <tr><td>NIM</td><td>:</td><td>${nim}</td></tr>
                        <tr><td>Judul Skripsi</td><td>:</td><td>${judul}</td></tr>
                    </table>
                    <br>
                    <p>Dengan susunan Tim Penguji sebagai berikut:</p>
                    <table>
                        <tr><td width="150">Penguji I</td><td width="20">:</td><td><strong>${penguji1}</strong></td></tr>
                        <tr><td>Penguji II</td><td>:</td><td><strong>${penguji2}</strong></td></tr>
                    </table>
                    <br>
                    <p><strong>HASIL SIDANG:</strong></p>
                    <table border="1" cellpadding="10" style="border-collapse: collapse; width: 100%; margin-top: 1rem;">
                        <tr>
                            <td width="50%" style="text-align: center;">
                                <p>☐ LULUS</p>
                            </td>
                            <td width="50%" style="text-align: center;">
                                <p>☐ LULUS DENGAN REVISI</p>
                            </td>
                        </tr>
                        <tr>
                            <td style="text-align: center;">
                                <p>☐ TIDAK LULUS</p>
                            </td>
                            <td style="text-align: center;">
                                <p>☐ MENGULANG SIDANG</p>
                            </td>
                        </tr>
                    </table>
                    <br>
                    <p><strong>Catatan:</strong></p>
                    <p style="border-bottom: 1px solid #000; min-height: 20px;"></p>
                    <p style="border-bottom: 1px solid #000; min-height: 20px;"></p>
                    <p style="border-bottom: 1px solid #000; min-height: 20px;"></p>
                    <br>
                    <p>Demikian berita acara ini dibuat dengan sebenarnya.</p>
                </div>
                
                <div style="display: flex; justify-content: space-between; margin-top: 3rem;">
                    <div style="text-align: center; width: 45%;">
                        <p>Penguji I,</p>
                        <div style="height: 80px;"></div>
                        <p><strong><u>${penguji1}</u></strong></p>
                    </div>
                    <div style="text-align: center; width: 45%;">
                        <p>Penguji II,</p>
                        <div style="height: 80px;"></div>
                        <p><strong><u>${penguji2}</u></strong></p>
                    </div>
                </div>
                
                <div style="text-align: center; margin-top: 2rem;">
                    <p>Mengetahui,</p>
                    <p>Ketua Program Studi</p>
                    <div style="height: 80px;"></div>
                    <p><strong><u>Dr. Nama Kaprodi, M.Kom.</u></strong></p>
                    <p>NIP. 19xxxxxxxxxxxxxx</p>
                </div>
            </div>
        `;
        
        document.getElementById('printContainer').innerHTML = content;
        window.print();
    }
    </script>
</body>
</html>
