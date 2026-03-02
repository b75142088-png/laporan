<?php
session_start();

// Fungsi untuk mendapatkan base URL
function getBaseUrl()
{
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script = $_SERVER['SCRIPT_NAME'];
    $path = dirname($script);

    return $protocol . '://' . $host . $path . '/';
}

$base_url = getBaseUrl();

// Koneksi ke database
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

function h($s)
{
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

// Inisialisasi variabel
$data_ditemukan = false;
$form_data = [];

// Ambil data dari parameter URL jika ada
$nama_url = $_GET['nama'] ?? '';
$tgl_lahir_url = $_GET['tgl_lahir'] ?? '';
$no_rm_url = $_GET['no_rm'] ?? '';
$regno_url = $_GET['regno'] ?? ''; // Menggunakan regno (bukan reg_no)
$alamat_url = $_GET['alamat'] ?? '';


// Cek apakah ada parameter yang cukup untuk pencarian
if (!empty($regno_url) || (!empty($no_rm_url) && !empty($nama_url) && !empty($tgl_lahir_url))) {
    try {
        // Query untuk mencari data pasien berdasarkan kombinasi parameter
        $sql = "SELECT * FROM program_terapi WHERE ";
        $params = [];

        if (!empty($regno_url)) {
            $sql .= "regno = :regno";
            $params[':regno'] = $regno_url;
        } else {
            // Jika tidak ada regno, cari berdasarkan kombinasi no_rm, nama, dan tgl_lahir
            $sql .= "no_rm = :no_rm AND nama_pasien LIKE :nama AND tgl_lahir = :tgl_lahir";
            $params[':no_rm'] = $no_rm_url;
            $params[':nama'] = '%' . $nama_url . '%';
            $params[':tgl_lahir'] = $tgl_lahir_url;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $form_data = $stmt->fetch();

        if ($form_data) {
            $data_ditemukan = true;
        }
    } catch (PDOException $e) {
        // Handle error jika query gagal
        $_SESSION['notif'] = "Error saat mencari data: " . $e->getMessage();
    }
}

// Proses penyimpanan data ketika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Ambil data dari form
        $no_rm = $_POST['no_rm'] ?? '';
        $nama = $_POST['nama'] ?? '';
        $tgl_lahir = $_POST['tgl_lahir'] ?? '';
        $alamat = $_POST['alamat'] ?? '';
        $regno = $_POST['reg_no'] ?? ''; // Tetap reg_no di form, tapi disimpan sebagai regno di DB
        $subjective = $_POST['subjective'] ?? '';
        $objective = $_POST['objective'] ?? '';
        $assessment = $_POST['assessment'] ?? '';
        $procedure = $_POST['procedure'] ?? '';
        $tempat = $_POST['tempat'] ?? '';
        $tanggal = $_POST['tanggal'] ?? '';
        $dokter = $_POST['dokter'] ?? '';
        $tim = $_POST['tim'] ?? '';

        // AMBIL base64 langsung
        $dokter_signature = $_POST['dokter_signature'] ?? '';
        $tim_signature = $_POST['tim_signature'] ?? '';

        // Cek apakah data sudah ada (update) atau baru (insert)
        if (!empty($regno)) {
            $check_sql = "SELECT id FROM program_terapi WHERE regno = :regno";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute([':regno' => $regno]);
            $existing_data = $check_stmt->fetch();

            if ($existing_data) {
                // UPDATE data yang sudah ada
                $sql = "UPDATE program_terapi SET
                    no_rm = :no_rm,
                    nama_pasien = :nama_pasien,
                    tgl_lahir = :tgl_lahir,
                    alamat = :alamat,
                    subjective = :subjective,
                    objective = :objective,
                    assessment = :assessment,
                    `procedure` = :procedure,
                    tempat = :tempat,
                    tanggal = :tanggal,
                    dokter_nama = :dokter_nama,
                    tim_nama = :tim_nama,
                    dokter_signature = :dokter_signature,
                    tim_signature = :tim_signature,
                    updated_at = NOW()
                    WHERE regno = :regno";

                $stmt = $pdo->prepare($sql);
                $params = [
                    ':no_rm' => $no_rm,
                    ':nama_pasien' => $nama,
                    ':tgl_lahir' => $tgl_lahir,
                    ':alamat' => $alamat,
                    ':subjective' => $subjective,
                    ':objective' => $objective,
                    ':assessment' => $assessment,
                    ':procedure' => $procedure,
                    ':tempat' => $tempat,
                    ':tanggal' => $tanggal,
                    ':dokter_nama' => $dokter,
                    ':tim_nama' => $tim,
                    ':dokter_signature' => $dokter_signature,
                    ':tim_signature' => $tim_signature,
                    ':regno' => $regno
                ];

                $_SESSION['notif'] = "Data program terapi berhasil diperbarui!";
            } else {
                // INSERT data baru
                $sql = "INSERT INTO program_terapi (
                    no_rm, nama_pasien, tgl_lahir, alamat, regno,
                    subjective, objective, assessment, `procedure`,
                    tempat, tanggal, dokter_nama, tim_nama,
                    dokter_signature, tim_signature
                ) VALUES (
                    :no_rm, :nama_pasien, :tgl_lahir, :alamat, :regno,
                    :subjective, :objective, :assessment, :procedure,
                    :tempat, :tanggal, :dokter_nama, :tim_nama,
                    :dokter_signature, :tim_signature
                )";

                $stmt = $pdo->prepare($sql);
                $params = [
                    ':no_rm' => $no_rm,
                    ':nama_pasien' => $nama,
                    ':tgl_lahir' => $tgl_lahir,
                    ':alamat' => $alamat,
                    ':regno' => $regno,
                    ':subjective' => $subjective,
                    ':objective' => $objective,
                    ':assessment' => $assessment,
                    ':procedure' => $procedure,
                    ':tempat' => $tempat,
                    ':tanggal' => $tanggal,
                    ':dokter_nama' => $dokter,
                    ':tim_nama' => $tim,
                    ':dokter_signature' => $dokter_signature,
                    ':tim_signature' => $tim_signature
                ];

                $_SESSION['notif'] = "Data program terapi berhasil disimpan!";
            }

            $stmt->execute($params);
        }

        header('Location: ' . $_SERVER['PHP_SELF'] . '?regno=' . urlencode($regno));
        exit;
    } catch (PDOException $e) {
        $_SESSION['notif'] = "Error: " . $e->getMessage();
    }
}

