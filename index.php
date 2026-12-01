<?php
session_start();
require_once "koneksi.php";

$pesan = "";
$halaman = $_GET["halaman"] ?? "login";

// PROSES REGISTER
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";

    if ($aksi === "register") {
        $nama = trim($_POST["nama"] ?? "");
        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";

        if ($nama === "" || $username === "" || $password === "") {
            $pesan = "Semua kolom wajib diisi!";
            $halaman = "register";
        } else {
            $cek = mysqli_prepare($conn,
                "SELECT id_user FROM users WHERE username = ?"
            );
            mysqli_stmt_bind_param($cek, "s", $username);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {
                $pesan = "Username sudah digunakan!";
                $halaman = "register";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $role = "Kasir";

                $stmt = mysqli_prepare($conn,
                    "INSERT INTO users (nama_user, username, password, role)
                     VALUES (?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt, "ssss", $nama, $username, $hash, $role
                );

                if (mysqli_stmt_execute($stmt)) {
                    header("Location: index.php?halaman=login&daftar=berhasil");
                    exit;
                } else {
                    $pesan = "Registrasi gagal!";
                    $halaman = "register";
                }

                mysqli_stmt_close($stmt);
            }

            mysqli_stmt_close($cek);
        }
    }

    // PROSES LOGIN
    if ($aksi === "login") {
        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";

        $stmt = mysqli_prepare($conn,
            "SELECT id_user, nama_user, username, password, role
             FROM users WHERE username = ?"
        );

        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);

        $hasil = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($hasil);

        if ($user && password_verify($password, $user["password"])) {
            session_regenerate_id(true);

            $_SESSION["id_user"] = $user["id_user"];
            $_SESSION["nama_user"] = $user["nama_user"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"] = $user["role"];

            header("Location: dashboard.php");
            exit;
        } else {
            $pesan = "Username atau password salah!";
            $halaman = "login";
        }

        mysqli_stmt_close($stmt);
    }
}

