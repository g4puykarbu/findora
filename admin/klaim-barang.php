<?php

require_once "../config/koneksi.php";
require_once "../auth/cek-login.php";
require_once "../config/user.php";

$pdo = $conn;

session_start();

$activePage = 'klaim';
$pageTitle = 'Kelola Klaim Barang';
$pageDescription = 'Kelola dan verifikasi pengajuan klaim barang temuan.';

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

$adminId = (int) $_SESSION["user_id"];
$pesan = "";
$tipePesan = "";

// Proses persetujuan atau penolakan klaim
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $klaimId = filter_input(INPUT_POST, "klaim_id", FILTER_VALIDATE_INT);
    $aksi = $_POST["aksi"] ?? "";
    $alasanPenolakan = trim($_POST["alasan_penolakan"] ?? "");

    if (!$klaimId || !in_array($aksi, ["disetujui", "ditolak"], true)) {
        $pesan = "Permintaan tidak valid.";
        $tipePesan = "error";
    } elseif ($aksi === "ditolak" && $alasanPenolakan === "") {
        $pesan = "Alasan penolakan wajib diisi.";
        $tipePesan = "error";
    } else {
        try {
            $pdo->beginTransaction();

            // Ambil informasi klaim dan barang
            $stmt = $pdo->prepare("
                SELECT
                    k.id,
                    k.user_id,
                    k.barang_id,
                    k.status AS status_klaim,
                    b.status AS status_barang,
                    b.nama_barang
                FROM klaim k
                INNER JOIN barang_temuan b ON b.id = k.barang_id
                WHERE k.id = :klaim_id
                  AND k.deleted_at IS NULL
                  AND b.deleted_at IS NULL
                FOR UPDATE
            ");

            $stmt->execute([
                "klaim_id" => $klaimId
            ]);

            $klaim = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$klaim) {
                throw new Exception("Data klaim tidak ditemukan.");
            }

            if ($klaim["status_klaim"] !== "menunggu") {
                throw new Exception("Pengajuan klaim ini sudah diproses sebelumnya.");
            }

            // Ambil nama barang asli dari database
            $namaBarang = $klaim["nama_barang"];

            // Jika klaim disetujui
            if ($aksi === "disetujui") {
                if ($klaim["status_barang"] !== "tersedia") {
                    throw new Exception("Barang sudah tidak tersedia sehingga klaim tidak dapat disetujui.");
                }

                // Update status klaim
                $stmt = $pdo->prepare("
                    UPDATE klaim
                    SET status = 'disetujui',
                        updated_by = :admin_id
                    WHERE id = :klaim_id
                      AND status = 'menunggu'
                ");

                $stmt->execute([
                    "admin_id" => $adminId,
                    "klaim_id" => $klaimId
                ]);

                // Update status barang
                $stmt = $pdo->prepare("
                    UPDATE barang_temuan
                    SET status = 'diklaim',
                        updated_by = :admin_id
                    WHERE id = :barang_id
                      AND status = 'tersedia'
                ");

                $stmt->execute([
                    "admin_id" => $adminId,
                    "barang_id" => $klaim["barang_id"]
                ]);

                if ($stmt->rowCount() !== 1) {
                    throw new Exception("Status barang gagal diperbarui.");
                }

                // Notifikasi persetujuan
                $judulNotifikasi = "Klaim Barang Disetujui";
                $isiNotifikasi = "Selamat! Pengajuan klaim barang berupa " . $namaBarang .
                    " telah disetujui oleh admin. Silakan datang ke ruang CSDL untuk proses pengambilan barang.";
            } else {
                // Update status klaim menjadi ditolak
                $stmt = $pdo->prepare("
                    UPDATE klaim
                    SET status = 'ditolak',
                        updated_by = :admin_id
                    WHERE id = :klaim_id
                      AND status = 'menunggu'
                ");

                $stmt->execute([
                    "admin_id" => $adminId,
                    "klaim_id" => $klaimId
                ]);

                // Notifikasi penolakan
                $judulNotifikasi = "Klaim Barang Ditolak";
                $isiNotifikasi = "Pengajuan klaim barang berupa " . $namaBarang .
                    " ditolak oleh admin. Alasan penolakan: " . $alasanPenolakan;
            }

            // Simpan notifikasi untuk pengguna
            $stmt = $pdo->prepare("
                INSERT INTO notifications
                    (user_id, title, message, type, is_read, created_at)
                VALUES
                    (:user_id, :title, :message, 'klaim', 0, NOW())
            ");

            $stmt->execute([
                "user_id" => $klaim["user_id"],
                "title" => $judulNotifikasi,
                "message" => $isiNotifikasi
            ]);

            $pdo->commit();

            $pesan = $aksi === "disetujui"
                ? "Pengajuan klaim berhasil disetujui."
                : "Pengajuan klaim berhasil ditolak.";

            $tipePesan = "success";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $pesan = $e->getMessage();
            $tipePesan = "error";
        }
    }
}

// Filter status
$filterStatus = $_GET["status"] ?? "semua";
$statusValid = ["semua", "menunggu", "disetujui", "ditolak"];

if (!in_array($filterStatus, $statusValid, true)) {
    $filterStatus = "semua";
}

// Ambil daftar klaim
$sql = "
    SELECT
        k.id,
        k.barang_id,
        k.alasan,
        k.bukti,
        k.status,
        k.created_at,
        u.nama AS nama_pengaju,
        u.nim,
        b.nama_barang,
        b.foto AS foto_barang
    FROM klaim k
    INNER JOIN users u ON u.id = k.user_id
    INNER JOIN barang_temuan b ON b.id = k.barang_id
    WHERE k.deleted_at IS NULL
      AND b.deleted_at IS NULL
";

$params = [];

if ($filterStatus !== "semua") {
    $sql .= " AND k.status = :status";
    $params["status"] = $filterStatus;
}

$sql .= " ORDER BY k.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftarKlaim = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hitung jumlah klaim berdasarkan status
$sqlJumlah = "
    SELECT
        COUNT(*) AS total,
        SUM(k.status = 'menunggu') AS menunggu,
        SUM(k.status = 'disetujui') AS disetujui,
        SUM(k.status = 'ditolak') AS ditolak
    FROM klaim k
    INNER JOIN users u ON u.id = k.user_id
    INNER JOIN barang_temuan b ON b.id = k.barang_id
    WHERE k.deleted_at IS NULL
      AND b.deleted_at IS NULL
";

$paramsJumlah = [];

if ($filterStatus !== "semua") {
    $sqlJumlah .= " AND k.status = :status";
    $paramsJumlah["status"] = $filterStatus;
}

$stmt = $pdo->prepare($sqlJumlah);
$stmt->execute($paramsJumlah);
$jumlahKlaim = $stmt->fetch(PDO::FETCH_ASSOC);

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Klaim Barang - Findora</title>
    <link rel="stylesheet" href="../css/admin/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body>

    <?php require_once __DIR__ . "/components/sidebar.php"; ?>

    <div class="claim-container">

        <?php require_once __DIR__ . "/components/topbar.php"; ?>

        <header class="claim-header">

        </header>

        <?php if ($pesan): ?>
            <div class="alert alert-<?= e($tipePesan) ?>">
                <?= e($pesan) ?>
            </div>
        <?php endif; ?>

        <section class="claim-statistics">
            <div class="stat-card">
                <span>Total Pengajuan</span>
                <strong><?= (int) ($jumlahKlaim["total"] ?? 0) ?></strong>
            </div>

            <div class="stat-card pending">
                <span>Menunggu</span>
                <strong><?= (int) ($jumlahKlaim["menunggu"] ?? 0) ?></strong>
            </div>

            <div class="stat-card approved">
                <span>Disetujui</span>
                <strong><?= (int) ($jumlahKlaim["disetujui"] ?? 0) ?></strong>
            </div>

            <div class="stat-card rejected">
                <span>Ditolak</span>
                <strong><?= (int) ($jumlahKlaim["ditolak"] ?? 0) ?></strong>
            </div>
        </section>

        <section class="claim-section">

            <div class="claim-section-header">
                <div>
                    <h2>Daftar Pengajuan</h2>
                    <p>Periksa informasi dan bukti kepemilikan sebelum memproses klaim.</p>
                </div>

                <form method="GET" class="filter-form">
                    <label for="status">Filter Status</label>
                    <select name="status" id="status" onchange="this.form.submit()">
                        <option value="semua" <?= $filterStatus === "semua" ? "selected" : "" ?>>
                            Semua Status
                        </option>
                        <option value="menunggu" <?= $filterStatus === "menunggu" ? "selected" : "" ?>>
                            Menunggu
                        </option>
                        <option value="disetujui" <?= $filterStatus === "disetujui" ? "selected" : "" ?>>
                            Disetujui
                        </option>
                        <option value="ditolak" <?= $filterStatus === "ditolak" ? "selected" : "" ?>>
                            Ditolak
                        </option>
                    </select>
                </form>
            </div>

            <?php if (count($daftarKlaim) > 0): ?>

                <div class="claim-list">

                    <?php foreach ($daftarKlaim as $klaim): ?>

                        <article class="claim-card">

                            <div class="claim-card-header">
                                <div>
                                    <span class="claim-id">
                                        Pengajuan #<?= (int) $klaim["id"] ?>
                                    </span>

                                    <h3><?= e($klaim["nama_barang"]) ?></h3>

                                    <span class="claim-date">
                                        <?= date("d-m-Y H:i", strtotime($klaim["created_at"])) ?>
                                    </span>
                                </div>

                                <span class="status-badge status-<?= e($klaim["status"]) ?>">
                                    <?= ucfirst(e($klaim["status"])) ?>
                                </span>
                            </div>

                            <div class="claim-card-content">

                                <div class="claim-info">
                                    <h4>Informasi Pengaju</h4>
                                    <p>
                                        <strong>Nama:</strong>
                                        <?= e($klaim["nama_pengaju"]) ?>
                                    </p>
                                    <p>
                                        <strong>NIM:</strong>
                                        <?= e($klaim["nim"]) ?>
                                    </p>
                                </div>

                                <div class="claim-info">
                                    <h4>Alasan Klaim</h4>
                                    <p><?= nl2br(e($klaim["alasan"])) ?></p>
                                </div>

                                <div class="claim-info">
                                    <h4>Bukti Kepemilikan</h4>

                                    <?php if (!empty($klaim["bukti"])): ?>

                                        <?php
                                        $namaFile = basename($klaim["bukti"]);
                                        $ekstensi = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));
                                        ?>

                                        <a
                                            href="../uploads/bukti-klaim/<?= rawurlencode($namaFile) ?>"
                                            class="evidence-link"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            Lihat Bukti (<?= e(strtoupper($ekstensi)) ?>)
                                        </a>

                                    <?php else: ?>

                                        <span class="no-evidence">
                                            Tidak ada bukti yang diunggah.
                                        </span>

                                    <?php endif; ?>
                                </div>

                            </div>

                            <?php if ($klaim["status"] === "menunggu"): ?>

                                <div class="claim-actions">

                                    <form method="POST" class="claim-action-form" onsubmit="return konfirmasiSetujui()">
                                        <input type="hidden" name="klaim_id" value="<?= (int) $klaim["id"] ?>">
                                        <input type="hidden" name="aksi" value="disetujui">

                                        <button type="submit" class="action-button approve-button">
                                            Setujui Klaim
                                        </button>
                                    </form>

                                    <button
                                        type="button"
                                        class="action-button reject-button"
                                        onclick='bukaModalPenolakan(<?= (int) $klaim["id"] ?>, <?= json_encode($klaim["nama_barang"], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'
                                    >
                                        Tolak Klaim
                                    </button>

                                </div>

                            <?php else: ?>

                                <div class="claim-processed">
                                    Pengajuan ini sudah diproses.
                                </div>

                            <?php endif; ?>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="empty-state">
                    <h3>Belum Ada Pengajuan</h3>
                    <p>Tidak ada pengajuan klaim dengan status tersebut.</p>
                </div>

            <?php endif; ?>

        </section>

        <!-- Modal Penolakan Klaim -->
        <div class="modal-overlay" id="modalPenolakan">
            <div class="modal-box edit-modal-box">

                <div class="modal-header">
                    <div>
                        <h3>Tolak Pengajuan Klaim</h3>
                        <p>Berikan alasan penolakan pengajuan klaim.</p>
                    </div>

                    <button
                        type="button"
                        class="modal-close"
                        onclick="tutupModalPenolakan()"
                    >
                        Tutup
                    </button>
                </div>

                <form method="POST" id="formPenolakan">
                    <input type="hidden" name="klaim_id" id="modalKlaimId">
                    <input type="hidden" name="aksi" value="ditolak">

                    <div class="modal-body">
                        <p>
                            Barang:
                            <strong id="modalNamaBarang"></strong>
                        </p>

                        <div class="form-group">
                            <label for="alasanPenolakan">Alasan Penolakan</label>
                            <textarea
                                name="alasan_penolakan"
                                id="alasanPenolakan"
                                rows="4"
                                placeholder="Masukkan alasan penolakan..."
                                required
                            ></textarea>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button
                            type="button"
                            class="action-button"
                            onclick="tutupModalPenolakan()"
                        >
                            Batal
                        </button>

                        <button type="submit" class="action-button reject-button">
                            Tolak Pengajuan
                        </button>
                    </div>
                </form>

            </div>
        </div>

    </div>

    <script>
        function konfirmasiSetujui() {
            return confirm("Apakah anda yakin ingin menyetujui klaim ini?");
        }

        const modalPenolakan = document.getElementById("modalPenolakan");
        const formPenolakan = document.getElementById("formPenolakan");

        function bukaModalPenolakan(id, namaBarang) {
            document.getElementById("modalKlaimId").value = id;
            document.getElementById("modalNamaBarang").textContent = namaBarang;
            document.getElementById("alasanPenolakan").value = "";

            modalPenolakan.classList.add("show");
        }

        function tutupModalPenolakan() {
            modalPenolakan.classList.remove("show");
            formPenolakan.reset();
        }

        modalPenolakan.addEventListener("click", function(event) {
            if (event.target === modalPenolakan) {
                tutupModalPenolakan();
            }
        });

        document.addEventListener("keydown", function(event) {
            if (event.key === "Escape" && modalPenolakan.classList.contains("show")) {
                tutupModalPenolakan();
            }
        });
    </script>

    <script src="../js/admin/admin.js" defer></script>

</body>
</html>