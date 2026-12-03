<?php
require_once __DIR__ . '/giao_dien.php';

$area = trim((string)($_GET['area'] ?? ''));
$in   = pd($_GET['in'] ?? date('d/m/Y', strtotime('+1 day')));
$out  = pd($_GET['out'] ?? date('d/m/Y', strtotime('+2 days')));
$g    = cl($_GET['g'] ?? 2, 1, MAXG);
$sort = ($_GET['sort'] ?? 'price') === 'stars' ? 'stars' : 'price';

$err = okdates($in, $out) ? '' : DATEERR;

$PR = [
    1 => ['Dưới 500.000₫', 0, 500000],
    2 => ['500.000₫ – 1.000.000₫', 500000, 1000000],
    3 => ['1.000.000₫ – 2.000.000₫', 1000000, 2000000],
    4 => ['Trên 2.000.000₫', 2000000, PHP_INT_MAX],
];

$fp = array_values(array_unique(array_map('intval', (array)($_GET['p'] ?? []))));
$fs = array_values(array_unique(array_map('intval', (array)($_GET['s'] ?? []))));

$areas = $db->query("SELECT DISTINCT khu_vuc FROM co_so_luu_tru WHERE khu_vuc <> '' ORDER BY khu_vuc")->fetchAll(PDO::FETCH_COLUMN);

$list = [];
$all  = [];

if (!$err) {
    $hs = $db->prepare("SELECT * FROM co_so_luu_tru WHERE ? = '' OR khu_vuc = ?");
    $hs->execute([$area, $area]);

    foreach ($hs as $h) {
        $rs = $db->prepare("SELECT * FROM hang_phong WHERE ma_co_so = ?");
        $rs->execute([(int)$h['ma_co_so']]);

        $min = null;
        $cap = 0;
        $rec = null;

        foreach ($rs as $r) {
            $l = min(MAXN, left($db, (int)$r['ma_hang_phong'], $in, $out));
            if ($l < 1) {
                continue;
            }
            $cap += (int)$r['suc_chua'] * $l;
            if ($min === null || (float)$r['gia_moi_dem'] < $min) {
                $min = (float)$r['gia_moi_dem'];
                $rec = $r;
            }
        }

        if ($min !== null && $cap >= $g) {
            $h['min'] = $min;
            $h['rec'] = $rec;
            $all[] = $h;
        }
    }

    $list = array_values(array_filter($all, static function ($h) use ($fp, $fs, $PR) {
        if ($fs && !in_array((int)$h['hang_sao'], $fs, true)) {
            return false;
        }
        if ($fp) {
            foreach ($fp as $k) {
                if (isset($PR[$k]) && $h['min'] >= $PR[$k][1] && $h['min'] < $PR[$k][2]) {
                    return true;
                }
            }
            return false;
        }
        return true;
    }));

    usort($list, static function ($a, $b) use ($sort) {
        $byStars = ((int)$b['hang_sao'] <=> (int)$a['hang_sao']);
        $byPrice = ($a['min'] <=> $b['min']);

        return $sort === 'stars'
            ? ($byStars !== 0 ? $byStars : $byPrice)
            : ($byPrice !== 0 ? $byPrice : $byStars);
    });
}

$cp = [];
foreach ($PR as $k => $x) {
    $cp[$k] = count(array_filter($all, static fn($h) => $h['min'] >= $x[1] && $h['min'] < $x[2]));
}

$cs = [];
for ($i = 1; $i <= 5; $i++) {
    $cs[$i] = count(array_filter($all, static fn($h) => (int)$h['hang_sao'] === $i));
}

$bn   = imgs($db, 'anh_bia', 0)[0] ?? null;
$base = ['area' => $area, 'in' => fd($in), 'out' => fd($out), 'g' => $g];
$nts  = !$err ? nights($in, $out) : 0;

head('Tìm khách sạn');
?>

<section class="hero"<?php if ($bn): ?> style="background-image:linear-gradient(rgba(15,61,58,.62),rgba(15,61,58,.8)),<?= e(cssurl($bn)) ?>"<?php endif; ?>>
    <div class="cont">
        <h1>Nghỉ chân giữa núi rừng và sông Lô</h1>
        <p>Đặt phòng trực tuyến tại Tuyên Quang, xác nhận nhanh, không cần thanh toán trước.</p>

        <form class="search" method="get">
            <label>Khu vực
                <select name="area">
                    <option value="">Toàn tỉnh</option>
                    <?php foreach ($areas as $a): ?>
                        <option value="<?= e($a) ?>" <?= $a === $area ? 'selected' : '' ?>><?= e($a) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Nhận phòng
                <input class="dt" name="in" value="<?= fd($in) ?>" placeholder="dd/mm/yyyy" autocomplete="off">
            </label>
            <label>Trả phòng
                <input class="dt" name="out" value="<?= fd($out) ?>" placeholder="dd/mm/yyyy" autocomplete="off">
            </label>

            <?= step('g', 'Số khách', $g, 1, MAXG) ?>
            <button class="btn">Tìm phòng</button>
        </form>
    </div>
