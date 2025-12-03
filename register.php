<?php
session_start();

// Jika user sudah login, redirect ke index
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header("Location: index.php");
    exit;
}

// Inisialisasi pesan
$register_error = "";
$register_success = "";

// --- LOGIKA PENDAFTARAN ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $db_host = "localhost";   
    $db_user = "root";        
    $db_pass = "";            
    $db_name = "purewave_db"; 
    $db_port = 8111; 
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);

    if ($conn->connect_error) { die("Koneksi gagal: " . $conn->connect_error); }

    // 1. Ambil Data
    $nama_depan = trim($_POST['nama_depan']);
    $nama_belakang = trim($_POST['nama_belakang']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    // 2. Validasi
    if (empty($nama_depan) || empty($nama_belakang) || empty($password) || empty($confirm_password)) {
        $register_error = "Mohon lengkapi semua kolom.";
    } elseif ($password !== $confirm_password) {
        $register_error = "Konfirmasi kata sandi tidak cocok.";
    } elseif (strlen($password) < 6) {
        $register_error = "Kata sandi minimal 6 karakter.";
    } else {
        // 3. Cek Duplikat
        $sql_check = "SELECT id FROM users WHERE nama_depan = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("s", $nama_depan);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $register_error = "Nama depan ini sudah terdaftar.";
        } else {
            // 4. Logika Role Otomatis (Fitur Testing)
            // Jika nama mengandung "Admin", otomatis jadi admin. Selain itu member.
            $role = 'member'; 
            if (stripos($nama_belakang, 'Admin') !== false || stripos($nama_depan, 'Admin') !== false) {
                $role = 'admin';
            }

            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $sql_insert = "INSERT INTO users (nama_depan, nama_belakang, password, role) VALUES (?, ?, ?, ?)";
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->bind_param("ssss", $nama_depan, $nama_belakang, $password_hash, $role);

            if ($stmt_insert->execute()) {
                $register_success = "Pendaftaran berhasil! Silakan login.";
            } else {
                $register_error = "Terjadi kesalahan sistem.";
            }
            $stmt_insert->close();
        }
        $stmt_check->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - PureWave</title>
    
    <link rel="stylesheet" href="style.css?v=3.2">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        /* Style Khusus Halaman Ini (Background Laut) */
        body {
            background-image: url('images/airlaut.jpg') !important;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            background-color: rgba(0, 0, 0, 0.4);
            background-blend-mode: multiply;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
        }
        /* Kartu Putih */
        .form-container {
            background-color: #ffffff !important;
            margin-top: 80px; /* Supaya tidak ketutup navbar */
        }
    </style>
</head>
<body>

    <?php 
    // Set variabel agar navbar jadi transparan
    $is_homepage = true; 
    include 'navbar.php'; 
    ?>

    <div class="form-container">
        <div class="form-header">
            <div class="logo-icon" style="color: #2563eb;"><i class="fas fa-tint"></i></div>
            <h2>Daftar Akun Baru</h2>
            <p style="color: #64748b; margin-top: 0.5rem;">Lengkapi data diri Anda untuk bergabung.</p>
        </div>

        <?php if (!empty($register_error)): ?>
            <div class="error-message" style="background-color: #fee2e2; color: #ef4444; padding: 10px; border-radius: 6px; margin-bottom: 15px; text-align: center; font-weight: bold; border: 1px solid #fecaca;">
                <?php echo $register_error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($register_success)): ?>
            <div class="success-message" style="background-color: #d1fae5; color: #065f46; padding: 10px; border-radius: 6px; margin-bottom: 15px; text-align: center; font-weight: bold; border: 1px solid #a7f3d0;">
                <?php echo $register_success; ?>
                <br><a href="login.php" style="color: #059669; text-decoration: underline; margin-top: 10px; display: inline-block; font-weight: 700;">Klik di sini untuk Masuk</a>
            </div>
        <?php else: ?>

        <form action="register.php" method="POST">
            
            <div style="display: flex; gap: 1rem; margin-bottom: 1rem;">
                <div class="form-group" style="flex: 1; margin-bottom: 0;">
                    <label for="nama_depan">Nama Depan</label>
                    <div class="input-with-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" id="nama_depan" name="nama_depan" placeholder="Budi" required value="<?php echo isset($nama_depan) ? htmlspecialchars($nama_depan) : ''; ?>">
                    </div>
                </div>

                <div class="form-group" style="flex: 1; margin-bottom: 0;">
                    <label for="nama_belakang">Nama Belakang</label>
                    <div class="input-with-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" id="nama_belakang" name="nama_belakang" placeholder="Santoso" required value="<?php echo isset($nama_belakang) ? htmlspecialchars($nama_belakang) : ''; ?>">
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Kata Sandi</label>
                <div class="input-with-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="Minimal 6 karakter" required>
                </div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Konfirmasi Kata Sandi</label>
                <div class="input-with-icon">
                    <i class="fas fa-lock-open"></i>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi kata sandi" required>
                </div>
            </div>

            <button type="submit" class="submit-button" style="margin-top: 1rem;">Daftar Sekarang</button>

            <div class="bottom-link" style="margin-top: 1.5rem;">
                Sudah punya akun? <a href="login.php" style="color: #2563eb; font-weight: 700;">Masuk di sini</a>
            </div>
        </form>
        <?php endif; ?>
    </div>

</body>
</html>