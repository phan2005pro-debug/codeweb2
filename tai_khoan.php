<?php
require_once __DIR__ . '/giao_dien.php';

if (isset($_GET['out'])) {
    unset($_SESSION['u']);
    header('Location: trang_chu.php');
    exit;
}

$nextRaw = (string)($_REQUEST['next'] ?? '');
$next = '';
if ($nextRaw !== '') {
    $parts = parse_url($nextRaw);
    $path = basename((string)($parts['path'] ?? ''));
    $allowedPages = [
        'trang_chu.php',
        'chi_tiet_khach_san.php',
        'dat_phong.php',
        'don_dat_phong.php',
        'quan_tri_phong_trong.php',
        'quan_tri_khach_san.php',
        'quan_tri_hinh_anh.php',
        'quan_tri_tai_khoan.php',
    ];
    if (in_array($path, $allowedPages, true)) {
        $next = $path . (!empty($parts['query']) ? '?' . $parts['query'] : '');
    }
}

$m = ($_REQUEST['m'] ?? 'login') === 'reg' ? 'reg' : 'login';
$err = '';
$ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();
    $m = ($_POST['m'] ?? 'login') === 'reg' ? 'reg' : 'login';

    if ($m === 'login') {
        $email = trim((string)($_POST['email'] ?? ''));
        $pw = (string)($_POST['password'] ?? '');

        if ($email === '' || $pw === '') {
            $err = 'Vui lòng nhập đầy đủ email và mật khẩu.';
        } else {
            $stmt = $db->prepare("SELECT ma_nguoi_dung, ho_ten, email, mat_khau, vai_tro, ma_co_so
                                  FROM nguoi_dung
                                  WHERE LOWER(email) = LOWER(?)
                                  LIMIT 1");
            $stmt->execute([$email]);
            $u = $stmt->fetch();

            $storedPass = (string)($u['mat_khau'] ?? '');
            $validPass = $u && (
                password_verify($pw, $storedPass)
                || ($storedPass !== '' && !str_starts_with($storedPass, '$2y$') && hash_equals($storedPass, $pw))
            );

            if ($validPass) {
                session_regenerate_id(true);
                $_SESSION['u'] = [
                    'id'       => (int)$u['ma_nguoi_dung'],
                    'name'     => (string)$u['ho_ten'],
                    'email'    => (string)$u['email'],
                    'role'     => (string)$u['vai_tro'],
                    'hotel_id' => $u['ma_co_so'] !== null ? (int)$u['ma_co_so'] : null,
                ];

                $defaultDest = $_SESSION['u']['role'] === 'quan_tri_vien'
                    ? 'quan_tri_phong_trong.php'
                    : 'trang_chu.php';
                header('Location: ' . ($next !== '' ? $next : $defaultDest));
                exit;
            }

            $err = 'Sai email hoặc mật khẩu.';
        }
    } else {
        $name  = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $pw    = (string)($_POST['password'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '' || mb_strlen($pw) < 6) {
            $err = 'Nhập đủ họ tên, email hợp lệ, số điện thoại và mật khẩu tối thiểu 6 ký tự.';
        } else {
            $check = $db->prepare("SELECT ma_nguoi_dung FROM nguoi_dung WHERE LOWER(email) = LOWER(?) LIMIT 1");
            $check->execute([$email]);

            if ($check->fetch()) {
                $err = 'Email này đã được sử dụng.';
            } else {
                $hash = password_hash($pw, PASSWORD_DEFAULT);
                $ins = $db->prepare("INSERT INTO nguoi_dung (ho_ten, email, so_dien_thoai, mat_khau, vai_tro, ma_co_so)
                                     VALUES (?, ?, ?, ?, 'khach_hang', NULL)");
                $ins->execute([$name, $email, $phone, $hash]);
                $newId = (int)$db->lastInsertId();

                session_regenerate_id(true);
                $_SESSION['u'] = [
                    'id'       => $newId,
                    'name'     => $name,
                    'email'    => $email,
                    'role'     => 'khach_hang',
                    'hotel_id' => null,
                ];

                header('Location: ' . ($next !== '' ? $next : 'trang_chu.php'));
                exit;
            }
        }
    }
}

head($m === 'reg' ? 'Đăng ký' : 'Đăng nhập');
?>

<style>
.auth-wrap {
    max-width: 460px;
    margin: 36px auto;
    padding: 0 16px;
}
.auth-box {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 24px;
    box-shadow: 0 6px 24px rgba(15, 61, 58, 0.08);
}
.auth-tabs {
    display: flex;
    gap: 8px;
    margin-bottom: 18px;
}
.auth-tabs a {
    flex: 1;
    text-align: center;
    padding: 10px 12px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    color: #1e293b;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
}
.auth-tabs a.on {
    background: #0f3d3a;
    color: #ffffff;
    border-color: #0f3d3a;
}
.auth-form {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.auth-form label {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-weight: 600;
    color: #0f172a;
    font-size: 14px;
}
.auth-form input {
    width: 100%;
    box-sizing: border-box;
    padding: 11px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 15px;
    background: #ffffff;
    color: #0f172a;
}
.auth-form input:focus {
    outline: none;
    border-color: #0f3d3a;
    box-shadow: 0 0 0 3px rgba(15, 61, 58, 0.12);
}
.auth-form .btn {
    width: 100%;
    margin-top: 4px;
    padding: 12px 16px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
}
.auth-msg {
    padding: 11px 14px;
    border-radius: 8px;
    margin-bottom: 14px;
    font-size: 14px;
    font-weight: 500;
}
.auth-msg.bad {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
}
.auth-msg.ok {
    background: #f0fdf4;
    color: #166534;
    border: 1px solid #bbf7d0;
}
</style>

<section class="auth-wrap">
    <div class="auth-box">
        <div class="auth-tabs">
            <a href="tai_khoan.php?m=login<?= $next !== '' ? '&next=' . urlencode($next) : '' ?>" <?= $m === 'login' ? 'class="on"' : '' ?>>Đăng nhập</a>
            <a href="tai_khoan.php?m=reg<?= $next !== '' ? '&next=' . urlencode($next) : '' ?>" <?= $m === 'reg' ? 'class="on"' : '' ?>>Đăng ký</a>
        </div>

        <?php if ($err): ?>
            <p class="auth-msg bad"><?= e($err) ?></p>
        <?php endif; ?>
        <?php if ($ok): ?>
            <p class="auth-msg ok"><?= e($ok) ?></p>
        <?php endif; ?>

        <?php if ($m === 'login'): ?>
            <form method="post" class="auth-form">
                <input type="hidden" name="t" value="<?= e(tok()) ?>">
                <input type="hidden" name="m" value="login">
                <input type="hidden" name="next" value="<?= e($next) ?>">

                <label>Email
                    <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required autocomplete="email">
                </label>

                <label>Mật khẩu
                    <input type="password" name="password" required autocomplete="current-password">
                </label>

                <button class="btn" type="submit">Đăng nhập</button>
            </form>
        <?php else: ?>
            <form method="post" class="auth-form">
                <input type="hidden" name="t" value="<?= e(tok()) ?>">
                <input type="hidden" name="m" value="reg">
                <input type="hidden" name="next" value="<?= e($next) ?>">

                <label>Họ và tên
                    <input type="text" name="name" value="<?= e($_POST['name'] ?? '') ?>" required>
                </label>

                <label>Email
                    <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
                </label>

                <label>Số điện thoại
                    <input type="text" name="phone" value="<?= e($_POST['phone'] ?? '') ?>" required>
                </label>

                <label>Mật khẩu (tối thiểu 6 ký tự)
                    <input type="password" name="password" minlength="6" required>
                </label>

                <button class="btn" type="submit">Tạo tài khoản</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php foot(); ?>