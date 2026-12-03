<?php
require_once __DIR__ . '/cau_hinh.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: trang_chu.php');
    exit;
}

need();
chk();

$in  = pd($_POST['in'] ?? '');
$out = pd($_POST['out'] ?? '');
$g   = cl($_POST['g'] ?? 1, 1, MAXG);

if (!okdates($in, $out)) {
    die(e(DATEERR) . ' <a href="trang_chu.php">Quay lại</a>');
}

$rawQ = is_array($_POST['q'] ?? null) ? $_POST['q'] : [];
$q = [];
foreach ($rawQ as $k => $v) {
    $rid = (int)$k;
    $qty = (int)$v;
    if ($rid > 0 && $qty > 0) {
        $q[$rid] = $qty;
    }
}

$tot = array_sum($q);
if (!$q || $tot > MAXN || $tot > $g) {
    die('Số phòng không hợp lệ: tối đa ' . MAXN . ' phòng và không nhiều hơn số khách. <a href="trang_chu.php">Quay lại</a>');
}

try {
    $db->beginTransaction();
    $items = [];
    $cap   = 0;
    $hs    = [];

    foreach ($q as $id => $n) {
        $st = $db->prepare("SELECT * FROM hang_phong WHERE ma_hang_phong = ? FOR UPDATE");
        $st->execute([$id]);
        $r = $st->fetch();

        if (!$r || left($db, $id, $in, $out) < $n) {
            $db->rollBack();
            die('Rất tiếc, phòng vừa hết. <a href="trang_chu.php">Tìm lại</a>');
        }

        $items[$id] = [$r, $n];
        $cap += (int)$r['suc_chua'] * $n;
        $hs[(int)$r['ma_co_so']] = 1;
    }

    if (count($hs) > 1 || $cap < $g) {
        $db->rollBack();
        die('Mỗi lần chỉ đặt phòng của một cơ sở lưu trú và phải đủ chỗ cho ' . $g . ' khách. <a href="trang_chu.php">Quay lại</a>');
    }

    $rem = $g - $tot;
    $alloc = [];
    foreach ($items as $id => [$r, $n]) {
        $maxExtra = max(0, (int)$r['suc_chua'] * $n - $n);
        $alloc[$id] = ['base' => $n, 'extra' => 0, 'maxExtra' => $maxExtra];
    }

    while ($rem > 0) {
        $progressed = false;
        foreach ($alloc as $id => &$a) {
            if ($rem <= 0) {
                break;
            }
            if ($a['extra'] < $a['maxExtra']) {
                $a['extra']++;
                $rem--;
                $progressed = true;
            }
        }
        unset($a);
        if (!$progressed) {
            break;
        }
    }

    $nts = nights($in, $out);
    $uid = (int)me()['id'];
    $ins = $db->prepare("INSERT INTO phieu_dat_phong(ma_nguoi_dung, ma_hang_phong, ngay_nhan_phong, ngay_tra_phong, so_khach, so_luong_phong, tong_tien, trang_thai)
                         VALUES(?, ?, ?, ?, ?, ?, ?, 'cho_xac_nhan')");

    foreach ($items as $id => [$r, $n]) {
        $guestsForRoom = $n + $alloc[$id]['extra'];
        $totalPrice = (float)$r['gia_moi_dem'] * $nts * $n;
        $ins->execute([$uid, $id, $in, $out, $guestsForRoom, $n, $totalPrice]);
    }

    $db->commit();
} catch (Throwable $x) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    die('Lỗi hệ thống, vui lòng thử lại.');
}

header('Location: don_dat_phong.php?ok=1');
exit;