// Variabel untuk form - prioritaskan dari POST, lalu dari database, lalu dari URL, lalu kosong
$no_rm = h($_POST['no_rm'] ?? ($data_ditemukan ? $form_data['no_rm'] : $no_rm_url) ?? '');
$nama = h($_POST['nama'] ?? ($data_ditemukan ? $form_data['nama_pasien'] : $nama_url) ?? '');
$tgl_lahir = h($_POST['tgl_lahir'] ?? ($data_ditemukan ? $form_data['tgl_lahir'] : $tgl_lahir_url) ?? '');
$alamat = h($_POST['alamat'] ?? ($data_ditemukan ? $form_data['alamat'] : $alamat_url));
$reg_no = h($_POST['reg_no'] ?? ($data_ditemukan ? $form_data['regno'] : $regno_url) ?? ''); // Perhatikan: regno di database
$subjective = h($_POST['subjective'] ?? ($data_ditemukan ? $form_data['subjective'] : '') ?? '');
$objective = h($_POST['objective'] ?? ($data_ditemukan ? $form_data['objective'] : '') ?? '');
$assessment = h($_POST['assessment'] ?? ($data_ditemukan ? $form_data['assessment'] : '') ?? '');
$procedure = h($_POST['procedure'] ?? ($data_ditemukan ? $form_data['procedure'] : '') ?? '');
$tempat = h($_POST['tempat'] ?? ($data_ditemukan ? $form_data['tempat'] : '') ?? '');
$tanggal = h($_POST['tanggal'] ?? ($data_ditemukan ? $form_data['tanggal'] : '') ?? '');
$dokter = h($_POST['dokter'] ?? ($data_ditemukan ? $form_data['dokter_nama'] : '') ?? '');
$tim = h($_POST['tim'] ?? ($data_ditemukan ? $form_data['tim_nama'] : '') ?? '');
$dokter_signature = $_POST['dokter_signature'] ?? ($data_ditemukan ? $form_data['dokter_signature'] : '') ?? '';
$tim_signature = $_POST['tim_signature'] ?? ($data_ditemukan ? $form_data['tim_signature'] : '') ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <title>Program Terapi</title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            padding: 30px;
            border: 1px solid #ddd;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .logo {
            position: absolute;
            width: 92%;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
        }

        .info {
            font-size: 14px;
            margin-top: 10px;
        }

        hr {
            border: 1px solid #000;
            margin: 20px 0;
        }

        .subtitle {
            font-weight: bold;
            font-size: 18px;
            margin-bottom: 30px;
        }

        .form-group {
            display: flex;
            margin-bottom: 15px;
            align-items: center;
        }

        .form-label {
            width: 250px;
            font-weight: bold;
        }

        input[type="text"] {
            border: none;
            border-bottom: 1px solid #000;
            background: transparent;
            padding: 2px 5px;
            outline: none;
            width: 300px;
        }

        button {
            color: black;
            background-color: aqua;
            border-radius: 10px;
            margin: 30px auto 0;
            display: block;
            width: 200px;
            font-size: 18px;
            padding: 10px;
            cursor: pointer;
            border: none;
        }

        textarea {
            width: 300%;
            border: none;
            border-bottom: 1px solid #000;
        }

        /* Styling untuk signature pad - VERSI RAPI */
        .signatures-container {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            margin-bottom: 40px;
            gap: 40px;
        }

        .signature-box {
            flex: 1;
            min-width: 300px;
        }

        .signature-title {
            font-size: 14px;
            margin-bottom: 10px;
            font-weight: bold;
            text-align: center;
        }

        .signature-pad-container {
            border: 1px solid #ccc;
            border-radius: 4px;
            padding: 10px;
            background-color: #f9f9f9;
            margin-bottom: 10px;
        }

        .signature-pad {
            width: 100%;
            height: 120px;
            background-color: white;
            cursor: crosshair;
            border: 1px solid #ddd;
            border-radius: 2px;
            display: block;
        }

        .signature-buttons {
            display: flex;
            gap: 8px;
            margin-top: 8px;
            justify-content: center;
        }

        .signature-btn {
            padding: 6px 12px;
            border: 1px solid #007bff;
            background-color: #007bff;
            color: white;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
        }

        .signature-btn:hover {
            background-color: #0056b3;
            transform: translateY(-1px);
        }

        .signature-btn-clear {
            background-color: #6c757d;
            border-color: #6c757d;
        }

        .signature-btn-clear:hover {
            background-color: #545b62;
        }

        .signature-preview {
            border: 1px dashed #ccc;
            background-color: #f8f9fa;
            padding: 5px;
            margin-top: 10px;
            text-align: center;
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 3px;
        }

        .signature-preview img {
            max-width: 100%;
            max-height: 50px;
            border-radius: 2px;
        }

        .signature-input-container {
            margin-top: 10px;
            text-align: center;
        }

        .signature-input-container input {
            width: 200px;
            text-align: center;
            border: 1px solid #ddd;
            padding: 6px;
            margin-top: 5px;
            border-radius: 3px;
            font-size: 13px;
        }

        .signature-status {
            font-size: 11px;
            color: #666;
            text-align: center;
            margin-top: 5px;
            min-height: 16px;
        }

        .signature-saved {
            color: #28a745;
            font-weight: bold;
        }

        .signature-empty {
            color: #dc3545;
        }


        /* Responsive untuk mobile */
        @media (max-width: 768px) {
            .signatures-container {
                flex-direction: column;
                gap: 20px;
            }

            .signature-box {
                min-width: 100%;
            }

            .form-group {
                flex-direction: column;
                align-items: flex-start;
            }

            .form-label {
                width: 100%;
                margin-bottom: 5px;
            }

            input[type="text"] {
                width: 100%;
            }
        }

        @media print {

            .container,
            .header,
            .logo {
                margin-top: 0 !important;
                padding-top: 0 !important;
            }

            html,
            body {
                margin: 0 !important;
                padding: 0 !important;
            }

            /* Form layout lebih rapih saat print */
            .form-group {
                display: grid !important;
                grid-template-columns: 170px 1fr !important;
                column-gap: 8px !important;
                margin-bottom: 6px !important;
                align-items: start !important;
            }

            .form-label {
                font-weight: bold !important;
                padding-top: 2px !important;
            }

            /* INPUT menjadi TEXT tampilan rapi saat print */
            input[type="text"],
            input[type="date"],
            textarea {
                border: none !important;
                /* hilangkan box */
                background: transparent !important;
                /* hilangkan background */
                padding: 0 !important;
                margin: 0 !important;
                box-shadow: none !important;
                outline: none !important;
                width: 600px !important;
                display: inline !important;
                font-size: 11pt !important;
            }

            /* SIMULASI GARIS RAPI DI BAWAH TEKS */
            .form-group input[type="text"],
            .form-group textarea {
                border-bottom: 1px solid black !important;
                padding-bottom: 2px !important;
                min-width: 150px !important;
                white-space: nowrap !important;
                width: 800px !important;
            }

            /* Textarea berubah menjadi teks biasa */
            textarea {
                height: auto !important;
                overflow: visible !important;
                white-space: nowrap !important;
                /* tampilkan enter */
            }

            /* Hilangkan tombol / signature pad */
            button,
            .no-print,
            .signature-pad-container {
                display: none !important;
            }

            /* Signature tetap dicetak */
            .signatures-container {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                gap: 20px !important;
                width: 100% !important;
                margin-top: 10px !important;
                page-break-inside: avoid !important;
            }

            /* Tiap blok tanda tangan */
            .signature-box {
                text-align: center !important;
                page-break-inside: avoid !important;
            }

            /* Judul "(Tanda tangan Dokter…)" */
            .signature-title {
                font-size: 11pt !important;
                margin-bottom: 4px !important;
            }

            /* Hanya tampilkan hasil TTD, hapus canvas & tombol di print */
            .signature-pad-container,
            .signature-buttons,
            .signature-status {
                display: none !important;
            }

            /* Preview tanda tangan */
            .signature-preview {
                border: none !important;
                width: 100% !important;
                min-height: 65px !important;
                margin: 0 auto !important;
                padding: 0 !important;
                background: transparent !important;
            }

            .signature-preview img {
                max-width: 100% !important;
                max-height: 60px !important;
                margin: 0 auto !important;
                display: block !important;
            }

            .signature-input-container {
                text-align: center !important;
            }

            /* Nama penandatangan */
            .signature-input-container input {
                text-align: center !important;
                margin-top: 4px !important;
                font-size: 11pt !important;
                display: block !important;
                margin: 4px auto 0 -99px !important;
                text-align: center !important;
                border: none !important;
            }

            /* Hilangkan tombol dan canvas */
            .signature-pad-container,
            .signature-buttons,
            .signature-status {
                display: none !important;
            }

            /* Hilangkan label "(Tempat)" "(Tanggal)" */
            .print-hide {
                display: none !important;
            }

            .print-hilang {
                margin-top: -10px !important;
            }

            /* Dua elemen dalam satu baris */
            .ttd-row {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                margin: 0 !important;
                padding: 0 !important;
                margin-bottom: 10px !important;
            }

            .ttd-item {
                margin: 0 !important;
                padding: 0 !important;
            }

            /* Hilangkan border jika perlu */
            .ttd-item input {
                border: none !important;
                border-bottom: none !important;
                background: transparent !important;
                box-shadow: none !important;
                width: 70px !important;
                margin: 0 !important;
                padding: 0 !important;
                font-size: 11pt !important;
            }

            .tengah {
                margin: 0 !important;
                padding: 0 !important;
            }

            .form-group input[type="text"],
            .form-group textarea,
            .signature-input-container input {
                border-bottom: none !important;
                height: auto !important;
            }
        }

        textarea {
            /* properti standar dulu (direkomendasikan), lalu prefix vendor */
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;

            overflow: hidden !important;
            /* hilangkan scrollbar */
            resize: none !important;
            /* hilangkan icon segitiga (corner resize) */
            height: auto !important;
            min-height: 20px !important;
            white-space: pre-wrap !important;
            /* agar enter tetap tampil */
        }

        /* Hilangkan scrollbar khusus WebKit */
        textarea::-webkit-scrollbar {
            display: none !important;
        }
    </style>
