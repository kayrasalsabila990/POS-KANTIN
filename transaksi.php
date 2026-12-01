<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION["id_user"])) {
    header("Location: index.php");
    exit;
}

if (!isset($_SESSION["keranjang"])) {
    $_SESSION["keranjang"] = [];
}

$pesan = "";

// ================= TAMBAH PRODUK KE KERANJANG =================
if (isset($_POST["next"])) {

    $jumlah = $_POST["jumlah"] ?? [];

    foreach ($jumlah as $id_barang => $qty) {

        $id_barang = (int)$id_barang;
        $qty = (int)$qty;

        if ($qty <= 0) continue;

        $query_barang = mysqli_query(
            $conn,
            "SELECT nama_barang, harga, stok
             FROM barang
             WHERE id_barang = $id_barang"
        );

        $barang = mysqli_fetch_assoc($query_barang);

        if (!$barang) continue;

        if (isset($_SESSION["keranjang"][$id_barang])) {
            $_SESSION["keranjang"][$id_barang]["jumlah"] += $qty;
        } else {
            $_SESSION["keranjang"][$id_barang] = [
                "nama" => $barang["nama_barang"],
                "harga" => $barang["harga"],
                "stok" => $barang["stok"],
                "jumlah" => $qty
            ];
        }
    }

    header("Location: transaksi.php?halaman=detail");
    exit;
}

// ================= AKSI DETAIL BELANJA =================
if (isset($_POST["aksi"])) {

    $aksi = $_POST["aksi"];
    $id_barang = (int)($_POST["id_barang"] ?? 0);

    // UBAH QTY
    if ($aksi == "ubah") {

        $perubahan = (int)($_POST["perubahan"] ?? 0);

        if (isset($_SESSION["keranjang"][$id_barang])) {

            $jumlah_baru =
                $_SESSION["keranjang"][$id_barang]["jumlah"] + $perubahan;

            if ($jumlah_baru <= 0) {
                unset($_SESSION["keranjang"][$id_barang]);
            } elseif ($jumlah_baru <= $_SESSION["keranjang"][$id_barang]["stok"]) {
                $_SESSION["keranjang"][$id_barang]["jumlah"] = $jumlah_baru;
            }
        }

        header("Location: transaksi.php?halaman=detail");
        exit;
    }

    // HAPUS PRODUK
    if ($aksi == "hapus") {

        unset($_SESSION["keranjang"][$id_barang]);

        header("Location: transaksi.php?halaman=detail");
        exit;
    }

    // KEMBALI TAMBAH PRODUK
    if ($aksi == "kembali") {

        header("Location: transaksi.php");
        exit;
    }

    // ================= PEMBAYARAN =================
    if ($aksi == "bayar") {

        $metode = $_POST["metode_pembayaran"] ?? "";
        $uang_bayar = (float)($_POST["uang_bayar"] ?? 0);
        $konfirmasi_qris = isset($_POST["konfirmasi_qris"]);

        if (empty($_SESSION["keranjang"])) {
            $pesan = "Keranjang belanja kosong.";
        } elseif (!in_array($metode, ["Cash", "QRIS"])) {
            $pesan = "Pilih metode pembayaran.";
        } elseif ($metode == "QRIS" && !$konfirmasi_qris) {
            $pesan = "Konfirmasi pembayaran QRIS terlebih dahulu.";
        } else {

            mysqli_begin_transaction($conn);

            try {

                $total = 0;
                $detail = [];

                foreach ($_SESSION["keranjang"] as $id => $item) {

                    $id = (int)$id;
                    $jumlah = (int)$item["jumlah"];

                    $cek = mysqli_query(
                        $conn,
                        "SELECT nama_barang, harga, stok
                         FROM barang
                         WHERE id_barang = $id
                         FOR UPDATE"
                    );

                    $barang = mysqli_fetch_assoc($cek);

                    if (!$barang || $barang["stok"] < $jumlah) {
                        throw new Exception("Stok produk tidak mencukupi.");
                    }

                    $harga = (float)$barang["harga"];
                    $subtotal = $harga * $jumlah;
                    $total += $subtotal;

                    $detail[] = [
                        "id_barang" => $id,
                        "jumlah" => $jumlah,
                        "harga" => $harga
                    ];
                }

                if ($metode == "Cash" && $uang_bayar < $total) {
                    throw new Exception("Uang pembayaran kurang.");
                }

                $id_user = (int)$_SESSION["id_user"];

                $simpan = mysqli_query(
                    $conn,
                    "INSERT INTO transaksi
                    (id_user, total, metode_pembayaran)
                    VALUES ($id_user, $total, '$metode')"
                );

                if (!$simpan) {
                    throw new Exception("Gagal menyimpan transaksi.");
                }

                $id_transaksi = mysqli_insert_id($conn);

                foreach ($detail as $item) {

                    $id = $item["id_barang"];
                    $jumlah = $item["jumlah"];
                    $harga = $item["harga"];

                    $simpan_detail = mysqli_query(
                        $conn,
                        "INSERT INTO detail_transaksi
                        (id_transaksi, id_barang, jumlah, harga_satuan)
                        VALUES ($id_transaksi, $id, $jumlah, $harga)"
                    );

                    $update_stok = mysqli_query(
                        $conn,
                        "UPDATE barang
                         SET stok = stok - $jumlah
                         WHERE id_barang = $id"
                    );

                    if (!$simpan_detail || !$update_stok) {
                        throw new Exception("Gagal menyimpan detail transaksi.");
                    }
                }

                mysqli_commit($conn);

                $_SESSION["uang_bayar_struk"] =
                    $metode == "Cash" ? $uang_bayar : $total;

                $_SESSION["kembalian_struk"] =
                    $metode == "Cash" ? $uang_bayar - $total : 0;

                $_SESSION["keranjang"] = [];

                header("Location: transaksi.php?struk=$id_transaksi");
                exit;

            } catch (Exception $e) {

                mysqli_rollback($conn);
                $pesan = $e->getMessage();
            }
        }
    }
}

