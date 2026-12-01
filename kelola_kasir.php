
<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Owner") {
    header("Location: index.php");
    exit;
}

$query = mysqli_query($conn, "SELECT * FROM users WHERE role = 'Kasir'");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Data Pengguna Kasir</title>
</head>
<body>

<h1>Data Pengguna Kasir</h1>
<p>Daftar akun Kasir yang sudah melakukan Register.</p>

<table border="1" cellpadding="10">
    <tr>
        <th>No</th>
        <th>Nama Lengkap</th>
        <th>Username</th>
        <th>Role</th>
    </tr>

    <?php
    $no = 1;
    while ($data = mysqli_fetch_assoc($query)) {
    ?>
    <tr>
        <td><?= $no++ ?></td>
        <td><?= htmlspecialchars($data["nama_user"]) ?></td>
        <td><?= htmlspecialchars($data["username"]) ?></td>
        <td><?= htmlspecialchars($data["role"]) ?></td>
    </tr>
    <?php } ?>

</table>

<br>
<a href="dashboard.php">Kembali ke Dashboard</a>

</body>
</html>
