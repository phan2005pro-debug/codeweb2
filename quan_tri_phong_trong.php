<?php
require_once __DIR__ . '/giao_dien.php';
need();

$u = me();
if (!in_array($u['role'], ['quan_tri_vien', 'quan_ly_co_so'], true)) {
    http_response_code(403);
    header('Location: trang_chu.php');
    exit;
}

$ho  = $u['role'] === 'quan_ly_co_so';
$hid = (int)($u['hotel_id'] ?? 0);
$hn  = '';

if ($ho) {
    $stH = $db->prepare("SELECT ten_co_so FROM co_so_luu_tru WHERE ma_co_so = ?");
    $stH->execute([$hid]);
    $hn = (string)($stH->fetchColumn() ?: '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();
    act($db, $u, (int)($_POST['id'] ?? 0), (string)($_POST['act'] ?? ''));
    header('Location: ' . ($_SERVER['REQUEST_URI'] ?? 'quan_tri_phong_trong.php'));
    exit;
}

$in  = pd($_GET['in'] ?? date('d/m/Y'));
$out = pd($_GET['out'] ?? date('d/m/Y', strtotime('+1 day')));
$err = (!$in || !$out || $out <= $in || nights($in, $out) > MAXD)
    ? 'Chọn ngày hợp lệ (ngày/tháng/năm), tối đa ' . MAXD . ' ngày.'
    : '';

head('Phòng trống');
?>

<section class="wrap wide">
    <?php if (!$ho) adminnav(); ?>

    <h1>Phòng trống và đặt phòng</h1>

    <?php if ($ho): ?>
        <p class="muted"><?= e($hn) ?></p>
    <?php endif; ?>

    <form class="search slim" method="get">
        <label>Từ ngày
            <input class="dt" name="in" value="<?= fd($in) ?>" placeholder="dd/mm/yyyy" autocomplete="off">
        </label>
        <label>Đến ngày
            <input class="dt" name="out" value="<?= fd($out) ?>" placeholder="dd/mm/yyyy" autocomplete="off">
        </label>
        <button class="btn">Xem</button>
    </form>

    <?php if ($err): ?>
        <p class="msg bad"><?= e($err) ?></p>
    <?php else: ?>
        <?php
        $s = $db->prepare("SELECT cslt.ma_co_so hid, cslt.ten_co_so hn, hp.ma_hang_phong rid, hp.ten_hang_phong name, hp.suc_chua capacity, hp.tong_so_phong qty,
                           COALESCE(SUM(pdp.so_luong_phong), 0) booked,
                           COALESCE(SUM(pdp.so_khach), 0) guests
                           FROM hang_phong hp
                           JOIN co_so_luu_tru cslt ON cslt.ma_co_so = hp.ma_co_so
                           LEFT JOIN phieu_dat_phong pdp
                             ON pdp.ma_hang_phong = hp.ma_hang_phong
                            AND pdp.trang_thai <> 'da_huy'
                            AND pdp.ngay_nhan_phong < ?
                            AND pdp.ngay_tra_phong > ?
                           WHERE ? = 0 OR cslt.ma_co_so = ?
                           GROUP BY hp.ma_hang_phong
                           ORDER BY cslt.ten_co_so, hp.suc_chua");
        $s->execute([$out, $in, $ho ? 1 : 0, $hid]);
        $rows = $s->fetchAll();

        $T = [];
        foreach ($rows as $r) {
            $hIdRow = (int)$r['hid'];
            $T[$hIdRow]['q'] = ($T[$hIdRow]['q'] ?? 0) + (int)$r['qty'];
            $T[$hIdRow]['l'] = ($T[$hIdRow]['l'] ?? 0) + max(0, (int)$r['qty'] - (int)$r['booked']);
        }
        ?>

        <h2>Phòng trống từ <?= fd($in) ?> đến <?= fd($out) ?></h2>

        <table class="rooms">
            <tr>
                <th>Loại phòng</th>
                <th>Sức chứa</th>
                <th>Tổng phòng</th>
                <th>Đã đặt</th>
                <th>Còn trống</th>
                <th>Số người đã đặt</th>
            </tr>

            <?php
            $cur = 0;
            foreach ($rows as $r):
                $hIdRow = (int)$r['hid'];
                if ($cur !== $hIdRow) {
                    $cur = $hIdRow;
            ?>
                    <tr class="hrow">
                        <td colspan="6"><?= e($r['hn']) ?>: còn <?= (int)$T[$cur]['l'] ?>/<?= (int)$T[$cur]['q'] ?> phòng trống</td>
                    </tr>
            <?php
                }
                $l = max(0, (int)$r['qty'] - (int)$r['booked']);
            ?>
                <tr>
                    <td><?= e($r['name']) ?></td>
                    <td><?= (int)$r['capacity'] ?> khách</td>
                    <td><?= (int)$r['qty'] ?></td>
                    <td><?= (int)$r['booked'] ?></td>
                    <td><b class="<?= $l ? '' : 'bad' ?>"><?= $l ?></b></td>
                    <td><?= (int)$r['guests'] ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <?php
        $b = $db->prepare("SELECT pdp.*, hp.ten_hang_phong rn, cslt.ten_co_so hn, nd.ho_ten un, nd.so_dien_thoai phone
                           FROM phieu_dat_phong pdp
                           JOIN hang_phong hp ON hp.ma_hang_phong = pdp.ma_hang_phong
                           JOIN co_so_luu_tru cslt ON cslt.ma_co_so = hp.ma_co_so
                           JOIN nguoi_dung nd ON nd.ma_nguoi_dung = pdp.ma_nguoi_dung
                           WHERE pdp.trang_thai <> 'da_huy'
                             AND pdp.ngay_nhan_phong < ?
                             AND pdp.ngay_tra_phong > ?
                             AND (? = 0 OR cslt.ma_co_so = ?)
                           ORDER BY pdp.ngay_nhan_phong");
        $b->execute([$out, $in, $ho ? 1 : 0, $hid]);
        $bookings = $b->fetchAll();

        $lb = [
            'cho_xac_nhan' => 'Chờ xác nhận',
            'da_xac_nhan'  => 'Đã xác nhận',
        ];

        $stClassMap = [
            'cho_xac_nhan' => 'pending',
            'da_xac_nhan'  => 'confirmed',
        ];
        ?>

        <h2>Các đơn đặt phòng trong khoảng này</h2>

        <table class="rooms">
            <tr>
                <th>Mã</th>
                <th>Cơ sở / phòng</th>
                <th>Khách</th>
                <th>Nhận – trả phòng</th>
                <th>Số người</th>
                <th>Số phòng</th>
                <th>Trạng thái</th>
                <th></th>
            </tr>

            <?php foreach ($bookings as $k):
                $stKey = (string)$k['trang_thai'];
            ?>
                <tr>
                    <td>#<?= (int)$k['ma_phieu'] ?></td>
                    <td><b><?= e($k['hn']) ?></b><br><?= e($k['rn']) ?></td>
                    <td><?= e($k['un']) ?><br><?= e($k['phone']) ?></td>
                    <td><?= fd($k['ngay_nhan_phong']) ?> – <?= fd($k['ngay_tra_phong']) ?></td>
                    <td><?= (int)$k['so_khach'] ?></td>
                    <td><?= (int)$k['so_luong_phong'] ?></td>
                    <td><span class="st <?= e($stClassMap[$stKey] ?? $stKey) ?>"><?= e($lb[$stKey] ?? $stKey) ?></span></td>
                    <td>
                        <form method="post" class="row2">
                            <input type="hidden" name="t" value="<?= tok() ?>">
                            <input type="hidden" name="id" value="<?= (int)$k['ma_phieu'] ?>">

                            <?php if ($stKey === 'cho_xac_nhan'): ?>
                                <button class="btn sm" name="act" value="confirm">Xác nhận</button>
                            <?php endif; ?>

                            <button class="btn sm ghost" name="act" value="cancel" onclick="return confirm('Hủy đơn này?')">Hủy</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</section>

<?php foot(); ?>