</head>

<body>

    <div class="container">
        <form method="POST" action="" id="terapiForm">
            <img src="<?= $base_url ?>KOP.jpeg" alt="Logo" class="logo" />
            <br>
            <br>
            <br>
            <br>
            <br>
            <br>
            <br>
            <br>
            <br>

            <div style="text-align: center;" class="print-hilang"><b>
                    <h3>Lembar Program Terapi/Pendampingan/Sebelum dan Sesudah Sesi Rehabilitasi</h3>
                </b></div>
            <br><br>

            <div class="subtitle">Identitas Pasien</div>

            <div class="form-group">
                <div class="form-label">Nomor Rekam Medis</div>
                <div>: <input type="text" name="no_rm" value="<?= $no_rm ?>" required></div>
            </div>

            <div class="form-group">
                <div class="form-label">Nama</div>
                <div>: <input type="text" name="nama" value="<?= $nama ?>" required></div>
            </div>

            <div class="form-group">
                <div class="form-label">Tanggal Lahir</div>
                <div>: <input type="text" name="tgl_lahir" value="<?= $tgl_lahir ?>" required></div>
            </div>

            <div class="form-group">
                <div class="form-label">Alamat</div>
                <div>: <input type="text" name="alamat" value="<?= $alamat ?>" required></div>
            </div>

            <div class="form-group">
                <div class="form-label">Regno</div>
                <div>: <input type="text" name="reg_no" value="<?= $reg_no ?>" required></div>
            </div>
            <br><br>
            <div class="print-hilang">
                <div class="form-group">
                    <div class="form-label" style="font-style: italic;">Subjective
                        <textarea name="subjective" class="print" rows="6"><?= $subjective ?></textarea>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="form-label" style="font-style: italic;">Objective
                    <textarea name="objective" class="print" rows="6"><?= $objective ?></textarea>
                </div>
            </div>

            <div class="form-group">
                <div class="form-label" style="font-style: italic;">Assessment
                    <textarea name="assessment" class="print" rows="6"><?= $assessment ?></textarea>
                </div>
            </div>

            <div class="form-group">
                <div class="form-label" style="font-style: italic;">Procedure
                    <textarea name="procedure" class="print" rows="6"><?= $procedure ?></textarea>
                </div>
            </div>

            <div style="margin-bottom: 2%; font-size: small; margin-top: 100px;" class="print-hilang">
                <div class="ttd-item">
                    <span class="print-hide">(Tempat)</span>
                    <input type="text" name="tempat" value="<?= $tempat ?>" style="width: 45px;">
                    <span class="print-hide">(Tanggal)</span>
                    <input type="text" name="tanggal" value="<?= $tanggal ?>" style="width: 70px;">
                </div>
                <h3>Dokter Penanggung Jawab Pelayanan,</h3>
            </div>

            <!-- Container untuk dua tanda tangan -->
            <div class="signatures-container">

                <!-- Tanda Tangan Dokter (Kiri) -->
                <div class="signature-box">
                    <div class="signature-title"> <span class="print-hide">(Tanda tangan Dokter SpKFR)</span></div>

                    <div class="signature-pad-container">
                        <canvas id="dokterSignaturePad" class="signature-pad"></canvas>
                        <div class="signature-buttons">
                            <button type="button" class="signature-btn signature-btn-clear" onclick="clearSignature('dokter')">
                                Hapus
                            </button>
                            <button type="button" class="signature-btn" onclick="saveSignature('dokter')">
                                Simpan
                            </button>
                        </div>
                    </div>

                    <div class="signature-status" id="dokterSignatureStatus">
                        Tanda tangan belum disimpan
                    </div>

                    <div class="signature-preview" id="dokterSignaturePreview">
                        <?php if (!empty($dokter_signature)): ?>
                            <img src="<?= $dokter_signature ?>" alt="Tanda Tangan Dokter">
                        <?php else: ?>
                            <span style="color: #999; font-size: 12px;">Tanda tangan akan muncul di sini</span>
                        <?php endif; ?>
                    </div>

                    <div class="signature-input-container">
                        <span class="tengah"><input type="text" name="dokter" value="<?= $dokter ?>" placeholder="Nama Dokter Sp.KFR" required></span>
                    </div>

                    <input type="hidden" name="dokter_signature" id="dokterSignatureData" value="<?= $dokter_signature ?>">
                </div>

                <!-- Tanda Tangan Tim (Kanan) -->
                <div class="signature-box">
                    <div class="signature-title"><span class="print-hide">(Tanda tangan)</span></div>

                    <div class="signature-pad-container">
                        <canvas id="timSignaturePad" class="signature-pad"></canvas>
                        <div class="signature-buttons">
                            <button type="button" class="signature-btn signature-btn-clear" onclick="clearSignature('tim')">
                                Hapus
                            </button>
                            <button type="button" class="signature-btn" onclick="saveSignature('tim')">
                                Simpan
                            </button>
                        </div>
                    </div>

                    <div class="signature-status" id="timSignatureStatus">
                        Tanda tangan belum disimpan
                    </div>

                    <div class="signature-preview" id="timSignaturePreview">
                        <?php if (!empty($tim_signature)): ?>
                            <img src="<?= $tim_signature ?>" alt="Tanda Tangan Tim">
                        <?php else: ?>
                            <span style="color: #999; font-size: 12px;">Tanda tangan akan muncul di sini</span>
                        <?php endif; ?>
                    </div>

                    <div class="signature-input-container">
                        <span class="tengah"><input type="text" name="tim" value="<?= $tim ?>" placeholder="Nama Tim Rehabilitasi Medik" required></span>
                    </div>

                    <input type="hidden" name="tim_signature" id="timSignatureData" value="<?= $tim_signature ?>">
                </div>

            </div>

            <button type="submit" class="no-print">SIMPAN DATA</button>
            <button type="button" class="no-print" onclick="window.print()">PRINT</button>

        </form>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            let dokter = document.querySelector(`input[name="dokter"]`);
            let noRM = document.querySelector(`input[name="no_rm"]`);

            // Inisialisasi signature pads
            initSignaturePads();

            // Tampilkan preview signature jika ada data dari database
            if ('<?= !empty($dokter_signature) ?>' === '1') {
                document.getElementById('dokterSignatureStatus').textContent = '✓ Tanda tangan telah disimpan';
                document.getElementById('dokterSignatureStatus').className = 'signature-status signature-saved';
                document.getElementById('dokterSignaturePreview').style.border = '1px solid #28a745';
                document.getElementById('dokterSignaturePreview').style.backgroundColor = '#d4edda';
            }

            if ('<?= !empty($tim_signature) ?>' === '1') {
                document.getElementById('timSignatureStatus').textContent = '✓ Tanda tangan telah disimpan';
                document.getElementById('timSignatureStatus').className = 'signature-status signature-saved';
                document.getElementById('timSignaturePreview').style.border = '1px solid #28a745';
                document.getElementById('timSignaturePreview').style.backgroundColor = '#d4edda';
            }
        });

        // Variabel global untuk signature pads
        let dokterSignaturePad, timSignaturePad;

        function initSignaturePads() {
            // Setup canvas untuk dokter
            const dokterCanvas = document.getElementById('dokterSignaturePad');
            dokterCanvas.width = dokterCanvas.offsetWidth;
            dokterCanvas.height = 120;

            dokterSignaturePad = new SignaturePad(dokterCanvas, {
                backgroundColor: 'white',
                penColor: 'rgb(0, 0, 0)',
                maxWidth: 2,
                minWidth: 1
            });

            // Setup canvas untuk tim
            const timCanvas = document.getElementById('timSignaturePad');
            timCanvas.width = timCanvas.offsetWidth;
            timCanvas.height = 120;

            timSignaturePad = new SignaturePad(timCanvas, {
                backgroundColor: 'white',
                penColor: 'rgb(0, 0, 0)',
                maxWidth: 2,
                minWidth: 1
            });

            // Resize signature pads saat window resize
            function resizeCanvas(canvas, signaturePad) {
                const width = canvas.offsetWidth;
                const height = 120;

                canvas.width = width;
                canvas.height = height;

                // Set ulang context
                const context = canvas.getContext('2d');
                context.clearRect(0, 0, width, height);

                // Redraw signature jika ada
                if (!signaturePad.isEmpty()) {
                    const data = signaturePad.toData();
                    signaturePad.clear();
                    signaturePad.fromData(data);
                }
            }

            window.addEventListener('resize', function() {
                resizeCanvas(dokterCanvas, dokterSignaturePad);
                resizeCanvas(timCanvas, timSignaturePad);
            });
        }

        function saveSignature(type) {
            let signaturePad, previewElement, dataInput, statusElement;

            if (type === 'dokter') {
                signaturePad = dokterSignaturePad;
                previewElement = document.getElementById('dokterSignaturePreview');
                dataInput = document.getElementById('dokterSignatureData');
                statusElement = document.getElementById('dokterSignatureStatus');
            } else {
                signaturePad = timSignaturePad;
                previewElement = document.getElementById('timSignaturePreview');
                dataInput = document.getElementById('timSignatureData');
                statusElement = document.getElementById('timSignatureStatus');
            }

            if (signaturePad.isEmpty()) {
                statusElement.textContent = 'Harap buat tanda tangan terlebih dahulu!';
                statusElement.className = 'signature-status signature-empty';
                return;
            }

            // Dapatkan data URL dari canvas
            const dataURL = signaturePad.toDataURL('image/png');

            // Simpan ke hidden input
            dataInput.value = dataURL;

            // Tampilkan preview
            previewElement.innerHTML = `<img src="${dataURL}" alt="Tanda Tangan ${type}">`;

            // Update status
            statusElement.textContent = '✓ Tanda tangan telah disimpan';
            statusElement.className = 'signature-status signature-saved';

            // Beri feedback visual
            previewElement.style.border = '1px solid #28a745';
            previewElement.style.backgroundColor = '#d4edda';

            // Feedback suara (opsional)
            try {
                const audio = new Audio('data:audio/wav;base64,UklGRigAAABXQVZFZm10IBIAAAABAAEAQB8AAEAfAAABAAgAZGF0YQ');
                audio.play();
            } catch (e) {}
        }

        function clearSignature(type) {
            let signaturePad, previewElement, dataInput, statusElement;

            if (type === 'dokter') {
                signaturePad = dokterSignaturePad;
                previewElement = document.getElementById('dokterSignaturePreview');
                dataInput = document.getElementById('dokterSignatureData');
                statusElement = document.getElementById('dokterSignatureStatus');
            } else {
                signaturePad = timSignaturePad;
                previewElement = document.getElementById('timSignaturePreview');
                dataInput = document.getElementById('timSignatureData');
                statusElement = document.getElementById('timSignatureStatus');
            }

            signaturePad.clear();
            dataInput.value = '';

            // Reset preview
            previewElement.innerHTML = '<span style="color: #999; font-size: 12px;">Tanda tangan akan muncul di sini</span>';
            previewElement.style.border = '1px dashed #ccc';
            previewElement.style.backgroundColor = '#f8f9fa';

            // Reset status
            statusElement.textContent = 'Tanda tangan belum disimpan';
            statusElement.className = 'signature-status';
        }

        // Validasi form sebelum submit
        document.getElementById('terapiForm').addEventListener('submit', function(e) {
            const dokterSignature = document.getElementById('dokterSignatureData').value;
            const timSignature = document.getElementById('timSignatureData').value;
            const dokterName = document.querySelector('input[name="dokter"]').value;
            const timName = document.querySelector('input[name="tim"]').value;

            let isValid = true;
            let errorMessage = '';

            if (!dokterSignature || !dokterName.trim()) {
                isValid = false;
                errorMessage += '• Harap buat dan simpan tanda tangan dokter terlebih dahulu\n';
                document.getElementById('dokterSignatureStatus').textContent = '⚠ Tanda tangan dokter wajib diisi!';
                document.getElementById('dokterSignatureStatus').className = 'signature-status signature-empty';
            }

            if (!timSignature || !timName.trim()) {
                isValid = false;
                errorMessage += '• Harap buat dan simpan tanda tangan tim terlebih dahulu\n';
                document.getElementById('timSignatureStatus').textContent = '⚠ Tanda tangan tim wajib diisi!';
                document.getElementById('timSignatureStatus').className = 'signature-status signature-empty';
            }

            if (!isValid) {
                e.preventDefault();
                alert('PERHATIAN!\n\n' + errorMessage + '\nSilakan lengkapi semua tanda tangan sebelum menyimpan.');
                return false;
            }
        });

        // Tambahkan event listener untuk input nama
        document.querySelectorAll('input[name="dokter"], input[name="tim"]').forEach(input => {
            input.addEventListener('input', function() {
                const type = this.name === 'dokter' ? 'dokter' : 'tim';
                const statusElement = document.getElementById(type + 'SignatureStatus');

                if (this.value.trim()) {
                    if (document.getElementById(type + 'SignatureData').value) {
                        statusElement.textContent = '✓ Tanda tangan telah disimpan';
                        statusElement.className = 'signature-status signature-saved';
                    }
                }
            });
        });
    </script>

    <!-- Include Signature Pad Library -->
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <?php if (isset($_SESSION['notif'])): ?>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Sukses!',
                text: '<?= $_SESSION["notif"] ?>',
                timer: 2000,
                showConfirmButton: false
            });
        </script>
    <?php unset($_SESSION['notif']);
    endif; ?>
</body>

</html>