<?php
session_start();

if (!isset($_SESSION["id_user"])) {
    header("Location: index.php");
    exit;
}

include "koneksi.php";

$nama = $_SESSION["nama_user"];
$role = $_SESSION["role"];
$halaman = $_GET["halaman"] ?? "dashboard";

// Total produk
$query_produk = mysqli_query($conn, "SELECT COUNT(*) AS total FROM barang");
$total_produk = mysqli_fetch_assoc($query_produk)["total"];

// Total transaksi
$query_transaksi = mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi");
$total_transaksi = mysqli_fetch_assoc($query_transaksi)["total"];

// Total pendapatan
$query_pendapatan = mysqli_query($conn, "SELECT SUM(total) AS pendapatan FROM transaksi");
$total_pendapatan = mysqli_fetch_assoc($query_pendapatan)["pendapatan"] ?? 0;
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
            background: #f7f3ed;
            color: #614637;
        }

        /* SIDEBAR */
        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #835641;
            color: white;
            padding: 25px 15px;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            overflow-x: hidden;
            z-index: 1000;
        }

        .logo {
            font-size: 23px;
            font-weight: bold;
            margin-bottom: 8px;
            padding-left: 5px;
        }

        .logo span {
            font-size: 28px;
        }

        .subtitle {
            color: #ddc9b9;
            font-size: 12px;
            margin-bottom: 30px;
            padding-left: 5px;
        }

        .menu {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: 0;
        }

        .menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 12px;
            margin-bottom: 7px;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-size: 14px;
            transition: 0.2s;
            flex-shrink: 0;
        }

        .menu a:hover,
        .menu a.active {
            background: #92715c;
        }

        .menu-icon {
            font-size: 19px;
            width: 23px;
            text-align: center;
        }

        /* LOGOUT */
        .menu a.logout {
            margin-top: auto;
            background: rgba(181, 139, 112, 0.55);
            margin-bottom: 0;
        }

        .menu a.logout:hover {
            background: #b58b70;
        }

        /* KONTEN UTAMA */
        .main {
            margin-left: 250px;
            min-height: 100vh;
            padding: 35px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            gap: 20px;
        }

        .header h1 {
            font-size: 28px;
            margin-bottom: 8px;
        }

        .header p {
            color: #927c6e;
        }

        .user {
            background: white;
            padding: 13px 20px;
            border-radius: 12px;
            font-size: 14px;
        }

        /* BANNER */
        .welcome {
            background: linear-gradient(120deg, #8b6048, #b58b70);
            color: white;
            padding: 30px;
            border-radius: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .welcome h2 {
            margin-bottom: 12px;
            font-size: 25px;
        }

        .welcome p {
            line-height: 1.7;
            color: #f3e8df;
        }

        .welcome-icon {
            font-size: 75px;
        }

        /* KARTU RINGKASAN */
        .section-title {
            margin-bottom: 18px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 23px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            gap: 17px;
            box-shadow: 0 3px 12px #00000008;
        }

        .card-icon {
            width: 55px;
            height: 55px;
            background: #f3e8df;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            flex-shrink: 0;
        }

        .card p {
            color: #927c6e;
            font-size: 14px;
            margin-bottom: 9px;
        }

        .card h2 {
            font-size: 25px;
        }

        /* INFORMASI */
        .content {
            background: white;
            padding: 25px;
            border-radius: 16px;
            line-height: 1.8;
        }

        .content h2 {
            margin-bottom: 12px;
        }

        .content p {
            color: #927c6e;
        }

        /* SCROLLBAR SIDEBAR */
        .sidebar::-webkit-scrollbar {
            width: 5px;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: #b58b70;
            border-radius: 10px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }

        /* RESPONSIVE */
        @media (max-width: 900px) {
            .cards {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <!-- SIDEBAR -->
    <div class="sidebar">

        <div class="logo">
            <span>🛒</span> POS KANTIN
        </div>

        <div class="subtitle">
            Point of Sale System
        </div>

        <div class="menu">

            <a href="dashboard.php?halaman=dashboard"
                class="<?= $halaman == 'dashboard' ? 'active' : '' ?>">
                <span class="menu-icon">🏠</span>
                Dashboard
            </a>

            <a href="dashboard.php?halaman=produk"
                class="<?= $halaman == 'produk' ? 'active' : '' ?>">
                <span class="menu-icon">📦</span>
                Data Produk
            </a>

            <?php if ($role == "Owner") { ?>
                <a href="dashboard.php?halaman=manajemen_produk"
                    class="<?= $halaman == 'manajemen_produk' ? 'active' : '' ?>">
                    <span class="menu-icon">📝</span>
                    Manajemen Produk
                </a>
            <?php } ?>

            <a href="dashboard.php?halaman=transaksi"
                class="<?= $halaman == 'transaksi' ? 'active' : '' ?>">
                <span class="menu-icon">🛍️</span>
                Transaksi
            </a>

            <a href="dashboard.php?halaman=riwayat"
                class="<?= $halaman == 'riwayat' ? 'active' : '' ?>">
                <span class="menu-icon">🧾</span>
                Riwayat Transaksi
            </a>

            <a href="dashboard.php?halaman=rekap"
                class="<?= $halaman == 'rekap' ? 'active' : '' ?>">
                <span class="menu-icon">📊</span>
                Rekap Penjualan
            </a>

            <?php if ($role == "Owner") { ?>
                <a href="dashboard.php?halaman=kasir"
                    class="<?= $halaman == 'kasir' ? 'active' : '' ?>">
                    <span class="menu-icon">👥</span>
                    Data Kasir
                </a>
            <?php } ?>

            <a href="logout.php" class="logout">
                <span class="menu-icon">🚪</span>
                Logout
            </a>

        </div>
    </div>

    <!-- KONTEN UTAMA -->
    <div class="main">

        <?php if ($halaman == "dashboard") { ?>

            <div class="header">
                <div>
                    <h1>Dashboard</h1>
                    <p>Ringkasan aktivitas POS Kantin</p>
                </div>

                <div class="user">
                    👤 <?= htmlspecialchars($nama) ?>
                    | <?= htmlspecialchars($role) ?>
                </div>
            </div>

            <div class="welcome">
                <div>
                    <h2>Selamat Datang di POS KANTIN!</h2>
                    <p>
                        Halo, <?= htmlspecialchars($nama) ?>!<br>
                        Kelola produk dan transaksi kantin dengan mudah.
                    </p>
                </div>

                <div class="welcome-icon">🛒</div>
            </div>

            <h2 class="section-title">Ringkasan Data</h2>

            <div class="cards">

                <div class="card">
                    <div class="card-icon">📦</div>
                    <div>
                        <p>Total Produk</p>
                        <h2><?= $total_produk ?></h2>
                    </div>
                </div>

                <div class="card">
                    <div class="card-icon">🧾</div>
                    <div>
                        <p>Total Transaksi</p>
                        <h2><?= $total_transaksi ?></h2>
                    </div>
                </div>

                <div class="card">
                    <div class="card-icon">💰</div>
                    <div>
                        <p>Total Pendapatan</p>
                        <h2>Rp<?= number_format($total_pendapatan, 0, ',', '.') ?></h2>
                    </div>
                </div>

            </div>

            <div class="content">
                <h2>📌 Informasi Sistem</h2>
                <p>
                    POS Kantin merupakan sistem Point of Sale
                    untuk membantu pengelolaan produk,
                    pencatatan transaksi, dan riwayat penjualan.
                </p>
            </div>

        <?php } elseif ($halaman == "produk") { ?>

            <h1>📦 Data Produk</h1>
            <br>

            <iframe src="produk.php"
                style="width:100%; height:85vh; border:none; background:white;">
            </iframe>

        <?php } elseif ($halaman == "manajemen_produk" && $role == "Owner") { ?>

            <h1>📝 Manajemen Produk</h1>
            <br>

            <iframe src="manajemen_produk.php"
                style="width:100%; height:85vh; border:none; background:white;">
            </iframe>

        <?php } elseif ($halaman == "transaksi") { ?>

            <h1>🛍️ Transaksi Penjualan</h1>
            <br>

            <iframe src="transaksi.php"
                style="width:100%; height:85vh; border:none; background:white;">
            </iframe>

        <?php } elseif ($halaman == "riwayat") { ?>

            <h1>🧾 Riwayat Transaksi</h1>
            <br>

            <iframe src="riwayat.php"
                style="width:100%; height:85vh; border:none; background:white;">
            </iframe>

        <?php } elseif ($halaman == "rekap") { ?>

            <h1>📊 Rekap Penjualan Harian</h1>
            <br>

            <iframe src="rekap_harian.php"
                style="width:100%; height:85vh; border:none; background:white;">
            </iframe>

        <?php } elseif ($halaman == "kasir" && $role == "Owner") { ?>

            <h1>👥 Data Kasir</h1>
            <br>

            <iframe src="kelola_kasir.php"
                style="width:100%; height:85vh; border:none; background:white;">
            </iframe>

        <?php } else { ?>

            <h1>Halaman tidak ditemukan</h1>

        <?php } ?>

    </div>

</body>
</html>