<?php
session_start();
include '../config/config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: dashboard.php");
    exit;
}

$role = $_SESSION['role'];

/* ================= CRUD MEMBER ================= */

// TAMBAH
if(isset($_POST['tambah'])){
    mysqli_query($conn, "INSERT INTO members 
    (user_id, nama_lengkap, tanggal_lahir, alamat, no_hp, tanggal_daftar, status)
    VALUES 
    (NULL, '$_POST[nama_lengkap]', '$_POST[tanggal_lahir]', '$_POST[alamat]', '$_POST[no_hp]', '$_POST[tanggal_daftar]', '$_POST[status]')");

    header("Location: member.php");
    exit;
}

// EDIT
if(isset($_POST['edit'])){
    mysqli_query($conn, "UPDATE members SET
        user_id=NULLB,
        nama_lengkap='$_POST[nama_lengkap]',
        tanggal_lahir='$_POST[tanggal_lahir]',
        alamat='$_POST[alamat]',
        no_hp='$_POST[no_hp]',
        tanggal_daftar='$_POST[tanggal_daftar]',
        status='$_POST[status]'
        WHERE id='$_POST[id]'");

    header("Location: member.php");
    exit;
}

// HAPUS
if(isset($_GET['hapus'])){
    mysqli_query($conn, "DELETE FROM members WHERE id='$_GET[hapus]'");
    header("Location: member.php");
    exit;
}

// DATA MEMBER
$query = mysqli_query($conn, "
    SELECT members.*, users.username 
    FROM members
    LEFT JOIN users ON members.user_id = users.id
    ORDER BY members.id DESC
");

// DATA USER UNTUK SELECT
$userQuery = mysqli_query($conn, "
    SELECT id, username 
    FROM users 
    WHERE role='Member'
    ORDER BY username ASC
");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Member</title>
<link rel="stylesheet" href="../assets/css/dashboard.css">

<style>
.table-member {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    margin-top: 15px;
    overflow: hidden;
    border-radius: 8px;
}

.table-member th,
.table-member td {
    padding: 10px;
    text-align: center;
    border: none;
    color: white;
    word-wrap: break-word;
}

.table-member th {
    background: #24a6d8;
    font-weight: 600;
}

.table-member tbody tr:nth-child(odd) td {
    background: #1688c8;
}

.table-member tbody tr:nth-child(even) td {
    background: #2aa6d6;
}

.table-member th:nth-child(1),
.table-member td:nth-child(1) { width: 8%; }

.table-member th:nth-child(2),
.table-member td:nth-child(2) { width: 20%; }

.table-member th:nth-child(3),
.table-member td:nth-child(3) { width: 15%; }

.table-member th:nth-child(4),
.table-member td:nth-child(4) { width: 17%; }

.table-member th:nth-child(5),
.table-member td:nth-child(5) { width: 15%; }

.table-member th:nth-child(6),
.table-member td:nth-child(6) { width: 25%; }

.aksi-btn {
    display: flex;
    justify-content: center;
    gap: 6px;
    margin-top: 5px;
}

.btn {
    padding: 6px 10px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: 0.2s;
}

.btn:hover {
    transform: scale(1.05);
}

.btn-tambah{
    background: linear-gradient(135deg, #2f80ed, #1c5db6);
    color: white;
    border: none;
    padding: 10px 18px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 4px 10px rgba(47,128,237,0.25);
    transition: all .2s ease;
}

.btn-tambah:hover{
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(47,128,237,0.35);
    background: linear-gradient(135deg, #3b8cff, #2563eb);
}

.btn-batal{
    background: #f03f3f;
    color: white;
    border: none;
    padding: 10px 18px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all .2s ease;
    box-shadow: 0 4px 10px rgba(0,0,0,0.08);
}

.btn-batal:hover{
    background: #ef4444;
    transform: translateY(-2px);
}

.btn-edit { background: #1f78a8; color: white; }
.btn-hapus { background: #ef4444; color: white; }

.subtitle {
    color: #2563eb;
    font-size: 15px;
    font-weight: bold;
    margin-top: 10px;
    margin-bottom: 15px;
}

.badge {
    font-weight: bold;
    letter-spacing: 0.5px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
    color: white;
    display: inline-block;
    margin-bottom: 5px;
}

.badge-aktif { background: #22c55e; }
.badge-nonaktif { background: #ef4444; }

.modal {
    display: none;
    position: fixed;
    top: 0; 
    left: 0;
    width: 100%; 
    height: 100%;
    background: rgba(0,0,0,0.4);
    justify-content: center;
    align-items: center;
    z-index: 999;
}

.modal-content {
    background: white;
    padding: 20px;
    border-radius: 12px;
    width: 360px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-content input,
.modal-content textarea,
.modal-content select {
    width: 100%;
    margin-bottom: 10px;
    padding: 8px;
}

.member-mobile {
    display: none;
}

@media (max-width:768px) {
    .table-member {
        display: none;
    }

    .member-mobile {
        display: block;
    }

    .member-card {
        background: white;
        padding: 15px;
        margin-top: 10px;
        border-radius: 12px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }

    .member-card div {
        margin-bottom: 6px;
        font-size: 14px;
    }

    .member-actions {
        margin-top: 10px;
        display: flex;
        gap: 10px;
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

<h2 class="title">Data Member</h2>
<p class="subtitle">Kelola data member yang terdaftar</p>

<button class="btn btn-tambah" onclick="openTambah()">
    ➕ Tambah Member
</button>

<table class="table-member">
<thead>
<tr>
    <th>No</th>
    <th>Nama</th>
    <th>No HP</th>
    <th>Tanggal Daftar</th>
    <th>Status</th>
    <th>Aksi</th>
</tr>
</thead>

<tbody>
<?php if(mysqli_num_rows($query) > 0): ?>
<?php $no = 1; while($row = mysqli_fetch_assoc($query)) : ?>
<tr>
    <td><?= $no++ ?></td>
    <td><?= $row['nama_lengkap'] ?></td>
    <td><?= $row['no_hp'] ?></td>
    <td><?= date('d-m-Y', strtotime($row['tanggal_daftar'])) ?></td>
    <td>
        <?php if($row['status'] == 'Aktif'): ?>
            <span class="badge badge-aktif">AKTIF</span>
        <?php else: ?>
            <span class="badge badge-nonaktif">NONAKTIF</span>
        <?php endif; ?>
    </td>
    <td>
        <div class="aksi-btn">
            <button class="btn btn-edit"
            onclick="editData(
                '<?= $row['id'] ?>',
                '<?= $row['user_id'] ?>',
                '<?= $row['nama_lengkap'] ?>',
                '<?= $row['tanggal_lahir'] ?>',
                '<?= $row['alamat'] ?>',
                '<?= $row['no_hp'] ?>',
                '<?= $row['tanggal_daftar'] ?>',
                '<?= $row['status'] ?>'
            )">
            Edit</button>

            <a href="?hapus=<?= $row['id'] ?>" onclick="return confirm('Yakin hapus member ini?')">
                <button class="btn btn-hapus">Hapus</button>
            </a>
        </div>
    </td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr>
    <td colspan="6">Belum ada data member</td>
</tr>
<?php endif; ?>
</tbody>
</table>

<div class="member-mobile">
<?php 
mysqli_data_seek($query, 0);
while($row = mysqli_fetch_assoc($query)) :
?>

<div class="member-card">
    <?php if($row['status'] == 'Aktif'): ?>
        <div class="badge badge-aktif">AKTIF</div>
    <?php else: ?>
        <div class="badge badge-nonaktif">NONAKTIF</div>
    <?php endif; ?>

    <div><b>Nama:</b> <?= $row['nama_lengkap'] ?></div>
    <div><b>No HP:</b> <?= $row['no_hp'] ?></div>
    <div><b>Tanggal Daftar:</b> <?= date('d-m-Y', strtotime($row['tanggal_daftar'])) ?></div>
    <div><b>Alamat:</b> <?= $row['alamat'] ?></div>

    <div class="member-actions">
        <button class="btn btn-edit"
        onclick="editData(
            '<?= $row['id'] ?>',
            '<?= $row['user_id'] ?>',
            '<?= $row['nama_lengkap'] ?>',
            '<?= $row['tanggal_lahir'] ?>',
            '<?= $row['alamat'] ?>',
            '<?= $row['no_hp'] ?>',
            '<?= $row['tanggal_daftar'] ?>',
            '<?= $row['status'] ?>'
        )">
        Edit</button>

        <a href="?hapus=<?= $row['id'] ?>" onclick="return confirm('Yakin hapus member ini?')">
            <button class="btn btn-hapus">Hapus</button>
        </a>
    </div>
</div>

<?php endwhile; ?>
</div>

</div>
</div>

<div class="modal" id="modalTambah">
<div class="modal-content">

<h3 style="
    margin-bottom:15px;
    color:#2563eb;
    text-align:center;
">
    Tambah Data Member
</h3>

<p style="
    font-size:13px;
    color:#666;
    margin-bottom:15px;
    text-align:center;
    line-height:1.5;
">
    Silakan isi data member dengan lengkap dan benar.
</p>

<form method="POST">

<input type="hidden" name="user_id" value="0">

<label>Nama Lengkap</label>
<input type="text" name="nama_lengkap" required>

<label>Tanggal Lahir</label>
<input type="date" name="tanggal_lahir" required>

<label>Alamat</label>
<textarea name="alamat" required></textarea>

<label>No HP</label>
<input type="text" name="no_hp" required>

<label>Tanggal Daftar</label>
<input type="date" 
name="tanggal_daftar" 
value="<?= date('Y-m-d') ?>" 
required>

<label>Status Member</label>
<select name="status" required>
    <option value="Aktif">Aktif</option>
    <option value="Nonaktif">Nonaktif</option>
</select>

<div style="
    margin-top:15px;
    display:flex;
    gap:10px;
">
    <button name="tambah" class="btn btn-tambah">
        Simpan
    </button>

    <button 
    type="button" 
    class="btn btn-batal"
    onclick="closeModal()">
    Batal
    </button>
</div>

</form>
</div>
</div>

<div class="modal" id="modalEdit">
<div class="modal-content">

<h3 style="
    margin-bottom:15px;
    color:#2563eb;
    text-align:center;
">
    Edit Data Member
</h3>

<p style="
    font-size:13px;
    color:#666;
    margin-bottom:15px;
    text-align:center;
    line-height:1.5;
">
    Perbarui data member yang dipilih.
</p>

<form method="POST">

<input type="hidden" name="id" id="edit_id">

<input type="hidden" name="user_id" id="edit_user_id" value="0">

<label>Nama Lengkap</label>
<input type="text" 
name="nama_lengkap" 
id="edit_nama_lengkap" 
required>

<label>Tanggal Lahir</label>
<input type="date" 
name="tanggal_lahir" 
id="edit_tanggal_lahir" 
required>

<label>Alamat</label>
<textarea 
name="alamat" 
id="edit_alamat" 
required></textarea>

<label>No HP</label>
<input type="text" 
name="no_hp" 
id="edit_no_hp" 
required>

<label>Tanggal Daftar</label>
<input type="date" 
name="tanggal_daftar" 
id="edit_tanggal_daftar" 
required>

<label>Status Member</label>
<select name="status" id="edit_status" required>
    <option value="Aktif">Aktif</option>
    <option value="Nonaktif">Nonaktif</option>
</select>

<div style="
    margin-top:15px;
    display:flex;
    gap:10px;
">
    <button name="edit" class="btn btn-edit">
        Update
    </button>

    <button type="button" onclick="closeModal()" class="btn btn-batal">
        Batal
    </button>
</div>

</form>
</div>
</div>

<script>
function openTambah(){
    document.getElementById('modalTambah').style.display='flex';
}

function editData(id, user_id, nama_lengkap, tanggal_lahir, alamat, no_hp, tanggal_daftar, status){
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_user_id').value = user_id;
    document.getElementById('edit_nama_lengkap').value = nama_lengkap;
    document.getElementById('edit_tanggal_lahir').value = tanggal_lahir;
    document.getElementById('edit_alamat').value = alamat;
    document.getElementById('edit_no_hp').value = no_hp;
    document.getElementById('edit_tanggal_daftar').value = tanggal_daftar;
    document.getElementById('edit_status').value = status;

    document.getElementById('modalEdit').style.display='flex';
}

function closeModal(){
    document.getElementById('modalTambah').style.display='none';
    document.getElementById('modalEdit').style.display='none';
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