</section>

<section class="cont pad">
    <div class="layout">
        <aside class="side">
            <form method="get">
                <?php foreach ($base + ['sort' => $sort] as $k => $v): ?>
                    <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                <?php endforeach; ?>

                <h2>Chọn lọc theo</h2>

                <h3>Giá mỗi đêm</h3>
                <?php foreach ($PR as $k => $x): ?>
                    <label class="chk">
                        <input type="checkbox" name="p[]" value="<?= $k ?>" <?= in_array($k, $fp, true) ? 'checked' : '' ?>>
                        <?= e($x[0]) ?><span class="n"><?= $cp[$k] ?></span>
                    </label>
                <?php endforeach; ?>

                <h3>Hạng sao</h3>
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <label class="chk">
                        <input type="checkbox" name="s[]" value="<?= $i ?>" <?= in_array($i, $fs, true) ? 'checked' : '' ?>>
                        <span class="star"><?= str_repeat('★', $i) ?></span><span class="n"><?= $cs[$i] ?></span>
                    </label>
                <?php endfor; ?>

                <button class="btn">Tìm kiếm</button>
                <a class="reset" href="?<?= e(http_build_query($base)) ?>">Xóa bộ lọc</a>
            </form>
        </aside>

        <div class="res">
            <?php if ($err): ?>
                <p class="msg bad"><?= e($err) ?></p>
            <?php else: ?>
                <div class="bar">
                    <h2><?= $area !== '' ? e($area) : 'Tuyên Quang' ?>: <?= count($list) ?> chỗ nghỉ còn phòng · <?= $nts ?> đêm</h2>

                    <form method="get">
                        <?php foreach ($base as $k => $v): ?>
                            <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                        <?php endforeach;
                        foreach ($fp as $v): ?>
                            <input type="hidden" name="p[]" value="<?= $v ?>">
                        <?php endforeach;
                        foreach ($fs as $v): ?>
                            <input type="hidden" name="s[]" value="<?= $v ?>">
                        <?php endforeach; ?>

                        <select name="sort" onchange="this.form.submit()">
                            <option value="price" <?= $sort === 'price' ? 'selected' : '' ?>>Giá thấp nhất</option>
                            <option value="stars" <?= $sort === 'stars' ? 'selected' : '' ?>>Hạng sao cao nhất</option>
                        </select>
                    </form>
                </div>

                <?php if (!$list): ?>
                    <p class="msg">Không còn chỗ nghỉ phù hợp. Hãy thử đổi ngày, bỏ bớt bộ lọc hoặc giảm số khách.</p>
                <?php endif; ?>

                <?php foreach ($list as $h):
                    $q  = http_build_query(['id' => $h['ma_co_so']] + $base);
                    $im = imgs($db, 'co_so_luu_tru', (int)$h['ma_co_so']);
                    $rc = $h['rec'];
                    $color = preg_match('/^#[0-9a-f]{6}$/i', (string)$h['mau_dai_dien']) ? $h['mau_dai_dien'] : '#3d6b4f';
                ?>
                    <article class="hotel">
                        <div class="pic" style="background:<?= e($color) ?>" <?= jimgs($im) ?>>
                            <?php if ($im): ?>
                                <img src="<?= e($im[0]) ?>" alt="<?= e($h['ten_co_so']) ?>">
                                <?php if (count($im) > 1): ?>
                                    <em class="cnt"><?= count($im) ?> ảnh</em>
                                <?php endif; ?>
                            <?php else: ?>
                                <span><?= e(mb_substr($h['ten_co_so'], 0, 1)) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="info">
                            <h3>
                                <a href="chi_tiet_khach_san.php?<?= $q ?>"><?= e($h['ten_co_so']) ?></a>
                                <span class="star"><?= str_repeat('★', (int)$h['hang_sao']) ?></span>
                            </h3>
                            <p class="loc"><?= ico('pin') ?><?= e($h['khu_vuc']) ?>, <?= e($h['dia_chi']) ?></p>
                            <p class="chips"><?= chips($h['tien_ich'], 4) ?></p>

                            <div class="rec">
                                <small>Được đề xuất cho nhóm của bạn</small>
                                <b><?= e($rc['ten_hang_phong']) ?></b>
                                <span class="muted"><?= $rc['loai_giuong'] ? e($rc['loai_giuong']) . ' · ' : '' ?>Tối đa <?= (int)$rc['suc_chua'] ?> khách</span>
                                <span class="ok">✓ Không cần thanh toán trước, trả tại chỗ nghỉ</span>
                            </div>
                        </div>

                        <div class="buy">
                            <small>Mỗi đêm</small>
                            <strong><?= money($h['min']) ?></strong>
                            <small>Tổng cộng <b><?= money($h['min'] * $nts) ?></b> (<?= $nts ?> đêm)</small>
                            <a class="btn" href="chi_tiet_khach_san.php?<?= $q ?>">Xem chỗ trống ›</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php foot(); ?>