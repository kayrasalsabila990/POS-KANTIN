
<?php
require_once "koneksi.php";

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama = trim($_POST["nama"]);
    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    if ($nama == "" || $username == "" || $password == "") {
        $pesan = "Semua kolom wajib diisi!";
    } else {
        $cek = mysqli_prepare(
            $conn,
            "SELECT id_user FROM users WHERE username = ?"
        );
        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {
            $pesan = "Username sudah digunakan!";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = "Kasir";

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users (nama_user, username, password, role)
                 VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt, "ssss", $nama, $username, $hash, $role
            );

            if (mysqli_stmt_execute($stmt)) {
    header("Location: login.php?registered=1");
    exit;
}

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($cek);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register POS Kantin</title>
</head>
<body>
    <h2>Register POS Kantin</h2>

    <p><?= htmlspecialchars($pesan) ?></p>

    <form method="POST">
        <label>Nama lengkap</label><br>
        <input type="text" name="nama" required><br><br>

        <label>Username</label><br>
        <input type="text" name="username" required><br><br>

        <label>Password</label><br>
        <input type="password" name="password" required><br><br>

        <button type="submit">Daftar</button>
    </form>

    <p>Sudah punya akun? <a href="login.php">Login di sini</a></p>
</body>
</html>
