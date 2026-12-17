<?php
/**
 * API laporan penjualan: harian, mingguan, atau bulanan.
 * GET ?periode=harian|mingguan|bulanan&tanggal=YYYY-MM-DD
 */
require __DIR__ . '/_bootstrap.php';
require_auth();
$pdo     = db();
$periode = $_GET['periode'] ?? 'harian';
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!in_array($periode, ['harian', 'mingguan', 'bulanan'], true)) {
    $periode = 'harian';
}
$ts = strtotime($tanggal) ?: time();

switch ($periode) {
    case 'mingguan':
        $mulai = date('Y-m-d', strtotime('monday this week', $ts));
        $akhir = date('Y-m-d', strtotime($mulai . ' +6 days'));
        $judul = 'Minggu ' . date('d M', strtotime($mulai)) . ' s/d ' . date('d M Y', strtotime($akhir));
        break;
    case 'bulanan':
        $mulai = date('Y-m-01', $ts);
        $akhir = date('Y-m-t', $ts);
        $judul = 'Bulan ' . date('F Y', $ts);
        break;
    default:
        $mulai = $akhir = date('Y-m-d', $ts);
        $judul = 'Tanggal ' . date('d F Y', $ts);
}

$st = $pdo->prepare("SELECT COALESCE(SUM(total),0) AS omzet, COUNT(*) AS jml FROM transaksi
                     WHERE DATE(tanggal) BETWEEN ? AND ?");
$st->execute([$mulai, $akhir]);
$ringkas = $st->fetch();

$st = $pdo->prepare("SELECT COALESCE(SUM(d.qty),0) FROM transaksi_detail d
                     JOIN transaksi t ON t.id = d.transaksi_id WHERE DATE(t.tanggal) BETWEEN ? AND ?");
$st->execute([$mulai, $akhir]);
$itemTerjual = (int)$st->fetchColumn();

$st = $pdo->prepare("SELECT d.nama_produk, SUM(d.qty) AS qty, SUM(d.subtotal) AS omzet FROM transaksi_detail d
                     JOIN transaksi t ON t.id = d.transaksi_id
                     WHERE DATE(t.tanggal) BETWEEN ? AND ?
                     GROUP BY d.nama_produk ORDER BY qty DESC, omzet DESC LIMIT 10");
$st->execute([$mulai, $akhir]);
$terlaris = $st->fetchAll();

$st = $pdo->prepare("SELECT t.id, t.kode_transaksi, t.tanggal, t.metode, t.total, p.nama AS pelanggan_nama
                     FROM transaksi t LEFT JOIN pelanggan p ON p.id = t.pelanggan_id
                     WHERE DATE(t.tanggal) BETWEEN ? AND ? ORDER BY t.tanggal ASC");
$st->execute([$mulai, $akhir]);

out([
    'ok'           => true,
    'periode'      => $periode,
    'judul'        => $judul,
    'omzet'        => (float)$ringkas['omzet'],
    'jml'          => (int)$ringkas['jml'],
    'item_terjual' => $itemTerjual,
    'terlaris'     => $terlaris,
    'detail'       => $st->fetchAll(),
]);
