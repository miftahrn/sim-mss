<?php
/**
 * Script White-Box Testing CLI untuk fungsi getStatus() di pages/jadwal.php (baris 50-62)
 * Tidak mengubah file sumber asli maupun database sim_mss.
 *
 * Cara jalan:
 *   C:\xampp\php\php.exe uas-ukpl\test_getstatus.php
 */

// Ekstrak definisi fungsi getStatus() langsung dari pages/jadwal.php (read-only)
$jadwalSource = file_get_contents(__DIR__ . '/../pages/jadwal.php');
if (!preg_match('/function\s+getStatus\s*\([^)]*\)\s*\{.*?\n\}/s', $jadwalSource, $matches)) {
    fwrite(STDERR, "Gagal mengekstrak fungsi getStatus() dari pages/jadwal.php\n");
    exit(1);
}
eval($matches[0]);

// Catat timezone aktif & waktu acuan PHP (memengaruhi perilaku asli getStatus())
$tz = date_default_timezone_get();
$nowTs = time();
$nowStr = date('Y-m-d H:i:s', $nowTs);

echo "=============================================================\n";
echo "WHITE-BOX TEST: getStatus(\$tanggal, \$mulai, \$selesai)\n";
echo "Sumber      : pages/jadwal.php (baris 50-62)\n";
echo "PHP Version : " . PHP_VERSION . "\n";
echo "Timezone    : $tz\n";
echo "Waktu Acuan : $nowStr\n";
echo "=============================================================\n\n";

$today = date('Y-m-d', $nowTs);

$cases = [
    [
        'id'       => 'TC-WB-001',
        'desc'     => 'Jadwal belum mulai ($now < $start) -> Branch 1 (IF True)',
        'tanggal'  => date('Y-m-d', $nowTs + 7200),
        'mulai'    => date('H:i:s', $nowTs + 7200),
        'selesai'  => date('H:i:s', $nowTs + 10800),
        'expected' => 'akan',
        'stmts'    => ['S1', 'S2', 'S3', 'S4(T)', 'S5'],
        'branches' => ['B1: if($now<$start)=TRUE'],
    ],
    [
        'id'       => 'TC-WB-002',
        'desc'     => 'Jadwal sedang berlangsung ($start <= $now <= $end) -> Branch 2 (ELSEIF True)',
        'tanggal'  => $today,
        'mulai'    => '00:00:00',
        'selesai'  => '23:59:59',
        'expected' => 'berlangsung',
        'stmts'    => ['S1', 'S2', 'S3', 'S4(F)', 'S6(T)', 'S7'],
        'branches' => ['B2: if($now<$start)=FALSE', 'B3: elseif=TRUE'],
    ],
    [
        'id'       => 'TC-WB-003',
        'desc'     => 'Jadwal sudah selesai ($now > $end) -> Branch 3 (ELSE)',
        'tanggal'  => date('Y-m-d', $nowTs - 86400),
        'mulai'    => '08:00:00',
        'selesai'  => '09:00:00',
        'expected' => 'selesai',
        'stmts'    => ['S1', 'S2', 'S3', 'S4(F)', 'S6(F)', 'S8'],
        'branches' => ['B2: if($now<$start)=FALSE', 'B4: elseif=FALSE (masuk else)'],
    ],
    [
        'id'       => 'TC-WB-004',
        'desc'     => 'Kasus anomali/edge: jam_mulai > jam_selesai pada hari ini (tanpa validasi)',
        'tanggal'  => $today,
        'mulai'    => '00:01:00',
        'selesai'  => '00:00:00',
        'expected' => 'selesai',
        'stmts'    => ['S1', 'S2', 'S3', 'S4(F)', 'S6(F)', 'S8'],
        'branches' => ['B2: if($now<$start)=FALSE', 'B4: elseif=FALSE (masuk else)'],
    ],
];

$allStmts = ['S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7', 'S8'];
$coveredStmts = [];
$allBranches = ['B1', 'B2', 'B3', 'B4'];
$coveredBranches = [];

$passed = 0;
foreach ($cases as $tc) {
    $actual = getStatus($tc['tanggal'], $tc['mulai'], $tc['selesai']);
    $ok = ($actual === $tc['expected']);
    if ($ok) $passed++;

    foreach ($tc['stmts'] as $s) {
        $base = substr($s, 0, 2);
        $coveredStmts[$base] = true;
    }
    foreach ($tc['branches'] as $b) {
        $base = substr($b, 0, 2);
        $coveredBranches[$base] = true;
    }

    printf(
        "[%s] %s\n  Input    : tanggal=%s, mulai=%s, selesai=%s\n  Expected : %s | Actual: %s | Status: %s\n  Jalur    : %s\n\n",
        $tc['id'],
        $tc['desc'],
        $tc['tanggal'],
        $tc['mulai'],
        $tc['selesai'],
        $tc['expected'],
        $actual,
        $ok ? 'PASS' : 'FAIL',
        implode(', ', $tc['branches'])
    );
}

$stmtPct = (count($coveredStmts) / count($allStmts)) * 100;
$branchPct = (count($coveredBranches) / count($allBranches)) * 100;

echo "-------------------------------------------------------------\n";
echo "Ringkasan Eksekusi : $passed / " . count($cases) . " PASS\n";
printf("Statement Coverage : %d / %d (%.2f%%)\n", count($coveredStmts), count($allStmts), $stmtPct);
printf("Branch Coverage    : %d / %d (%.2f%%)\n", count($coveredBranches), count($allBranches), $branchPct);
echo "-------------------------------------------------------------\n";
