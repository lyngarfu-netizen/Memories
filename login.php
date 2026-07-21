<?php
session_start();
include 'db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username   = trim($_POST['username']);
    $login_type = $_POST['login_type']; // 'password' atau 'pin'
    $input_val  = $_POST['credential']; // Nilai password atau pin yang ditaip

    $stmt = $conn->prepare("SELECT id, password, pin FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $hash_to_check = ($login_type === 'pin') ? $row['pin'] : $row['password'];

        if (password_verify($input_val, $hash_to_check)) {
            $_SESSION['user_id']  = $row['id'];
            $_SESSION['username'] = $username;
            header("Location: index.php");
            exit();
        } else {
            $error = ($login_type === 'pin') ? "PIN Salah!" : "Password Salah!";
        }
    } else {
        $error = "Username tidak wujud!";
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Dual-Mode</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .keypad-btn {
            width: 30%;
            height: 50px;
            font-size: 1.2rem;
            font-weight: bold;
            margin: 1.5%;
            border-radius: 12px;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100">
    <div class="form-box p-4 rounded-4 shadow" style="max-width: 400px; width: 100%;">
        <h3 class="fw-bold mb-3 text-warning text-center">Login Galeri</h3>
        
        <?php if(isset($_GET['registered'])): ?>
            <div class="alert alert-success py-2">Pendaftaran berjaya! Sila login.</div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger py-2"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Tab Pilihan Login -->
        <ul class="nav nav-pills nav-justified mb-3" id="loginTab">
            <li class="nav-item">
                <button class="nav-link active" onclick="switchMode('password')">🔑 Password</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" onclick="switchMode('pin')">🔢 Keypad PIN</button>
            </li>
        </ul>

        <form method="POST" id="loginForm">
            <input type="hidden" name="login_type" id="login_type" value="password">

            <div class="mb-3">
                <label class="form-label text-white">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label text-white" id="credentialLabel">Password</label>
                <input type="password" name="credential" id="credentialInput" class="form-control" required>
            </div>

            <!-- Keypad Visual (Hanya keluar bila pilih mode PIN) -->
            <div id="keypadArea" class="d-none text-center mb-3">
                <div class="d-flex flex-wrap justify-content-center">
                    <button type="button" class="btn btn-outline-light keypad-btn" onclick="pressKey('1')">1</button>
                    <button type="button" class="btn btn-outline-light keypad-btn" onclick="pressKey('2')">2</button>
                    <button type="button" class="btn btn-outline-light keypad-btn" onclick="pressKey('3')">3</button>
                    <button type="button" class="btn btn-outline-light keypad-btn" onclick="pressKey('4')">4</button>
                    <button type="button" class="btn btn-outline-light keypad-btn" onclick="pressKey('5')">5</button>
                    <button type="button" class="btn btn-outline-light keypad-btn" onclick="pressKey('6')">6</button>
                    <button type="button" class="btn btn-outline-light keypad-btn" onclick="pressKey('7')">7</button>
                    <button type="button" class="btn btn-outline-light keypad-btn" onclick="pressKey('8')">8</button>
                    <button type="button" class="btn btn-outline-light keypad-btn" onclick="pressKey('9')">9</button>
                    <button type="button" class="btn btn-outline-danger keypad-btn" onclick="clearKey()">⌫</button>
                    <button type="button" class="btn btn-outline-light keypad-btn" onclick="pressKey('0')">0</button>
                    <button type="button" class="btn btn-outline-warning keypad-btn" onclick="clearAll()">C</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 fw-bold">Masuk</button>
        </form>

        <p class="text-center text-white-50 mt-3 mb-0">Belum ada akaun? <a href="register.php" class="text-warning">Daftar Sini</a></p>
    </div>

    <script>
        function switchMode(mode) {
            const label = document.getElementById('credentialLabel');
            const input = document.getElementById('credentialInput');
            const typeInput = document.getElementById('login_type');
            const keypad = document.getElementById('keypadArea');
            const buttons = document.querySelectorAll('#loginTab .nav-link');

            typeInput.value = mode;
            input.value = ''; // Clear input bila tukar mode

            if (mode === 'pin') {
                label.innerText = 'PIN Nombor';
                input.placeholder = 'Tekan keypad di bawah';
                input.readOnly = true; // Supaya user guna keypad di skrin
                keypad.classList.remove('d-none');
                buttons[0].classList.remove('active');
                buttons[1].classList.add('active');
            } else {
                label.innerText = 'Password';
                input.placeholder = '';
                input.readOnly = false;
                keypad.classList.add('d-none');
                buttons[0].classList.add('active');
                buttons[1].classList.remove('active');
            }
        }

        function pressKey(num) {
            const input = document.getElementById('credentialInput');
            if (input.value.length < 6) { // Hadkan max 6 angka
                input.value += num;
            }
        }

        function clearKey() {
            const input = document.getElementById('credentialInput');
            input.value = input.value.slice(0, -1);
        }

        function clearAll() {
            document.getElementById('credentialInput').value = '';
        }
    </script>
</body>
</html>