<?php
/**
 * API CRUD data master: produk, kategori, pelanggan, supplier.
 * GET  ?table=produk&q=...            -> daftar data
 * POST ?table=produk  {action, id, data} -> simpan (tambah/edit) atau hapus
 */
require __DIR__ . '/_bootstrap.php';
require_auth();

$CONFIG = [
    'produk' => [
        'select'  => 'p.id, p.kode, p.nama, p.kategori_id, k.nama AS kategori_nama, p.harga_beli, p.harga_jual, p.stok',
        'from'    => 'produk p LEFT JOIN kategori k ON k.id = p.kategori_id',
        'search'  => ['p.kode', 'p.nama', 'k.nama'],
        'order'   => 'p.nama ASC',
        'fields'  => [
            'kode'        => ['Kode Produk', 'text', true, 30],
            'nama'        => ['Nama Produk', 'text', true, 150],
            'kategori_id' => ['Kategori', 'fk', false, 0],
            'harga_beli'  => ['Harga Beli', 'num', true, 0],
            'harga_jual'  => ['Harga Jual', 'num', true, 0],
            'stok'        => ['Stok', 'int', true, 0],
        ],
        'duplicate' => 'Kode produk sudah digunakan. Gunakan kode lain.',
    ],
    'kategori' => [
        'select'    => 'id, nama, keterangan',
        'from'      => 'kategori',
        'search'    => ['nama', 'keterangan'],
        'order'     => 'nama ASC',
        'fields'    => [
            'nama'       => ['Nama Kategori', 'text', true, 100],
            'keterangan' => ['Keterangan', 'text', false, 255],
        ],
        'duplicate' => 'Nama kategori sudah ada.',
    ],
    'pelanggan' => [
        'select'    => 'id, nama, telp, alamat',
        'from'      => 'pelanggan',
        'search'    => ['nama', 'telp', 'alamat'],
        'order'     => 'nama ASC',
        'fields'    => [
            'nama'   => ['Nama Pelanggan', 'text', true, 100],
            'telp'   => ['No. Telepon', 'text', false, 20],
            'alamat' => ['Alamat', 'text', false, 255],
        ],
    ],
    'supplier' => [
        'select'    => 'id, nama, telp, alamat',
        'from'      => 'supplier',
        'search'    => ['nama', 'telp', 'alamat'],
        'order'     => 'nama ASC',
        'fields'    => [
            'nama'   => ['Nama Supplier', 'text', true, 100],
            'telp'   => ['No. Telepon', 'text', false, 20],
            'alamat' => ['Alamat', 'text', false, 255],
        ],
    ],
];

/** Validasi dan bersihkan input sesuai definisi field */
function clean_fields(array $fields, array $in): array
{
    $data = [];
    $errors = [];
    foreach ($fields as $name => [$label, $type, $required, $max]) {
        $raw = isset($in[$name]) ? trim((string)$in[$name]) : '';
        if ($raw === '') {
            if ($required) {
                $errors[] = "$label wajib diisi.";
            }
            $data[$name] = null;
            continue;
        }
        if ($type === 'num' || $type === 'int') {
            if (!is_numeric($raw)) {
                $errors[] = "$label harus berupa angka.";
                continue;
            }
            $n = (float)$raw;
            if ($n < 0) {
                $errors[] = "$label tidak boleh negatif.";
            }
            if ($type === 'int') {
                if (floor($n) != $n) {
                    $errors[] = "$label harus bilangan bulat.";
                }
                $data[$name] = (int)$n;
            } else {
                $data[$name] = round($n, 2);
            }
        } elseif ($type === 'fk') {
            $data[$name] = (int)$raw;
        } else {
            if ($max && mb_strlen($raw) > $max) {
                $errors[] = "$label maksimal $max karakter.";
            }
            $data[$name] = $raw;
        }
    }
    return [$data, $errors];
}

$table = $_GET['table'] ?? '';
if (!isset($CONFIG[$table])) {
    out(['ok' => false, 'message' => 'Tabel tidak dikenal.'], 400);
}
$cfg = $CONFIG[$table];
$pdo = db();

if (method() === 'GET') {
    $q      = trim($_GET['q'] ?? '');
    $where  = '';
    $params = [];
    if ($q !== '') {
        $where = 'WHERE ' . implode(' OR ', array_map(fn($c) => "$c LIKE ?", $cfg['search']));
        foreach ($cfg['search'] as $_) {
            $params[] = "%$q%";
        }
    }
    $st = $pdo->prepare("SELECT {$cfg['select']} FROM {$cfg['from']} $where ORDER BY {$cfg['order']} LIMIT 500");
    $st->execute($params);
    $rows = $st->fetchAll();
    // Ubah angka dari string menjadi number agar mudah dipakai di JavaScript
    foreach ($rows as &$r) {
        if (isset($r['harga_beli'])) $r['harga_beli'] = (float)$r['harga_beli'];
        if (isset($r['harga_jual'])) $r['harga_jual'] = (float)$r['harga_jual'];
        if (isset($r['stok'])) $r['stok'] = (int)$r['stok'];
        if (isset($r['id'])) $r['id'] = (int)$r['id'];
    }
    unset($r);
    out(['ok' => true, 'rows' => $rows]);
}

// ----- POST: simpan atau hapus -----
require_csrf();
$in     = input();
$action = $in['action'] ?? '';
$id     = (int)($in['id'] ?? 0);

try {
    if ($action === 'delete') {
        $st = $pdo->prepare("DELETE FROM `$table` WHERE id = ?");
        $st->execute([$id]);
        if ($st->rowCount() === 0) {
            out(['ok' => false, 'message' => 'Data tidak ditemukan.'], 404);
        }
        out(['ok' => true, 'message' => 'Data berhasil dihapus.']);
    }

    if ($action === 'save') {
        [$data, $errors] = clean_fields($cfg['fields'], $in['data'] ?? []);
        if ($errors) {
            out(['ok' => false, 'message' => implode(' ', $errors)], 422);
        }
        if ($id > 0) {
            $sets = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($data)));
            $pdo->prepare("UPDATE `$table` SET $sets WHERE id = ?")->execute([...array_values($data), $id]);
            out(['ok' => true, 'message' => 'Data berhasil diperbarui.']);
        }
        $cols  = implode(', ', array_map(fn($c) => "`$c`", array_keys($data)));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        $pdo->prepare("INSERT INTO `$table` ($cols) VALUES ($marks)")->execute(array_values($data));
        out(['ok' => true, 'message' => 'Data berhasil ditambahkan.']);
    }

    out(['ok' => false, 'message' => 'Aksi tidak dikenal.'], 400);

} catch (PDOException $ex) {
    if ($ex->getCode() === '23000') {
        $msg = $action === 'delete'
            ? 'Data tidak bisa dihapus karena masih dipakai data lain.'
            : ($cfg['duplicate'] ?? 'Data bentrok dengan data lain.');
    } else {
        $msg = 'Terjadi kesalahan database.';
    }
    out(['ok' => false, 'message' => $msg], 409);
}
