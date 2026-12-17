<?php
/**
 * API dashboard: ringkasan, grafik 7 hari, dan transaksi terbaru.
 */
require __DIR__ . '/_bootstrap.php';
require_auth();
$pdo = db();

$hari = $pdo->query("SELECT COALESCE(SUM(total),0) AS omzet, COUNT(*) AS jml
                     FROM transaksi WHERE DATE(tanggal) = CURDATE()")->fetch();
$totalProduk = (int)$pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
$totalStok   = (int)$pdo->query("SELECT COALESCE(SUM(stok),0) FROM produk")->fetchColumn();
$pendapatan  = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM transaksi")->fetchColumn();
$stokMenipis = (int)$pdo->query("SELECT COUNT(*) FROM produk WHERE stok <= 5")->fetchColumn();

$grafikRaw = $pdo->query("SELECT DATE(tanggal) AS tgl, SUM(total) AS total FROM transaksi
                          WHERE tanggal >= CURDATE() - INTERVAL 6 DAY GROUP BY DATE(tanggal)")->fetchAll();
$map = [];
foreach ($grafikRaw as $g) {
    $map[$g['tgl']] = (float)$g['total'];
}
$labels = [];
$data   = [];
for ($i = 6; $i >= 0; $i--) {
    $tgl      = date('Y-m-d', strtotime("-$i day"));
    $labels[] = date('d M', strtotime($tgl));
    $data[]   = $map[$tgl] ?? 0;
}

$terbaru = $pdo->query("SELECT t.id, t.kode_transaksi, t.tanggal, t.total, t.metode, p.nama AS pelanggan_nama
                        FROM transaksi t LEFT JOIN pelanggan p ON p.id = t.pelanggan_id
                        ORDER BY t.tanggal DESC LIMIT 8")->fetchAll();

out([
    'ok'           => true,
    'omzet_hari'   => (float)$hari['omzet'],
    'jml_hari'     => (int)$hari['jml'],
    'total_produk' => $totalProduk,
    'total_stok'   => $totalStok,
    'pendapatan'   => $pendapatan,
    'stok_menipis' => $stokMenipis,
    'grafik'       => ['labels' => $labels, 'data' => $data],
    'terbaru'      => $terbaru,
]);
