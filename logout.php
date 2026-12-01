```php
<?php
session_start();

// Menghapus semua data session
$_SESSION = [];

// Mengakhiri session login
session_destroy();

// Kembali ke halaman login
header("Location: index.php");
exit;
?>
