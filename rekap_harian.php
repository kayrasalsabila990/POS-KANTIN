<?php
session_start();
include "koneksi.php";

// Cek login
if (!isset($_SESSION["id_user"])) {
    header("Location: index.php");
    exit;
}

// Rekap penjualan hanya untuk Owner
if ($_SESSION["role"] !== "Owner") {
    die("Akses ditolak! Halaman ini hanya untuk Owner.");
}

// Mengambil rekap penjualan berdasarkan tanggal
$query = mysqli_query($conn, "
    SELECT 
        DATE(tanggal) AS tanggal_jual,
        COUNT(id_transaksi) AS jumlah_transaksi,
        SUM(total) AS pendapatan
    FROM transaksi
    GROUP BY DATE(tanggal)
    ORDER BY tanggal_jual DESC
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Rekap Penjualan Harian</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            padding: 20px;
            background: #f7f3ed;
            color: #49372d;
        }

        .judul {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .deskripsi {
            color: #8b7b70;
            margin-bottom: 25px;
        }

        .btn-cetak {
            background: rgba(139, 96, 69, 0.15);
            color: #6b4938;
            border: 1px solid rgba(139, 96, 69, 0.4);
            padding: 12px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 20px;
            backdrop-filter: blur(5px);
            transition: 0.3s;
        }

        .btn-cetak:hover {
            background: rgba(139, 96, 69, 0.25);
        }


        .tabel-container {
            width: 100%;
            overflow-x: auto;
            background: white;
            border-radius: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th {
            background: #6b4938;
            color: white;
            padding: 16px;
            text-align: left;
        }

        td {
            padding: 16px;
            border-bottom: 1px solid #eee;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .pendapatan {
            color: red;
            font-weight: bold;
        }

        .kosong {
            text-align: center;
            padding: 25px;
            color: #888;
        }

        /* TAMPILAN CETAK / PDF */
        @media print {
            body {
                background: white !important;
                color: black !important;
                padding: 0;
            }

            .btn-cetak {
                display: none !important;
            }

            .judul {
                color: black !important;
                font-size: 22px;
            }

            .posisi-cetak {
                display: flex;
                justify-content: flex-end;
                margin-bottom: 15px;
            }

            .deskripsi {
                color: black !important;
            }

            .tabel-container {
                overflow: visible;
                border-radius: 0;
            }

            table {
                width: 100%;
                border-collapse: collapse;
            }

            th {
                background: #ddd !important;
                color: black !important;
                border: 1px solid black;
            }

            td {
                color: black !important;
                border: 1px solid black;
            }

            .pendapatan {
                color: black !important;
            }

            @page {
                size: A4 landscape;
                margin: 15mm;
            }
        }
    </style>
</head>

<body>

    <div class="judul">📊 Rekap Penjualan Harian</div>

    <div class="deskripsi">
        Ringkasan pendapatan kantin berdasarkan tanggal.
    </div>

    <div class="posisi-cetak">
        <div style="display: flex; justify-content: flex-end; width: 100%;">
    <button class="btn-cetak" onclick="window.print()">
        🖨️ Cetak / Simpan PDF
    </button>
</div>
    </div>

    <div class="tabel-container">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Jumlah Transaksi</th>
                    <th>Total Pendapatan</th>
                </tr>
            </thead>

            <tbody>
                <?php
                $no = 1;

                if (mysqli_num_rows($query) > 0) {
                    while ($data = mysqli_fetch_assoc($query)) {
                ?>
                        <tr>
                            <td><?= $no++ ?></td>

                            <td>
                                <?= date("d-m-Y", strtotime($data["tanggal_jual"])) ?>
                            </td>

                            <td>
                                <?= $data["jumlah_transaksi"] ?>
                            </td>

                            <td class="pendapatan">
                                Rp<?= number_format($data["pendapatan"], 0, ',', '.') ?>
                            </td>
                        </tr>
                    <?php
                    }
                } else {
                    ?>
                    <tr>
                        <td colspan="4" class="kosong">
                            Belum ada data penjualan.
                        </td>
                    </tr>
                <?php
                }
                ?>
            </tbody>
        </table>
    </div>

</body>

</html>