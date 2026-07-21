<?php
include 'db.php';
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $pin      = password_hash($_POST['pin'], PASSWORD_DEFAULT); // Hash PIN juga!

    // Semak jika username dah wujud
    $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    
    if ($check->get_result()->num_rows > 0) {
        $message = "Username ini sudah digunakan!";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (username, password, pin) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $password, $pin);
        if ($stmt->execute()) {
            header("Location: login.php?registered=1");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akaun</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100">
    <div class="form-box p-4 rounded-4 shadow style-card" style="max-width: 400px; width: 100%;">
        <h3 class="fw-bold mb-3 text-warning text-center">Daftar Akaun Baru</h3>
        <?php if($message): ?>
            <div class="alert alert-danger py-2"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <label class="form-label text-white">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label text-white">Password (Teks)</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label text-white">PIN (4 - 6 Angka)</label>
                <input type="password" name="pin" class="form-control" pattern="[0-9]{4,6}" maxlength="6" inputmode="numeric" placeholder="Cth: 1234" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-bold">Daftar Akaun</button>
        </form>
        <p class="text-center text-white-50 mt-3 mb-0">Dah ada akaun? <a href="login.php" class="text-warning">Login Sini</a></p>
    </div>
</body>
</html>