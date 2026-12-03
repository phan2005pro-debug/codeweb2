<?php
require_once __DIR__ . '/cau_hinh.php';

function adminnav(): void {
    $c = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $tabs = [
        'quan_tri_phong_trong.php' => 'Phòng trống & đặt phòng',
        'quan_tri_khach_san.php'   => 'Cơ sở lưu trú & phòng',
        'quan_tri_hinh_anh.php'    => 'Hình ảnh',
        'quan_tri_tai_khoan.php'   => 'Tài khoản',
    ];
    echo '<div class="tabs">';
    foreach ($tabs as $f => $l) {
        $on = $f === $c ? ' class="on"' : '';
        echo '<a href="' . e($f) . '"' . $on . '>' . e($l) . '</a>';
    }
    echo '</div>';
}

function step(string $n, string $lab, int $v, int $min, int $max, string $d = ''): string {
    return '<div class="f">' . e($lab)
        . '<div class="step">'
        . '<button type="button" data-d="-1" aria-label="Giảm">−</button>'
        . '<input name="' . e($n) . '" value="' . $v . '" readonly data-min="' . $min . '" data-max="' . $max . '" ' . $d . '>'
        . '<button type="button" data-d="1" aria-label="Tăng">+</button>'
        . '</div></div>';
}

function imgs(PDO $db, string $k, int $ref): array {
    $s = $db->prepare("SELECT duong_dan FROM thu_vien_anh WHERE loai_doi_tuong = ? AND ma_doi_tuong = ? ORDER BY thu_tu, ma_anh");
    $s->execute([$k, $ref]);
    return $s->fetchAll(PDO::FETCH_COLUMN);
}

function addimg(PDO $db, string $k, int $ref, string $src): void {
    $db->prepare("INSERT INTO thu_vien_anh(loai_doi_tuong, ma_doi_tuong, duong_dan, thu_tu)
                  SELECT ?, ?, ?, COALESCE(MAX(thu_tu), 0) + 1
                  FROM thu_vien_anh WHERE loai_doi_tuong = ? AND ma_doi_tuong = ?")
       ->execute([$k, $ref, $src, $k, $ref]);
}

function rmfile(string $s): void {
    if (preg_match('#^images/[a-zA-Z0-9._-]+$#', $s)) {
        $baseDir = realpath(__DIR__ . '/images');
        $target  = realpath(__DIR__ . '/' . $s);
        if ($baseDir && $target && str_starts_with($target, $baseDir . DIRECTORY_SEPARATOR) && is_file($target)) {
            @unlink($target);
        }
    }
}

function delone(PDO $db, int $id): void {
    if ($id <= 0) {
        return;
    }
    $s = $db->prepare("SELECT duong_dan FROM thu_vien_anh WHERE ma_anh = ?");
    $s->execute([$id]);
    if ($x = $s->fetchColumn()) {
        rmfile((string)$x);
    }
    $db->prepare("DELETE FROM thu_vien_anh WHERE ma_anh = ?")->execute([$id]);
}

function delimgs(PDO $db, string $k, int $ref): void {
    $s = $db->prepare("SELECT ma_anh FROM thu_vien_anh WHERE loai_doi_tuong = ? AND ma_doi_tuong = ?");
    $s->execute([$k, $ref]);
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $i) {
        delone($db, (int)$i);
    }
}

function cssurl(string $s): string {
    return 'url("' . str_replace(['"', '\\', "\n", "\r"], ['%22', '%5C', '', ''], $s) . '")';
}

function tags(?string $s): string {
    $o = '';
    foreach (array_filter(array_map('trim', explode(',', (string)$s))) as $a) {
        $o .= '<span class="tag">' . e(explode('|', $a)[0]) . '</span>';
    }
    return $o;
}

