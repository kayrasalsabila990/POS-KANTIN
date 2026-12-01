<?php
session_start();
include "koneksi.php";

// CEK LOGIN
if (!isset($_SESSION["id_user"])) {
    header("Location: index.php");
    exit;
}

// KHUSUS OWNER
if ($_SESSION["role"] != "Owner") {
    die("Akses ditolak! Halaman ini hanya untuk Owner.");
}

$pesan = "";
$jenisPesan = "";

// PROSES SIMPAN PRODUK
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nama = trim($_POST["nama_barang"]);
    $id_kategori = (int) $_POST["id_kategori"];
    $harga = (float) $_POST["harga"];
    $stok = (int) $_POST["stok"];

    if ($nama == "" || $id_kategori <= 0 || $harga < 0 || $stok < 0) {
        $pesan = "Data produk belum lengkap atau tidak valid.";
        $jenisPesan = "error";
    } else {

        $stmt = mysqli_prepare($conn,
            "INSERT INTO barang (nama_barang, id_kategori, harga, stok)
             VALUES (?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param($stmt, "sidi",
            $nama, $id_kategori, $harga, $stok
        );

        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Produk berhasil ditambahkan!";
            $jenisPesan = "success";
        } else {
            $pesan = "Produk gagal ditambahkan.";
            $jenisPesan = "error";
        }
    }
}

// AMBIL KATEGORI
$kategori = mysqli_query($conn,
    "SELECT * FROM kategori ORDER BY nama_kategori ASC"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen Produk - POS Kantin</title>

<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    padding: 15px;
    background: #f8f5f0;
    color: #49372d;
}

.container {
    background: white;
    padding: 22px;
    border-radius: 12px;
}

h1 {
    margin: 0 0 6px;
    font-size: 22px;
    color: #6b4938;
}

.deskripsi {
    color: #88776a;
    font-size: 12px;
    margin: 0 0 18px;
}

.kembali {
    color: #8b6048;
    text-decoration: none;
    font-size: 12px;
}

.form-box {
    background: #f8f5f0;
    border-radius: 10px;
    padding: 18px;
    margin-top: 15px;
}

.form-box h3 {
    color: #6b4938;
    font-size: 15px;
    margin: 0 0 15px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.form-group label {
    font-size: 12px;
    font-weight: bold;
}

input, select {
    padding: 10px;
    border: 1px solid #ddd0c3;
    border-radius: 7px;
    outline: none;
    font-size: 12px;
    width: 100%;
    background: white;
}

input:focus, select:focus {
    border-color: #8b6048;
}

.btn-simpan {
    margin-top: 15px;
    padding: 10px 16px;
    border: none;
    border-radius: 7px;
    background: #6b4938;
    color: white;
    cursor: pointer;
    font-size: 12px;
}

.btn-simpan:hover {
    background: #8b6048;
}

.pesan {
    padding: 10px 12px;
    border-radius: 7px;
    margin: 12px 0;
    font-size: 12px;
}

.success {
    background: #e7f3e5;
    color: #52734b;
}

.error {
    background: #f8e6e3;
    color: #a54f46;
}

@media(max-width:600px) {
    .form-grid {
        grid-template-columns: 1fr;
    }

    .container {
        padding: 14px;
    }
}
</style>
</head>

<body>

<div class="container">

<h1>🏷️ Manajemen Produk</h1>
<p class="deskripsi">
    Tambahkan produk baru ke dalam sistem POS Kantin.
</p>

<a href="dashboard.php" target="_top" class="kembali">
    ← Kembali ke Dashboard
</a>

<?php if ($pesan != "") { ?>
<div class="pesan <?= $jenisPesan ?>">
    <?= htmlspecialchars($pesan) ?>
</div>
<?php } ?>

<div class="form-box">

<h3>➕ Input Produk Baru</h3>

<form method="POST">

<div class="form-grid">

    <div class="form-group">
        <label>Nama Produk</label>
        <input type="text"
            name="nama_barang"
            placeholder="Masukkan nama produk"
            required>
    </div>

    <div class="form-group">
        <label>Kategori</label>
        <select name="id_kategori" required>
            <option value="">Pilih kategori</option>

            <?php while ($k = mysqli_fetch_assoc($kategori)) { ?>
            <option value="<?= $k["id_kategori"] ?>">
                <?= htmlspecialchars($k["nama_kategori"]) ?>
            </option>
            <?php } ?>

        </select>
    </div>

    <div class="form-group">
        <label>Harga Produk</label>
        <input type="number"
            name="harga"
            placeholder="Masukkan harga"
            min="0"
            required>
    </div>

    <div class="form-group">
        <label>Stok Awal</label>
        <input type="number"
            name="stok"
            placeholder="Masukkan jumlah stok"
            min="0"
            required>
    </div>

</div>

<button type="submit" class="btn-simpan">
    💾 Simpan Produk
</button>

</form>
</div>

</div>

</body>
</html>