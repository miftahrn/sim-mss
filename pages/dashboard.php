<?php
session_start();
include '../config/config.php';

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'] ?? 0;

/* =========================
   DEFAULT VALUE
========================= */

$box1_title = "";
$box1_value = "-";

$box2_title = "";
$box2_value = "-";

$box3_title = "";
$box3_value = "-";

/* =========================
   MEMBER
========================= */

if ($role == "Member") {

    $box1_title = "📅 Jadwal Terdekat";

    $jadwal = mysqli_query($conn, "
        SELECT * FROM jadwal 
        WHERE tanggal >= CURDATE() 
        ORDER BY tanggal ASC 
        LIMIT 1
    ");

    if ($jadwal && mysqli_num_rows($jadwal) > 0) {
        $data = mysqli_fetch_assoc($jadwal);
        $box1_value = date('d M Y', strtotime($data['tanggal'])) .
            " - " . $data['jam_mulai'] . " s/d " . $data['jam_selesai'];
    } else {
        $box1_value = "Belum ada jadwal";
    }

    $box2_title = "✅ Total Kehadiran";

    $presensi = mysqli_query($conn, "
        SELECT COUNT(*) as total 
        FROM presensi 
        WHERE member_id='$user_id' 
        AND status='Hadir'
    ");
    $data = mysqli_fetch_assoc($presensi);
    $box2_value = $data['total'] . " kali hadir";

    $box3_title = "💳 Status Transaksi Terakhir";

    $transaksi = mysqli_query($conn, "
        SELECT status FROM transaksi
        WHERE member_id='$user_id'
        ORDER BY id DESC LIMIT 1
    ");

    if ($transaksi && mysqli_num_rows($transaksi) > 0) {
        $data = mysqli_fetch_assoc($transaksi);
        $box3_value = $data['status'];
    } else {
        $box3_value = "Belum ada transaksi";
    }
}

/* =========================
   ADMIN
========================= */

if ($role == "Admin") {

    $box1_title = "👥 Total Member";
    $q1 = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role='Member'");
    $data = mysqli_fetch_assoc($q1);
    $box1_value = $data['total'] . " Member";

    $box2_title = "📅 Total Jadwal";
    $q2 = mysqli_query($conn, "SELECT COUNT(*) as total FROM jadwal");
    $data = mysqli_fetch_assoc($q2);
    $box2_value = $data['total'] . " Jadwal";

    $box3_title = "💳 Total Transaksi";
    $q3 = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi");
    $data = mysqli_fetch_assoc($q3);
    $box3_value = $data['total'] . " Transaksi";
}

/* =========================
   PELATIH
========================= */

if ($role == "Pelatih") {

    $box1_title = "📅 Jadwal Hari Ini";
    $q1 = mysqli_query($conn, "
        SELECT COUNT(*) as total FROM jadwal 
        WHERE tanggal = CURDATE()
    ");
    $data = mysqli_fetch_assoc($q1);
    $box1_value = $data['total'] . " Jadwal";

    $box2_title = "📝 Presensi Hari Ini";
    $q2 = mysqli_query($conn, "
        SELECT COUNT(*) as total FROM presensi 
        WHERE tanggal = CURDATE()
    ");
    $data = mysqli_fetch_assoc($q2);
    $box2_value = $data['total'] . " Data";

    $box3_title = "💳 Transaksi Pending";
    $q3 = mysqli_query($conn, "
        SELECT COUNT(*) as total FROM transaksi 
        WHERE status='Pending'
    ");
    $data = mysqli_fetch_assoc($q3);
    $box3_value = $data['total'] . " Pending";
}
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SIM MSS</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body>

    <!-- ================= MOBILE HEADER ================= -->
    <div class="mobile-header">
        <div class="mobile-left">
            <div class="hamburger" onclick="toggleSidebar()">☰</div>
            <div class="welcome-text">
                <small>Selamat datang</small>
                <div class="username"><?= $_SESSION['username']; ?></div>
            </div>
        </div>

        <div class="role-badge">
            👤 <?= $_SESSION['role']; ?>
        </div>
    </div>

    <!-- ================= SIDEBAR ================= -->
    <div class="sidebar" id="sidebar">
        <div class="mobile-nav-title">Navigasi</div>
        <div class="menu">

            <a href="dashboard.php"><span>📊</span> Dashboard</a>

            <a href="jadwal.php"><span>📅</span> Jadwal</a>

            <?php if ($role != 'Member'): ?>
                <a href="presensi.php"><span>📝</span> Presensi</a>
            <?php endif; ?>

            <?php if ($role == 'Member'): ?>
                <a href="presensi.php"><span>📝</span> Presensi Pribadi</a>
            <?php endif; ?>

            <a href="transaksi.php"><span>💳</span> Transaksi</a>

            <?php if ($role == 'Admin'): ?>
                <a href="cetak_laporan.php"><span>📑</span> Cetak Laporan</a>
                <a href="member.php"><span>👥</span> Member</a>
            <?php endif; ?>

            <a href="logout.php"><span>🚪</span> Logout</a>
        </div>
    </div>

    <div class="overlay" id="overlay" onclick="closeSidebar()"></div>

    <!-- ================= TOPBAR ================= -->
    <div class="topbar">
        <div class="topbar-left">
            <div class="hamburger-desktop" onclick="toggleSidebar()">☰</div>
            <div class="user-info">
                <small>Selamat datang</small>
                <div class="username"><?= $_SESSION['username']; ?></div>
            </div>
        </div>
        <div class="topbar-right">
            <div class="role-badge">
                👤 <?= $_SESSION['role']; ?>
            </div>
        </div>
    </div>

    <!-- ================= CONTENT ================= -->
    <div class="content">
        <div class="main-card">

            <h2 class="title">Muslimah Swimming Squad</h2>

            <div class="logo-center">
                <img src="../assets/img/login/login-logo.png" alt="Logo MSS">
            </div>

            <div class="section-title">Informasi</div>

            <div class="info-box">
                <div><?= $box1_title ?></div>
                <br>
                <small><?= $box1_value ?></small>
            </div>

            <div class="info-box dark">
                <div><?= $box2_title ?></div>
                <br>
                <small><?= $box2_value ?></small>
            </div>

            <div class="info-box">
                <div><?= $box3_title ?></div>
                <br>
                <small><?= $box3_value ?></small>
            </div>

            <div class="section-title">Pengumuman</div>

            <div class="announcement">
                Tetap semangat latihan 💙<br>
                Periksa jadwal secara berkala untuk update terbaru.<br>
                Hubungi pelatih jika ada kendala presensi.
            </div>

        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById("sidebar");
            const overlay = document.getElementById("overlay");

            sidebar.classList.toggle("active");

            if (window.innerWidth >= 992) {
                document.body.classList.toggle("desktop-sidebar-open");
            } else {
                overlay.classList.toggle("active");
            }
        }

        function closeSidebar() {
            document.getElementById("sidebar").classList.remove("active");
            document.getElementById("overlay").classList.remove("active");
            document.body.classList.remove("desktop-sidebar-open");
        }

        document.addEventListener("keydown", function (e) {
            if (e.key === "Escape") {
                closeSidebar();
            }
        });
    </script>

</body>

</html>