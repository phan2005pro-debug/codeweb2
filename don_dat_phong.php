<?php
require_once __DIR__ . '/giao_dien.php';
need();

$u    = me();
$all  = ($u['role'] === 'quan_tri_vien') && isset($_GET['all']);
$ho   = ($u['role'] === 'quan_ly_co_so');
$show = $all || $ho;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();
    act($db, $u, (int)($_POST['id'] ?? 0), (string)($_POST['act'] ?? ''));
    header('Location: ' . ($_SERVER['REQUEST_URI'] ?? 'don_dat_phong.php'));
    exit;
}

$s = $db->prepare("SELECT pdp.*, hp.ten_hang_phong rn, cslt.ten_co_so hn, nd.ho_ten un, nd.so_dien_thoai phone
                   FROM phieu_dat_phong pdp
                   JOIN hang_phong hp ON hp.ma_hang_phong = pdp.ma_hang_phong
                   JOIN co_so_luu_tru cslt ON cslt.ma_co_so = hp.ma_co_so
                   JOIN nguoi_dung nd ON nd.ma_nguoi_dung = pdp.ma_nguoi_dung
                   WHERE ? = 1 OR pdp.ma_nguoi_dung = ? OR cslt.ma_co_so = ?
                   ORDER BY pdp.ma_phieu DESC");
$s->execute([
    $all ? 1 : 0,
    $ho ? 0 : (int)$u['id'],
    $ho ? (int)$u['hotel_id'] : 0,
]);
$bookings = $s->fetchAll();

$lb = [
    'cho_xac_nhan' => 'Chờ xác nhận',
    'da_xac_nhan'  => 'Đã xác nhận',
    'da_huy'       => 'Đã hủy',
];

$stClassMap = [
    'cho_xac_nhan' => 'pending',
    'da_xac_nhan'  => 'confirmed',
    'da_huy'       => 'cancelled',
];

head($all ? 'Quản lý đặt phòng' : ($ho ? 'Khách đã đặt phòng' : 'Đặt phòng của tôi'));
?>

<section class="wrap">
    <h1><?= $all ? 'Tất cả đặt phòng' : ($ho ? 'Khách đã đặt phòng' : 'Đặt phòng của tôi') ?></h1>

    <?php if (isset($_GET['ok'])): ?>
        <p class="msg">Đặt phòng thành công! Cơ sở lưu trú sẽ xác nhận với bạn sớm.</p>
    <?php endif; ?>

    <table class="rooms">
        <tr>
            <th>Mã</th>
            <th>Cơ sở / phòng</th>
            <?php if ($show): ?>
                <th>Khách</th>
            <?php endif; ?>
            <th>Thời gian</th>
            <th>Tổng tiền</th>
            <th>Trạng thái</th>
            <th></th>
        </tr>

        <?php foreach ($bookings as $b):
            $stKey = (string)$b['trang_thai'];
            $stLabel = $lb[$stKey] ?? $stKey;
            $stCls = $stClassMap[$stKey] ?? $stKey;
        ?>
            <tr>
                <td>#<?= (int)$b['ma_phieu'] ?></td>
                <td><b><?= e($b['hn']) ?></b><br><?= e($b['rn']) ?> × <?= (int)$b['so_luong_phong'] ?></td>

                <?php if ($show): ?>
                    <td><?= e($b['un']) ?><br><?= e($b['phone']) ?></td>
                <?php endif; ?>

                <td>
                    <?= fd($b['ngay_nhan_phong']) ?> – <?= fd($b['ngay_tra_phong']) ?><br>
                    <?= (int)$b['so_khach'] ?> khách
                </td>

                <td><?= money($b['tong_tien']) ?></td>

                <td>
                    <span class="st <?= e($stCls) ?>"><?= e($stLabel) ?></span>
                </td>

                <td>
                    <?php if ($stKey !== 'da_huy'): ?>
                        <form method="post" class="row2">
                            <input type="hidden" name="t" value="<?= tok() ?>">
                            <input type="hidden" name="id" value="<?= (int)$b['ma_phieu'] ?>">

                            <?php if ($show && $stKey === 'cho_xac_nhan'): ?>
                                <button class="btn sm" name="act" value="confirm">Xác nhận</button>
                            <?php endif; ?>

                            <button class="btn sm ghost" name="act" value="cancel" onclick="return confirm('Hủy đặt phòng này?')">Hủy</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</section>

<?php foot(); ?>