// ================= TOTAL KERANJANG =================
$total_keranjang = 0;

foreach ($_SESSION["keranjang"] as $item) {
    $total_keranjang += $item["harga"] * $item["jumlah"];
}

// ================= DATA PRODUK =================
$query = mysqli_query(
    $conn,
    "SELECT id_barang, nama_barang, harga, stok
     FROM barang
     WHERE stok > 0
     ORDER BY nama_barang ASC"
);

// ================= DATA STRUK =================
$struk = null;
$detail_struk = [];

if (isset($_GET["struk"])) {

    $id_struk = (int)$_GET["struk"];

    $q_struk = mysqli_query(
        $conn,
        "SELECT transaksi.*, users.nama_user
         FROM transaksi
         LEFT JOIN users ON transaksi.id_user = users.id_user
         WHERE id_transaksi = $id_struk"
    );

    $struk = mysqli_fetch_assoc($q_struk);

    if ($struk) {

        $q_detail = mysqli_query(
            $conn,
            "SELECT barang.nama_barang,
                    detail_transaksi.jumlah,
                    detail_transaksi.harga_satuan,
                    (detail_transaksi.jumlah * detail_transaksi.harga_satuan) AS subtotal
             FROM detail_transaksi
             JOIN barang ON detail_transaksi.id_barang = barang.id_barang
             WHERE detail_transaksi.id_transaksi = $id_struk"
        );

        while ($d = mysqli_fetch_assoc($q_detail)) {
            $detail_struk[] = $d;
        }
    }
}

// ================= FORMAT RUPIAH =================
function rupiah($angka) {
    return "Rp" . number_format($angka, 0, ",", ".");
}

$halaman = $_GET["halaman"] ?? "produk";
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Transaksi Penjualan</title>

<style>
/* ================= TAMPILAN AWAL TRANSAKSI ================= */
body {
    font-family: Arial, sans-serif;
    background: #f8f5f0;
    color: #49372d;
    padding: 25px;
}

.container {
    background: white;
    padding: 25px;
    border-radius: 15px;
}

h1 {
    color: #6b4938;
}

.header-produk {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-top: 25px;
    flex-wrap: wrap;
}

.search-box {
    width: 250px;
    max-width: 100%;
    padding: 11px 15px;
    border: 1px solid rgba(107, 73, 56, 0.2);
    border-radius: 9px;
    background: rgba(181, 139, 112, 0.12);
    color: #6b4938;
    outline: none;
    font-size: 14px;
}

