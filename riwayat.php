
<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION["id_user"])) {
    header("Location: index.php");
    exit;
}

$role = $_SESSION["role"];
$id_user = (int) $_SESSION["id_user"];

// Owner melihat semua transaksi.
// Kasir hanya melihat transaksi miliknya.
if ($role == "Owner") {
    $query = mysqli_query($conn, "
        SELECT transaksi.*, users.nama_user
        FROM transaksi
        LEFT JOIN users
        ON transaksi.id_user = users.id_user
        ORDER BY transaksi.tanggal DESC
    ");
} else {
    $query = mysqli_query($conn, "
        SELECT transaksi.*, users.nama_user
        FROM transaksi
        LEFT JOIN users
        ON transaksi.id_user = users.id_user
        WHERE transaksi.id_user = $id_user
        ORDER BY transaksi.tanggal DESC
    ");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Riwayat Transaksi</title>

<style>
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

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

th, td {
    padding: 13px;
    border: 1px solid #eee;
    text-align: left;
}

th {
    background: #6b4938;
    color: white;
}

.detail {
    background: #f8f5f0;
    padding: 12px;
    border-radius: 8px;
}

a {
    color: #8b6048;
    text-decoration: none;
}
</style>
</head>

<body>
<div class="container">

<h1>🧾 Riwayat Transaksi</h1>
<p>Daftar transaksi penjualan POS Kantin.</p>

<table>
<tr>
    <th>No</th>
    <th>ID Transaksi</th>
    <th>Nama Kasir</th>
    <th>Tanggal</th>
    <th>Detail Produk</th>
    <th>Total</th>
</tr>

<?php
$no = 1;

while ($data = mysqli_fetch_assoc($query)) {
    $id_transaksi = (int) $data["id_transaksi"];

    $detail = mysqli_query($conn, "
        SELECT detail_transaksi.*, barang.nama_barang
        FROM detail_transaksi
        LEFT JOIN barang
        ON detail_transaksi.id_barang = barang.id_barang
        WHERE detail_transaksi.id_transaksi = $id_transaksi
    ");
?>

<tr>
    <td><?= $no++ ?></td>
    <td>#<?= $id_transaksi ?></td>
    <td><?= htmlspecialchars($data["nama_user"] ?? "-") ?></td>
    <td><?= htmlspecialchars($data["tanggal"] ?? "-") ?></td>

    <td>
        <div class="detail">
        <?php while ($item = mysqli_fetch_assoc($detail)) { ?>
            <?= htmlspecialchars($item["nama_barang"] ?? "Produk") ?>
            (<?= $item["jumlah"] ?> x
            Rp<?= number_format($item["harga_satuan"], 0, ",", ".") ?>)
            <br>
        <?php } ?>
        </div>
    </td>

    <td>
        <b>Rp<?= number_format($data["total"], 0, ",", ".") ?></b>
    </td>
</tr>

<?php } ?>

</table>

</div>
</body>
</html>
