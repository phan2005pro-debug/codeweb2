<?php
require_once __DIR__ . '/giao_dien.php';
need(true);

$me  = (int)me()['id'];
$msg = '';
$isErr = false;

$H = $db->query("SELECT ma_co_so id, ten_co_so name FROM co_so_luu_tru ORDER BY ten_co_so")->fetchAll();

function hopt(array $H, $sel): string {
    $selId = (int)($sel ?? 0);
    $o = '<option value="0">Chọn cơ sở lưu trú</option>';
    foreach ($H as $x) {
        $id = (int)$x['id'];
        $o .= '<option value="' . $id . '"' . ($id === $selId ? ' selected' : '') . '>' . e($x['name']) . '</option>';
    }
    return $o;
}

function ropt(string $sel): string {
    $o = '';
    foreach ([
        'quan_ly_co_so' => 'Quản lý cơ sở',
        'quan_tri_vien' => 'Quản trị viên',
        'khach_hang'    => 'Khách hàng',
    ] as $k => $v) {
        $o .= '<option value="' . e($k) . '"' . ($k === $sel ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    return $o;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();
    $a    = (string)($_POST['a'] ?? '');
    $id   = (int)($_POST['id'] ?? 0);
    $role = in_array($_POST['role'] ?? '', ['khach_hang', 'quan_ly_co_so', 'quan_tri_vien'], true) ? (string)$_POST['role'] : 'khach_hang';
    $hid  = $role === 'quan_ly_co_so' ? (int)($_POST['hid'] ?? 0) : null;
    $pw   = (string)($_POST['pass'] ?? '');

    if ($a !== 'del' && $role === 'quan_ly_co_so' && empty($hid)) {
        $msg = 'Hãy chọn cơ sở lưu trú cho tài khoản loại Quản lý cơ sở.';
        $isErr = true;
    } elseif ($a === 'new') {
        $em = trim((string)($_POST['email'] ?? ''));
        $nm = trim((string)($_POST['name'] ?? ''));
        $ph = trim((string)($_POST['phone'] ?? ''));

        if (!filter_var($em, FILTER_VALIDATE_EMAIL) || $nm === '' || !preg_match('/^[0-9+ ]{9,15}$/', $ph) || strlen($pw) < 6) {
            $msg = 'Kiểm tra lại họ tên, email, số điện thoại và mật khẩu (từ 6 ký tự).';
            $isErr = true;
        } else {
            try {
                $db->prepare("INSERT INTO nguoi_dung(ho_ten, email, so_dien_thoai, mat_khau, vai_tro, ma_co_so) VALUES(?, ?, ?, ?, ?, ?)")
                   ->execute([$nm, $em, $ph, password_hash($pw, PASSWORD_DEFAULT), $role, $hid]);
                $msg = 'Đã tạo tài khoản ' . $em;
            } catch (Throwable $x) {
                $msg = 'Email này đã tồn tại.';
                $isErr = true;
            }
        }
    } elseif ($a === 'save' && $id > 0) {
        if ($id === $me && $role !== 'quan_tri_vien') {
            $msg = 'Không thể tự hạ quyền của chính mình.';
            $isErr = true;
        } elseif ($pw !== '' && strlen($pw) < 6) {
            $msg = 'Mật khẩu mới phải từ 6 ký tự.';
            $isErr = true;
        } else {
            $db->prepare("UPDATE nguoi_dung SET vai_tro = ?, ma_co_so = ? WHERE ma_nguoi_dung = ?")->execute([$role, $hid, $id]);
            if ($pw !== '') {
                $db->prepare("UPDATE nguoi_dung SET mat_khau = ? WHERE ma_nguoi_dung = ?")->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
            }
            $msg = 'Đã lưu.';
        }
    } elseif ($a === 'del' && $id > 0) {
        if ($id === $me) {
            $msg = 'Không thể xóa chính mình.';
            $isErr = true;
        } else {
            try {
                $db->prepare("DELETE FROM nguoi_dung WHERE ma_nguoi_dung = ?")->execute([$id]);
                $msg = 'Đã xóa tài khoản.';
            } catch (Throwable $x) {
                $msg = 'Tài khoản này đã có phiếu đặt phòng nên không xóa được.';
                $isErr = true;
            }
        }
    }
}

$U = $db->query("SELECT * FROM nguoi_dung ORDER BY FIELD(vai_tro, 'quan_tri_vien', 'quan_ly_co_so', 'khach_hang'), ho_ten")->fetchAll();

head('Quản lý tài khoản');
?>

<section class="wrap wide">
    <?php adminnav(); ?>

    <h1>Tài khoản</h1>

    <?php if ($msg !== ''): ?>
        <p class="msg<?= $isErr ? ' bad' : '' ?>"><?= e($msg) ?></p>
    <?php endif; ?>

    <h2>Cấp tài khoản mới (ví dụ cho cơ sở lưu trú mới)</h2>
    <form method="post" class="form grid2" autocomplete="off">
        <input type="hidden" name="t" value="<?= tok() ?>">
        <input type="hidden" name="a" value="new">

        <label>Họ tên / người phụ trách
            <input name="name" required autocomplete="off">
        </label>
        <label>Email đăng nhập
            <input type="email" name="email" required autocomplete="off">
        </label>
        <label>Số điện thoại
            <input name="phone" required autocomplete="off">
        </label>
        <label>Mật khẩu (từ 6 ký tự)
            <input type="password" name="pass" required autocomplete="new-password">
        </label>
        <label>Loại tài khoản
            <select name="role"><?= ropt('quan_ly_co_so') ?></select>
        </label>
        <label>Cơ sở lưu trú được quản lý
            <select name="hid"><?= hopt($H, 0) ?></select>
        </label>

        <button class="btn">Tạo tài khoản</button>
    </form>

    <h2>Danh sách tài khoản</h2>
    <table class="rooms">
        <tr>
            <th>Họ tên</th>
            <th>Email</th>
            <th>Điện thoại</th>
            <th>Loại, cơ sở, đổi mật khẩu</th>
        </tr>
        <?php foreach ($U as $u): ?>
            <tr>
                <td><?= e($u['ho_ten']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['so_dien_thoai']) ?></td>
                <td>
                    <form method="post" class="row2" autocomplete="off">
                        <input type="hidden" name="t" value="<?= tok() ?>">
                        <input type="hidden" name="id" value="<?= (int)$u['ma_nguoi_dung'] ?>">

                        <select name="role"><?= ropt((string)$u['vai_tro']) ?></select>
                        <select name="hid"><?= hopt($H, $u['ma_co_so']) ?></select>

                        <input type="password" name="pass" placeholder="Mật khẩu mới (nếu đổi)" autocomplete="new-password">
                        <button class="btn sm" name="a" value="save">Lưu</button>
                        <button class="btn sm ghost" name="a" value="del" onclick="return confirm('Xóa tài khoản này?')">Xóa</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</section>

<?php foot(); ?>