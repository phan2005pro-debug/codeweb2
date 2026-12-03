<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

const MAXG = 30;
const MAXN = 15;
const MAXD = 30;
const DATEERR = 'Ngày nhận phòng phải từ hôm nay, trước ngày trả phòng, thuê tối đa 30 ngày. Nhập theo dạng ngày/tháng/năm.';

$dbHost = getenv('DB_HOST') ?: 'sql201.infinityfree.com';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'if0_43579914_ksbm';
$dbUser = getenv('DB_USER') ?: 'if0_43579914';
$dbPass = getenv('DB_PASS') ?: 'pro20052112';

$db = new PDO(
    "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
    $dbUser,
    $dbPass,
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

$db->exec("CREATE TABLE IF NOT EXISTS khoa_phong_ngoai (
    ma_khoa int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_hang_phong int(10) UNSIGNED NOT NULL,
    tu_ngay date NOT NULL,
    den_ngay date NOT NULL,
    so_phong_ban smallint(5) UNSIGNED NOT NULL DEFAULT 0,
    ghi_chu varchar(255) NOT NULL DEFAULT '',
    ngay_cap_nhat timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (ma_khoa),
    UNIQUE KEY uq_kpn_phong_ngay (ma_hang_phong, tu_ngay, den_ngay),
    KEY idx_kpn_phong (ma_hang_phong, tu_ngay, den_ngay),
    CONSTRAINT fk_kpn_hang_phong FOREIGN KEY (ma_hang_phong) REFERENCES hang_phong (ma_hang_phong) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

function e($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function money($n): string {
    return number_format((float)$n, 0, ',', '.') . '₫';
}

function me(): ?array {
    return $_SESSION['u'] ?? null;
}

function tok(): string {
    return $_SESSION['t'] ??= bin2hex(random_bytes(16));
}

function chk(): void {
    $sessTok = $_SESSION['t'] ?? '';
    $postTok = $_POST['t'] ?? '';
    if (!$sessTok || !$postTok || !hash_equals($sessTok, $postTok)) {
        http_response_code(403);
        die('Phiên không hợp lệ, hãy tải lại trang.');
    }
}

function need(bool $admin = false): void {
    $u = me();
    if (!$u) {
        header('Location: tai_khoan.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? 'trang_chu.php'));
        exit;
    }
    if ($admin && $u['role'] !== 'quan_tri_vien') {
        http_response_code(403);
        header('Location: trang_chu.php');
        exit;
    }
}

function nights(string $a, string $b): int {
    return (int)round((strtotime($b) - strtotime($a)) / 86400);
}

function left(PDO $db, int $room, string $in, string $out): int {
    $s = $db->prepare("SELECT GREATEST(
                            0,
                            hp.tong_so_phong
                            - COALESCE((
                                SELECT SUM(pdp.so_luong_phong)
                                FROM phieu_dat_phong pdp
                                WHERE pdp.ma_hang_phong = hp.ma_hang_phong
                                  AND pdp.trang_thai <> 'da_huy'
                                  AND pdp.ngay_nhan_phong < ?
                                  AND pdp.ngay_tra_phong > ?
                            ), 0)
                            - COALESCE((
                                SELECT SUM(kpn.so_phong_ban)
                                FROM khoa_phong_ngoai kpn
                                WHERE kpn.ma_hang_phong = hp.ma_hang_phong
                                  AND kpn.tu_ngay < ?
                                  AND kpn.den_ngay > ?
                            ), 0)
                        )
                       FROM hang_phong hp
                       WHERE hp.ma_hang_phong = ?");
    $s->execute([$out, $in, $out, $in, $room]);
    $val = $s->fetchColumn();
    return $val === false ? 0 : (int)$val;
}

function pd($s): ?string {
    $s = trim((string)$s);
    if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $s, $m) && checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
        return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
    }
    if (preg_match('#^(\d{4})-(\d\d)-(\d\d)$#', $s, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
        return $s;
    }
    return null;
}

function fd($s): string {
    return $s ? date('d/m/Y', strtotime((string)$s)) : '';
}

function cl($v, int $a, int $b): int {
    return min($b, max($a, (int)$v));
}

function okdates(?string $in, ?string $out): bool {
    return (bool)($in && $out && $in >= date('Y-m-d') && $out > $in && nights($in, $out) <= MAXD);
}

function act(PDO $db, array $u, int $id, string $a): void {
    if ($id <= 0 || !in_array($a, ['confirm', 'cancel'], true)) {
        return;
    }

    $c = $a === 'confirm' ? 'da_xac_nhan' : 'da_huy';
    $w = $a === 'confirm' ? "trang_thai = 'cho_xac_nhan'" : "trang_thai <> 'da_huy'";

    if ($u['role'] === 'quan_tri_vien') {
        $db->prepare("UPDATE phieu_dat_phong SET trang_thai = ? WHERE ma_phieu = ? AND {$w}")->execute([$c, $id]);
    } elseif ($u['role'] === 'quan_ly_co_so') {
        $db->prepare("UPDATE phieu_dat_phong pdp
                      JOIN hang_phong hp ON hp.ma_hang_phong = pdp.ma_hang_phong
                      SET pdp.trang_thai = ?
                      WHERE pdp.ma_phieu = ? AND {$w} AND hp.ma_co_so = ?")
           ->execute([$c, $id, (int)$u['hotel_id']]);
    } elseif ($a === 'cancel') {
        $db->prepare("UPDATE phieu_dat_phong SET trang_thai = ? WHERE ma_phieu = ? AND {$w} AND ma_nguoi_dung = ?")
           ->execute([$c, $id, (int)$u['id']]);
    }
}