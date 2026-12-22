<?php
session_start();
include '../config/config.php';

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];

/* ================= DATA JADWAL ================= */
$query = mysqli_query($conn, "SELECT * FROM jadwal ORDER BY tanggal ASC, jam_mulai ASC");

function hariIndonesia($tanggal){
    $hari = [
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    ];

    return $hari[date('l', strtotime($tanggal))];
}

function getStatus($tanggal, $mulai, $selesai){
    $now = date('Y-m-d H:i:s');
    $start = $tanggal . ' ' . $mulai;
    $end = $tanggal . ' ' . $selesai;

    if($now < $start){
        return "akan";
    }elseif($now >= $start && $now <= $end){
        return "berlangsung";
    }else{
        return "selesai";
    }
}

/* ================= SIMPAN PRESENSI ================= */
if(isset($_GET['hadir'])){
    $jadwal_id = $_GET['hadir'];

    mysqli_query($conn, "INSERT INTO presensi (jadwal_id, status, tanggal_presensi)
    VALUES ('$jadwal_id', 'Hadir', NOW())");

    header("Location: presensi.php");
    exit;
}

if(isset($_GET['absen'])){
    $jadwal_id = $_GET['absen'];

    mysqli_query($conn, "INSERT INTO presensi (jadwal_id, status, tanggal_presensi)
    VALUES ('$jadwal_id', 'Absen', NOW())");

    header("Location: presensi.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Presensi</title>

<link rel="stylesheet" href="../assets/css/dashboard.css">

<style>
.presensi-wrapper {
    margin-top: 20px;
}

.presensi-card {
    background: #24a6d8;
    color: white;
    padding: 18px;
    border-radius: 12px;
    margin-bottom: 15px;
    box-shadow: 0 3px 8px rgba(0,0,0,0.12);
    transition: 0.2s;
}

.presensi-card:hover {
    transform: scale(1.01);
}

.presensi-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.presensi-info h3 {
    margin: 0 0 6px 0;
    font-size: 20px;
}

.presensi-info p {
    margin: 3px 0;
    font-size: 14px;
}

.presensi-actions {
    display: flex;
    gap: 10px;
}

.btn-presensi {
    padding: 9px 16px;
    border-radius: 9px;
    border: none;
    color: white;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: 0.2s;
}

.btn-presensi:hover {
    transform: translateY(-2px);
}

.btn-hadir {
    background: #1d4ed8;
}

.btn-absen {
    background: #1e40af;
}

.badge {
    font-weight: bold;
    letter-spacing: 0.5px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
    color: white;
    display: inline-block;
    margin-top: 8px;
}

.badge.akan { background:#f59e0b; }
.badge.berlangsung { background:#22c55e; }
.badge.selesai { background:#9ca3af; }

.subtitle {
    color: #2563eb;
    font-size: 15px;
    font-weight: bold;
    margin-top: -5px;
    margin-bottom: 20px;
}

@media(max-width:768px){
    .presensi-top {
        flex-direction: column;
        align-items: flex-start;
    }

    .presensi-actions {
        width: 100%;
        justify-content: flex-end;
    }
}
</style>
</head>

<body>

<div class="mobile-header">
    <div class="mobile-left">
        <div class="hamburger" onclick="toggleSidebar()">☰</div>
        <div class="welcome-text">
            <h3>SIM MSS</h3>
        </div>
    </div>

    <div class="role-badge">
        👤 <?= $_SESSION['role']; ?>
    </div>
</div>

<div class="sidebar" id="sidebar">
    <div class="mobile-nav-title">Navigasi</div>
    <div class="menu">

        <a href="dashboard.php"><span>📊</span> Dashboard</a>
        <a href="jadwal.php"><span>📅</span> Jadwal</a>

        <?php if ($role != 'Member'): ?>
            <a href="presensi.php"><span>📝</span> Presensi</a>
        <?php endif; ?>

        <?php if ($role == 'Member'): ?>
            <a href="presensi_pribadi.php"><span>📝</span> Presensi Pribadi</a>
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

<div class="topbar">
    <div class="topbar-left">
        <div class="hamburger-desktop" onclick="toggleSidebar()">☰</div>
        <div class="user-info">
            <h3>SIM MSS</h3>
        </div>
    </div>

    <div class="topbar-right">
        <div class="role-badge">
            👤 <?= $_SESSION['role']; ?>
        </div>
    </div>
</div>

<div class="content">
<div class="main-card">

<h2 class="title">Presensi</h2>
<p class="subtitle">Daftar sesi latihan yang tersedia</p>

<div class="presensi-wrapper">

<?php while($row = mysqli_fetch_assoc($query)) : 
$status = getStatus($row['tanggal'], $row['jam_mulai'], $row['jam_selesai']);
$jadwalText = hariIndonesia($row['tanggal']) . ' ' . 
              date('H:i', strtotime($row['jam_mulai'])) . ' - ' . 
              date('H:i', strtotime($row['jam_selesai']));
?>

    <div class="presensi-card">
        <div class="presensi-top">

            <div class="presensi-info">
                <h3><?= $row['nama_kelas']; ?></h3>
                <p>Level <?= $row['level']; ?></p>
                <p><?= $jadwalText; ?></p>

                <span class="badge <?= $status; ?>">
                    <?= strtoupper($status); ?>
                </span>
            </div>

            <div class="presensi-actions">
                <a href="?absen=<?= $row['jadwal_id']; ?>" 
                   onclick="return confirm('Tandai absen?')" 
                   class="btn-presensi btn-absen">
                   Absen
                </a>

                <a href="?hadir=<?= $row['jadwal_id']; ?>" 
                   onclick="return confirm('Tandai hadir?')" 
                   class="btn-presensi btn-hadir">
                   Hadir
                </a>
            </div>

        </div>
    </div>

<?php endwhile; ?>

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
</script>

</body>
</html>