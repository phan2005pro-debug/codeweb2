<?php
require_once __DIR__ . '/giao_dien.php';
need(true);

function go(string $u): void {
    header('Location: quan_tri_khach_san.php' . $u);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();
    $a   = (string)($_POST['a'] ?? '');
    $id  = (int)($_POST['id'] ?? 0);
    $hid = (int)($_POST['hid'] ?? 0);

    if ($a === 'save_hotel') {
        $c = (string)($_POST['color'] ?? '');
        $v = [
            trim((string)($_POST['name'] ?? '')),
            trim((string)($_POST['area'] ?? '')),
            trim((string)($_POST['address'] ?? '')),
            cl($_POST['stars'] ?? 3, 1, 5),
            trim((string)($_POST['descr'] ?? '')),
            trim((string)($_POST['amenities'] ?? '')),
            preg_match('/^#[0-9a-f]{6}$/i', $c) ? $c : '#3d6b4f',
            trim((string)($_POST['phone'] ?? '')),
            trim((string)($_POST['cin'] ?? '14:00')),
            trim((string)($_POST['cout'] ?? '12:00')),
            trim((string)($_POST['nearby'] ?? '')),
            trim((string)($_POST['policy'] ?? '')),
        ];

        if ($v[0] === '' || $v[1] === '') {
            go('?h=' . ($id ?: 'new') . '&err=1');
        }

        if ($id > 0) {
            $db->prepare("UPDATE co_so_luu_tru
                          SET ten_co_so=?, khu_vuc=?, dia_chi=?, hang_sao=?, mo_ta=?, tien_ich=?, mau_dai_dien=?, so_dien_thoai=?, gio_nhan_phong=?, gio_tra_phong=?, dia_diem_lan_can=?, chinh_sach=?
                          WHERE ma_co_so=?")
               ->execute([...$v, $id]);
        } else {
            $db->prepare("INSERT INTO co_so_luu_tru(ten_co_so, khu_vuc, dia_chi, hang_sao, mo_ta, tien_ich, mau_dai_dien, so_dien_thoai, gio_nhan_phong, gio_tra_phong, dia_diem_lan_can, chinh_sach)
                          VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
               ->execute($v);
            $id = (int)$db->lastInsertId();
        }
        go('?h=' . $id . '&ok=1');
    }

    if ($a === 'del_hotel' && $id > 0) {
        $db->beginTransaction();
        try {
            $stR = $db->prepare("SELECT ma_hang_phong FROM hang_phong WHERE ma_co_so = ?");
            $stR->execute([$id]);
            foreach ($stR->fetchAll(PDO::FETCH_COLUMN) as $rid) {
                delimgs($db, 'hang_phong', (int)$rid);
            }
            delimgs($db, 'co_so_luu_tru', $id);

            $db->prepare("DELETE pdp FROM phieu_dat_phong pdp JOIN hang_phong hp ON hp.ma_hang_phong = pdp.ma_hang_phong WHERE hp.ma_co_so = ?")->execute([$id]);
            $db->prepare("DELETE FROM hang_phong WHERE ma_co_so = ?")->execute([$id]);
            $db->prepare("DELETE FROM co_so_luu_tru WHERE ma_co_so = ?")->execute([$id]);
            $db->commit();
        } catch (Throwable $x) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
        }
        go('?ok=1');
    }

    if ($a === 'save_room' && $hid > 0) {
        $v = [
            trim((string)($_POST['name'] ?? '')),
            cl($_POST['capacity'] ?? 2, 1, MAXG),
            max(0, (int)($_POST['price'] ?? 0)),
            cl($_POST['qty'] ?? 1, 1, 100),
            cl($_POST['size'] ?? 0, 0, 500),
            trim((string)($_POST['bed'] ?? '')),
            trim((string)($_POST['amen'] ?? '')),
            trim((string)($_POST['descr'] ?? '')),
        ];

        if ($v[0] === '') {
            go('?h=' . $hid . '&err=1');
        }

        if ($id > 0) {
            $db->prepare("UPDATE hang_phong
                          SET ten_hang_phong=?, suc_chua=?, gia_moi_dem=?, tong_so_phong=?, dien_tich=?, loai_giuong=?, tien_nghi_phong=?, mo_ta=?
                          WHERE ma_hang_phong=? AND ma_co_so=?")
               ->execute([...$v, $id, $hid]);
        } else {
            $db->prepare("INSERT INTO hang_phong(ten_hang_phong, suc_chua, gia_moi_dem, tong_so_phong, dien_tich, loai_giuong, tien_nghi_phong, mo_ta, ma_co_so)
                          VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?)")
               ->execute([...$v, $hid]);
        }
        go('?h=' . $hid . '&ok=1');
    }

    if ($a === 'del_room' && $id > 0 && $hid > 0) {
        $stChk = $db->prepare("SELECT ma_hang_phong FROM hang_phong WHERE ma_hang_phong = ? AND ma_co_so = ?");
        $stChk->execute([$id, $hid]);
        if ($stChk->fetchColumn()) {
            delimgs($db, 'hang_phong', $id);
            $db->prepare("DELETE FROM phieu_dat_phong WHERE ma_hang_phong = ?")->execute([$id]);
            $db->prepare("DELETE FROM hang_phong WHERE ma_hang_phong = ? AND ma_co_so = ?")->execute([$id, $hid]);
        }
        go('?h=' . $hid . '&ok=1');
    }

    go('');
}

$h = $_GET['h'] ?? '';
$H = null;

if ($h !== '' && $h !== 'new') {
    $s = $db->prepare("SELECT * FROM co_so_luu_tru WHERE ma_co_so = ?");
    $s->execute([(int)$h]);
    $H = $s->fetch();
    if (!$H) {
        go('');
    }
}

head('Quản lý cơ sở lưu trú');
?>

<section class="wrap wide">
    <?php adminnav(); ?>

    <?php if (isset($_GET['ok'])): ?>
        <p class="msg">Đã lưu.</p>
    <?php endif; ?>

    <?php if (isset($_GET['err'])): ?>
        <p class="msg bad">Vui lòng nhập tên và khu vực/loại phòng hợp lệ.</p>
    <?php endif; ?>

    <?php if ($h === ''): ?>
        <?php
        $L = $db->query("SELECT cslt.*,
                           (SELECT COUNT(*) FROM hang_phong WHERE ma_co_so = cslt.ma_co_so) nr,
                           (SELECT COALESCE(SUM(tong_so_phong), 0) FROM hang_phong WHERE ma_co_so = cslt.ma_co_so) tot
                           FROM co_so_luu_tru cslt ORDER BY ten_co_so")->fetchAll();
        ?>
        <div class="bar">
            <h1>Cơ sở lưu trú</h1>
            <a class="btn" href="?h=new">Thêm cơ sở</a>
        </div>

        <table class="rooms">
            <tr>
                <th>Tên</th>
                <th>Khu vực</th>
                <th>Sao</th>
                <th>Loại phòng</th>
                <th>Tổng phòng</th>
                <th></th>
            </tr>
            <?php foreach ($L as $x): ?>
                <tr>
                    <td><b><?= e($x['ten_co_so']) ?></b></td>
                    <td><?= e($x['khu_vuc']) ?></td>
                    <td><?= (int)$x['hang_sao'] ?></td>
                    <td><?= (int)$x['nr'] ?></td>
                    <td><?= (int)$x['tot'] ?></td>
                    <td>
                        <form method="post" class="row2">
                            <input type="hidden" name="t" value="<?= tok() ?>">
                            <input type="hidden" name="id" value="<?= (int)$x['ma_co_so'] ?>">
                            <a class="btn sm" href="?h=<?= (int)$x['ma_co_so'] ?>">Sửa</a>
                            <button class="btn sm ghost" name="a" value="del_hotel" onclick="return confirm('Xóa cơ sở này cùng toàn bộ phòng và phiếu đặt phòng liên quan?')">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>

    <?php else: ?>
        <a href="quan_tri_khach_san.php">‹ Danh sách cơ sở lưu trú</a>
        <h1><?= $H ? 'Sửa: ' . e($H['ten_co_so']) : 'Thêm cơ sở lưu trú' ?></h1>

        <?php if ($H): ?>
            <p><a class="btn sm" href="quan_tri_hinh_anh.php?h=<?= (int)$H['ma_co_so'] ?>">Quản lý ảnh cơ sở</a></p>
        <?php endif; ?>

        <form method="post" class="form grid2">
            <input type="hidden" name="t" value="<?= tok() ?>">
            <input type="hidden" name="a" value="save_hotel">
            <input type="hidden" name="id" value="<?= (int)($H['ma_co_so'] ?? 0) ?>">

            <label>Tên cơ sở lưu trú<input name="name" value="<?= e($H['ten_co_so'] ?? '') ?>" required></label>
            <label>Khu vực (huyện/thành phố)<input name="area" value="<?= e($H['khu_vuc'] ?? '') ?>" required></label>
            <label>Địa chỉ<input name="address" value="<?= e($H['dia_chi'] ?? '') ?>"></label>

            <label>Hạng sao
                <select name="stars">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <option value="<?= $i ?>" <?= (int)($H['hang_sao'] ?? 3) === $i ? 'selected' : '' ?>><?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </label>

            <label>Điểm nổi bật / tiện nghi (cách nhau bằng dấu phẩy, có thể ghi Tên|Mô tả ngắn)<input name="amenities" value="<?= e($H['tien_ich'] ?? '') ?>"></label>
            <label>Màu ô hình đại diện<input type="color" name="color" value="<?= e($H['mau_dai_dien'] ?? '#3d6b4f') ?>"></label>
            <label>Số điện thoại<input name="phone" value="<?= e($H['so_dien_thoai'] ?? '') ?>"></label>
            <label>Giờ nhận phòng<input name="cin" value="<?= e($H['gio_nhan_phong'] ?? '14:00') ?>"></label>
            <label>Giờ trả phòng<input name="cout" value="<?= e($H['gio_tra_phong'] ?? '12:00') ?>"></label>

            <label style="grid-column:1/-1">Vị trí, địa điểm lân cận<textarea name="nearby" rows="2"><?= e($H['dia_diem_lan_can'] ?? '') ?></textarea></label>
            <label style="grid-column:1/-1">Chính sách (hủy phòng, hút thuốc, thú cưng...)<textarea name="policy" rows="2"><?= e($H['chinh_sach'] ?? '') ?></textarea></label>
            <label style="grid-column:1/-1">Mô tả<textarea name="descr" rows="3"><?= e($H['mo_ta'] ?? '') ?></textarea></label>

            <button class="btn">Lưu cơ sở</button>
        </form>

        <?php if ($H): ?>
            <?php
            $R = $db->prepare("SELECT * FROM hang_phong WHERE ma_co_so = ? ORDER BY suc_chua, gia_moi_dem");
            $R->execute([(int)$H['ma_co_so']]);
            $roomsList = $R->fetchAll();
            ?>

            <h2>Các loại phòng</h2>
            <p class="muted">Sức chứa là số khách tối đa của một phòng (1 đến <?= MAXG ?>), ví dụ phòng 3, 4 hoặc 8 khách.</p>

            <?php foreach ($roomsList as $r): ?>
                <form method="post" class="rowform">
                    <input type="hidden" name="t" value="<?= tok() ?>">
                    <input type="hidden" name="hid" value="<?= (int)$H['ma_co_so'] ?>">
                    <input type="hidden" name="id" value="<?= (int)$r['ma_hang_phong'] ?>">

                    <input name="name" value="<?= e($r['ten_hang_phong']) ?>" required>
                    <input type="number" name="capacity" min="1" max="<?= MAXG ?>" value="<?= (int)$r['suc_chua'] ?>" title="Sức chứa (khách)">
                    <input type="number" name="price" min="0" step="1000" value="<?= (int)$r['gia_moi_dem'] ?>" title="Giá / đêm">
                    <input type="number" name="qty" min="1" max="100" value="<?= (int)$r['tong_so_phong'] ?>" title="Số phòng">

                    <button class="btn sm" name="a" value="save_room">Lưu</button>
                    <button class="btn sm ghost" name="a" value="del_room" onclick="return confirm('Xóa loại phòng này và các phiếu đặt phòng liên quan?')">Xóa</button>

                    <div class="rx">
                        <input type="number" name="size" min="0" max="500" value="<?= (int)$r['dien_tich'] ?>" placeholder="m²" title="Diện tích (m²)">
                        <input name="bed" value="<?= e($r['loai_giuong']) ?>" placeholder="Loại giường">
                        <input name="amen" value="<?= e($r['tien_nghi_phong']) ?>" placeholder="Tiện nghi phòng (cách nhau dấu phẩy)">
                        <input name="descr" value="<?= e($r['mo_ta']) ?>" placeholder="Mô tả phòng">
                    </div>
                </form>
            <?php endforeach; ?>

            <form method="post" class="rowform">
                <input type="hidden" name="t" value="<?= tok() ?>">
                <input type="hidden" name="hid" value="<?= (int)$H['ma_co_so'] ?>">
                <input type="hidden" name="id" value="0">

                <input name="name" placeholder="Tên loại phòng mới" required>
                <input type="number" name="capacity" min="1" max="<?= MAXG ?>" value="3" title="Sức chứa (khách)">
                <input type="number" name="price" min="0" step="1000" value="500000" title="Giá / đêm">
                <input type="number" name="qty" min="1" max="100" value="1" title="Số phòng">

                <button class="btn sm" name="a" value="save_room">Thêm phòng</button>

                <div class="rx">
                    <input type="number" name="size" min="0" max="500" value="20" placeholder="m²" title="Diện tích (m²)">
                    <input name="bed" placeholder="Loại giường">
                    <input name="amen" placeholder="Tiện nghi phòng (cách nhau dấu phẩy)">
                    <input name="descr" placeholder="Mô tả phòng">
                </div>
            </form>

            <p class="muted">Các cột: tên phòng, sức chứa (khách), giá mỗi đêm (₫), số phòng.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php foot(); ?>