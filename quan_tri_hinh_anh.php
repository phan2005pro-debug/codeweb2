<?php
require_once __DIR__ . '/giao_dien.php';
need(true);

function put(PDO $db, string $k, int $ref, string &$msg): int {
    $n = 0;

    foreach (preg_split('/\R/', trim((string)($_POST['urls'] ?? ''))) as $u) {
        $u = trim($u);
        if ($u === '') {
            continue;
        }
        $parts = parse_url($u);
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        $host = strtolower((string)($parts['host'] ?? ''));
        $isBlockedHost = $host === '' || $host === 'localhost' || str_ends_with($host, '.local') || (filter_var($host, FILTER_VALIDATE_IP) !== false && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false);

        if (in_array($scheme, ['http', 'https'], true) && filter_var($u, FILTER_VALIDATE_URL) && !$isBlockedHost) {
            addimg($db, $k, $ref, $u);
            $n++;
        } else {
            $msg .= 'Link không hợp lệ: ' . e($u) . '. ';
        }
    }

    $f = $_FILES['files'] ?? null;
    if ($f && is_array($f['name'])) {
        $imgDir = __DIR__ . '/images';
        if (!is_dir($imgDir)) {
            @mkdir($imgDir, 0775, true);
        }

        foreach ($f['name'] as $i => $nm) {
            $errCode = (int)($f['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($errCode === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($errCode !== UPLOAD_ERR_OK || (int)($f['size'][$i] ?? 0) > 8 * 1048576) {
                $msg .= 'Không tải được ' . e((string)$nm) . ' (tối đa 8MB). ';
                continue;
            }

            $t = @getimagesize((string)$f['tmp_name'][$i]);
            $ext = [
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG  => 'png',
                IMAGETYPE_GIF  => 'gif',
                IMAGETYPE_WEBP => 'webp',
            ][$t[2] ?? 0] ?? null;

            if (!$ext) {
                $msg .= e((string)$nm) . ' không phải ảnh JPG, PNG, GIF hoặc WEBP. ';
                continue;
            }

            $p = 'images/' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (move_uploaded_file((string)$f['tmp_name'][$i], __DIR__ . '/' . $p)) {
                addimg($db, $k, $ref, $p);
                $n++;
            } else {
                $msg .= 'Không lưu được ' . e((string)$nm) . ' vào thư mục images. ';
            }
        }
    }

    return $n;
}

function imgbox(PDO $db, string $k, int $ref): void {
    $L = $db->prepare("SELECT * FROM thu_vien_anh WHERE loai_doi_tuong = ? AND ma_doi_tuong = ? ORDER BY thu_tu, ma_anh");
    $L->execute([$k, $ref]);
    $L = $L->fetchAll();
    ?>

    <div class="gal">
        <?php foreach ($L as $i => $m): ?>
            <figure>
                <img src="<?= e($m['duong_dan']) ?>" alt="">
                <figcaption>
                    <b><?= $i === 0 ? 'Ảnh chính' : '' ?></b>
                    <form method="post">
                        <input type="hidden" name="t" value="<?= tok() ?>">
                        <input type="hidden" name="id" value="<?= (int)$m['ma_anh'] ?>">
                        <?php if ($i > 0 && $k !== 'anh_bia'): ?>
                            <button class="btn sm" name="a" value="cover">Đặt làm ảnh chính</button>
                        <?php endif; ?>
                        <button class="btn sm ghost" name="a" value="del" onclick="return confirm('Xóa ảnh này?')">Xóa</button>
                    </form>
                </figcaption>
            </figure>
        <?php endforeach; ?>

        <?php if (!$L): ?>
            <p class="muted">Chưa có ảnh.</p>
        <?php endif; ?>
    </div>

    <form method="post" enctype="multipart/form-data" class="form grid2">
        <input type="hidden" name="t" value="<?= tok() ?>">
        <input type="hidden" name="a" value="add">
        <input type="hidden" name="kind" value="<?= e($k) ?>">
        <input type="hidden" name="ref" value="<?= $ref ?>">

        <label>Chọn ảnh từ máy (có thể chọn nhiều ảnh)
            <input type="file" name="files[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
        </label>
        <label>Hoặc dán link ảnh (mỗi dòng một link)
            <textarea name="urls" rows="3" placeholder="https://..."></textarea>
        </label>
        <button class="btn">Thêm ảnh</button>
    </form>
    <?php
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();
    $a   = (string)($_POST['a'] ?? '');
    $msg = '';

    if ($a === 'add') {
        $k   = (string)($_POST['kind'] ?? '');
        $ref = (int)($_POST['ref'] ?? 0);
        if ($k === 'anh_bia') {
            $ref = 0;
        }

        if (in_array($k, ['anh_bia', 'co_so_luu_tru', 'hang_phong'], true) && ($k === 'anh_bia' || $ref > 0)) {
            $old = $k === 'anh_bia'
                ? $db->query("SELECT ma_anh FROM thu_vien_anh WHERE loai_doi_tuong = 'anh_bia'")->fetchAll(PDO::FETCH_COLUMN)
                : [];
            $n = put($db, $k, $ref, $msg);

            if ($n > 0) {
                foreach ($old as $o) {
                    delone($db, (int)$o);
                }
            }
            $msg = 'Đã thêm ' . $n . ' ảnh. ' . $msg;
        }
    }

    if ($a === 'del') {
        delone($db, (int)($_POST['id'] ?? 0));
    }

    if ($a === 'cover') {
        $id = (int)($_POST['id'] ?? 0);
        $s  = $db->prepare("SELECT loai_doi_tuong, ma_doi_tuong FROM thu_vien_anh WHERE ma_anh = ?");
        $s->execute([$id]);
        if ($x = $s->fetch()) {
            $m = $db->prepare("SELECT COALESCE(MIN(thu_tu), 0) - 1 FROM thu_vien_anh WHERE loai_doi_tuong = ? AND ma_doi_tuong = ?");
            $m->execute([$x['loai_doi_tuong'], (int)$x['ma_doi_tuong']]);
            $db->prepare("UPDATE thu_vien_anh SET thu_tu = ? WHERE ma_anh = ?")->execute([(int)$m->fetchColumn(), $id]);
        }
    }

    $_SESSION['msg'] = $msg;
    header('Location: ' . ($_SERVER['REQUEST_URI'] ?? 'quan_tri_hinh_anh.php'));
    exit;
}

$msg = (string)($_SESSION['msg'] ?? '');
unset($_SESSION['msg']);

$HS = $db->query("SELECT ma_co_so id, ten_co_so name FROM co_so_luu_tru ORDER BY ten_co_so")->fetchAll();
$h  = (int)($_GET['h'] ?? 0);

head('Quản lý hình ảnh');
?>

<section class="wrap wide">
    <?php adminnav(); ?>

    <h1>Hình ảnh</h1>

    <?php if ($msg !== ''): ?>
        <p class="msg"><?= e($msg) ?></p>
    <?php endif; ?>

    <h2>Banner trang chủ</h2>
    <p class="muted">Ảnh mới sẽ thay ảnh banner hiện tại. Nên dùng ảnh ngang, rộng từ 1600px.</p>
    <?php imgbox($db, 'anh_bia', 0); ?>

    <h2>Ảnh cơ sở lưu trú</h2>
    <form method="get" class="row2">
        <select name="h" onchange="this.form.submit()">
            <option value="0">Chọn cơ sở lưu trú</option>
            <?php foreach ($HS as $x): ?>
                <option value="<?= (int)$x['id'] ?>" <?= (int)$x['id'] === $h ? 'selected' : '' ?>><?= e($x['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if ($h > 0): ?>
        <p class="muted">Ảnh đầu tiên là ảnh chính. Trang chi tiết hiện 1 ảnh lớn, 2 ảnh phụ và dãy ảnh nhỏ (đủ bố cục khi có từ 8 ảnh). Khách bấm vào ảnh để xem tất cả.</p>
        <?php imgbox($db, 'co_so_luu_tru', $h); ?>
    <?php endif; ?>
</section>

<?php foot(); ?>