.search-box::placeholder {
    color: #927c6e;
}

.search-box:focus {
    border-color: #b58b70;
    background: rgba(181, 139, 112, 0.2);
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #eee;
    text-align: left;
}

th {
    background: #6b4938;
    color: white;
}

input[type="number"] {
    width: 75px;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 6px;
}

button {
    background: #6b4938;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 8px;
    cursor: pointer;
}

button:hover {
    background: #8b6048;
}

.total {
    font-size: 22px;
    font-weight: bold;
    margin: 20px 0;
}

.pesan {
    padding: 12px;
    background: #f3eee7;
    border-radius: 8px;
    margin-bottom: 15px;
}

a {
    color: #8b6048;
    text-decoration: none;
}

.no-result {
    display: none;
    text-align: center;
    padding: 20px;
    color: #927c6e;
}

/* ================= DETAIL BELANJA ================= */
.detail-box {
    max-width: 1150px;
    margin: 12px auto;
    padding: 15px;
    background: #fbf9f6;
    border: 1px solid #e9ddd2;
    border-radius: 12px;
}

.detail-header {
    margin-bottom: 12px;
}

.detail-header h2 {
    margin: 0 0 5px;
    font-size: 21px;
    color: #6b4938;
}

.detail-header p {
    margin: 0;
    font-size: 12px;
    color: #927c6e;
}

/* KERANJANG DAN PEMBAYARAN SEJAJAR */
.detail-layout {
    display: grid;
    grid-template-columns: 1.5fr 0.85fr;
    gap: 15px;
    align-items: start;
}

/* DAFTAR BELANJA */
.cart-panel {
    background: white;
    border: 1px solid #eee4db;
    border-radius: 10px;
    padding: 12px;
}

.cart-panel h3 {
    font-size: 15px;
    margin: 0;
    color: #6b4938;
}

.cart-panel table {
    margin-top: 8px;
}

.cart-panel th,
.cart-panel td {
    padding: 8px;
    font-size: 12px;
}

.cart-panel th {
    background: #80614d;
}

/* QTY TANPA KOTAK */
.qty-control {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
}

.qty-control form {
    margin: 0;
}

.qty-btn {
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    color: #6b4938 !important;
    padding: 0 !important;
    width: 20px;
    height: 22px;
    font-size: 20px !important;
    font-weight: bold;
    line-height: 20px;
}

.qty-btn:hover {
    background: transparent !important;
    color: #b58b70 !important;
}

.qty-number {
    min-width: 18px;
    text-align: center;
    font-weight: bold;
}

/* HAPUS PRODUK */
.btn-hapus {
    background: #fae7e5 !important;
    color: #bd5149 !important;
    border: 1px solid #f1d0cc !important;
    padding: 5px 7px !important;
    border-radius: 6px;
    font-size: 13px;
}

.btn-hapus:hover {
    background: #f3d3cf !important;
}

/* TOTAL */
.cart-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 11px 3px;
    border-top: 1px solid #eee4db;
    margin-top: 8px;
}

.cart-total span {
    font-size: 13px;
    color: #927c6e;
}

.cart-total b {
    font-size: 19px;
    color: #6b4938;
}

/* TAMBAH PRODUK */
.btn-kembali {
    background: #eee6df !important;
    color: #6b4938 !important;
    padding: 8px 12px !important;
    font-size: 12px;
}

/* PEMBAYARAN */
.payment-box {
    background: white;
    border: 1px solid #eee4db;
    border-radius: 10px;
    padding: 13px;
}

.payment-box h3 {
    color: #6b4938;
    margin: 0 0 10px;
    font-size: 16px;
}

.metode {
    display: flex;
    gap: 8px;
}

.metode label {
    flex: 1;
    background: #faf7f3;
    border: 1px solid #e5d6ca;
    padding: 9px;
    border-radius: 8px;
    font-size: 12px;
    cursor: pointer;
}

.payment-detail {
    display: none;
    background: #f8f5f0;
    border-radius: 8px;
    padding: 10px;
    margin-top: 10px;
    font-size: 12px;
}

.payment-detail input[type="number"] {
    width: 100%;
    box-sizing: border-box;
    margin-top: 5px;
    padding: 8px;
}

.payment-detail h4 {
    margin: 8px 0 0;
    font-size: 14px;
    color: #6b4938;
}

