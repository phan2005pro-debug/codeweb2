<?php
require_once __DIR__ . '/giao_dien.php';

$st = $db->prepare("SELECT * FROM co_so_luu_tru WHERE ma_co_so = ?");
$st->execute([(int)($_GET['id'] ?? 0)]);
$h = $st->fetch();

if (!$h) {
    http_response_code(404);
    die('Không tìm thấy cơ sở lưu trú.');
}

$area = trim((string)($_GET['area'] ?? ''));
$in   = pd($_GET['in'] ?? date('d/m/Y', strtotime('+1 day')));
$out  = pd($_GET['out'] ?? date('d/m/Y', strtotime('+2 days')));
$g    = cl($_GET['g'] ?? 2, 1, MAXG);

$ok = okdates($in, $out);
$nt = $ok ? nights($in, $out) : 0;

$backQuery = http_build_query(array_filter([
    'area' => $area,
    'in'   => fd($in),
    'out'  => fd($out),
    'g'    => $g,
], static fn($v) => $v !== ''));

$rs = $db->prepare("SELECT * FROM hang_phong WHERE ma_co_so = ? ORDER BY suc_chua, gia_moi_dem");
$rs->execute([(int)$h['ma_co_so']]);
$rooms = $rs->fetchAll();

$im    = imgs($db, 'co_so_luu_tru', (int)$h['ma_co_so']);
$c     = count($im);
$top   = array_slice($im, 0, 3);
$th    = array_slice($im, 3, 5);
$color = preg_match('/^#[0-9a-f]{6}$/i', (string)$h['mau_dai_dien']) ? $h['mau_dai_dien'] : '#3d6b4f';

head($h['ten_co_so']);
?>

<style>
.back-sticky {
    position: sticky;
    top: 16px;
    z-index: 30;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    margin-bottom: 12px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.95);
    border: 1px solid #cbd5e1;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.1);
    color: #0f3d3a;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
    backdrop-filter: blur(6px);
}
.back-sticky:hover {
    background: #f8fafc;
    border-color: #94a3b8;
}
</style>

