<?php
/**
 * API stok barang.
 * GET  ?filter=menipis  -> posisi stok, daftar produk & supplier, riwayat stok masuk
 * POST {produk_id, supplier_id, qty, keterangan} -> catat stok masuk (stok bertambah)
 */
require __DIR__ . '/_bootstrap.php';
require_auth();
$pdo = db();

if (method() === 'POST') {
    require_csrf();
    $in         = input();
    $produkId   = (int)($in['produk_id'] ?? 0);
    $supplierId = (int)($in['supplier_id'] ?? 0) ?: null;
    $qty        = (int)($in['qty'] ?? 0);
    $ket        = trim((string)($in['keterangan'] ?? ''));

    if ($produkId <= 0 || $qty <= 0) {
        out(['ok' => false, 'message' => 'Pilih produk dan isi jumlah masuk lebih dari 0.'], 422);
    }
    try {
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO stok_masuk (produk_id, supplier_id, qty, keterangan) VALUES (?, ?, ?, ?)")
            ->execute([$produkId, $supplierId, $qty, $ket ?: null]);
        $pdo->prepare("UPDATE produk SET stok = stok + ? WHERE id = ?")->execute([$qty, $produkId]);
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        out(['ok' => false, 'message' => 'Gagal mencatat stok masuk.'], 500);
    }
    out(['ok' => true, 'message' => "Stok masuk $qty item berhasil dicatat."]);
}

$menipis = ($_GET['filter'] ?? '') === 'menipis';
$stok = $pdo->query("SELECT p.id, p.kode, p.nama, p.stok, k.nama AS kategori_nama
                     FROM produk p LEFT JOIN kategori k ON k.id = p.kategori_id "
                     . ($menipis ? 'WHERE p.stok <= 5 ' : '') . "ORDER BY p.stok ASC, p.nama ASC")->fetchAll();
$produk   = $pdo->query("SELECT id, kode, nama FROM produk ORDER BY nama")->fetchAll();
$supplier = $pdo->query("SELECT id, nama FROM supplier ORDER BY nama")->fetchAll();
$riwayat  = $pdo->query("SELECT s.qty, s.keterangan, s.tanggal, p.nama AS produk_nama, sp.nama AS supplier_nama
                         FROM stok_masuk s
                         JOIN produk p ON p.id = s.produk_id
                         LEFT JOIN supplier sp ON sp.id = s.supplier_id
                         ORDER BY s.tanggal DESC LIMIT 15")->fetchAll();

out(['ok' => true, 'stok' => $stok, 'produk' => $produk, 'supplier' => $supplier, 'riwayat' => $riwayat]);