.payment-detail p {
    margin: 5px 0 8px;
}

.btn-bayar {
    width: 100%;
    padding: 11px !important;
    margin-top: 12px;
    font-size: 12px;
    font-weight: bold;
}

/* ================= STRUK ================= */
.struk {
    max-width: 450px;
    margin: 20px auto;
    padding: 25px;
    border: 1px dashed #b58b70;
    background: white;
}

.struk h2, .struk h3 {
    text-align: center;
}

.struk-total {
    font-size: 20px;
    font-weight: bold;
    text-align: right;
    margin-top: 15px;
}

/* RESPONSIVE */
@media (max-width: 850px) {
    .detail-layout {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 650px) {
    body {
        padding: 10px;
    }

    .container {
        padding: 12px;
    }

    .header-produk {
        align-items: stretch;
    }

    .search-box {
        width: 100%;
    }

    table {
        font-size: 13px;
    }

    th, td {
        padding: 9px;
    }

    .detail-box {
        padding: 8px;
    }

    .cart-panel {
        padding: 7px;
    }

    .cart-panel th,
    .cart-panel td {
        padding: 5px;
        font-size: 10px;
    }
}

/* PRINT STRUK */
@media print {
    body {
        background: white;
        padding: 0;
    }

    .container > *:not(.struk),
    .btn-print,
    .dashboard-link {
        display: none !important;
    }

    .struk {
        border: none;
    }
}
</style>
</head>

<body>
<div class="container">

<h1>🛒 Transaksi Penjualan</h1>
<p>Pilih produk dan masukkan jumlah barang yang dibeli.</p>

<a href="dashboard.php" class="dashboard-link">
    ← Kembali ke Dashboard
</a>

<?php if ($pesan != "") { ?>
    <p class="pesan"><?= htmlspecialchars($pesan) ?></p>
<?php } ?>

<?php if ($struk) { ?>

<!-- ================= STRUK ================= -->
<div class="struk">
    <h2>POS KANTIN</h2>
    <h3>STRUK PEMBELIAN</h3>
    <hr>

    <p>No. Transaksi: <?= $struk["id_transaksi"] ?></p>
    <p>Tanggal: <?= $struk["tanggal"] ?></p>
    <p>Kasir: <?= htmlspecialchars($struk["nama_user"] ?? "-") ?></p>
    <p>Metode: <b><?= htmlspecialchars($struk["metode_pembayaran"]) ?></b></p>

    <table>
        <tr>
            <th>Produk</th>
            <th>Qty</th>
            <th>Subtotal</th>
        </tr>

        <?php foreach ($detail_struk as $item) { ?>
        <tr>
            <td><?= htmlspecialchars($item["nama_barang"]) ?></td>
            <td><?= $item["jumlah"] ?></td>
            <td><?= rupiah($item["subtotal"]) ?></td>
        </tr>
        <?php } ?>
    </table>

    <div class="struk-total">
        TOTAL: <?= rupiah($struk["total"]) ?>
    </div>

    <p>
        Uang Bayar:
        <?= rupiah($_SESSION["uang_bayar_struk"] ?? $struk["total"]) ?>
    </p>

    <p>
        Kembalian:
        <?= rupiah($_SESSION["kembalian_struk"] ?? 0) ?>
    </p>

    <hr>
    <p style="text-align:center">Terima kasih telah berbelanja!</p>
</div>

<button class="btn-print" onclick="window.print()">
    Cetak Struk
</button>

<a href="transaksi.php">Transaksi Baru</a>

<?php } elseif ($halaman == "detail") { ?>

<!-- ================= DETAIL BELANJA BARU ================= -->
<div class="detail-box">

    <div class="detail-header">
        <h2>🛒 Detail Belanja</h2>
        <p>Periksa barang belanjaan dan pilih metode pembayaran.</p>
    </div>

    <div class="detail-layout">

        <!-- KIRI: DAFTAR BELANJA -->
        <div class="cart-panel">

            <h3>Daftar Belanja</h3>

            <table>
                <tr>
                    <th>Produk</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                    <th></th>
                </tr>

                <?php if (empty($_SESSION["keranjang"])) { ?>
                <tr>
                    <td colspan="4" style="text-align:center">
                        Keranjang kosong.
                    </td>
                </tr>
                <?php } ?>

                <?php foreach ($_SESSION["keranjang"] as $id => $item) { ?>
                <tr>

                    <td><?= htmlspecialchars($item["nama"]) ?></td>

                    <td>
                        <div class="qty-control">

                            <form method="POST">
                                <input type="hidden" name="aksi" value="ubah">
                                <input type="hidden" name="id_barang" value="<?= $id ?>">
                                <input type="hidden" name="perubahan" value="-1">
                                <button type="submit" class="qty-btn">−</button>
                            </form>

                            <span class="qty-number">
                                <?= $item["jumlah"] ?>
                            </span>

                            <form method="POST">
                                <input type="hidden" name="aksi" value="ubah">
                                <input type="hidden" name="id_barang" value="<?= $id ?>">
                                <input type="hidden" name="perubahan" value="1">
                                <button type="submit" class="qty-btn">+</button>
                            </form>

                        </div>
                    </td>

                    <td>
                        <?= rupiah($item["harga"] * $item["jumlah"]) ?>
                    </td>

                    <td>
                        <form method="POST">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id_barang" value="<?= $id ?>">
                            <button type="submit" class="btn-hapus" title="Hapus">
                                🗑
                            </button>
                        </form>
                    </td>

                </tr>
                <?php } ?>
            </table>

            <div class="cart-total">
                <span>Total Belanja</span>
                <b><?= rupiah($total_keranjang) ?></b>
            </div>

            <form method="POST">
                <input type="hidden" name="aksi" value="kembali">
                <button type="submit" class="btn-kembali">
                    ← Tambah Produk
                </button>
            </form>

        </div>

        <!-- KANAN: PEMBAYARAN -->
        <div class="payment-box">

            <h3>💳 Pembayaran</h3>

            <form method="POST" id="formBayar">
                <input type="hidden" name="aksi" value="bayar">

                <div class="metode">

                    <label>
                        <input type="radio"
                               name="metode_pembayaran"
                               value="Cash"
                               onchange="ubahMetode()">
                        💵 Cash
                    </label>

                    <label>
                        <input type="radio"
                               name="metode_pembayaran"
                               value="QRIS"
                               onchange="ubahMetode()">
                        📱 QRIS
                    </label>

                </div>

                <!-- CASH -->
                <div id="cashBox" class="payment-detail">

                    <label>Uang Bayar</label>

                    <input type="number"
                           name="uang_bayar"
                           id="uangBayar"
                           min="0"
                           placeholder="Masukkan nominal">

                    <h4>
                        Kembalian:
                        <span id="kembalian">Rp0</span>
                    </h4>

                </div>

                <!-- QRIS -->
                <div id="qrisBox" class="payment-detail">

                    <p>
                        Total pembayaran:
                        <b><?= rupiah($total_keranjang) ?></b>
                    </p>

                    <label>
                        <input type="checkbox" name="konfirmasi_qris">
                        Pembayaran QRIS sudah diterima.
                    </label>

                </div>

                <button type="submit" class="btn-bayar">
                    BAYAR & SIMPAN
                </button>

            </form>

        </div>

    </div>
</div>

<?php } else { ?>

<!-- ================= TAMPILAN TRANSAKSI AWAL ================= -->
<form method="POST">

<div class="header-produk">
    <h3>Daftar Produk</h3>

    <input
        type="text"
        id="cariProduk"
        class="search-box"
        placeholder="🔍 Cari produk..."
    >
</div>

<table id="tabelProduk">
<tr>
    <th>No</th>
    <th>Nama Produk</th>
    <th>Harga</th>
    <th>Stok</th>
    <th>Jumlah</th>
    <th>Subtotal</th>
</tr>

<?php
$no = 1;
while ($data = mysqli_fetch_assoc($query)) {
?>
<tr class="baris-produk">
    <td><?= $no++ ?></td>

    <td class="nama-produk">
        <?= htmlspecialchars($data["nama_barang"]) ?>
    </td>

    <td>Rp<?= number_format($data["harga"], 0, ",", ".") ?></td>

    <td><?= $data["stok"] ?></td>

    <td>
        <input
            type="number"
            name="jumlah[<?= $data["id_barang"] ?>]"
            min="0"
            max="<?= $data["stok"] ?>"
            value="0"
            data-harga="<?= $data["harga"] ?>"
            class="jumlah"
        >
    </td>

    <td class="subtotal">Rp0</td>
</tr>
<?php } ?>

<tr id="tidakDitemukan">
    <td colspan="6" class="no-result">
        Produk tidak ditemukan.
    </td>
</tr>
</table>

<div class="total">
    Total: <span id="total">Rp0</span>
</div>

<button type="submit" name="next">
    Next → Detail Belanja
</button>

</form>

<?php } ?>

</div>

<script>
// ================= HITUNG TOTAL PRODUK =================
const inputs = document.querySelectorAll(".jumlah");
const totalTampilan = document.getElementById("total");

function hitungTotal() {
    let total = 0;

    inputs.forEach(function(input) {

        let jumlah = Number(input.value) || 0;
        let harga = Number(input.dataset.harga);
        let subtotal = jumlah * harga;

        total += subtotal;

        input.closest("tr").querySelector(".subtotal").textContent =
            "Rp" + subtotal.toLocaleString("id-ID");
    });

    if (totalTampilan) {
        totalTampilan.textContent =
            "Rp" + total.toLocaleString("id-ID");
    }
}

inputs.forEach(function(input) {
    input.addEventListener("input", hitungTotal);
});

// ================= SEARCH PRODUK =================
const cariProduk = document.getElementById("cariProduk");

if (cariProduk) {

    const barisProduk = document.querySelectorAll(".baris-produk");
    const tidakDitemukan = document.getElementById("tidakDitemukan");

    cariProduk.addEventListener("input", function() {

        let kataKunci = cariProduk.value.toLowerCase().trim();
        let jumlahTampil = 0;

        barisProduk.forEach(function(baris) {

            let nama = baris.querySelector(".nama-produk")
                .textContent.toLowerCase();

            if (nama.includes(kataKunci)) {
                baris.style.display = "";
                jumlahTampil++;
            } else {
                baris.style.display = "none";
            }
        });

        tidakDitemukan.style.display =
            jumlahTampil === 0 ? "table-row" : "none";

        tidakDitemukan.querySelector("td").style.display =
            jumlahTampil === 0 ? "table-cell" : "none";
    });
}

// ================= METODE PEMBAYARAN =================
function ubahMetode() {

    let metode = document.querySelector(
        'input[name="metode_pembayaran"]:checked'
    );

    document.getElementById("cashBox").style.display = "none";
    document.getElementById("qrisBox").style.display = "none";

    if (!metode) return;

    if (metode.value == "Cash") {
        document.getElementById("cashBox").style.display = "block";
    } else {
        document.getElementById("qrisBox").style.display = "block";
    }
}

// ================= HITUNG KEMBALIAN =================
const uangBayar = document.getElementById("uangBayar");

if (uangBayar) {

    uangBayar.addEventListener("input", function() {

        let bayar = Number(uangBayar.value) || 0;
        let total = <?= (int)$total_keranjang ?>;
        let kembali = bayar - total;

        document.getElementById("kembalian").textContent =
            "Rp" + Math.max(kembali, 0).toLocaleString("id-ID");
    });
}

// ================= VALIDASI PEMBAYARAN =================
const formBayar = document.getElementById("formBayar");

if (formBayar) {

    formBayar.addEventListener("submit", function(e) {

        let metode = document.querySelector(
            'input[name="metode_pembayaran"]:checked'
        );

        if (!metode) {
            e.preventDefault();
            alert("Pilih metode pembayaran!");
            return;
        }

        if (metode.value == "Cash") {

            let bayar = Number(uangBayar.value) || 0;
            let total = <?= (int)$total_keranjang ?>;

            if (bayar < total) {
                e.preventDefault();
                alert("Uang pembayaran kurang!");
            }

        } else {

            let konfirmasi = document.querySelector(
                'input[name="konfirmasi_qris"]'
            );

            if (!konfirmasi.checked) {
                e.preventDefault();
                alert("Konfirmasi pembayaran QRIS terlebih dahulu!");
                return;
            }

            if (!confirm("Pastikan pembayaran QRIS sudah diterima. Lanjutkan?")) {
                e.preventDefault();
            }
        }
    });
}
</script>

</body>
</html>