<?php
session_start();
include '../config/config.php';

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];

$query = mysqli_query($conn, "SELECT * FROM transaksi ORDER BY id DESC");

function ambilData($row, $keys, $default = ''){
    foreach($keys as $key){
        if(isset($row[$key]) && $row[$key] !== ''){
            return $row[$key];
        }
    }
    return $default;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Transaksi</title>

<link rel="stylesheet" href="../assets/css/dashboard.css">

<style>
.subtitle {
    color: #2563eb;
    font-size: 15px;
    font-weight: bold;
    margin-top: -5px;
    margin-bottom: 20px;
}

.transaksi-wrapper {
    margin-top: 20px;
}

.produk-card {
    background: #24a6d8;
    color: white;
    padding: 14px;
    border-radius: 12px;
    margin-bottom: 15px;
    box-shadow: 0 3px 8px rgba(0,0,0,0.12);
    display: flex;
    align-items: center;
    gap: 15px;
}

.produk-img {
    width: 75px;
    height: 75px;
    background: white;
    border-radius: 10px;
    overflow: hidden;
    flex-shrink: 0;
}

.produk-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.produk-info {
    flex: 1;
}

.produk-info h3 {
    margin: 0 0 5px 0;
    font-size: 18px;
}

.produk-info p {
    margin: 3px 0;
    font-size: 14px;
}

.qty-box {
    display: flex;
    align-items: center;
    background: #1f78a8;
    border-radius: 8px;
    overflow: hidden;
}

.qty-box button {
    background: #1d4ed8;
    color: white;
    border: none;
    width: 34px;
    height: 34px;
    cursor: pointer;
    font-size: 18px;
}

.qty-box input {
    width: 42px;
    height: 34px;
    text-align: center;
    border: none;
    background: #1f78a8;
    color: white;
    font-weight: bold;
}

.btn-pesan {
    margin-top: 18px;
    width: 100%;
    padding: 12px;
    background: linear-gradient(135deg, #2f80ed, #1c5db6);
    color: white;
    border: none;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
}

.btn-pesan:hover {
    transform: translateY(-2px);
}

@media(max-width:768px){
    .produk-card {
        align-items: flex-start;
    }

    .qty-box button {
        width: 30px;
        height: 30px;
    }

    .qty-box input {
        width: 34px;
        height: 30px;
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

<h2 class="title">Transaksi</h2>
<p class="subtitle">Cek transaksi anda sebelum memesan</p>

<div class="transaksi-wrapper">

<?php if($query && mysqli_num_rows($query) > 0): ?>
<?php while($row = mysqli_fetch_assoc($query)) : 

$nama = ambilData($row, ['nama_produk','produk','nama_barang','nama'], 'Kaos MSS');
$ukuran = ambilData($row, ['ukuran','size'], 'S - XL');
$harga = ambilData($row, ['harga','total','harga_produk'], 120000);
$gambar = ambilData($row, ['gambar','foto','image'], '');

?>

<div class="produk-card">
    <div class="produk-img">
        <?php if($gambar != ''): ?>
            <img src="../assets/img/<?= $gambar; ?>" alt="<?= $nama; ?>">
        <?php endif; ?>
    </div>

    <div class="produk-info">
        <h3><?= $nama; ?></h3>
        <p>Size = <?= $ukuran; ?></p>
        <p>Rp <?= number_format($harga, 0, ',', '.'); ?></p>
    </div>

    <div class="qty-box">
        <button type="button" onclick="kurang(this)">-</button>
        <input type="text" value="0" readonly>
        <button type="button" onclick="tambah(this)">+</button>
    </div>
</div>

<?php endwhile; ?>

<?php else: ?>

<div class="produk-card">
    <div class="produk-img"></div>

    <div class="produk-info">
        <h3>Kaos MSS</h3>
        <p>Size = S - XL</p>
        <p>Rp 120.000</p>
    </div>

    <div class="qty-box">
        <button type="button" onclick="kurang(this)">-</button>
        <input type="text" value="0" readonly>
        <button type="button" onclick="tambah(this)">+</button>
    </div>
</div>

<?php endif; ?>

<button class="btn-pesan" onclick="alert('Pesanan berhasil diproses')">
    Pesan Sekarang
</button>

</div>

</div>
</div>

<script>
function tambah(btn){
    let input = btn.parentElement.querySelector("input");
    input.value = parseInt(input.value) + 1;
}

function kurang(btn){
    let input = btn.parentElement.querySelector("input");
    let nilai = parseInt(input.value);

    if(nilai > 0){
        input.value = nilai - 1;
    }
}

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