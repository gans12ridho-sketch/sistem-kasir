<?php
/**
 * API autentikasi: me, login, logout, ubah profil, ubah password.
 */
require __DIR__ . '/_bootstrap.php';
$pdo    = db();
$action = $_GET['action'] ?? '';

function current_admin(PDO $pdo): array
{
    $st = $pdo->prepare('SELECT * FROM admin WHERE id = ?');
    $st->execute([$_SESSION['admin_id']]);
    return $st->fetch() ?: out(['ok' => false, 'message' => 'Akun tidak ditemukan.'], 404);
}

switch ($action) {
    case 'me':
        out([
            'ok'        => true,
            'logged_in' => !empty($_SESSION['admin_id']),
            'nama'      => $_SESSION['admin_nama'] ?? '',
            'username'  => $_SESSION['admin_username'] ?? '',
            'csrf'      => csrf_token(),
        ]);

    case 'login':
        $in       = input();
        $username = trim((string)($in['username'] ?? ''));
        $password = (string)($in['password'] ?? '');
        $st = $pdo->prepare('SELECT * FROM admin WHERE username = ? LIMIT 1');
        $st->execute([$username]);
        $admin = $st->fetch();
        if (!$admin || !password_verify($password, $admin['password'])) {
            out(['ok' => false, 'message' => 'Username atau password salah.'], 401);
        }
        session_regenerate_id(true);
        $_SESSION['admin_id']       = (int)$admin['id'];
        $_SESSION['admin_nama']     = $admin['nama'];
        $_SESSION['admin_username'] = $admin['username'];
        out(['ok' => true, 'nama' => $admin['nama'], 'csrf' => csrf_token()]);

    case 'logout':
        $_SESSION = [];
        session_destroy();
        out(['ok' => true]);

    case 'profil':
        require_auth();
        require_csrf();
        $in    = input();
        $admin = current_admin($pdo);
        if (!password_verify((string)($in['password_sekarang'] ?? ''), $admin['password'])) {
            out(['ok' => false, 'message' => 'Password saat ini tidak sesuai.'], 422);
        }
        $username = trim((string)($in['username'] ?? ''));
        $nama     = trim((string)($in['nama'] ?? ''));
        if ($username === '' || $nama === '') {
            out(['ok' => false, 'message' => 'Username dan nama wajib diisi.'], 422);
        }
        if (!preg_match('/^[A-Za-z0-9_.]{4,50}$/', $username)) {
            out(['ok' => false, 'message' => 'Username 4-50 karakter: huruf, angka, titik, atau garis bawah.'], 422);
        }
        try {
            $pdo->prepare('UPDATE admin SET username = ?, nama = ? WHERE id = ?')
                ->execute([$username, $nama, $admin['id']]);
        } catch (PDOException $ex) {
            out(['ok' => false, 'message' => 'Username sudah digunakan.'], 409);
        }
        $_SESSION['admin_nama']     = $nama;
        $_SESSION['admin_username'] = $username;
        out(['ok' => true, 'message' => 'Profil akun berhasil diperbarui.', 'nama' => $nama, 'username' => $username]);

    case 'password':
        require_auth();
        require_csrf();
        $in    = input();
        $admin = current_admin($pdo);
        if (!password_verify((string)($in['password_sekarang'] ?? ''), $admin['password'])) {
            out(['ok' => false, 'message' => 'Password saat ini tidak sesuai.'], 422);
        }
        $baru    = (string)($in['password_baru'] ?? '');
        $konfirm = (string)($in['konfirmasi_password'] ?? '');
        if (strlen($baru) < 6) {
            out(['ok' => false, 'message' => 'Password baru minimal 6 karakter.'], 422);
        }
        if ($baru !== $konfirm) {
            out(['ok' => false, 'message' => 'Konfirmasi password tidak sama dengan password baru.'], 422);
        }
        $pdo->prepare('UPDATE admin SET password = ? WHERE id = ?')
            ->execute([password_hash($baru, PASSWORD_DEFAULT), $admin['id']]);
        out(['ok' => true, 'message' => 'Password berhasil diubah.']);

    default:
        out(['ok' => false, 'message' => 'Aksi tidak dikenal.'], 400);
}
