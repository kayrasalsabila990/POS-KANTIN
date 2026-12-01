<?php
session_start();
if (isset($_GET['registered'])) {
    $error = "Registrasi berhasil! Silakan login.";
}

require_once "koneksi.php";

$error = "";

if (isset($_SESSION['id_user'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_user, nama_user, username, password, role
         FROM users WHERE username = ?"
    );

    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);

        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nama_user'] = $user['nama_user'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        header("Location: index.php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }

    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - POS Kantin</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #f5e6d3, #c49a6c);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-box {
            background: #fffaf4;
            width: 350px;
            max-width: 90%;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px #0002;
        }

        h2 {
            text-align: center;
            color: #68452e;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #8b735e;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin: 12px 0 6px;
            color: #68452e;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #d7c0a5;
            border-radius: 8px;
        }

        button {
            width: 100%;
            padding: 12px;
            margin-top: 20px;
            background: #8b6040;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }

        button:hover {
            background: #68452e;
        }

        .error {
            color: #b42318;
            text-align: center;
            font-size: 14px;
        }
    </style>
</head>

<body>
    <div class="login-box">
        <h2>POS KANTIN</h2>
        <p class="subtitle">Silakan login untuk melanjutkan</p>

        <?php if ($error != ""): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST">
            <label>Username</label>
            <input type="text" name="username"
                   placeholder="Masukkan username" required>

            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Masukkan password" required>

            <button type="submit">Login</button>
        </form>
    </div>
</body>
</html>