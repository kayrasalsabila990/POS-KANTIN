<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION["id_user"])) {
    header("Location: index.php");
    exit;
}

$role = $_SESSION["role"];
$pesan = $_SESSION["pesan_produk"] ?? "";
$jenisPesan = $_SESSION["jenis_pesan_produk"] ?? "";

unset($_SESSION["pesan_produk"], $_SESSION["jenis_pesan_produk"]);

// PROSES AKSI OWNER
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if ($role != "Owner") {
        die("Akses ditolak!");
    }

    $aksi = $_POST["aksi"] ?? "";

    // EDIT PRODUK
    if ($aksi == "edit") {
        $id = (int) $_POST["id_barang"];
        $nama = trim($_POST["nama_barang"]);
        $id_kategori = (int) $_POST["id_kategori"];
        $harga = (float) $_POST["harga"];

        if ($nama != "" && $id_kategori > 0 && $harga >= 0) {
            $stmt = mysqli_prepare($conn,
                "UPDATE barang
                 SET nama_barang=?, id_kategori=?, harga=?
                 WHERE id_barang=?"
            );

            mysqli_stmt_bind_param($stmt, "sidi",
                $nama, $id_kategori, $harga, $id
            );

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION["pesan_produk"] = "Produk berhasil diperbarui!";
                $_SESSION["jenis_pesan_produk"] = "success";
            } else {
                $_SESSION["pesan_produk"] = "Produk gagal diperbarui!";
                $_SESSION["jenis_pesan_produk"] = "error";
            }
        } else {
            $_SESSION["pesan_produk"] = "Data edit tidak valid!";
            $_SESSION["jenis_pesan_produk"] = "error";
        }
    }

    // RESTOK PRODUK
    elseif ($aksi == "restok") {
        $id = (int) $_POST["id_barang"];
        $jumlah = (int) $_POST["jumlah"];

        if ($jumlah > 0) {
            $stmt = mysqli_prepare($conn,
                "UPDATE barang SET stok = stok + ? WHERE id_barang=?"
            );

            mysqli_stmt_bind_param($stmt, "ii", $jumlah, $id);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION["pesan_produk"] = "Stok berhasil ditambahkan!";
                $_SESSION["jenis_pesan_produk"] = "success";
            } else {
                $_SESSION["pesan_produk"] = "Restok gagal!";
                $_SESSION["jenis_pesan_produk"] = "error";
            }
        } else {
            $_SESSION["pesan_produk"] = "Jumlah restok harus lebih dari 0!";
            $_SESSION["jenis_pesan_produk"] = "error";
        }
    }

    // HAPUS PRODUK
    elseif ($aksi == "hapus") {
        $id = (int) $_POST["id_barang"];

        $stmt = mysqli_prepare($conn,
            "DELETE FROM barang WHERE id_barang=?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION["pesan_produk"] = "Produk berhasil dihapus!";
            $_SESSION["jenis_pesan_produk"] = "success";
        } else {
            $_SESSION["pesan_produk"] = "Produk tidak bisa dihapus karena sudah memiliki transaksi!";
            $_SESSION["jenis_pesan_produk"] = "error";
        }
    }

    header("Location: produk.php");
    exit;
}

// AMBIL DATA KATEGORI
$kategori = mysqli_query($conn,
    "SELECT * FROM kategori ORDER BY nama_kategori ASC"
);

