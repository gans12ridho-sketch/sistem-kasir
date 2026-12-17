<?php
/**
 * API simpan transaksi kasir.
 * Harga dihitung ulang dari database, dan stok dikunci (FOR UPDATE) dalam satu transaksi
 * agar stok tidak pernah minus.
 */
require __DIR__ . '/_bootstrap.php';
require_auth();
if (method() !== 'POST') {
    out(['ok' => false, 'message' => 'Metode request tidak diizinkan.'], 405);
}
require_csrf();

$in          = input();
$items       = $in['items'] ?? [];
$metode      = $in['metode'] ?? '';
$pelangganId = (int)($in['pelanggan_id'] ?? 0) ?: null;
$diskon      = round((float)($in['diskon'] ?? 0), 2);
$bayar       = round((float)($in['bayar'] ?? 0), 2);

if (!is_array($items) || count($items) === 0) {
    out(['ok' => false, 'message' => 'Keranjang masih kosong.'], 422);
}
if (!in_array($metode, ['tunai', 'transfer', 'qris'], true)) {
    out(['ok' => false, 'message' => 'Pilih metode pembayaran yang valid.'], 422);
}
if ($diskon < 0) {
    out(['ok' => false, 'message' => 'Diskon tidak boleh negatif.'], 422);
}

$pdo = db();
try {
    $pdo->beginTransaction();

    $qtyById = [];
    foreach ($items as $it) {
        $id  = (int)($it['id'] ?? 0);
        $qty = (int)($it['qty'] ?? 0);
        if ($id <= 0 || $qty <= 0) {
            throw new InvalidArgumentException('Data item keranjang tidak valid.');
        }
        $qtyById[$id] = ($qtyById[$id] ?? 0) + $qty;
    }

    $ids = array_keys($qtyById);
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $st  = $pdo->prepare("SELECT id, nama, harga_jual, stok FROM produk WHERE id IN ($ph) FOR UPDATE");
    $st->execute($ids);
    $products = [];
    foreach ($st->fetchAll() as $p) {
        $products[(int)$p['id']] = $p;
    }
    if (count($products) !== count($ids)) {
        throw new InvalidArgumentException('Ada produk yang sudah tidak tersedia. Muat ulang kasir.');
    }

    $subtotal = 0.0;
    $detail   = [];
    foreach ($qtyById as $id => $qty) {
        $p = $products[$id];
        if ($qty > (int)$p['stok']) {
            throw new InvalidArgumentException("Stok {$p['nama']} tidak cukup (tersisa {$p['stok']}).");
        }
        $harga     = (float)$p['harga_jual'];
        $sub       = $harga * $qty;
        $subtotal += $sub;
        $detail[]  = ['produk_id' => $id, 'nama' => $p['nama'], 'harga' => $harga, 'qty' => $qty, 'subtotal' => $sub];
    }

    if ($diskon > $subtotal) {
        throw new InvalidArgumentException('Diskon tidak boleh melebihi subtotal.');
    }
    $total = round($subtotal - $diskon, 2);

    if ($metode === 'tunai') {
        if ($bayar < $total) {
            throw new InvalidArgumentException('Uang bayar kurang dari total belanja.');
        }
        $kembali = round($bayar - $total, 2);
    } else {
        $bayar   = $total;
        $kembali = 0.0;
    }

    $kode = 'TRX' . date('YmdHis') . str_pad((string)random_int(0, 999), 3, '0', STR_PAD_LEFT);

    $pdo->prepare("INSERT INTO transaksi
        (kode_transaksi, tanggal, pelanggan_id, subtotal, diskon, total, metode, bayar, kembali, admin_id)
        VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$kode, $pelangganId, $subtotal, $diskon, $total, $metode, $bayar, $kembali, $_SESSION['admin_id']]);
    $transaksiId = (int)$pdo->lastInsertId();

    $insDetail  = $pdo->prepare("INSERT INTO transaksi_detail
        (transaksi_id, produk_id, nama_produk, harga, qty, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
    $kurangStok = $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?");
    foreach ($detail as $d) {
        $insDetail->execute([$transaksiId, $d['produk_id'], $d['nama'], $d['harga'], $d['qty'], $d['subtotal']]);
        $kurangStok->execute([$d['qty'], $d['produk_id']]);
    }

    $pdo->commit();
    out(['ok' => true, 'id' => $transaksiId, 'kode' => $kode, 'total' => $total, 'kembali' => $kembali]);

} catch (InvalidArgumentException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    out(['ok' => false, 'message' => $ex->getMessage()], 422);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    out(['ok' => false, 'message' => 'Transaksi gagal disimpan. Periksa koneksi database lalu coba lagi.'], 500);
}
