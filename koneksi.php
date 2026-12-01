<?php
$conn =mysqli_connect("localhost", "root", "", "pos_kantin");

if ($conn) {
    
}

if (!$conn) {
    die ("Koneksi database gagal:" .
mysqli_connect_error());
}
?>