// AMBIL DATA PRODUK
$query = mysqli_query($conn, "
    SELECT barang.*, kategori.nama_kategori
    FROM barang
    LEFT JOIN kategori
    ON barang.id_kategori = kategori.id_kategori
    ORDER BY barang.id_barang DESC
");

if (!$query) {
    die("Gagal mengambil data: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Produk</title>

<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    padding: 15px;
    background: #f7f3ed;
    color: #614637;
}

.container {
    background: white;
    padding: 20px;
    border-radius: 14px;
}

.top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.top h2 {
    margin: 0;
    font-size: 22px;
}

.search {
    width: 280px;
    max-width: 100%;
    padding: 10px 13px;
    border: 1px solid #ddd;
    border-radius: 9px;
    outline: none;
}

.search:focus {
    border-color: #92715c;
}

.info {
    padding: 11px 14px;
    border-radius: 8px;
    margin-bottom: 15px;
    font-size: 14px;
}

.success {
    background: #e7f5e9;
    color: #28763c;
}

.error {
    background: #fdeaea;
    color: #b33a3a;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

th {
    background: #835641;
    color: white;
    padding: 12px 10px;
    text-align: left;
    white-space: nowrap;
}

td {
    padding: 11px 10px;
    border-bottom: 1px solid #eee5dd;
}

tbody tr:hover {
    background: #faf7f3;
}

.stok {
    font-weight: bold;
}

.edit-btn {
    background: rgba(181, 139, 112, 0.15);
    color: #6b4938;
    border: 1px solid rgba(107, 73, 56, 0.2);
    padding: 7px 14px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    transition: 0.2s;
}

.edit-btn:hover {
    background: rgba(181, 139, 112, 0.3);
    border-color: #b58b70;
}
.empty {
    text-align: center;
    padding: 25px;
    color: #927c6e;
}

/* MODAL */
.modal {
    display: none;
    position: fixed;
    z-index: 999;
    inset: 0;
    background: rgba(0,0,0,0.45);
    justify-content: center;
    align-items: center;
    padding: 15px;
}

.modal-box {
    background: white;
    width: 440px;
    max-width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    padding: 22px;
    border-radius: 15px;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}

.modal-header h3 {
    margin: 0;
}

.close {
    border: none;
    background: none;
    font-size: 25px;
    cursor: pointer;
    color: #777;
}

.product-name {
    background: #f7f3ed;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 17px;
    font-weight: bold;
}

.form-group {
    margin-bottom: 13px;
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    font-size: 13px;
    font-weight: bold;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 8px;
    outline: none;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #92715c;
}

.section {
    border-top: 1px solid #eee;
    padding-top: 16px;
    margin-top: 17px;
}

.section h4 {
    margin: 0 0 12px;
}

.btn {
    width: 100%;
    padding: 10px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    margin-top: 5px;
}

.save {
    background: #835641;
    color: white;
}

.restock {
    background: #66896b;
    color: white;
}

.delete {
    background: #c45d5d;
    color: white;
}

.cancel {
    background: #eee;
    color: #555;
}

@media(max-width:600px) {
    .top {
        align-items: stretch;
    }

    .search {
        width: 100%;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="top">
        <h2>📦 Data Produk</h2>

        <input type="text"
            id="search"
            class="search"
            placeholder="🔍 Cari nama atau kategori produk...">
    </div>

    <?php if ($pesan != "") { ?>
        <div class="info <?= $jenisPesan ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php } ?>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>

                    <?php if ($role == "Owner") { ?>
                        <th>Aksi</th>
                    <?php } ?>
                </tr>
            </thead>

            <tbody id="tabelProduk">

            <?php
            $no = 1;
            while ($data = mysqli_fetch_assoc($query)) {
            ?>

                <tr class="baris-produk">
                    <td><?= $no++ ?></td>

                    <td class="nama">
                        <?= htmlspecialchars($data["nama_barang"]) ?>
                    </td>

                    <td class="kategori">
                        <?= htmlspecialchars($data["nama_kategori"] ?? "-") ?>
                    </td>

                    <td>
                        Rp<?= number_format($data["harga"], 0, ',', '.') ?>
                    </td>

                    <td class="stok">
                        <?= $data["stok"] ?>
                    </td>

                    <?php if ($role == "Owner") { ?>
                        <td>
                            <button type="button"
                                class="edit-btn"
                                onclick="bukaModal(
                                    '<?= (int) $data["id_barang"] ?>',
                                    '<?= htmlspecialchars($data["nama_barang"], ENT_QUOTES) ?>',
                                    '<?= (int) $data["id_kategori"] ?>',
                                    '<?= (float) $data["harga"] ?>',
                                    '<?= (int) $data["stok"] ?>'
                                )">
                                Edit
                            </button>
                        </td>
                    <?php } ?>
                </tr>

            <?php } ?>

            </tbody>
        </table>
    </div>

    <div id="tidakAda" class="empty" style="display:none;">
        Produk tidak ditemukan.
    </div>

</div>

<!-- MODAL EDIT -->
<?php if ($role == "Owner") { ?>

<div class="modal" id="modal">
    <div class="modal-box">

        <div class="modal-header">
            <h3>Kelola Produk</h3>
            <button class="close" onclick="tutupModal()">×</button>
        </div>

        <div class="product-name" id="namaTampil"></div>

        <!-- FORM EDIT -->
        <div class="section">
            <h4>✏️ Edit Produk</h4>

            <form method="POST">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id_barang" id="edit_id">

                <div class="form-group">
                    <label>Nama Produk</label>
                    <input type="text" name="nama_barang" id="edit_nama" required>
                </div>

                <div class="form-group">
                    <label>Kategori</label>
                    <select name="id_kategori" id="edit_kategori" required>
                        <?php
                        mysqli_data_seek($kategori, 0);
                        while ($kat = mysqli_fetch_assoc($kategori)) {
                        ?>
                            <option value="<?= $kat["id_kategori"] ?>">
                                <?= htmlspecialchars($kat["nama_kategori"]) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Harga</label>
                    <input type="number" name="harga" id="edit_harga" min="0" required>
                </div>

                <button type="submit" class="btn save">
                    SIMPAN PERUBAHAN
                </button>
            </form>
        </div>

        <!-- FORM RESTOK -->
        <div class="section">
            <h4>📦 Tambah Stok</h4>

            <form method="POST">
                <input type="hidden" name="aksi" value="restok">
                <input type="hidden" name="id_barang" id="restok_id">

                <div class="form-group">
                    <label>Jumlah Stok yang Ditambahkan</label>
                    <input type="number" name="jumlah" min="1" required>
                </div>

                <button type="submit" class="btn restock">
                    TAMBAH STOK
                </button>
            </form>
        </div>

        <!-- FORM HAPUS -->
        <div class="section">
            <h4>🗑️ Hapus Produk</h4>

            <form method="POST"
                onsubmit="return confirm('Yakin ingin menghapus produk ini?')">

                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id_barang" id="hapus_id">

                <button type="submit" class="btn delete">
                    HAPUS PRODUK
                </button>
            </form>
        </div>

        <button type="button" class="btn cancel" onclick="tutupModal()">
            TUTUP
        </button>

    </div>
</div>

<?php } ?>

<script>

// SEARCH PRODUK
document.getElementById("search").addEventListener("input", function() {

    let kata = this.value.toLowerCase();
    let baris = document.querySelectorAll(".baris-produk");
    let jumlah = 0;

    baris.forEach(function(row) {

        let nama = row.querySelector(".nama").textContent.toLowerCase();
        let kategori = row.querySelector(".kategori").textContent.toLowerCase();

        if (nama.includes(kata) || kategori.includes(kata)) {
            row.style.display = "";
            jumlah++;
        } else {
            row.style.display = "none";
        }

    });

    document.getElementById("tidakAda").style.display =
        jumlah == 0 ? "block" : "none";

});

// BUKA MODAL
function bukaModal(id, nama, kategori, harga, stok) {

    document.getElementById("modal").style.display = "flex";

    document.getElementById("namaTampil").textContent =
        nama + " | Stok saat ini: " + stok;

    document.getElementById("edit_id").value = id;
    document.getElementById("edit_nama").value = nama;
    document.getElementById("edit_kategori").value = kategori;
    document.getElementById("edit_harga").value = harga;

    document.getElementById("restok_id").value = id;
    document.getElementById("hapus_id").value = id;
}

// TUTUP MODAL
function tutupModal() {
    document.getElementById("modal").style.display = "none";
}

// Klik area luar modal untuk menutup
document.getElementById("modal")?.addEventListener("click", function(e) {
    if (e.target === this) {
        tutupModal();
    }
});

</script>

</body>
</html>