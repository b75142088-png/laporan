<?php
session_start();

// 1. KONEKSI DATABASE
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'rehabilitasi_rs';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

if (!function_exists('h')) {
    function h($s) {
        return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
    }
}

$base_url = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');

// ==========================================
// 2. ROUTER & LOGIKA
// ==========================================

// Ambil parameter
$action       = $_GET['action'] ?? '';
$filter_regno = $_GET['regno'] ?? '';
$filter_norm  = $_GET['no_rm'] ?? '';
$filter_nama  = $_GET['nama'] ?? '';
$filter_tgl   = $_GET['tgl_lahir'] ?? '';
$keyword      = $_GET['keyword'] ?? ''; // Parameter Pencarian Umum
$hapus_id     = $_GET['hapus'] ?? '';

// --- LOGIKA 1: HAPUS DATA ---
if (!empty($hapus_id)) {
    try {
        $stmt = $pdo->prepare("DELETE FROM program_terapi WHERE id = :id");
        $stmt->execute([':id' => $hapus_id]);
        $_SESSION['notif'] = "Data berhasil dihapus!";
        header("Location: view_terapi.php");
        exit;
    } catch (PDOException $e) {
        $_SESSION['notif'] = "Error hapus: " . $e->getMessage();
    }
}

// --- LOGIKA 2: TAMPILKAN DETAIL (Hanya jika tombol 'Tampil' diklik) ---
if ($action === 'view' && !empty($filter_regno)) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM program_terapi WHERE regno = :regno");
        $stmt->execute([':regno' => $filter_regno]);
        $data = $stmt->fetch();
        
        if ($data) {
            showDetailPage($data, $base_url);
            exit;
        } else {
            $_SESSION['notif'] = "Data detail tidak ditemukan!";
        }
    } catch (PDOException $e) {
        $_SESSION['notif'] = "Error: " . $e->getMessage();
    }
}

// --- LOGIKA 3: FILTER TABEL (Pencarian Kombinasi) ---
try {
    $sql = "SELECT id, no_rm, nama_pasien, tgl_lahir, alamat, regno FROM program_terapi WHERE 1=1";
    $params = [];

    // A. Filter URL Spesifik (Strict)
    if (!empty($filter_regno)) {
        $sql .= " AND regno = :regno";
        $params[':regno'] = $filter_regno;
    }
    if (!empty($filter_norm)) {
        $sql .= " AND no_rm LIKE :norm";
        $params[':norm'] = "%$filter_norm%";
    }
    if (!empty($filter_nama)) {
        $sql .= " AND nama_pasien LIKE :nama";
        $params[':nama'] = "%$filter_nama%";
    }
    if (!empty($filter_tgl)) {
        $sql .= " AND tgl_lahir LIKE :tgl";
        $params[':tgl'] = "%$filter_tgl%";
    }

    // B. Filter Kotak Pencarian (Universal)
    if (!empty($keyword)) {
        $sql .= " AND (regno LIKE :key OR no_rm LIKE :key OR nama_pasien LIKE :key OR tgl_lahir LIKE :key)";
        $params[':key'] = "%$keyword%";
    }

    $sql .= " ORDER BY id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pasien = $stmt->fetchAll();

} catch (PDOException $e) {
    $pasien = [];
    $_SESSION['notif'] = "Error Database: " . $e->getMessage();
}

