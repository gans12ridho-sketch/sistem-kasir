<?php
/**
 * API riwayat transaksi.
 * GET ?id=...                 -> detail satu transaksi beserta item
 * GET ?dari&sampai&metode&q   -> daftar transaksi dengan filter
 */
require __DIR__ . '/_bootstrap.php';
require_auth();
$pdo = db();

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $st = $pdo->prepare("SELECT t.*, p.nama AS pelanggan_nama, a.nama AS kasir_nama
                         FROM transaksi t
                         LEFT JOIN pelanggan p ON p.id = t.pelanggan_id
                         LEFT JOIN admin a ON a.id = t.admin_id
                         WHERE t.id = ?");
    $st->execute([$id]);
    $trx = $st->fetch();
    if (!$trx) {
        out(['ok' => false, 'message' => 'Transaksi tidak ditemukan.'], 404);
    }
    $d = $pdo->prepare("SELECT * FROM transaksi_detail WHERE transaksi_id = ? ORDER BY id");
    $d->execute([$id]);
    out(['ok' => true, 'trx' => $trx, 'items' => $d->fetchAll()]);
}

$dari   = $_GET['dari'] ?? date('Y-m-d', strtotime('-6 days'));
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$metode = $_GET['metode'] ?? '';
$q      = trim($_GET['q'] ?? '');

$where  = 'WHERE DATE(t.tanggal) BETWEEN ? AND ?';
$params = [$dari, $sampai];
if (in_array($metode, ['tunai', 'transfer', 'qris'], true)) {
    $where .= ' AND t.metode = ?';
    $params[] = $metode;
}
if ($q !== '') {
    $where .= ' AND t.kode_transaksi LIKE ?';
    $params[] = "%$q%";
}
$st = $pdo->prepare("SELECT t.id, t.kode_transaksi, t.tanggal, t.total, t.metode, p.nama AS pelanggan_nama
                     FROM transaksi t LEFT JOIN pelanggan p ON p.id = t.pelanggan_id
                     $where ORDER BY t.tanggal DESC LIMIT 300");
$st->execute($params);
out(['ok' => true, 'rows' => $st->fetchAll()]);