function jimgs(array $a): string {
    return $a ? ' data-imgs="' . e(json_encode(array_values($a), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '"' : '';
}

function ico(string $k): string {
    static $P = [
        'wifi'  => '<path d="M5 12.5a10 10 0 0 1 14 0M2 9a15 15 0 0 1 20 0M8.5 16a5 5 0 0 1 7 0M12 20h.01"/>',
        'car'   => '<circle cx="12" cy="12" r="9"/><path d="M9.5 16.5V8h3a2.6 2.6 0 0 1 0 5.2h-3"/>',
        'cup'   => '<path d="M4 8h13v6a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4z"/><path d="M17 10h1.5a2.5 2.5 0 0 1 0 5H17M7 3v2M11 3v2"/>',
        'pool'  => '<path d="M2 17c2 0 2-2 4-2s2 2 4 2 2-2 4-2 2 2 4 2 2-2 4-2M2 21c2 0 2-2 4-2s2 2 4 2 2-2 4-2 2 2 4 2 2-2 4-2M8 13V6a2 2 0 0 1 4 0M14 13V6a2 2 0 0 1 4 0"/>',
        'food'  => '<path d="M7 3v8M4 3v5a3 3 0 0 0 6 0V3M7 11v10M17 21V3c-2 1-3.5 3.5-3.5 7 0 2 1.5 3 3.5 3"/>',
        'snow'  => '<path d="M12 2v20M4.9 7l14.2 10M4.9 17L19.1 7"/>',
        'boat'  => '<path d="M3 17l2 3h14l2-3zM12 3v11M12 4l6 9h-6"/>',
        'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M16 5a3 3 0 0 1 0 6M18 14c2 .7 3 2.7 3 6"/>',
        'pin'   => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'ok'    => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.5"/>',
    ];
    return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($P[$k] ?? $P['ok']) . '</svg>';
}

function feat(string $t): array {
    $s = mb_strtolower($t);
    foreach ([
        'wifi'     => ['wifi', 'Kết nối internet cho khách'],
        'đỗ xe'    => ['car', 'Chỗ đỗ xe cho khách'],
        'đậu xe'   => ['car', 'Chỗ đỗ xe cho khách'],
        'bữa sáng' => ['cup', 'Phục vụ bữa sáng'],
        'hồ bơi'   => ['pool', 'Thư giãn, giải nhiệt'],
        'nhà hàng' => ['food', 'Phục vụ ăn uống tại chỗ'],
        'điều hòa' => ['snow', 'Phòng mát mẻ, dễ chịu'],
        'thuyền'   => ['boat', 'Tham quan lòng hồ'],
        'bếp'      => ['food', 'Tiện nghi nấu ăn'],
        'gia đình' => ['users', 'Phù hợp nhóm đông người'],
    ] as $k => $v) {
        if (str_contains($s, $k)) {
            return $v;
        }
    }
    return ['ok', 'Có sẵn cho khách'];
}

function feats(?string $s): string {
    $o = '';
    foreach (array_filter(array_map('trim', explode(',', (string)$s))) as $a) {
        [$n, $d] = array_pad(explode('|', $a, 2), 2, '');
        [$k, $sub] = feat($n);
        $o .= '<div class="feat"><i>' . ico($k) . '</i><div><b>' . e($n) . '</b><small>' . e($d ?: $sub) . '</small></div></div>';
    }
    return $o;
}

function chips(?string $s, int $max = 4): string {
    $o = '';
    foreach (array_slice(array_filter(array_map('trim', explode(',', (string)$s))), 0, $max) as $a) {
        $n = explode('|', $a)[0];
        $o .= '<span class="chip">' . ico(feat($n)[0]) . e($n) . '</span>';
    }
    return $o;
}

function head(string $t): void {
    $u = me();
    $cssVer = @filemtime(__DIR__ . '/style.css') ?: time();
    ?>
    <!doctype html>
    <html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($t) ?> · bearmin</title>
        <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">
        <link rel="stylesheet" href="style.css?v=<?= $cssVer ?>">
    </head>
    <body>
    <header class="top">
        <a class="logo" href="trang_chu.php">bearmin</a>
        <nav>
            <?php if ($u): ?>
                <a href="don_dat_phong.php"><?= $u['role'] === 'quan_ly_co_so' ? 'Khách đã đặt' : 'Đặt phòng của tôi' ?></a>
                <?php if ($u['role'] === 'quan_ly_co_so'): ?>
                    <a href="quan_tri_phong_trong.php">Phòng trống</a>
                <?php endif; ?>
                <?php if ($u['role'] === 'quan_tri_vien'): ?>
                    <a href="don_dat_phong.php?all=1">Quản lý</a>
                    <a href="quan_tri_phong_trong.php">Quản trị</a>
                <?php endif; ?>
                <a href="tai_khoan.php?out=1">Thoát (<?= e($u['name']) ?>)</a>
            <?php else: ?>
                <a href="tai_khoan.php">Đăng nhập</a>
                <a class="btn sm" href="tai_khoan.php?m=reg">Đăng ký</a>
            <?php endif; ?>
        </nav>
    </header>
    <main>
    <?php
}

function foot(): void {
    ?>
    </main>
    <footer>© <?= date('Y') ?> bearmin · Chỉ là bài của sinh viên, trang web không đặt được phòng thật</footer>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/l10n/vn.js"></script>
    <script>window.flatpickr && flatpickr(".dt", { locale: "vn", dateFormat: "d/m/Y", allowInput: true, disableMobile: true, minDate: "today" })</script>
    <script>
        document.querySelectorAll('.step').forEach(s => {
            const i = s.querySelector('input'), mn = +i.dataset.min, mx = +i.dataset.max;
            s.querySelectorAll('button').forEach(b => b.onclick = () => {
                i.value = Math.min(mx, Math.max(mn, +i.value + +b.dataset.d));
                i.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    </script>
    <script>
        document.querySelectorAll('[data-imgs]').forEach(el => el.addEventListener('click', ev => {
            ev.preventDefault();
            const a = JSON.parse(el.dataset.imgs);
            if (!Array.isArray(a) || !a.length) return;
            let i = +el.dataset.i || 0;
            const o = document.createElement('div');
            o.className = 'lb';
            o.innerHTML = '<button class="x" aria-label="Đóng">×</button><button class="pv" aria-label="Ảnh trước">‹</button><img alt=""><button class="nx" aria-label="Ảnh sau">›</button><span></span>';
            const im = o.querySelector('img'), sp = o.querySelector('span');
            const show = () => { im.src = a[i]; sp.textContent = (i + 1) + ' / ' + a.length; o.classList.toggle('one', a.length < 2); };
            const go = d => { i = (i + d + a.length) % a.length; show(); };
            o.querySelector('.pv').onclick = e => { e.stopPropagation(); go(-1); };
            o.querySelector('.nx').onclick = e => { e.stopPropagation(); go(1); };
            const close = () => { o.remove(); document.removeEventListener('keydown', k); };
            const k = e => { if (e.key === 'Escape') close(); if (e.key === 'ArrowLeft') go(-1); if (e.key === 'ArrowRight') go(1); };
            o.onclick = e => { if (e.target !== im) close(); };
            document.addEventListener('keydown', k);
            document.body.appendChild(o);
            show();
        }));
    </script>
    </body>
    </html>
    <?php
}