// ==========================================
// 3. FUNGSI VIEW (DETAIL HALAMAN CETAK)
// ==========================================
function showDetailPage($data, $base_url) {
    // Definisi Variabel Lengkap (Perbaikan di sini)
    $no_rm = h($data['no_rm']);
    $nama = h($data['nama_pasien']);
    $tgl_lahir = h($data['tgl_lahir']);
    $alamat = h($data['alamat']);
    $regno = h($data['regno']); // Variabel yang tadi error
    $subjective = h($data['subjective']);
    $objective = h($data['objective']);
    $assessment = h($data['assessment']);
    $procedure = h($data['procedure']);
    $tempat = h($data['tempat']);
    $tanggal = h($data['tanggal']);
    $dokter = h($data['dokter_nama']);
    $tim = h($data['tim_nama']);
    $dokter_sign = $data['dokter_signature'] ?? '';
    $tim_sign    = $data['tim_signature'] ?? '';
?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8" />
        <title>Program Terapi - <?= $nama ?></title>
        <style>
            body { font-family: 'Times New Roman', Times, serif; margin: 0; padding: 20px; background-color: #f5f5f5; }
            .container { max-width: 800px; margin: 0 auto; background-color: white; padding: 30px; border: 1px solid #ddd; position: relative; }
            .logo { position: absolute; width: 92%; top: 10px; left: 50%; transform: translateX(-50%); z-index: 1; }
            .subtitle { font-weight: bold; font-size: 18px; margin-bottom: 30px; }
            .form-group { display: flex; margin-bottom: 15px; align-items: flex-start; }
            .form-label { width: 250px; font-weight: bold; flex-shrink: 0; }
            .text-block { width: 100%; white-space: pre-wrap; }
            .action-buttons { text-align: center; margin: 30px 0; }
            .btn-back { background-color: #27ff59; color: black; padding: 10px 20px; border-radius: 10px; text-decoration: none; display: inline-block; cursor: pointer; }
            .signature-container { display: flex; justify-content: space-between; margin-top: 40px; }
            .signature-preview img { max-width: 100%; max-height: 80px; }
            @media print {
                body { background-color: white; padding: 0; }
                .container { border: none; box-shadow: none; width: 100%; max-width: 100%; }
                .no-print { display: none !important; }
                @page { size: auto; margin: 15mm 20mm; }
            }
        </style>
    </head>
    <body>
        <div class="container">
            <img src="<?= $base_url ?>/KOP.jpeg" alt="Logo" class="logo" onerror="this.style.display='none'" />
            <br><br><br><br><br>
            <div style="margin-top: 80px; text-align: center;">
                <h3>Lembar Program Terapi/Pendampingan/Sebelum dan Sesudah Sesi Rehabilitasi</h3>
            </div>
            
            <div class="subtitle">Identitas Pasien</div>
            <div class="form-group"><div class="form-label">Nomor Rekam Medis</div><div>: <?= $no_rm ?></div></div>
            <div class="form-group"><div class="form-label">Nama</div><div>: <?= $nama ?></div></div>
            <div class="form-group"><div class="form-label">Tanggal Lahir</div><div>: <?= $tgl_lahir ?></div></div>
            <div class="form-group"><div class="form-label">Alamat</div><div>: <?= $alamat ?></div></div>
            <div class="form-group"><div class="form-label">Regno</div><div>: <?= $regno ?></div></div>
            
            <br><br>
            <div class="form-group"><div class="form-label" style="font-style: italic;">Subjective <div class="text-block"><?= $subjective ?></div></div></div>
            <div class="form-group"><div class="form-label" style="font-style: italic;">Objective <div class="text-block"><?= $objective ?></div></div></div>
            <div class="form-group"><div class="form-label" style="font-style: italic;">Assessment <div class="text-block"><?= $assessment ?></div></div></div>
            <div class="form-group"><div class="form-label" style="font-style: italic;">Procedure <div class="text-block"><?= $procedure ?></div></div></div>
            
            <div style="margin-bottom: 2%; font-size: small; margin-top: 50px;">
                <span><?= $tempat ?>,</span> <span><?= $tanggal ?></span>
                <h3>Dokter Penanggung Jawab Pelayanan,</h3>
            </div>
            
            <div class="signature-container">
                <div style="text-align:center; width: 45%;">
                    <div class="signature-preview">
                        <?php if (!empty($dokter_sign)): ?>
                            <img src="<?= $dokter_sign ?>" alt="Tanda Tangan Dokter">
                        <?php else: ?>
                            <br><br><br>
                        <?php endif; ?>
                    </div>
                    <div style="font-weight:bold; margin-top:10px;"><?= $dokter ?></div>
                </div>
                <div style="text-align:center; width: 45%;">
                    <div class="signature-preview">
                        <?php if (!empty($tim_sign)): ?>
                            <img src="<?= $tim_sign ?>" alt="Tanda Tangan Tim">
                        <?php else: ?>
                            <br><br><br>
                        <?php endif; ?>
                    </div>
                    <div style="font-weight:bold; margin-top:10px;"><?= $tim ?></div>
                </div>
            </div>
            
            <div class="action-buttons no-print">
                <a href="javascript:history.back()" class="btn-back">KEMBALI KE DAFTAR PASIEN</a>
            </div>
        </div>
    </body>
    </html>
<?php
}
?>

<!-- ==========================================
     4. TAMPILAN TABEL (LIST VIEW)
     ========================================== -->
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pasien - Program Terapi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Times New Roman', Times, serif; background-color: #f8f9fa; padding-top: 20px; }
        .header { background-color: #0d6efd; color: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .table-container { background-color: white; border-radius: 5px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1); padding: 20px; }
        .btn-action { margin-right: 5px; }
        .table th { background-color: #e9ecef; }
        .badge-filter { background-color: #e7f1ff; color: #0d6efd; padding: 5px 10px; border-radius: 20px; font-size: 0.9em; border: 1px solid #b6d4fe; margin-bottom: 15px; display: inline-block;}
    </style>
</head>
<body>
    <div class="container">
        <div class="header text-center">
            <h2>Data Pasien Program Terapi</h2>
            <p>RSUD Sanjiwani Gianyar</p>
        </div>

        <?php if (isset($_SESSION['notif'])): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <?= $_SESSION['notif'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                <?php unset($_SESSION['notif']); ?>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between mb-3 align-items-center flex-wrap">
            <a href="terapi.php" class="btn btn-primary mb-2">
                <i class="bi bi-plus-circle"></i> Tambah Data
            </a>
            
            <!-- FORM PENCARIAN -->
            <form action="" method="GET" class="d-flex search-box mb-2" style="min-width: 300px;">
                <div class="input-group">
                    <input type="text" 
                           name="keyword" 
                           class="form-control" 
                           placeholder="Cari" 
                           value="<?= h($keyword) ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Cari
                    </button>
                </div>
            </form>
        </div>

        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nomor RM</th>
                            <th>Nama</th>
                            <th>Tgl Lahir</th>
                            <th>Regno</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($pasien) > 0): ?>
                            <?php $no = 1; ?>
                            <?php foreach ($pasien as $row): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= h($row['no_rm']) ?></td>
                                    <td><?= h($row['nama_pasien']) ?></td>
                                    <td><?= h($row['tgl_lahir']) ?></td>
                                    <td><?= h($row['regno']) ?></td>
                                    <td class="text-center">
                                        <a href="view_terapi.php?action=view&regno=<?= h($row['regno']) ?>" class="btn btn-primary btn-sm btn-action">
                                            <i class="bi bi-eye"></i> Tampil
                                        </a>
                                        <button class="btn btn-danger btn-sm btn-action" onclick="hapusData(<?= $row['id'] ?>)">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <h4 class="text-muted">Data tidak ditemukan</h4>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function hapusData(id) {
            Swal.fire({
                title: 'Yakin hapus data?',
                text: "Data yang dihapus tidak dapat dikembalikan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "?hapus=" + id;
                }
            });
        }
    </script>
</body>
</html>