<section class="cont pad">
    <a class="back-sticky" href="trang_chu.php<?= $backQuery !== '' ? '?' . e($backQuery) : '' ?>">‹ Quay lại danh sách</a>

    <h1 class="hname">
        <?= e($h['ten_co_so']) ?>
        <small class="star"><?= str_repeat('★', (int)$h['hang_sao']) ?></small>
    </h1>

    <p class="loc">
        <?= ico('pin') ?><?= e($h['dia_chi']) ?>, <?= e($h['khu_vuc']) ?>, Tuyên Quang
    </p>

    <?php if ($im): ?>
        <div class="gal2 n<?= min($c, 3) ?>">
            <?php foreach ($top as $i => $s): ?>
                <div class="g<?= $i ?>" <?= jimgs($im) ?> data-i="<?= $i ?>">
                    <img src="<?= e($s) ?>" alt="<?= e($h['ten_co_so']) ?>">
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($th): ?>
            <div class="thumbs" style="--n:<?= count($th) ?>">
                <?php foreach ($th as $j => $s): ?>
                    <div <?= jimgs($im) ?> data-i="<?= $j + 3 ?>">
                        <img src="<?= e($s) ?>" alt="<?= e($h['ten_co_so']) ?>">
                        <?php if ($j === 4 && $c > 8): ?>
                            <em class="more">+<?= $c - 8 ?> ảnh</em>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="pic big" style="background:<?= e($color) ?>">
            <span><?= e(mb_substr($h['ten_co_so'], 0, 1)) ?></span>
        </div>
    <?php endif; ?>

    <?php if (trim((string)$h['tien_ich']) !== ''): ?>
        <h2>Điểm nổi bật của chỗ nghỉ</h2>
        <div class="feats"><?= feats($h['tien_ich']) ?></div>
    <?php endif; ?>

    <div class="facts">
        <div>
            <small>Điện thoại</small>
            <b><?= e($h['so_dien_thoai'] ?: 'Đang cập nhật') ?></b>
        </div>
        <div>
            <small>Nhận phòng</small>
            <b>từ <?= e($h['gio_nhan_phong']) ?></b>
        </div>
        <div>
            <small>Trả phòng</small>
            <b>trước <?= e($h['gio_tra_phong']) ?></b>
        </div>
    </div>

    <p><?= nl2br(e($h['mo_ta'])) ?></p>

    <?php if ($h['dia_diem_lan_can']): ?>
        <h3>Vị trí và địa điểm lân cận</h3>
        <p><?= nl2br(e($h['dia_diem_lan_can'])) ?></p>
    <?php endif; ?>

    <?php if ($h['chinh_sach']): ?>
        <h3>Chính sách khách sạn</h3>
        <p><?= nl2br(e($h['chinh_sach'])) ?></p>
    <?php endif; ?>

    <h2>Chọn phòng</h2>

    <form class="search slim" method="get">
        <input type="hidden" name="id" value="<?= (int)$h['ma_co_so'] ?>">
        <?php if ($area !== ''): ?>
            <input type="hidden" name="area" value="<?= e($area) ?>">
        <?php endif; ?>

        <label>Nhận phòng
            <input class="dt" name="in" value="<?= fd($in) ?>" placeholder="dd/mm/yyyy" autocomplete="off">
        </label>
        <label>Trả phòng
            <input class="dt" name="out" value="<?= fd($out) ?>" placeholder="dd/mm/yyyy" autocomplete="off">
        </label>

        <?= step('g', 'Số khách', $g, 1, MAXG) ?>
        <button class="btn">Cập nhật</button>
    </form>

    <?php if (!$ok): ?>
        <p class="msg bad"><?= e(DATEERR) ?></p>
    <?php else: ?>
        <p class="muted">Nhận phòng <?= fd($in) ?>, trả phòng <?= fd($out) ?> (<?= $nt ?> đêm). Có thể chọn nhiều loại phòng cùng lúc.</p>

        <form method="post" action="dat_phong.php" id="bk" data-nt="<?= $nt ?>" data-g="<?= $g ?>">
            <input type="hidden" name="t" value="<?= tok() ?>">
            <input type="hidden" name="in" value="<?= e($in) ?>">
            <input type="hidden" name="out" value="<?= e($out) ?>">
            <input type="hidden" name="g" value="<?= $g ?>">

            <?php foreach ($rooms as $r):
                $l = min(MAXN, left($db, (int)$r['ma_hang_phong'], $in, $out));
            ?>
                <div class="room">
                    <div>
                        <h3><?= e($r['ten_hang_phong']) ?></h3>
                        <p class="muted">
                            <?= (int)$r['dien_tich'] > 0 ? (int)$r['dien_tich'] . ' m² · ' : '' ?>
                            <?= $r['loai_giuong'] ? e($r['loai_giuong']) . ' · ' : '' ?>
                            Tối đa <?= (int)$r['suc_chua'] ?> khách
                        </p>
                        <p><?= tags($r['tien_nghi_phong']) ?></p>
                        <?php if ($r['mo_ta']): ?>
                            <p><?= e($r['mo_ta']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="buy">
                        <strong><?= money($r['gia_moi_dem']) ?></strong>
                        <small>/ đêm</small>

                        <?php if ($l < 1): ?>
                            <span class="bad">Hết phòng</span>
                        <?php else: ?>
                            <small>Còn <?= $l ?> phòng</small>
                            <?= step('q[' . (int)$r['ma_hang_phong'] . ']', '', 0, 0, $l, 'data-cap="' . (int)$r['suc_chua'] . '" data-price="' . (float)$r['gia_moi_dem'] . '"') ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="sumbar">
                <span id="sum"></span>
                <?php if (me()): ?>
                    <button class="btn" id="go" disabled>Đặt phòng</button>
                <?php else: ?>
                    <a class="btn" href="tai_khoan.php?next=<?= urlencode($_SERVER['REQUEST_URI'] ?? 'trang_chu.php') ?>">Đăng nhập để đặt phòng</a>
                <?php endif; ?>
            </div>
        </form>

        <script>
            (() => {
                const f = document.getElementById('bk'),
                      nt = +f.dataset.nt,
                      g = +f.dataset.g,
                      s = document.getElementById('sum'),
                      b = document.getElementById('go');

                function u() {
                    let r = 0, c = 0, t = 0;
                    f.querySelectorAll('.step input').forEach(i => {
                        const q = +i.value;
                        r += q;
                        c += q * (+i.dataset.cap || 0);
                        t += q * (+i.dataset.price || 0) * nt;
                    });

                    const bad = r ? (c < g ? 'chưa đủ chỗ cho ' + g + ' khách' : r > <?= MAXN ?> ? 'tối đa <?= MAXN ?> phòng' : r > g ? 'số phòng không được nhiều hơn số khách' : '') : '';

                    s.textContent = (r ? r + ' phòng, sức chứa ' + c + ' khách, tổng ' + Math.round(t).toLocaleString('vi-VN') + '₫' : 'Hãy chọn số phòng cho từng loại') + (bad ? ' (' + bad + ')' : '');

                    if (b) b.disabled = !r || !!bad;
                }

                f.addEventListener('change', u);
                u();
            })();
        </script>
    <?php endif; ?>
</section>

<?php foot(); ?>