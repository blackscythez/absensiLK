<?php
$page_title = "Dashboard";
include_once 'includes/header.php';

// --- KUMPULAN QUERY UNTUK DASHBOARD ---

// 1. Data absensi user yang sedang login hari ini
$user_id = $_SESSION['user_id'];
$today = date("Y-m-d");
$sql_absensi_user = "SELECT * FROM absences WHERE user_id = '$user_id' AND DATE(check_in) = '$today'";
$result_absensi_user = mysqli_query($conn, $sql_absensi_user);
$absensi_hari_ini = mysqli_fetch_assoc($result_absensi_user);
$sudah_clock_in = $absensi_hari_ini ? true : false;
$sudah_clock_out = $absensi_hari_ini && $absensi_hari_ini['check_out'] ? true : false;

// 2. (BARU) Query untuk total akumulasi jam kerja bulan ini
$sql_akumulasi = "SELECT SUM(TIMESTAMPDIFF(SECOND, check_in, check_out)) AS total_detik 
                  FROM absences 
                  WHERE user_id = '$user_id' 
                  AND MONTH(check_in) = MONTH(CURDATE()) 
                  AND YEAR(check_in) = YEAR(CURDATE())
                  AND check_out IS NOT NULL";
$result_akumulasi = mysqli_query($conn, $sql_akumulasi);
$total_detik_bulan_ini = mysqli_fetch_assoc($result_akumulasi)['total_detik'] ?? 0;
$jam_akumulasi = floor($total_detik_bulan_ini / 3600);
$menit_akumulasi = floor(($total_detik_bulan_ini % 3600) / 60);


// 3. Statistik Umum Karyawan & Kehadiran
$total_karyawan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(id) AS total FROM users"))['total'];
$sudah_absen_hari_ini = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(id) AS total FROM absences WHERE DATE(check_in) = '$today'"))['total'];
$persentase_kehadiran = ($total_karyawan > 0) ? round(($sudah_absen_hari_ini / $total_karyawan) * 100) : 0;

// ... sisa query lainnya ...
$jam_masuk_kantor = $today . " 09:00:00";
$tepat_waktu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(id) AS total FROM absences WHERE DATE(check_in) = '$today' AND check_in <= '$jam_masuk_kantor'"))['total'];
$terlambat = $sudah_absen_hari_ini - $tepat_waktu;
$sql_karyawan_baru = "SELECT name FROM users WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) ORDER BY created_at DESC";
$karyawan_baru_result = mysqli_query($conn, $sql_karyawan_baru);
$sql_whos_in = "SELECT u.name FROM absences a JOIN users u ON a.user_id = u.id WHERE DATE(a.check_in) = '$today' ORDER BY a.check_in ASC";
$whos_in_result = mysqli_query($conn, $sql_whos_in);
?>

<div class="dashboard-container-new">
    <div class="main-column">
        <div class="card card-main-action">
             <div class="main-action-content">
                <h4>Halo, <?php echo htmlspecialchars($user_name); ?>!</h4>
                <p>Bagaimana kabarmu hari ini? Jangan lupa untuk mencatat kehadiranmu.</p>
                <form action="/proyek_absensi/proses_absen.php" method="post" class="main-action-form">
                    <?php if (!$sudah_clock_in): ?>
                        <button type="submit" name="clock_in" value="kantor" class="btn btn-masuk">🏢 Masuk Kantor</button>
                        <button type="submit" name="clock_in" value="wfh" class="btn btn-wfh">🏠 Work From Home</button>
                    <?php elseif (!$sudah_clock_out): ?>
                        <div class="info-absen">Anda sudah Clock In hari ini.</div>
                        <button type="submit" name="clock_out" class="btn btn-pulang">🕒 Clock Out Sekarang</button>
                    <?php else: ?>
                        <div class="info-absen-selesai">✅ Absensi hari ini telah selesai.</div>
                    <?php endif; ?>
                </form>
            </div>
            <div class="main-action-clock">
                <div id="jam" class="jam"></div>
                <div class="tanggal"><?php echo date("l, d F Y"); ?></div>
            </div>
        </div>
        <div class="card">
            <h4>Karyawan Hadir Hari Ini (<?php echo mysqli_num_rows($whos_in_result); ?>)</h4>
            <div class="whos-in-list">
                <?php if (mysqli_num_rows($whos_in_result) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($whos_in_result)): 
                        $initial = strtoupper(substr($row['name'], 0, 1));
                    ?>
                        <div class="whos-in-item" title="<?php echo htmlspecialchars($row['name']); ?>">
                            <div class="whos-in-avatar"><?php echo $initial; ?></div>
                            <span class="whos-in-name"><?php echo htmlspecialchars($row['name']); ?></span>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="empty-state">Belum ada karyawan yang absen hari ini.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="side-column">
        <div class="card">
            <h4>Akumulasi Jam Kerja Bulan Ini</h4>
            <div class="akumulasi-jam">
                <span><?php echo $jam_akumulasi; ?></span> jam <span><?php echo $menit_akumulasi; ?></span> menit
            </div>
        </div>

        <div class="card">
            <h4>Aktivitas Anda Hari Ini</h4>
            <div class="your-activity">
                <div class="activity-item">
                    <span>Clock In</span>
                    <strong class="<?php echo $sudah_clock_in ? 'text-success' : 'text-muted'; ?>">
                        <?php echo $sudah_clock_in ? date("H:i", strtotime($absensi_hari_ini['check_in'])) : '-'; ?>
                    </strong>
                </div>
                <div class="activity-item">
                    <span>Clock Out</span>
                    <strong class="<?php echo $sudah_clock_out ? 'text-success' : 'text-muted'; ?>">
                        <?php echo $sudah_clock_out ? date("H:i", strtotime($absensi_hari_ini['check_out'])) : '-'; ?>
                    </strong>
                </div>
            </div>
        </div>
        
        <div class="card card-stat">
            <h4>Total Karyawan</h4>
            <p class="stat-number"><?php echo $total_karyawan; ?></p>
            <a href="/proyek_absensi/karyawan/" class="stat-link">Lihat Semua Karyawan</a>
        </div>
    </div>
</div>

<?php
include_once 'includes/footer.php';
?>