// PESAN REGISTER BERHASIL
if (isset($_GET["daftar"]) && $_GET["daftar"] === "berhasil") {
    $pesan = "Registrasi berhasil! Silakan login.";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>POS KANTIN</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    overflow: hidden;
    position: relative;
    background: linear-gradient(135deg, #f8eee3, #dfc2a9, #b98b68);
    color: #543a2b;
}

/* EMOJI BACKGROUND */
.floating-icon {
    position: fixed;
    z-index: 1;
    pointer-events: none;
    font-size: 45px;
    opacity: 0.8;
    animation: melayang 4s ease-in-out infinite;
}

.toko {
    top: 9%;
    left: 12%;
    font-size: 65px;
}

.uang {
    top: 15%;
    right: 14%;
    font-size: 50px;
    animation-delay: 1s;
}

.uang2 {
    top: 42%;
    right: 7%;
    font-size: 38px;
    animation-delay: 2s;
}

.keranjang {
    top: 40%;
    left: 8%;
    font-size: 50px;
    animation-delay: 1.5s;
}

.makanan {
    bottom: 13%;
    left: 15%;
    animation-delay: 2s;
}

.kentang {
    bottom: 28%;
    left: 7%;
    font-size: 38px;
    animation-delay: 0.5s;
}

.minuman {
    bottom: 12%;
    right: 15%;
    animation-delay: 1.5s;
}

.mie {
    bottom: 30%;
    right: 8%;
    font-size: 40px;
    animation-delay: 2.5s;
}

@keyframes melayang {
    0%, 100% {
        transform: translateY(0);
    }

    50% {
        transform: translateY(-20px);
    }
}

/* KOTAK LOGIN */
.kotak {
    position: relative;
    z-index: 2;
    width: 90%;
    max-width: 400px;
    padding: 35px;
    background: #fffaf4;
    border: 1px solid #ffffff80;
    border-radius: 25px;
    box-shadow: 0 20px 50px #68452b30;
}

/* LOGO */
.logo {
    text-align: center;
    margin-bottom: 25px;
}

.logo-icon {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 75px;
    height: 75px;
    margin: 0 auto 12px;
    border-radius: 22px;
    background: #f0dfd0;
    font-size: 42px;
}

.logo h2 {
    font-size: 27px;
    letter-spacing: 1px;
}

.logo p {
    color: #a48a77;
    font-size: 13px;
    margin-top: 7px;
}

/* JUDUL */
h3 {
    text-align: center;
    margin-bottom: 25px;
    font-size: 21px;
}

/* FORM */
label {
    display: block;
    font-size: 13px;
    margin-bottom: 8px;
    font-weight: bold;
}

input {
    width: 100%;
    padding: 14px;
    margin-bottom: 18px;
    border: 1px solid #ddc8b5;
    border-radius: 11px;
    background: white;
    outline: none;
    color: #543a2b;
    transition: 0.3s;
}

input:focus {
    border-color: #9b7054;
    box-shadow: 0 0 0 4px #b98b6825;
}

/* TOMBOL */
button {
    width: 100%;
    padding: 14px;
    background: linear-gradient(120deg, #8b6045, #b58b70);
    color: white;
    border: none;
    border-radius: 11px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
    box-shadow: 0 5px 15px #8b604540;
}

button:hover {
    transform: translateY(-3px);
    box-shadow: 0 9px 20px #8b604555;
}

button:active {
    transform: scale(0.97);
}

/* PESAN */
.pesan {
    text-align: center;
    font-size: 13px;
    padding: 11px;
    border-radius: 9px;
    background: #f0dfd0;
    color: #704c36;
    margin-bottom: 18px;
}

/* LINK */
.tautan {
    text-align: center;
    font-size: 13px;
    margin-top: 22px;
    color: #927c6e;
}

a {
    color: #8b6045;
    font-weight: bold;
    text-decoration: none;
}

a:hover {
    color: #b58b70;
    text-decoration: underline;
}

/* RESPONSIVE */
@media (max-width: 480px) {
    .kotak {
        padding: 27px;
    }

    .floating-icon {
        font-size: 30px;
    }

    .toko {
        font-size: 43px;
    }
}
</style>
</head>

<body>

<!-- EMOJI YANG MELAYANG -->
<div class="floating-icon toko">🏪</div>
<div class="floating-icon uang">💸</div>
<div class="floating-icon uang2">💵</div>
<div class="floating-icon keranjang">🛒</div>
<div class="floating-icon makanan">🍔</div>
<div class="floating-icon kentang">🍟</div>
<div class="floating-icon minuman">🥤</div>
<div class="floating-icon mie">🍜</div>

<!-- KOTAK LOGIN DAN REGISTER -->
<div class="kotak">

    <div class="logo">
        <div class="logo-icon">🏪</div>
        <h2>POS KANTIN</h2>
        <p>Point of Sale System</p>
    </div>

    <?php if ($pesan !== ""): ?>
        <p class="pesan">
            <?= htmlspecialchars($pesan) ?>
        </p>
    <?php endif; ?>

    <?php if ($halaman === "register"): ?>

        <h3>Daftar Akun Kasir</h3>

        <form method="POST" action="index.php?halaman=register">
            <input type="hidden" name="aksi" value="register">

            <label>Nama Lengkap</label>
            <input type="text" name="nama"
                   placeholder="Masukkan nama lengkap" required>

            <label>Username</label>
            <input type="text" name="username"
                   placeholder="Buat username" required>

            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Buat password" required>

            <button type="submit">Daftar Sekarang</button>
        </form>

        <p class="tautan">
            Sudah punya akun?
            <a href="index.php?halaman=login">Login</a>
        </p>

    <?php else: ?>

        <h3>Selamat Datang!</h3>

        <form method="POST" action="index.php?halaman=login">
            <input type="hidden" name="aksi" value="login">

            <label>Username</label>
            <input type="text" name="username"
                   placeholder="Masukkan username" required>

            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Masukkan password" required>

            <button type="submit">Login Sekarang</button>
        </form>

        <p class="tautan">
            Belum punya akun?
            <a href="index.php?halaman=register">Register</a>
        </p>

    <?php endif; ?>

</div>

</body>
</html>
