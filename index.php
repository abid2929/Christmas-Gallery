<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/store.php';
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function bn_num($n): string { return strtr((string)$n, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']); }
function img_url(string $p): string { if ($p === '' || preg_match('~^(https?:|data:)~', $p)) return $p; return 'img/' . preg_replace('~^img/~', '', $p); }
function thumb_path(string $p): string { $u = img_url($p); if (preg_match('~^img/(.+)\.webp$~', $u, $m) && is_file(__DIR__ . '/img/' . $m[1] . '-s.webp')) return 'img/' . $m[1] . '-s.webp'; return $u; }
function csv_list($s): array { return array_values(array_filter(array_map('trim', explode(',', (string)$s)), 'strlen')); }
$site = pv_read('site'); $st = $site['store'] ?? []; $cms = $site['cms'] ?? []; $dl = $site['delivery'] ?? []; $pm = $site['payment'] ?? []; $seo = $site['seo'] ?? []; $TXO = []; foreach ((array)($site['tx'] ?? []) as $k => $o) if (is_array($o)) $TXO[(string)$k] = ['b' => trim((string)($o['b'] ?? '')), 'e' => trim((string)($o['e'] ?? ''))]; $GLOBALS['TXO'] = $TXO;
$store = $st['name'] ?? 'Christmas Gallery';
$phone = $st['phone'] ?? '01353-119498';
$wa = preg_replace('/\D/', '', (string)($st['whatsapp'] ?? '')) ?: '88' . preg_replace('/\D/', '', $phone);
$tel = '+88' . preg_replace('/^\+?88/', '', preg_replace('/\D/', '', $phone));
$fb = $st['facebook'] ?? ''; $addr = $st['address'] ?? ''; $email = $st['email'] ?? '';
$TX = [ // admin-editable texts (Bangla) with defaults
    'notice' => ($cms['ticker'][0] ?? '') ?: 'All Christmas Decorate Items Here', 'store_tagline' => (in_array(trim((string)($st['tagline'] ?? '')), ['', 'সব Christmas আইটেম এক জায়গায়'], true) ? 'শুভ ভাইয়ের ক্রিসমাস শপ' : $st['tagline']), 'delivery_time' => $dl['note'] ?? '',
    'cms_footer' => $cms['about'] ?? '',
];
foreach (['products_title', 'products_sub', 'trees_title', 'trees_sub', 'count_title', 'count_text', 'contact_title', 'contact_text', 'hero_caption'] as $k) $TX["cms_$k"] = $cms[$k] ?? '';
$S = fn(string $k, string $d = '') => (string)($TX[$k] ?? $d) !== '' ? (string)($TX[$k] ?? $d) : $d;
$on = fn(string $k) => ($cms[$k] ?? 1) ? true : false;
$dd = (int)($dl['inside'] ?? 70); $do = (int)($dl['outside'] ?? 130); $free = (int)($dl['free_over'] ?? 0);
$pixel = preg_replace('/\D/', '', (string)($site['pixel']['id'] ?? ''));

$cats = []; $treeCat = [];
foreach (pv_read('categories') as $c) if (!empty($c['on'])) { $cats[] = ['id' => (string)$c['k'], 'name' => $c['name'], 'img' => $c['img'] ?? '', 'order' => (int)($c['order'] ?? 99)]; if ($c['k'] === 'tree' || preg_match('/tree/i', $c['name'])) $treeCat[$c['k']] = 1; }
usort($cats, fn($a, $b) => $a['order'] <=> $b['order']);
$catOn = array_flip(array_column($cats, 'id'));
$revAll = array_values(array_filter(pv_read('reviews'), fn($r) => !empty($r['on'])));
$rv = []; foreach ($revAll as $r) $rv[mb_strtolower(trim((string)($r['pet'] ?? '')))][] = ['n' => $r['name'], 'r' => max(1, min(5, (int)($r['stars'] ?? 5))), 'b' => $r['text'], 'd' => ''];
$list = [];
foreach (pv_read('products') as $k => $items) {
    if (!isset($catOn[$k]) || !is_array($items)) continue;
    foreach ($items as $j => $x) {
        if (!empty($x['off'])) continue;
        $img = img_url((string)(($x['i'] ?? '') ?: ($x['r'] ?? '') ?: ($x['g'][0]['s'] ?? '')));
        $gal = []; foreach ((array)($x['g'] ?? []) as $g) if (!empty($g['s'])) $gal[] = ['s' => img_url((string)$g['s']), 'c' => (string)($g['c'] ?? '')];
        $qty = (isset($x['st']) && $x['st'] !== '' && $x['st'] !== null) ? (int)$x['st'] : null;
        $r = $rv[mb_strtolower(trim((string)$x['n']))] ?? [];
        $list[] = [
            'id' => (string)($x['id'] ?? $k . $j), 'type' => isset($treeCat[$k]) ? 'tree' : 'item', 'name' => (string)$x['n'],
            'desc' => (string)($x['sd'] ?? ''), 'desc_en' => (string)($x['sd_en'] ?? ''), 'details' => (string)($x['d'] ?? ''),
            'img' => $img, 'th' => thumb_path($img), 'gal' => array_column($gal, 's'), 'galc' => $gal,
            'price' => (int)($x['p'] ?? 0), 'old' => (int)($x['o'] ?? 0), 'badge' => '', 'size' => (string)($x['t'] ?? ''), 'cls' => '',
            'stock' => ($qty === null || $qty > 0) ? 1 : 0, 'qty' => $qty, 'cat' => (string)$k,
            'ft' => (int)!empty($x['ft']), 'fl' => (int)!empty($x['fs']), 'nw' => (int)!empty($x['nw']), 'bs' => (int)!empty($x['bs']), 'fd' => (int)!empty($x['fd']), 'hl' => array_values(array_filter(array_map('trim', is_array($x['hl'] ?? null) ? $x['hl'] : explode(',', (string)($x['hl'] ?? ''))))), 'sold' => 0,
            'sizes' => csv_list($x['sz'] ?? ''), 'colors' => csv_list($x['cl'] ?? ''),
            'rating' => $r ? round(array_sum(array_column($r, 'r')) / count($r), 1) : 0, 'rc' => count($r), 'rv' => array_slice($r, 0, 20),
        ];
    }
}
$dealId = (string)($cms['deal']['id'] ?? ''); foreach ($list as &$p) if ($p['id'] === $dealId) $p['fl'] = 1; unset($p);
$banners = [];
foreach (pv_read('banners') as $b) if (!empty($b['on']) && !empty($b['img'])) $banners[] = [
    'img' => (string)$b['img'], 'title' => (string)(($b['title'] ?? '') ?: $store), 'title_en' => (string)($b['title_en'] ?? ''),
    'tag' => (string)(($b['tag'] ?? '') ?: 'Christmas Collection'), 'tag_en' => (string)($b['tag_en'] ?? ''),
    'subtitle' => (string)(($b['sub'] ?? '') ?: $S('cms_hero_caption')), 'subtitle_en' => (string)($b['sub_en'] ?? ''),
    'btn_text' => (string)(($b['btn'] ?? '') ?: 'Shop now'), 'btn_en' => (string)(($b['btn_en'] ?? '') ?: 'Shop now'), 'btn_link' => (string)(($b['link'] ?? '') ?: '#products'),
];
$heroMain = false;
$hi0 = $banners ? img_url($banners[0]['img']) : '';
$allRev = []; foreach (array_slice($revAll, 0, 9) as $r) $allRev[] = ['n' => $r['name'], 'r' => max(1, min(5, (int)($r['stars'] ?? 5))), 'b' => $r['text'], 'p' => (string)($r['pet'] ?? ''), 'd' => ''];

$bk = trim((string)($pm['bkash'] ?? '')); $ng = trim((string)($pm['nagad'] ?? ''));
$pay = ['cod' => !empty($pm['cod']), 'bkash' => $bk !== '', 'nagad' => $ng !== '', 'bkash_no' => $bk, 'nagad_no' => $ng, 'note' => (string)($pm['note'] ?? '')];
if (!$pay['cod'] && !$pay['bkash'] && !$pay['nagad']) $pay['cod'] = true;
$catN = []; foreach ($list as $q) $catN[$q['cat']] = ($catN[$q['cat']] ?? 0) + 1;
$catsAll = $cats; $cats = array_values(array_filter($cats, fn($c) => !empty($catN[$c['id']])));   // sections without products stay hidden
$json = json_encode([
    'items' => array_values(array_filter($list, fn($p) => $p['type'] === 'item')),
    'trees' => array_values(array_filter($list, fn($p) => $p['type'] === 'tree')),
    'cats' => array_map(fn($c) => ['id' => $c['id'], 'name' => $c['name'], 'img' => img_url($c['img'])], $cats),
    'tx' => (object)$TXO, 'wa' => $wa, 'tel' => $tel, 'dd' => $dd, 'do' => $do, 'free' => $free, 'pay' => $pay, 'pixel' => $pixel !== '',
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS);

$EN = [
    'notice' => 'All Christmas Decorate Items Here', 'store_tagline' => "Shuvo Bhai's Christmas shop",
    'cms_products_title' => 'Our Christmas items', 'cms_products_sub' => 'Tap a photo to see it bigger. Add to cart and order, or order on WhatsApp.',
    'cms_trees_title' => 'Christmas Trees', 'cms_trees_sub' => 'Pick the size that fits your room',
    'cms_count_title' => 'Time left until Christmas', 'cms_count_text' => 'Order your decorations before the stock runs out.',
    'cms_contact_title' => 'For any question or order', 'cms_contact_text' => 'Message or call us to know price, stock or delivery.',
    'cms_footer' => 'Everything to decorate your home, church and office this Christmas: trees, balls, stars, Santa, lights, wreaths and gifts. Cash on delivery all over Bangladesh.',
    'cms_hero_caption' => 'Every Christmas decoration in one place', 'delivery_time' => 'Dhaka 1-2 days, outside Dhaka 2-4 days',
];
function bi(string $bn, string $en, string $tag = 'span', string $attr = ''): string { global $TXO; if (isset($TXO[$bn])) { $o = $TXO[$bn]; $en = ($o['e'] ?? '') ?: $en; $bn = ($o['b'] ?? '') ?: $bn; } return "<$tag$attr data-en=\"" . h($en) . '">' . h($bn) . "</$tag>"; }
$T = function (string $k, string $tag = 'span', string $attr = '') use ($S, $EN, $cms) { $bn = $S($k); if ($bn === '') return ''; $en = trim((string)($cms['en'][$k] ?? '')) ?: ($EN[$k] ?? $bn); return "<$tag$attr data-en=\"" . h($en) . '">' . h($bn) . "</$tag>"; };
$seoTitle = ($seo['title'] ?? '') ?: $store; $seoDesc = (string)($seo['desc'] ?? '');
$base = defined('CG_BASE') ? CG_BASE : (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https://' : 'http://') . preg_replace('/[^a-z0-9.\-:]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
?><!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php $ldOffers = []; foreach ($list as $q) { if (count($ldOffers) >= 30) break; $o = ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Product', 'name' => $q['name'], 'image' => (preg_match('#^https?:#', $q['img']) ? $q['img'] : $base . ltrim($q['img'], './')), 'description' => $q['desc_en'] ?: $q['desc'], 'sku' => 'CG-' . preg_replace('/^cg/', '', $q['id'])]]; if ($q['price'] > 0) { $o['price'] = $q['price']; $o['priceCurrency'] = 'BDT'; } $ldOffers[] = $o; } ?>
<title><?= h($seoTitle) ?></title>
<meta name="description" content="<?= h($seoDesc) ?>">
<?php if (!empty($seo['keys'])): ?><meta name="keywords" content="<?= h($seo['keys']) ?>"><?php endif; ?><?php if (!empty($seo['gsv'])): ?><meta name="google-site-verification" content="<?= h(preg_replace('/[^A-Za-z0-9_\-]/', '', (string)$seo['gsv'])) ?>"><?php endif; ?>
<?php $fbdv = (string)($site['pixel']['fbdv'] ?? ''); if (preg_match('/content\s*=\s*["\']([^"\']+)/i', $fbdv, $mm)) $fbdv = $mm[1]; $fbdv = preg_replace('/[^A-Za-z0-9_\-]/', '', $fbdv); if ($fbdv !== ''): ?><meta name="facebook-domain-verification" content="<?= h($fbdv) ?>"><?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:locale" content="bn_BD"><meta property="og:locale:alternate" content="en_US"><meta property="og:site_name" content="<?= h($store) ?>"><meta property="og:url" content="<?= h($base) ?>">
<meta name="geo.region" content="BD"><meta name="geo.placename" content="Dhaka, Bangladesh"><meta name="twitter:card" content="summary_large_image">
<meta property="og:title" content="<?= h($seoTitle) ?>">
<meta property="og:description" content="<?= h($seoDesc) ?>">
<meta property="og:image" content="<?= h($base . 'img/share.jpg') ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:image" content="<?= h($base . 'img/share.jpg') ?>">
<meta name="theme-color" content="#ffffff">
<?php if (!defined('CG_DEMO')): ?><link rel="canonical" href="<?= h($base) ?>"><?php endif; ?>
<?php if ($hi0): ?><link rel="preload" as="image" href="<?= h($hi0) ?>" imagesrcset="<?= h(thumb_path($hi0)) ?> 480w, <?= h($hi0) ?> 1000w" imagesizes="(max-width:760px) 60vw, 58vw" fetchpriority="high"><?php endif; ?>
<link rel="icon" href="<?= h($base) ?>favicon.ico" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="<?= h($base) ?>img/icon-32.png">
<link rel="icon" type="image/png" sizes="192x192" href="<?= h($base) ?>img/icon-192.png">
<link rel="apple-touch-icon" href="<?= h($base) ?>img/icon-180.png">
<link rel="manifest" href="<?= h($base) ?>manifest.webmanifest">
<style>@font-face{font-family:'Hind Siliguri';font-style:normal;font-weight:400;font-display:swap;src:url(<?= h($base) ?>fonts/anek-bangla-400.woff2) format('woff2');unicode-range:U+0951-0952, U+0964-0965, U+0980-09FE, U+1CD0, U+1CD2, U+1CD5-1CD6, U+1CD8, U+1CE1, U+1CEA, U+1CED, U+1CF2, U+1CF5-1CF7, U+200C-200D, U+20B9, U+25CC, U+A8F1, U+11DF0-11DF1}
@font-face{font-family:'Hind Siliguri';font-style:normal;font-weight:400;font-display:swap;src:url(<?= h($base) ?>fonts/hind-siliguri-latin-400.woff2) format('woff2');unicode-range:U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD}
@font-face{font-family:'Hind Siliguri';font-style:normal;font-weight:500;font-display:swap;src:url(<?= h($base) ?>fonts/anek-bangla-500.woff2) format('woff2');unicode-range:U+0951-0952, U+0964-0965, U+0980-09FE, U+1CD0, U+1CD2, U+1CD5-1CD6, U+1CD8, U+1CE1, U+1CEA, U+1CED, U+1CF2, U+1CF5-1CF7, U+200C-200D, U+20B9, U+25CC, U+A8F1, U+11DF0-11DF1}
@font-face{font-family:'Hind Siliguri';font-style:normal;font-weight:500;font-display:swap;src:url(<?= h($base) ?>fonts/hind-siliguri-latin-500.woff2) format('woff2');unicode-range:U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD}
@font-face{font-family:'Hind Siliguri';font-style:normal;font-weight:600;font-display:swap;src:url(<?= h($base) ?>fonts/anek-bangla-600.woff2) format('woff2');unicode-range:U+0951-0952, U+0964-0965, U+0980-09FE, U+1CD0, U+1CD2, U+1CD5-1CD6, U+1CD8, U+1CE1, U+1CEA, U+1CED, U+1CF2, U+1CF5-1CF7, U+200C-200D, U+20B9, U+25CC, U+A8F1, U+11DF0-11DF1}
@font-face{font-family:'Hind Siliguri';font-style:normal;font-weight:600;font-display:swap;src:url(<?= h($base) ?>fonts/hind-siliguri-latin-600.woff2) format('woff2');unicode-range:U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD}
@font-face{font-family:'Hind Siliguri';font-style:normal;font-weight:700;font-display:swap;src:url(<?= h($base) ?>fonts/anek-bangla-700.woff2) format('woff2');unicode-range:U+0951-0952, U+0964-0965, U+0980-09FE, U+1CD0, U+1CD2, U+1CD5-1CD6, U+1CD8, U+1CE1, U+1CEA, U+1CED, U+1CF2, U+1CF5-1CF7, U+200C-200D, U+20B9, U+25CC, U+A8F1, U+11DF0-11DF1}
@font-face{font-family:'Hind Siliguri';font-style:normal;font-weight:700;font-display:swap;src:url(<?= h($base) ?>fonts/hind-siliguri-latin-700.woff2) format('woff2');unicode-range:U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD}
@font-face{font-family:'Noto Serif Bengali';font-style:normal;font-weight:500;font-display:swap;src:url(<?= h($base) ?>fonts/noto-serif-bengali-500.woff2) format('woff2');unicode-range:U+0951-0952, U+0964-0965, U+0980-09FE, U+1CD0, U+1CD2, U+1CD5-1CD6, U+1CD8, U+1CE1, U+1CEA, U+1CED, U+1CF2, U+1CF5-1CF7, U+200C-200D, U+20B9, U+25CC, U+A8F1, U+11DF0-11DF1}
@font-face{font-family:'Noto Serif Bengali';font-style:normal;font-weight:600;font-display:swap;src:url(<?= h($base) ?>fonts/noto-serif-bengali-600.woff2) format('woff2');unicode-range:U+0951-0952, U+0964-0965, U+0980-09FE, U+1CD0, U+1CD2, U+1CD5-1CD6, U+1CD8, U+1CE1, U+1CEA, U+1CED, U+1CF2, U+1CF5-1CF7, U+200C-200D, U+20B9, U+25CC, U+A8F1, U+11DF0-11DF1}
@font-face{font-family:'CGBn';font-style:normal;font-weight:400;font-display:swap;src:url(<?= h($base) ?>fonts/anek-bangla-400.woff2) format('woff2');unicode-range:U+0951-0952, U+0964-0965, U+0980-09E5, U+09F0-09FE, U+1CD0, U+1CD2, U+1CD5-1CD6, U+1CD8, U+1CE1, U+1CEA, U+1CED, U+1CF2, U+1CF5-1CF7, U+200C-200D, U+20B9, U+25CC, U+A8F1, U+11DF0-11DF1}
@font-face{font-family:'CGBn';font-style:normal;font-weight:500;font-display:swap;src:url(<?= h($base) ?>fonts/anek-bangla-500.woff2) format('woff2');unicode-range:U+0951-0952, U+0964-0965, U+0980-09E5, U+09F0-09FE, U+1CD0, U+1CD2, U+1CD5-1CD6, U+1CD8, U+1CE1, U+1CEA, U+1CED, U+1CF2, U+1CF5-1CF7, U+200C-200D, U+20B9, U+25CC, U+A8F1, U+11DF0-11DF1}
@font-face{font-family:'CGBn';font-style:normal;font-weight:600;font-display:swap;src:url(<?= h($base) ?>fonts/anek-bangla-600.woff2) format('woff2');unicode-range:U+0951-0952, U+0964-0965, U+0980-09E5, U+09F0-09FE, U+1CD0, U+1CD2, U+1CD5-1CD6, U+1CD8, U+1CE1, U+1CEA, U+1CED, U+1CF2, U+1CF5-1CF7, U+200C-200D, U+20B9, U+25CC, U+A8F1, U+11DF0-11DF1}
@font-face{font-family:'CGBn';font-style:normal;font-weight:700;font-display:swap;src:url(<?= h($base) ?>fonts/anek-bangla-700.woff2) format('woff2');unicode-range:U+0951-0952, U+0964-0965, U+0980-09E5, U+09F0-09FE, U+1CD0, U+1CD2, U+1CD5-1CD6, U+1CD8, U+1CE1, U+1CEA, U+1CED, U+1CF2, U+1CF5-1CF7, U+200C-200D, U+20B9, U+25CC, U+A8F1, U+11DF0-11DF1}@font-face{font-family:'CGBn';font-style:normal;font-weight:400;font-display:swap;src:url(<?= h($base) ?>fonts/bn-digits-400.woff2) format('woff2');unicode-range:U+09E6-09EF}@font-face{font-family:'CGBn';font-style:normal;font-weight:500;font-display:swap;src:url(<?= h($base) ?>fonts/bn-digits-500.woff2) format('woff2');unicode-range:U+09E6-09EF}@font-face{font-family:'CGBn';font-style:normal;font-weight:600;font-display:swap;src:url(<?= h($base) ?>fonts/bn-digits-600.woff2) format('woff2');unicode-range:U+09E6-09EF}@font-face{font-family:'CGBn';font-style:normal;font-weight:700;font-display:swap;src:url(<?= h($base) ?>fonts/bn-digits-700.woff2) format('woff2');unicode-range:U+09E6-09EF}
@font-face{font-family:'CGBnSerif';font-style:normal;font-weight:500;font-display:swap;src:url(<?= h($base) ?>fonts/noto-serif-bengali-500.woff2) format('woff2');unicode-range:U+0951-0952, U+0964-0965, U+0980-09FE, U+1CD0, U+1CD2, U+1CD5-1CD6, U+1CD8, U+1CE1, U+1CEA, U+1CED, U+1CF2, U+1CF5-1CF7, U+200C-200D, U+20B9, U+25CC, U+A8F1, U+11DF0-11DF1}
@font-face{font-family:'CGBnSerif';font-style:normal;font-weight:600;font-display:swap;src:url(<?= h($base) ?>fonts/noto-serif-bengali-600.woff2) format('woff2');unicode-range:U+0951-0952, U+0964-0965, U+0980-09FE, U+1CD0, U+1CD2, U+1CD5-1CD6, U+1CD8, U+1CE1, U+1CEA, U+1CED, U+1CF2, U+1CF5-1CF7, U+200C-200D, U+20B9, U+25CC, U+A8F1, U+11DF0-11DF1}</style>
<link rel="preload" as="font" type="font/woff2" href="<?= h($base) ?>fonts/anek-bangla-400.woff2" crossorigin>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,500&family=Poppins:wght@500;600;700&display=swap" media="print" onload="this.media='all'"><noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,500&family=Poppins:wght@500;600;700&display=swap"></noscript>
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'Store', 'name' => $store, 'telephone' => $tel, 'description' => $seoDesc, 'url' => $base, 'logo' => $base . 'img/icon-512.png', 'image' => $base . 'img/share.jpg', 'areaServed' => ['@type' => 'Country', 'name' => 'Bangladesh'], 'currenciesAccepted' => 'BDT', 'paymentAccepted' => 'Cash on Delivery', 'keywords' => 'Christmas decoration Bangladesh, Christmas tree, বড়দিন', 'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'BD', 'addressLocality' => 'Dhaka'] + ($addr ? ['streetAddress' => $addr] : []), 'sameAs' => array_values(array_filter([$fb])), 'makesOffer' => $ldOffers], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php if ($pixel && !defined('CG_DEMO')): ?>
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init','<?= $pixel ?>');fbq('track','PageView');</script>
<noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id=<?= $pixel ?>&ev=PageView&noscript=1"></noscript>
<?php endif; ?>
<style>
:root{--em:#8a1020;--em2:#5a0a15;--em3:#a3182b;--bur:#8c1a2b;--bur2:#6b1220;--gold:#a3182b;--gold2:#8a1020;--ivory:#fdeced;--sand:#f4f4f4;--ink:#1f1b17;--muted:#6f675d;--line:#f4f4f4;--card:#fff;--r:16px;--sh:0 1px 2px rgba(31,27,23,.05),0 10px 30px rgba(31,27,23,.07)}
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{font-family:"CGBn","Hind Siliguri","Poppins",system-ui,sans-serif;color:var(--ink);background:var(--ivory);line-height:1.6;overflow-x:hidden;-webkit-font-smoothing:antialiased}
img{max-width:100%;display:block}
a{color:inherit;text-decoration:none}
button{font:inherit;cursor:pointer;border:0;background:none;color:inherit}
.wrap{width:min(1200px,100% - 40px);margin-inline:auto}
.xmas{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-style:italic;font-weight:500;letter-spacing:.2px}
.ic{width:20px;height:20px;flex:0 0 auto}
:focus-visible{outline:2px solid var(--gold);outline-offset:2px}

/* top bar */
.strip{background:var(--em2);color:var(--gold2);font-size:13.5px;letter-spacing:.2px}
.strip .wrap{display:flex;justify-content:space-between;gap:12px;padding:8px 0;flex-wrap:wrap}
.strip a{display:inline-flex;align-items:center;gap:6px;color:#fff}
.strip .ic{width:16px;height:16px}
.strip .dt{opacity:.85}
@media (max-width:640px){.strip .dt{display:none}.strip{font-size:12.5px}}

/* header */
header{position:sticky;top:0;z-index:50;background:rgba(251,247,240,.94);backdrop-filter:saturate(1.4) blur(10px);-webkit-backdrop-filter:saturate(1.4) blur(10px);border-bottom:1px solid var(--line)}
.nav{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:12px 0}
.brand{display:flex;align-items:center;gap:11px}
.brand .tree-ic{width:44px;height:44px;border-radius:50%;background:var(--em);display:grid;place-items:center;box-shadow:inset 0 0 0 2px var(--gold)}
.brand .tree-ic svg path{fill:#8a1020}.brand .tree-ic svg rect{fill:#a3182b}.brand .tree-ic svg circle{fill:#fff}
.brand b{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-size:23px;font-weight:700;line-height:1;color:var(--em);letter-spacing:.2px;display:block}
.brand small{display:block;font-size:12px;color:var(--muted);margin-top:3px;letter-spacing:.3px}
.menu{display:flex;gap:2px}
.menu a{padding:8px 14px;border-radius:999px;font-weight:600;font-size:15px;color:var(--ink);position:relative}
.menu a:hover{color:var(--bur)}
.hbtn{display:inline-flex;align-items:center;gap:7px;background:var(--em);color:#fff;padding:10px 16px;border-radius:999px;font-weight:600;font-size:14.5px;white-space:nowrap}
.hbtn:hover{background:var(--em3)}
.lang{display:inline-flex;align-items:center;gap:5px;height:42px;padding:0 12px;border-radius:999px;border:1px solid var(--line);background:#fff;color:var(--em);font-weight:700;font-size:13.5px}
.lang svg{width:16px;height:16px}
.cartbtn{position:relative;width:42px;height:42px;border-radius:50%;border:1px solid var(--line);background:#fff;color:var(--em);display:grid;place-items:center}
.cartbtn .ic{width:21px;height:21px}
.cart-n{position:absolute;top:-5px;right:-5px;min-width:20px;height:20px;padding:0 5px;border-radius:99px;background:var(--bur);color:#fff;font-size:12px;font-weight:700;display:none;place-items:center;line-height:1}
.burger{display:none;width:42px;height:42px;border-radius:50%;border:1px solid var(--line);background:#fff;color:var(--em);place-items:center}
@media (max-width:960px){
 .menu{position:absolute;left:16px;right:16px;top:calc(100% + 6px);flex-direction:column;background:#fff;border-radius:16px;padding:8px;box-shadow:0 18px 40px rgba(0,0,0,.15);display:none;border:1px solid var(--line)}
 .menu.open{display:flex}.menu a{border-radius:10px;padding:11px 14px}
 .burger{display:grid}.hbtn span{display:none}.hbtn{padding:0;width:42px;height:42px;justify-content:center}
}
@media (max-width:520px){.nav{gap:8px;padding:10px 0}.brand{gap:8px}.brand .tree-ic{width:38px;height:38px}.brand b{font-size:17px;white-space:nowrap}.brand small{display:none}
 .lang,.cartbtn,.burger,.hbtn{height:38px}.cartbtn,.burger,.hbtn{width:38px}.lang{padding:0 9px;font-size:12.5px}.lang svg{display:none}.nav>div{gap:6px!important}}

/* hero */
.hero{position:relative;background:radial-gradient(900px 500px at 80% 30%,rgba(138,16,32,.22),transparent 60%),radial-gradient(700px 500px at 10% 90%,rgba(140,26,43,.35),transparent 60%),linear-gradient(135deg,var(--em2),var(--em) 55%,#6e0c1a);color:#fff;overflow:hidden}
.hero:after{content:"";position:absolute;inset:0;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='60' height='60'%3E%3Cpath d='M30 0v60M0 30h60' stroke='%23ffffff' stroke-opacity='.025'/%3E%3C/svg%3E");pointer-events:none}
.slides{position:relative;z-index:1;display:flex;flex-direction:column;justify-content:center}
.slide{display:none;animation:fade .8s ease}
.slide.on{display:block}
@keyframes fade{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
.slide-banner{padding:26px 0 54px}
.slide-banner img{width:100%;height:auto;border-radius:18px;box-shadow:0 24px 50px rgba(0,0,0,.35);border:1px solid rgba(138,16,32,.5)}
.bcap{display:none}
.slide-grid{display:grid;grid-template-columns:1.05fr .95fr;align-items:center;gap:40px;padding:56px 0 72px;min-height:470px}
.slide-grid h1,.slide-grid h2{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-weight:700;font-size:clamp(32px,4.6vw,56px);line-height:1.12;letter-spacing:-.3px}
.slide-grid p{font-size:17.5px;margin:16px 0 26px;color:rgba(255,255,255,.85);max-width:520px}
.slide-grid .pic{position:relative;display:grid;place-items:center}
.slide-grid .pic img{position:relative;width:min(400px,100%);height:auto;aspect-ratio:4/5;object-fit:cover;border-radius:200px 200px 22px 22px;box-shadow:0 30px 60px rgba(0,0,0,.4);border:6px solid rgba(255,255,255,.08);outline:1px solid rgba(138,16,32,.6);outline-offset:8px}
.slide-grid .pic .ring{position:absolute;width:min(460px,110%);aspect-ratio:1;border-radius:50%;background:radial-gradient(circle,rgba(138,16,32,.28),transparent 62%)}
.slide-grid .pic .note{position:absolute;left:4%;bottom:12%;background:#fff;color:var(--ink);border-radius:14px;padding:10px 14px;box-shadow:0 14px 30px rgba(0,0,0,.25);font-size:13.5px;font-weight:600;display:flex;gap:8px;align-items:center}
.slide-grid .pic .note b{color:var(--em);font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-size:16px;display:block;line-height:1.1}
.tag{display:inline-flex;align-items:center;gap:8px;color:var(--gold2);font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-style:italic;font-size:17px;margin-bottom:12px}
.tag:before{content:"";width:34px;height:1px;background:var(--gold)}
.btns{display:flex;gap:12px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:13px 26px;border-radius:999px;font-weight:600;font-size:15.5px;transition:transform .15s,box-shadow .2s,background .2s;line-height:1.2}
.btn:hover{transform:translateY(-1px)}
.btn-gold{background:linear-gradient(135deg,#8a1020,#a3182b);color:#2b210c;box-shadow:0 8px 20px rgba(138,16,32,.35)}
.btn-wa{background:#13843f;color:#fff}
.btn-ghost{color:#fff;border:1px solid rgba(255,255,255,.45)}
.btn-cart{background:var(--em);color:#fff}.btn-cart:hover{background:var(--em3)}
.btn-sq{flex:0 0 auto!important;width:44px;padding:0!important}
.btn-off{background:#f4f4f4;color:#9a9186;cursor:default}
.btn-call{background:var(--bur);color:#fff;flex:0 0 auto!important;width:46px;padding:0!important}
.dots{position:absolute;left:0;right:0;bottom:22px;display:flex;justify-content:center;gap:8px;z-index:3}
.dots{gap:2px}.dots button{width:24px;height:24px;display:grid;place-items:center}
.dots button:before{content:"";width:8px;height:8px;border-radius:99px;background:rgba(255,255,255,.45);transition:width .3s}
.dots button.on{width:34px}.dots button.on:before{width:26px;background:var(--gold)}
.arrow{position:absolute;top:50%;transform:translateY(-50%);z-index:3;width:46px;height:46px;border-radius:50%;border:1px solid rgba(255,255,255,.35);color:#fff;display:grid;place-items:center;font-size:22px;background:rgba(0,0,0,.12)}
.arrow:hover{background:rgba(255,255,255,.12)}
.arrow.l{left:16px}.arrow.r{right:16px}
.hero-wave{display:none}
#snow{position:absolute;inset:0;pointer-events:none;z-index:2}
@media (max-width:1240px){.arrow{display:none}}
@media (max-width:760px){
 .slide-grid{grid-template-columns:1fr;text-align:center;padding:30px 0 58px;gap:24px;min-height:0}
 .slide-grid p{margin:12px auto 20px;font-size:15.5px}
 .slide-grid .btns,.tag{justify-content:center}
 .slide-grid .pic{order:-1}
 .slide-grid .pic img{width:min(250px,70%);border-radius:140px 140px 18px 18px}
 .slide-grid .pic .note{left:2%;bottom:6%;padding:8px 10px;font-size:12px}
 .slide-banner{padding:16px 0 48px}.slide-banner img{border-radius:12px}
 .bcap{display:block;text-align:center;margin-top:18px}.bcap h2{font-size:26px;line-height:1.25;font-weight:700}.bcap .btns{justify-content:center;margin-top:14px}
}

/* trust strip */
.trust{background:#fff;border-bottom:1px solid var(--line)}
.trust .wrap{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;padding:20px 0}
.trust div{display:flex;gap:12px;align-items:center}
.trust .ti{width:44px;height:44px;border-radius:50%;background:var(--sand);color:var(--em);display:grid;place-items:center;flex:0 0 auto}
.trust b{display:block;font-size:15px;line-height:1.25}
.trust small{color:var(--muted);font-size:13px}
@media (max-width:900px){.trust .wrap{grid-template-columns:repeat(2,1fr);gap:16px}}
@media (max-width:420px){.trust .ti{width:38px;height:38px}.trust b{font-size:13.5px}.trust small{font-size:12px}.trust div{gap:8px}}

/* sections */
section{padding:76px 0}
.head{text-align:center;margin-bottom:38px}
.head .xmas{color:#5a0a15;font-size:20px;display:inline-flex;align-items:center;gap:12px}
.head .xmas:before,.head .xmas:after{content:"";width:28px;height:1px;background:var(--gold)}
.head h2{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-weight:700;font-size:clamp(26px,3.4vw,38px);line-height:1.25;margin-top:4px;color:var(--em2)}
.head p{color:var(--muted);margin:8px auto 0;max-width:620px}
@media (max-width:640px){section{padding:54px 0}.head{margin-bottom:28px}}

/* categories */
.cats{display:grid;grid-template-columns:repeat(var(--n,8),1fr);gap:20px}
.cat{text-align:center;font-weight:600;font-size:15px;line-height:1.3}
.cat .c{aspect-ratio:1;border-radius:50%;overflow:hidden;background:#fff;padding:5px;box-shadow:0 0 0 1px var(--gold),var(--sh);margin:0 auto 12px;transition:transform .3s;max-width:170px}
.cat .c img{width:100%;height:100%;object-fit:cover;border-radius:50%;transition:transform .5s}
.cat:hover .c img{transform:scale(1.07)}
.cat small{display:block;color:var(--muted);font-weight:500;font-size:13px;margin-top:2px}
@media (max-width:760px){.cats{grid-template-columns:repeat(var(--n,8),minmax(96px,1fr));overflow-x:auto;padding:4px 4px 10px;scroll-snap-type:x mandatory;gap:14px}.cat{scroll-snap-align:start;font-size:13.5px}}

/* filter bar */
.fbar{display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap;margin-bottom:26px}
.fbar>*{min-width:0;max-width:100%}
.chips{display:flex;gap:8px;overflow-x:auto;padding-bottom:4px;scrollbar-width:none;min-width:0;flex:1 1 auto}
.chips::-webkit-scrollbar{display:none}
.chip{white-space:nowrap;border:1px solid var(--line);background:#fff;color:var(--ink);border-radius:999px;padding:8px 16px;font-weight:600;font-size:14px}
.chip:hover{border-color:var(--gold)}
.chip.on{background:var(--em);border-color:var(--em);color:#fff}
.ftools{display:flex;gap:8px;flex:0 0 auto}
.ftools input,.ftools select{font:inherit;font-size:14.5px;border:1px solid var(--line);border-radius:999px;padding:9px 16px;background:#fff;min-width:0;color:var(--ink)}
.ftools input{width:200px}
@media (max-width:760px){.fbar{display:grid;grid-template-columns:minmax(0,1fr)}.ftools input{flex:1;width:auto}}
.noitems{grid-column:1/-1;text-align:center;color:var(--muted);padding:30px 0;font-weight:600}

/* product cards */
.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:22px}
@media (max-width:1100px){.grid{grid-template-columns:repeat(3,1fr)}}
.card{background:var(--card);border-radius:var(--r);overflow:hidden;box-shadow:var(--sh);display:flex;flex-direction:column;border:1px solid #f4f4f4;transition:transform .25s,box-shadow .25s}
.card:hover{transform:translateY(-4px);box-shadow:0 2px 4px rgba(31,27,23,.05),0 20px 40px rgba(31,27,23,.12)}
.card .img{position:relative;aspect-ratio:1/1;background:var(--sand);overflow:hidden;cursor:pointer}
.card .img img{width:100%;height:100%;object-fit:cover;transition:transform .6s}
.card:hover .img img{transform:scale(1.05)}
.card .img.contain img{object-fit:contain;padding:14px}
.badges{position:absolute;top:12px;left:12px;display:flex;flex-direction:column;gap:5px;align-items:flex-start;z-index:1}
.badge{background:var(--bur);color:#fff;font-size:12px;font-weight:600;padding:4px 11px;border-radius:999px;letter-spacing:.2px}
.badge.off{background:var(--gold2);color:#3a2a07}.badge.nw{background:var(--em)}.badge.bs{background:#1f1b17}.badge.g{background:var(--em)}
.size{position:absolute;right:12px;top:12px;background:rgba(255,255,255,.92);color:var(--em);font-weight:700;font-size:12.5px;border-radius:999px;padding:4px 11px}
.soldout{position:absolute;inset:auto 0 0 0;background:rgba(31,27,23,.78);color:#fff;text-align:center;font-weight:600;padding:7px;font-size:14px}
.card .body{padding:16px 16px 18px;display:flex;flex-direction:column;gap:7px;flex:1}
.card h3{font-family:"CGBn","Poppins","Hind Siliguri",sans-serif;font-size:16.5px;font-weight:600;line-height:1.35;color:var(--ink)}
.card .desc{color:var(--muted);font-size:14.5px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.card .body>.order{margin-top:auto;padding-top:6px}
.price{font-family:"CGBn","Poppins","Hind Siliguri",sans-serif;font-weight:700;color:var(--bur);font-size:19px}
.price s{color:#a99f92;font-size:.72em;font-weight:500;margin-left:6px}
.price.ask{font-family:"CGBn","Hind Siliguri";font-size:15.5px;color:var(--em3);font-weight:600}
.row{display:flex;align-items:center;gap:10px;justify-content:space-between}
.qty{display:flex;align-items:center;border:1px solid var(--line);border-radius:999px;overflow:hidden;background:#fff}
.qty button{width:34px;height:34px;font-size:19px;font-weight:600;color:var(--em)}
.qty span{min-width:24px;text-align:center;font-weight:700}
.order{display:flex;gap:8px}
.order .btn{flex:1;padding:11px 12px;font-size:14.5px}
.order .btn-wa.btn-sq{background:#fff;color:#1fae54;border:1px solid #fdeced}
.stars{color:#c8102e;letter-spacing:1px;font-size:14px}.stars i{font-style:normal;color:#f4f4f4}
.rc{font-size:13px;color:var(--muted);display:flex;gap:5px;align-items:center}
.opts{font-size:12.5px;color:var(--muted);font-weight:600}
.lowq{font-size:12.5px;color:#b45309;font-weight:600}
@media (max-width:900px){.grid{grid-template-columns:repeat(2,1fr);gap:14px}}
@media (max-width:520px){
 .wrap{width:min(1200px,100% - 28px)}
 .grid{gap:10px}
 .card{border-radius:14px}
 .card .body{padding:11px 10px 12px;gap:5px}
 .card h3{font-size:14px}
 .card .desc,.opts{display:none}
 .price{font-size:15.5px}.price.ask{font-size:13px}.price s{display:block;margin:0;font-size:.75em}
 .order{gap:6px}.order .btn{font-size:13px;padding:10px 6px}
 .btn-sq{width:38px}.order .btn .ic{width:17px;height:17px}
 .badges{top:8px;left:8px}.badge{font-size:10.5px;padding:3px 8px}.size{top:8px;right:8px;font-size:11px;padding:3px 8px}
}

/* flash */
.flash{background:linear-gradient(180deg,var(--sand),var(--ivory));padding:56px 0}
.flash .fh{display:flex;align-items:end;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:22px}
.flash .fh h2{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-size:clamp(24px,3vw,34px);display:flex;align-items:center;gap:12px;color:var(--em2);flex-wrap:wrap}
.flash .fh h2 em{font-style:normal;background:var(--bur);color:#fff;font-size:13px;padding:4px 12px;border-radius:999px;font-weight:600}
.flash .fh .btn{background:none;color:var(--em);border:1px solid var(--em);padding:10px 20px}
.hscroll{display:grid;grid-auto-flow:column;grid-auto-columns:calc((100% - 66px)/4);gap:22px;overflow-x:auto;padding:4px 2px 14px;scroll-snap-type:x mandatory}
.hscroll .card{scroll-snap-align:start}
@media (max-width:900px){.hscroll{grid-auto-columns:42%;gap:14px}}
@media (max-width:520px){.hscroll{grid-auto-columns:60%;gap:10px}}

/* trees */
.trees{background:radial-gradient(800px 400px at 50% 0,rgba(138,16,32,.18),transparent 70%),linear-gradient(180deg,var(--em),var(--em2));color:#fff}
.trees .head h2{color:#fff}.trees .head p{color:rgba(255,255,255,.75)}
.trees .card{border:0}

/* countdown */
.count{background:radial-gradient(600px 300px at 50% 0,rgba(138,16,32,.2),transparent 70%),linear-gradient(135deg,var(--bur2),var(--bur));color:#fff;text-align:center}
.count h2{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-size:clamp(24px,3.2vw,36px);font-weight:700}
.timer{display:flex;justify-content:center;gap:14px;margin:26px 0 22px}
.timer div{border:1px solid rgba(138,16,32,.5);border-radius:16px;min-width:96px;padding:14px 8px;background:rgba(255,255,255,.06)}
.timer b{display:block;font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-size:clamp(30px,4vw,46px);line-height:1;color:var(--gold2)}
.timer small{font-size:13.5px;opacity:.85;letter-spacing:.3px}
@media (max-width:520px){.timer{gap:8px}.timer div{min-width:0;flex:1;padding:12px 4px}}

/* reviews */
.rgrid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.rcard{background:#fff;border-radius:var(--r);padding:22px;border:1px solid #f4f4f4;box-shadow:var(--sh);position:relative}
.rcard:before{content:"“";position:absolute;right:18px;top:4px;font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-size:64px;color:var(--gold2);line-height:1}
.rcard p{margin:10px 0;color:#4a433b}
.rcard small{color:var(--muted)}
@media (max-width:900px){.rgrid{grid-template-columns:1fr}}

/* steps */
.steps{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;counter-reset:s}
.step{background:#fff;border-radius:var(--r);padding:26px 20px;text-align:center;border:1px solid #f4f4f4;box-shadow:var(--sh)}
.step .n{width:58px;height:58px;border-radius:50%;margin:0 auto 14px;display:grid;place-items:center;background:var(--sand);color:var(--em);box-shadow:inset 0 0 0 1px var(--gold)}
.step h3{font-size:17px;margin-bottom:4px}
.step p{color:var(--muted);font-size:14.5px}
@media (max-width:900px){.steps{grid-template-columns:repeat(2,1fr)}}
@media (max-width:420px){.steps{gap:10px}.step{padding:18px 10px}.step h3{font-size:15px}.step p{font-size:13.5px}}

/* contact */
.cta{background:linear-gradient(135deg,var(--em2),var(--em));color:#fff;border-radius:24px;padding:44px;display:grid;grid-template-columns:1.2fr .8fr;gap:30px;align-items:center;overflow:hidden;position:relative}
.cta:after{content:"";position:absolute;right:-80px;top:-80px;width:280px;height:280px;border-radius:50%;border:1px solid rgba(138,16,32,.3)}
.cta .xmas{color:var(--gold2)!important}
.cta h2{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-size:clamp(24px,3vw,34px);line-height:1.25}
.cta p{color:rgba(255,255,255,.8);margin:8px 0 18px}
.cta .ph{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-size:clamp(28px,4vw,42px);font-weight:700;color:var(--gold2);display:block;margin-bottom:18px}
.cta img{border-radius:18px;width:100%;max-height:320px;object-fit:cover;position:relative;z-index:1}
@media (max-width:760px){.cta{grid-template-columns:1fr;padding:28px 22px;text-align:center}.cta .btns{justify-content:center}}

footer{background:var(--em2);color:rgba(255,255,255,.78);padding:56px 0 96px;margin-top:30px}
.fgrid{display:grid;grid-template-columns:1.4fr 1fr 1fr;gap:30px}
footer h3{color:#fff;font-size:17px;margin-bottom:12px;font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif}
footer a{display:block;padding:3px 0}
footer a:hover{color:var(--gold2)}
.copy{border-top:1px solid rgba(255,255,255,.12);margin-top:30px;padding-top:18px;font-size:13.5px;opacity:.75;text-align:center}
@media (max-width:760px){.fgrid{grid-template-columns:1fr}}

.fab{position:fixed;right:16px;bottom:18px;z-index:60;width:56px;height:56px;border-radius:50%;background:#1fae54;color:#fff;display:grid;place-items:center;box-shadow:0 10px 24px rgba(0,0,0,.25)}

/* modal */
.modal{position:fixed;inset:0;z-index:80;background:rgba(15,20,17,.7);display:none;align-items:center;justify-content:center;padding:16px}
.modal.open{display:flex}
.mbox{background:#fff;border-radius:22px;max-width:900px;width:100%;display:grid;grid-template-columns:1fr 1fr;overflow:hidden;max-height:92vh;position:relative}
.mbox .mi{background:var(--sand);display:flex;flex-direction:column;justify-content:center;position:relative}
.mbox .mi>img{width:100%;flex:1;min-height:0;height:100%;object-fit:cover}
.ptag{align-self:flex-start;background:#fdeced;color:var(--em);font-weight:700;font-size:13px;border-radius:999px;padding:4px 12px}
.mbox .mt{padding:28px;display:flex;flex-direction:column;gap:10px;overflow:auto}
.mbox .mt>*{flex-shrink:0}
.mbox h3{font-family:"CGBn","Poppins","Hind Siliguri",sans-serif;font-size:23px;line-height:1.3;font-weight:600}
.mbox .price{font-size:25px}.mbox .price.ask{font-size:17px}
.mbox .x{position:absolute;right:12px;top:12px;width:40px;height:40px;border-radius:50%;background:#fff;box-shadow:0 4px 12px rgba(0,0,0,.18);font-size:22px;z-index:2}
.thumbs{display:flex;gap:6px;padding:8px;overflow-x:auto;background:#fff}
.thumbs:empty{display:none}
.thumbs img{width:58px;height:58px;object-fit:cover;border-radius:10px;border:2px solid transparent;cursor:pointer;flex:0 0 auto}
.thumbs img.on{border-color:var(--gold)}
.pick{display:flex;flex-wrap:wrap;gap:7px}
.pick button{border:1px solid var(--line);border-radius:10px;padding:7px 14px;font-weight:600;font-size:14px;background:#fff}
.pick button.on{border-color:var(--em);background:var(--em);color:#fff}
.ml{font-weight:700;font-size:14px;margin-top:4px;color:var(--em2)}
.details{white-space:pre-line;font-size:14.5px;color:#4a433b;background:var(--ivory);border-radius:12px;padding:12px;border:1px solid var(--line)}
.mrev{border-top:1px solid var(--line);padding-top:10px}
.rv{padding:8px 0;border-bottom:1px dashed var(--line);font-size:14.5px}
.linkbtn{color:var(--bur);font-weight:700;text-decoration:underline;align-self:flex-start;margin-top:6px}
@media (max-width:700px){.mbox{grid-template-columns:1fr;overflow:auto}.mbox .mi>img{max-height:320px;aspect-ratio:1}.mbox .mt{padding:18px;overflow:visible}}
.mform{max-width:480px;grid-template-columns:1fr!important}
.mform .mt{padding:24px}
.rate{display:flex;flex-direction:row-reverse;justify-content:flex-end;gap:4px}
.rate{position:relative}.rate input{position:absolute;opacity:0;width:1px!important;height:1px;padding:0!important;border:0!important;pointer-events:none;left:0;top:0}
.rate label{font-size:32px;color:#f4f4f4;cursor:pointer;margin:0!important;line-height:1}
.rate input:checked~label,.rate label:hover,.rate label:hover~label{color:#c8102e}

/* cart drawer */
.drawer{position:fixed;inset:0;z-index:90;background:rgba(15,20,17,.55);display:flex;justify-content:flex-end;opacity:0;pointer-events:none;transition:opacity .25s}
.drawer.open{opacity:1;pointer-events:auto}
.dpanel{width:min(440px,100%);height:100%;background:#fff;display:flex;flex-direction:column;transform:translateX(100%);transition:transform .3s}
.drawer.open .dpanel{transform:none}
.dhead{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;background:var(--em);color:#fff}
.dhead b{font-size:19px;font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif}
.dhead button{color:#fff;font-size:28px;width:40px;height:40px;line-height:1}
.dbody{flex:1;overflow:auto;padding:16px 20px}
.dstep[hidden]{display:none}
.ci{display:grid;grid-template-columns:72px 1fr 30px;gap:12px;align-items:center;padding:12px 0;border-bottom:1px solid var(--line)}
.ci img{width:72px;height:72px;object-fit:cover;border-radius:12px;background:var(--sand)}
.ci b{display:block;font-size:15px;line-height:1.3}
.ci .var{font-size:13px;color:var(--muted)}
.ci .cp{font-size:14px;color:var(--muted)}
.ci strong{color:var(--bur)}
.ci .rm{font-size:24px;color:#a99f92;width:30px;height:30px}
.qty.sm{margin-top:6px;display:inline-flex}.qty.sm button{width:28px;height:28px;font-size:17px}
.empty{text-align:center;padding:50px 0;font-size:46px}.empty p{font-size:18px;margin:8px 0 18px;color:var(--muted)}
.dfoot{border-top:1px solid var(--line);padding:14px 20px 18px;background:var(--ivory)}
.sumrow{display:flex;justify-content:space-between;padding:3px 0;font-size:15px}
.sumrow.t{font-size:19px;font-weight:700;color:var(--bur);border-top:1px dashed var(--line);margin-top:6px;padding-top:8px}
.dfoot .btn{width:100%;margin-top:12px}
.freebar{font-size:13.5px;color:var(--em3);font-weight:700;margin-bottom:6px}
.f label{display:block;font-weight:600;margin:12px 0 5px;font-size:14.5px}
.f input,.f textarea,.f select{width:100%;font:inherit;font-size:16px;padding:11px 13px;border:1px solid #e0e0e0;border-radius:12px;background:#fff;color:var(--ink)}
.f input:focus,.f textarea:focus,.f select:focus{outline:none;border-color:var(--em);box-shadow:0 0 0 3px rgba(138,16,32,.1)}
.areas{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.areas label,.pays label{margin:0;border:1px solid #e0e0e0;border-radius:12px;padding:10px;cursor:pointer;font-weight:600;font-size:14px;display:flex;gap:8px;align-items:center}
.areas label:has(input:checked),.pays label:has(input:checked){border-color:var(--em);background:#f1f7f3}
.areas input,.pays input{width:auto;accent-color:var(--em)}
.pays{display:grid;gap:8px}
.paybox{background:#fff5f5;border:1px solid #e0e0e0;border-radius:12px;padding:10px 12px;font-size:14.5px;margin-top:8px}
.paybox b{font-family:"CGBn",Poppins,"Hind Siliguri",sans-serif;font-size:17px}
.err{color:#b4232f;font-weight:600;min-height:20px;margin-top:8px;font-size:14.5px}
.done{text-align:center;padding:30px 4px}
.done .ok{width:76px;height:76px;border-radius:50%;background:#fdeced;color:var(--em);display:grid;place-items:center;margin:0 auto 14px;font-size:40px}
.done h3{font-size:22px}.done p{color:var(--muted);margin:8px 0}
.done .code{font-family:"CGBn",Poppins,"Hind Siliguri",sans-serif;font-weight:700;font-size:26px;color:var(--bur)}
.done .btn{width:100%;margin-top:10px}
.toast{position:fixed;left:50%;top:84px;transform:translate(-50%,-20px);background:var(--em2);color:#fff;padding:10px 20px;border-radius:999px;font-weight:600;opacity:0;transition:.25s;z-index:95;pointer-events:none;max-width:calc(100% - 32px);text-align:center}
.toast.on{opacity:1;transform:translate(-50%,0)}
.hp{position:absolute;left:-9999px}
@media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important;scroll-behavior:auto!important}}
@media (max-width:420px){header .hbtn{display:none}}

/* ============ LUXE layer: editorial boutique look ============ */
:root{--serif:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;--r:14px}
body{font-weight:400;letter-spacing:.1px}
.xmas{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif}

/* header */
.strip{background:#3a0610;font-size:13px}
.strip .wrap{padding:7px 0}
header{background:rgba(251,247,240,.96)}
.nav{padding:14px 0}
.brand .tree-ic{width:42px;height:42px;background:radial-gradient(circle at 35% 30%,#a01a2e,var(--em2));box-shadow:inset 0 0 0 1px rgba(138,16,32,.9),0 0 0 3px var(--ivory),0 0 0 4px rgba(138,16,32,.5)}
.brand b{font-size:24px;font-weight:600;color:var(--em2);letter-spacing:.3px}
.brand small{font-size:11px;letter-spacing:1.6px;text-transform:uppercase;color:#777777}
.menu a{font-weight:500;font-size:15px;border-radius:0;padding:8px 14px}
.menu a:after{content:"";position:absolute;left:14px;right:14px;bottom:2px;height:1px;background:var(--gold);transform:scaleX(0);transition:transform .25s}
.menu a:hover{color:var(--em)}.menu a:hover:after{transform:scaleX(1)}
.hbtn{background:transparent;color:var(--em2);border:1px solid var(--em2);padding:9px 16px;font-weight:500}
.hbtn:hover{background:var(--em2);color:#fff}
.lang,.cartbtn{background:transparent;border-color:#e0e0e0}
.lang{font-weight:600}
.cart-n{background:var(--bur)!important}

/* hero: full-bleed photo, editorial type */
.hero{background:linear-gradient(90deg,#3a0610 0%,#5a0a15 45%,#8a1020 100%)}
.hero:after{display:none}
#snow{opacity:.3}
.slide{position:relative}
.slide-grid{position:static;display:block;min-height:600px;padding:96px 0 110px}
.slide-grid>div:first-child{position:relative;z-index:2;max-width:600px}
.slide-grid .pic{position:absolute;inset:0 0 0 38%;display:block;z-index:1}
.slide-grid .pic .ring{display:none}
.slide-grid .pic img{width:100%;height:100%;max-width:none;aspect-ratio:auto;object-fit:cover;border:0;outline:0;border-radius:0;box-shadow:none;-webkit-mask-image:linear-gradient(90deg,transparent 0,#000 38%);mask-image:linear-gradient(90deg,transparent 0,#000 38%)}
.slide-grid .pic:after{content:"";position:absolute;inset:0;background:linear-gradient(0deg,rgba(40,4,10,.55),transparent 40%);pointer-events:none}
.slide-grid .pic .note{left:auto;right:48px;bottom:56px;z-index:2;background:rgba(40,4,10,.55);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);color:#fff;border:1px solid rgba(138,16,32,.45);border-radius:999px;padding:10px 18px;box-shadow:none;font-weight:400}
.slide-grid .pic .note b{color:var(--gold2);font-size:15px}
.tag{font-size:19px;color:var(--gold2);margin-bottom:18px}
.slide-grid h1,.slide-grid h2{font-family:var(--serif);font-weight:600;font-size:clamp(36px,4.8vw,62px);line-height:1.18;letter-spacing:0;text-shadow:0 2px 30px rgba(0,0,0,.25)}
.slide-grid p{font-size:17px;color:rgba(255,255,255,.78);margin:20px 0 32px;font-weight:300;max-width:470px}
.btn{border-radius:8px;font-weight:600;letter-spacing:.2px}
.btn-gold{background:linear-gradient(135deg,#e0263f,#a3182b 55%,#8a1020);color:#1f1608;box-shadow:0 10px 24px rgba(138,16,32,.28)}
.hero .btn-wa{background:transparent;border:1px solid rgba(255,255,255,.55);color:#fff}
.hero .btn-wa:hover{background:rgba(255,255,255,.1)}
.arrow{border-color:rgba(138,16,32,.45);background:rgba(40,4,10,.35);backdrop-filter:blur(6px)}
.dots{bottom:30px}
@media (max-width:760px){
 .slide-grid{min-height:0;padding:0 0 64px;display:flex;flex-direction:column}
 .slide-grid .pic{position:relative;inset:auto;order:-1;margin:0 -20px 22px;height:300px}
 .slide-grid .pic img{-webkit-mask-image:linear-gradient(0deg,transparent 0,#000 40%);mask-image:linear-gradient(0deg,transparent 0,#000 40%);width:100%;border-radius:0}
 .slide-grid .pic:after{display:none}
 .slide-grid .pic .note{right:14px;bottom:auto;top:14px;left:auto;padding:7px 12px;font-size:12px}
 .slide-grid .pic .note b{font-size:13px}
 .slide-grid h1,.slide-grid h2{font-size:clamp(30px,8.4vw,40px)}
 .slide-grid p{font-size:15.5px;margin:12px 0 22px}
 .tag{font-size:16px;margin-bottom:8px}
 .dots{bottom:20px}
}

/* trust */
.trust{background:var(--ivory);border-bottom:1px solid var(--line)}
.trust .wrap{padding:22px 0}
.trust .wrap>div+div{border-left:1px solid var(--line);padding-left:18px}
.trust .ti{background:transparent;color:#8a1020;box-shadow:inset 0 0 0 1px rgba(138,16,32,.6)}
.trust b{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-weight:600;font-size:15.5px;color:var(--em2)}
@media (max-width:900px){.trust .wrap>div+div{border-left:0;padding-left:0}}

/* section heads */
section{padding:88px 0}
.head{margin-bottom:44px}
.head .xmas{font-size:18px;letter-spacing:.3px}
.head h2,.flash .fh h2,.count h2,.cta h2{font-family:var(--serif);font-weight:600;letter-spacing:0}
.head h2{font-size:clamp(28px,3.4vw,42px);color:var(--em2);margin-top:8px}
.head p{font-size:15.5px;font-weight:300;color:#7a7064}
@media (max-width:640px){section{padding:60px 0}}

/* categories: tall editorial tiles */
.cats{gap:16px}
.cat{position:relative;text-align:left;font-family:var(--serif);font-weight:600;font-size:16px;color:#fff;border-radius:var(--r);overflow:hidden;display:block}
.cat .c{aspect-ratio:3/4;max-width:none;border-radius:var(--r);padding:0;box-shadow:none;margin:0;background:var(--em2)}
.cat .c img{border-radius:0}
.cat .c:after{content:"";position:absolute;inset:0;background:linear-gradient(0deg,rgba(40,4,10,.85),rgba(40,4,10,.15) 45%,transparent 65%)}
.cat{line-height:1.25}
.cat{display:grid}
.cat>.c{grid-area:1/1}
.cat>small{grid-area:1/1;align-self:end;margin:0 0 14px 16px;position:relative;z-index:1;color:#fff;font-family:"CGBn","Hind Siliguri",sans-serif;font-size:15px;font-weight:600;line-height:1.5;background:rgba(0,0,0,.5);padding:3px 14px;border-radius:99px;text-shadow:0 1px 2px rgba(0,0,0,.5);-webkit-backdrop-filter:blur(4px);backdrop-filter:blur(4px)}
.cat .cn{grid-area:1/1;align-self:end;margin:0 14px 52px 16px;position:relative;z-index:1}
@media (max-width:760px){.cats{grid-template-columns:repeat(var(--n,8),minmax(130px,1fr));gap:12px}.cat{font-size:15px}}

/* product cards: borderless boutique */
.grid{gap:34px 24px}
.card{background:transparent;border:0;box-shadow:none;border-radius:0;overflow:visible}
.card:hover{transform:none;box-shadow:none}
.card .img{aspect-ratio:4/5;border-radius:var(--r);background:#f4f4f4}
.card .img:after{content:"";position:absolute;inset:0;border-radius:inherit;box-shadow:inset 0 0 0 1px rgba(31,27,23,.06);pointer-events:none}
.card:hover .img img{transform:scale(1.06)}
.card .body{padding:16px 2px 0;gap:6px}
.card h3{font-family:var(--serif);font-weight:600;font-size:17px;line-height:1.3;color:var(--em2)}
.card .desc{display:none}
.price{font-family:"CGBn","Poppins","Hind Siliguri",sans-serif;font-weight:600;color:var(--ink);font-size:17px;letter-spacing:.2px}
.price s{color:#a89c8b}
.card .price{color:var(--bur)}
.price.ask{font-family:"CGBn","Hind Siliguri",sans-serif;font-size:14.5px;color:#8a1020;font-weight:500}
.badges{top:14px;left:14px}
.badge{background:rgba(251,247,240,.94);color:var(--em2);font-size:12px;font-weight:600;padding:4px 11px;border-radius:4px;letter-spacing:.6px;text-transform:uppercase;backdrop-filter:blur(4px)}
.badge.off{background:var(--bur);color:#fff}
.badge.nw,.badge.bs,.badge.g{background:rgba(251,247,240,.94);color:var(--em2)}
.size{border-radius:4px;font-weight:600;font-size:13.5px;letter-spacing:.4px}
.order{margin-top:8px}
.order .btn{padding:11px 12px;font-size:14px;border-radius:8px}
.card .btn-cart{background:transparent;color:var(--em2);border:1px solid rgba(138,16,32,.55)}
.card .btn-cart:hover{background:var(--em2);color:#fff;border-color:var(--em2)}
.card .order .btn-wa:not(.btn-sq){background:transparent;color:#15803d;border:1px solid #9fd3b2}
.card .order .btn-wa:not(.btn-sq):hover{background:#15803d;color:#fff}
.order .btn-wa.btn-sq{background:transparent;border:1px solid #cfe2d6;border-radius:8px}
.rc{color:#777777}
.opts{font-weight:500;color:#777777;letter-spacing:.2px}
@media (max-width:520px){.grid{gap:26px 12px}.card h3{font-size:15px}.card .price{font-size:15.5px}.order .btn{padding:10px 6px;font-size:13px}.card .body{padding-top:12px}}

/* flash */
.flash{background:#fff;border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
.flash .fh h2 em{border-radius:4px;font-size:11.5px;letter-spacing:.6px;text-transform:uppercase;font-family:"CGBn","Hind Siliguri",sans-serif}
.flash .fh .btn{border-radius:8px}

/* filters */
.chip{border-radius:6px;font-weight:500;background:transparent;border-color:#e0e0e0}
.chip.on{background:var(--em2);border-color:var(--em2)}
.ftools input,.ftools select{border-radius:8px;background:#fff;border-color:#e0e0e0}

/* trees: deep emerald, light text on transparent cards */
.trees{background:radial-gradient(900px 420px at 50% 0,rgba(138,16,32,.16),transparent 70%),linear-gradient(180deg,#8a1020,#3a0610)}
.trees .head h2{color:#fff}
.trees .card h3{color:#fff}
.trees .card .price{color:var(--gold2)}
.trees .card .price.ask{color:var(--gold2)}
.trees .card .opts,.trees .card .lowq{color:rgba(138,16,32,.85)}
.trees .card .btn-cart{color:var(--gold2);border-color:rgba(138,16,32,.6)}
.trees .card .btn-cart:hover{background:var(--gold2);color:#1f1608}
.trees .card .order .btn-wa.btn-sq{border-color:rgba(255,255,255,.25);color:#ffffff}
.trees .card .order .btn-wa:not(.btn-sq){color:#ffffff;border-color:rgba(255,255,255,.45)}
.trees .card .img{background:#5a0a15}

/* countdown */
.count{background:radial-gradient(700px 320px at 50% 0,rgba(138,16,32,.16),transparent 70%),linear-gradient(135deg,#ffffff,#8a1020 60%,#ffffff)}
.timer div{border-radius:10px;background:rgba(0,0,0,.12)}
.timer b{font-weight:500}

/* reviews + steps */
.rcard{border-radius:var(--r);box-shadow:none}
.revband{display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap;border:1px solid var(--line);border-radius:var(--r);padding:26px 30px;background:#fff}
.revband h2{font-family:var(--serif);font-weight:600;font-size:clamp(20px,2.4vw,26px);color:var(--em2);line-height:1.3}
.revband p{color:var(--muted);font-weight:300}
.revband .btn{background:transparent;color:var(--em2);border:1px solid var(--em2)}
.revband .btn:hover{background:var(--em2);color:#fff}
.steps{gap:0;border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
.step{background:transparent;border:0;box-shadow:none;border-radius:0;padding:34px 22px}
.step+.step{border-left:1px solid var(--line)}
.step .n{background:transparent;color:#8a1020;box-shadow:inset 0 0 0 1px rgba(138,16,32,.7)}
.step h3{font-family:var(--serif);font-weight:600;color:var(--em2)}
.step p{font-weight:300}
@media (max-width:900px){.step+.step{border-left:0}.step:nth-child(2n){border-left:1px solid var(--line)}.step:nth-child(n+3){border-top:1px solid var(--line)}}

/* contact */
.cta{border-radius:20px;background:linear-gradient(120deg,#3a0610,#8a1020)}
.cta:after{border-color:rgba(138,16,32,.22)}
.cta .ph{font-weight:600}
.cta .btn-wa{background:transparent;border:1px solid rgba(255,255,255,.55)}
.cta img{border-radius:14px}

/* footer */
footer{background:#3a0610;border-top:3px solid transparent;border-image:linear-gradient(90deg,transparent,var(--gold),transparent) 1}
footer h3{font-weight:600;letter-spacing:.3px;color:var(--gold2)}
footer .fbrand{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-size:26px;color:#fff}
.paychips{display:flex;gap:8px;flex-wrap:wrap;margin-top:16px}
.paychips span{border:1px solid rgba(138,16,32,.35);color:var(--gold2);border-radius:6px;padding:4px 10px;font-size:12.5px;letter-spacing:.3px}
.fab{background:#c8102e!important}
@media (max-width:520px){.brand b{font-size:18px}.brand .tree-ic{width:36px;height:36px}.nav{padding:10px 0}}
@media (max-width:360px){.brand b{font-size:16px}.lang{padding:0 9px}}
.trees .head .xmas{color:var(--gold2)}.trees .head .xmas:before,.trees .head .xmas:after{background:var(--gold2)}.trees .head p{color:rgba(255,255,255,.82)}.trees .card .opts,.trees .card .lowq{color:var(--gold2)}
/* phone: wide landscape hero banner + clear category grid */
@media (max-width:760px){
 .slide-grid{display:flex;flex-direction:column;padding:0 0 58px;min-height:0}
 .slide-grid .pic{position:relative;inset:auto;order:-1;margin:0 -20px;height:auto;aspect-ratio:16/10;overflow:hidden}
 .slide-grid .pic img{width:100%;height:100%;object-fit:cover;-webkit-mask-image:none;mask-image:none}
 .slide-grid .pic:after{display:block;background:linear-gradient(0deg,rgba(58,6,16,1) 0,rgba(58,6,16,.55) 32%,transparent 62%)}
 .slide-grid>div:first-child{margin-top:-74px;position:relative;z-index:2}
 .slide-grid .pic .note{top:12px;right:12px;bottom:auto}
 .slide-grid h1,.slide-grid h2{font-size:clamp(27px,7.6vw,36px);line-height:1.2}
 .slide-grid p{font-size:14.5px;margin:10px 0 18px;line-height:1.55}
 .tag{font-size:15px;margin-bottom:6px}
 .slide-grid .btns{gap:10px}.slide-grid .btns .btn{flex:1;padding:12px 10px;font-size:14.5px}
 .cats{grid-template-columns:repeat(2,1fr)!important;overflow:visible;padding:0;scroll-snap-type:none;gap:12px}
 .cat .c{aspect-ratio:4/3}
 .cat{font-size:16px}
 .cat .cn{margin:0 12px 48px 14px}.cat>small{margin:0 0 12px 14px}
}
@media (min-width:761px) and (max-width:1100px){.cats{grid-template-columns:repeat(3,1fr)}.cat .c{aspect-ratio:4/3}}
.topbanner{background:radial-gradient(circle at 50% 50%,#7a0f1e,#3a0610);line-height:0}
.topbanner img{width:100%;max-width:1600px;height:auto;margin:0 auto;display:block}
@media (max-width:760px){.slide-grid .pic img{width:100%!important;max-width:none!important}.slide-grid{padding-top:0}}
@media (max-width:760px){.slide-grid .pic{align-self:stretch;width:auto}.slide-grid>div:first-child{align-self:stretch}}
@media (max-width:760px){.slide-grid .pic{margin-left:calc(50% - 50vw);margin-right:calc(50% - 50vw)}}
/* phone: hero = one wide horizontal banner (photo behind, text on top) */
@media (max-width:760px){
 .hero .slide-grid{display:flex;flex-direction:column;justify-content:flex-end;min-height:min(92vw,380px);padding:0 0 46px}
 .hero .slide-grid .pic{position:absolute;inset:0;margin:0!important;height:auto;aspect-ratio:auto;width:auto!important}
 .hero .slide-grid .pic img{width:100%!important;height:100%;object-fit:cover;object-position:70% 50%}
 .hero .slide-grid .pic:after{display:block;background:linear-gradient(90deg,rgba(40,4,10,.92) 0,rgba(40,4,10,.6) 55%,rgba(40,4,10,.15) 100%),linear-gradient(0deg,rgba(40,4,10,.7),transparent 45%)}
 .hero .slide-grid .pic .note{display:none}
 .hero .slide-grid>div:first-child{margin-top:0;position:relative;z-index:2;max-width:92%}
 .hero .slide-grid h1,.hero .slide-grid h2{font-size:clamp(25px,7vw,32px)}
 .hero .slide-grid p{display:none}
 .hero .slide-grid .btns{margin-top:16px}.hero .slide-grid .btns .btn{flex:0 1 auto;padding:11px 16px;font-size:14px}
 .hero .dots{bottom:12px}
}
@media (max-width:760px){.hero .slide-grid .pic:after{background:linear-gradient(0deg,rgba(40,4,10,.88) 0,rgba(40,4,10,.4) 55%,rgba(40,4,10,.18) 100%)}}
/* ===== banner slider (product banner style) ===== */
.hero{background:linear-gradient(115deg,#4a0812 0%,#8a1020 48%,#b3192f 100%)}
.hero .slide-grid{display:flex!important;flex-direction:column;justify-content:center;min-height:470px!important;padding:40px 0 60px!important}
.hero .slide-grid .pic{position:absolute!important;inset:0 0 0 auto!important;width:58%!important;height:auto!important;margin:0!important;aspect-ratio:auto!important;order:0}
.hero .slide-grid .pic img{width:100%!important;height:100%!important;object-fit:cover;-webkit-mask-image:linear-gradient(90deg,transparent 0,#000 30%)!important;mask-image:linear-gradient(90deg,transparent 0,#000 30%)!important}
.hero .slide-grid .pic:after{display:none!important}
.hero .slide-grid .pic .note{display:none!important}
.hero .slide-grid>div:first-child{max-width:52%!important;margin:0!important;text-align:left;align-self:flex-start}
.hero .tag{font-family:"CGBn","Poppins","Hind Siliguri",sans-serif;font-style:normal;text-transform:uppercase;letter-spacing:2px;font-size:14px;font-weight:600;color:var(--gold2);margin-bottom:12px}
.hero .tag:before{display:none}
.hero .slide-grid h1,.hero .slide-grid h2{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-weight:700;text-transform:uppercase;letter-spacing:.5px;font-size:clamp(34px,5.4vw,72px);line-height:1.02;text-shadow:0 6px 30px rgba(0,0,0,.3)}
.hero .pill{display:inline-block;margin-top:18px;background:#fff;color:var(--em);font-family:"CGBn","Poppins","Hind Siliguri",sans-serif;font-weight:700;font-size:13px;letter-spacing:.8px;text-transform:uppercase;border-radius:999px;padding:7px 16px;box-shadow:0 8px 20px rgba(0,0,0,.18)}
.hero .slide-grid p{display:block!important;font-size:16px;margin:16px 0 22px;color:rgba(255,255,255,.85);max-width:420px}
.hero .dots{bottom:18px!important}
@media (max-width:760px){
 .hero .slide-grid{min-height:0!important;aspect-ratio:16/10.5;padding:18px 0 30px!important}
 .hero .slide-grid .pic{width:60%!important}
 .hero .slide-grid .pic img{-webkit-mask-image:linear-gradient(90deg,transparent 0,#000 34%)!important;mask-image:linear-gradient(90deg,transparent 0,#000 34%)!important}
 .hero .slide-grid>div:first-child{max-width:62%!important}
 .hero .tag{font-size:12.5px;letter-spacing:1px;margin-bottom:6px}
 .hero .slide-grid h1,.hero .slide-grid h2{font-size:clamp(25px,7.6vw,34px)}
 .hero .pill{font-size:10.5px;padding:5px 11px;margin-top:10px}
 .hero .slide-grid p{display:none!important}
 .hero .slide-grid .btns{margin-top:12px!important;gap:0}
 .hero .slide-grid .btns .btn-wa{display:none}
 .hero .slide-grid .btns .btn-gold{background:none;box-shadow:none;color:#fff;padding:2px 0!important;border-bottom:1px solid #fff;border-radius:0;font-size:13.5px!important;flex:0 0 auto!important}
 .hero .dots{bottom:6px!important}
}
/* ===== category tiles (right under the banner) ===== */
#cats{padding:40px 0 34px}
#cats .head{margin-bottom:22px}
#cats .head h2:after{content:"";display:block;width:44px;height:3px;background:var(--em);margin:10px auto 0;border-radius:2px}
.cat .c:after{background:linear-gradient(0deg,var(--tc,#8a1020) 0,color-mix(in srgb,var(--tc,#8a1020) 70%,transparent) 26%,transparent 58%)!important}
.cats .cat:nth-child(6n+1){--tc:#8a1020}.cats .cat:nth-child(6n+2){--tc:#8a1020}.cats .cat:nth-child(6n+3){--tc:#8a1020}
.cats .cat:nth-child(6n+4){--tc:#5a0a15}.cats .cat:nth-child(6n+5){--tc:#8a1020}.cats .cat:nth-child(6n+6){--tc:#a3182b}
.cat{text-align:center}
.cat .cn{justify-self:center;text-align:center;margin:0 8px 52px!important;font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-weight:700}
.cat>small{justify-self:center;margin:0 0 12px!important}
.cat .c{border-radius:16px;box-shadow:0 10px 24px rgba(90,10,21,.16)}
@media (max-width:760px){
 .cats{grid-template-columns:repeat(3,1fr)!important;gap:10px!important}
 .cat .c{aspect-ratio:1/1.12!important;border-radius:14px}
 .cat{font-size:14px!important}
 .cat .cn{margin:0 4px 12px!important;line-height:1.2}
 .cat>small{display:none}
}
@media (min-width:761px){.cat .c{aspect-ratio:1/1.1!important}#cats .head .xmas{display:none}}
/* ===== first-screen entrance ===== */
@keyframes cgUp{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}
@keyframes cgZoom{from{transform:scale(1.12)}to{transform:scale(1)}}
@keyframes cgDown{from{opacity:0;transform:translateY(-14px)}to{opacity:1;transform:none}}
@keyframes cgShine{0%{background-position:-160% 0}100%{background-position:260% 0}}
header .nav{animation:cgDown .7s cubic-bezier(.2,.7,.2,1) both}
.hero .slide.on .pic img{animation:cgZoom 6s cubic-bezier(.2,.6,.2,1) both}
.hero .slide.on .tag{animation:cgUp .7s .15s cubic-bezier(.2,.7,.2,1) both}
.hero .slide.on h1,.hero .slide.on h2{animation:cgUp .8s .28s cubic-bezier(.2,.7,.2,1) both}
.hero .slide.on .pill{animation:cgUp .7s .45s cubic-bezier(.2,.7,.2,1) both}
.hero .slide.on p{animation:cgUp .7s .55s cubic-bezier(.2,.7,.2,1) both}
.hero .slide.on .btns{animation:cgUp .7s .65s cubic-bezier(.2,.7,.2,1) both}
.hero .pill{background:linear-gradient(110deg,#fff 40%,#f4f4f4 50%,#fff 60%);background-size:250% 100%;animation:cgShine 3.2s 1.4s ease-in-out infinite}
.hero .slide.on .pill{animation:cgUp .7s .45s cubic-bezier(.2,.7,.2,1) both,cgShine 3.2s 1.4s ease-in-out infinite}
#cats .head{animation:cgUp .8s .5s both}
#cats .cat{animation:cgUp .7s both}
#cats .cat:nth-child(1){animation-delay:.6s}#cats .cat:nth-child(2){animation-delay:.68s}#cats .cat:nth-child(3){animation-delay:.76s}
#cats .cat:nth-child(4){animation-delay:.84s}#cats .cat:nth-child(5){animation-delay:.92s}#cats .cat:nth-child(6){animation-delay:1s}
#cats .cat .c img{transition:transform .6s cubic-bezier(.2,.7,.2,1)}#cats .cat:hover .c img{transform:scale(1.08)}
.slide{animation:none!important}
@media (max-width:760px){.hero .slide-grid .btns{justify-content:flex-start!important}}


/* WhatsApp real brand colour everywhere (owner Nov 25) */
.fab,.fab:hover{background:#c8102e!important;color:#fff!important}
.btn-wa:not(.btn-sq),#mt .btn-wa,.hero .btn-wa{background:#c8102e!important;color:#fff!important;border:0!important;font-weight:600}
.btn-wa:not(.btn-sq):hover{background:#1ebe5b!important}
.btn-wa.btn-sq{background:#c8102e!important;color:#fff!important;border:0!important}
.hbtn{border-color:#c8102e;color:#c8102e}.hbtn:hover{background:#c8102e;color:#fff;border-color:#c8102e}
/* wishlist heart on cards */
.card .img{position:relative}
.wish{position:absolute;top:10px;right:10px;z-index:3;width:36px;height:36px;border-radius:50%;border:0;background:rgba(255,255,255,.92);display:grid;place-items:center;cursor:pointer;box-shadow:0 4px 12px rgba(0,0,0,.15);transition:transform .2s}
.wish svg{fill:none;stroke:#8a1020;stroke-width:2}
.wish.on svg{fill:#c8102e;stroke:#c8102e}.wish:active{transform:scale(.88)}
.wishhead{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:0 0 14px;padding:12px 16px;border-radius:14px;background:#fff;border:1px solid #f4f4f4}
.wishhead[hidden]{display:none}.wishhead b{color:#8a1020;font-size:16px}
.wishhead button{border:1px solid #8a1020;background:transparent;color:#8a1020;border-radius:30px;padding:6px 14px;font:inherit;font-size:13px;cursor:pointer}
/* phone bottom tab bar */
.tabbar{display:none}
@media (max-width:760px){
 .tabbar{display:grid;grid-template-columns:repeat(5,1fr);position:fixed;left:0;right:0;bottom:0;z-index:70;background:rgba(255,252,247,.97);backdrop-filter:blur(10px);border-top:1px solid #f4f4f4;box-shadow:0 -6px 20px rgba(58,6,16,.08);padding:7px 4px calc(7px + env(safe-area-inset-bottom))}
 .tabbar a{position:relative;display:flex;flex-direction:column;align-items:center;gap:3px;color:#5b4a4c;font-size:11px;font-weight:600;letter-spacing:.3px;text-decoration:none;padding:2px 0}
 .tabbar svg{width:23px;height:23px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linejoin:round;stroke-linecap:round}
 .tabbar svg.f{fill:currentColor;stroke:none}
 .tabbar a.on,.tabbar a:active{color:#8a1020}
 .tabbar a.on:before{content:"";position:absolute;top:-7px;width:26px;height:3px;border-radius:0 0 3px 3px;background:#c8102e}
 .tabbar i{position:absolute;top:-3px;left:calc(50% + 6px);min-width:17px;height:17px;padding:0 4px;border-radius:9px;background:#8a1020;color:#fff;font-size:10px;font-style:normal;display:none;place-items:center;line-height:1}
 .tabbar .tb-wa{color:#c8102e}
 .tabbar .tb-wa svg{width:30px;height:30px;padding:5px;margin-top:-4px;border-radius:50%;background:#c8102e;color:#fff;box-shadow:0 4px 12px rgba(37,211,102,.45)}
 .fab{display:none!important}
 body{padding-bottom:calc(66px + env(safe-area-inset-bottom))}
}

/* developer credit, same as Kazi Office footer */
.sig{margin:12px auto 0;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:5px 11px;font-size:12px;line-height:1.4;color:#d9bfc3;text-align:center}
.sig a{display:inline-flex;align-items:center;gap:5px;color:#f4f4f4;font-weight:600;text-decoration:none;transition:color .2s}.sig a:hover{color:#fff;text-decoration:underline}
.sig .sg-i{width:15px;height:15px;border-radius:3px;display:grid;place-items:center;flex-shrink:0;color:#fff;font:700 9.5px/1 "CGBn","Hind Siliguri",system-ui,sans-serif}
.sig .sg-li{background:#0a66c2}.sig .sg-bx{background:linear-gradient(135deg,#ff8a3d,#f04e23)}
.sig{margin:16px auto 0;padding:14px 0 0;border-top:1px solid rgba(255,255,255,.1);max-width:none;font-size:13px}
.copy{padding-bottom:2px}
@media (max-width:600px){.sig>span:first-child{flex-basis:100%}}
footer{padding-bottom:20px!important}

/* ===== shop page + product page (hash routes) ===== */
.pview{display:none}
body.r-page .hero,body.r-page #cats,body.r-page .trust,body.r-page #flash,body.r-page #trees,body.r-page .count,body.r-page #reviews,body.r-page #how,body.r-page #contact{display:none!important}
body.r-product #products{display:none!important}
body.r-product .pview{display:block}
body.r-page .homehead{display:none}
.phead:empty{display:none}
.phead{text-align:center;padding:8px 0 22px;animation:cgUp .5s ease both}
.phead h1{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-size:clamp(30px,4vw,46px);color:var(--em2);line-height:1.15;margin:6px 0 4px}
.phead p{color:var(--muted);font-size:15px}
.crumb{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:6px;font-size:13.5px;color:var(--muted)}
.crumb a{color:var(--em2);text-decoration:none;font-weight:600}.crumb a:hover{text-decoration:underline}
.crumb span{opacity:.5}.crumb b{font-weight:600;color:#3a2a2c}
body.r-shop #products{padding-top:30px!important;min-height:70vh}
.pview{padding:26px 0 40px;animation:cgUp .45s ease both}
.pview .crumb{justify-content:flex-start;margin-bottom:18px}
.pv{display:grid;grid-template-columns:1.05fr 1fr;gap:44px;align-items:start}
.pvimg{position:sticky;top:90px}
.pvmain{position:relative;border-radius:22px;overflow:hidden;background:var(--sand);box-shadow:0 18px 44px rgba(58,6,16,.12)}
.pvmain img{display:block;width:100%;aspect-ratio:1;object-fit:cover}
.pvwish{top:14px;right:14px;width:44px;height:44px}
.pvimg .thumbs{background:transparent;padding:12px 0 0;gap:10px}
.pvimg .thumbs img{width:70px;height:70px;border-radius:12px}
.pvt{display:flex;flex-direction:column;gap:12px;padding-top:4px}
.pvt>*{flex-shrink:0}
.pvt .pvh{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-size:clamp(28px,3.2vw,40px);line-height:1.15;color:var(--em2);font-weight:700}
.pvt .price,.pvt .ask{font-size:22px}
.pvt .order{display:flex;gap:10px;flex-wrap:wrap}
.pvt .order .btn{min-height:50px;flex:1;justify-content:center}
.pvt .order .btn-call{flex:0 0 54px}
.pvt .mrev{border-top:1px solid var(--line);padding-top:14px;margin-top:6px}
.pvt .rv{padding:10px 0;border-bottom:1px dashed var(--line);font-size:14.5px}
.pvt .details{white-space:pre-line;color:#4b3b3d}
.rel{margin-top:56px}
@media (max-width:860px){
 .pv{grid-template-columns:1fr;gap:20px}
 .pvimg{position:static}
 .pview{padding-top:16px}
 .rel{margin-top:40px}
}
.pvt .price{font-size:26px}.pvt .price.ask{font-size:19px}
.pvmain img{aspect-ratio:1/1!important;height:auto!important;width:100%!important;max-height:none}

/* category / shop page banner (owner Nov 28: must feel like its own page) */
.phead{text-align:left;padding:0 0 26px;animation:none}
.pban{position:relative;border-radius:24px;overflow:hidden;min-height:230px;display:flex;align-items:flex-end;background:#5a0a15;box-shadow:0 18px 40px rgba(58,6,16,.18)}
.pban:before{content:"";position:absolute;inset:0;background:var(--bg) center/cover no-repeat;transform:scale(1.06);transition:transform 1.2s ease}
.phead.anim .pban:before{animation:pbZoom 1.4s ease both}
.pban:after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(58,6,16,.95) 0%,rgba(90,10,21,.82) 45%,rgba(90,10,21,.25) 100%)}
.pbin{position:relative;z-index:1;padding:30px 36px;color:#fff;max-width:640px}
.pban .crumb{justify-content:flex-start;color:rgba(255,255,255,.7);margin-bottom:14px}
.pban .crumb a{color:#ffffff}.pban .crumb b{color:#fff}
.pkick{display:block;font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif;font-style:italic;color:#e0263f;font-size:17px}
.pban h1{color:#fff;margin:2px 0 6px;font-size:clamp(32px,4.4vw,52px)}
.pban p{color:rgba(255,255,255,.88);font-size:15.5px}
.pcount{display:inline-block;margin-top:14px;background:#fff;color:#8a1020;font-weight:700;font-size:13px;padding:6px 14px;border-radius:30px}
.phead.anim .pbin>*{animation:cgUp .6s ease both}
.phead.anim .pbin>*:nth-child(2){animation-delay:.06s}.phead.anim .pbin>*:nth-child(3){animation-delay:.12s}.phead.anim .pbin>*:nth-child(4){animation-delay:.18s}.phead.anim .pbin>*:nth-child(5){animation-delay:.24s}
body.r-shop #pgrid .card{animation:cgUp .55s ease both}
body.r-shop #pgrid .card:nth-child(2){animation-delay:.05s}body.r-shop #pgrid .card:nth-child(3){animation-delay:.1s}body.r-shop #pgrid .card:nth-child(4){animation-delay:.15s}body.r-shop #pgrid .card:nth-child(n+5){animation-delay:.2s}
@keyframes pbZoom{from{transform:scale(1.18)}to{transform:scale(1.06)}}
body.r-shop #products{padding-top:22px!important}
@media (max-width:760px){
 .pban{min-height:190px;border-radius:18px}
 .pbin{padding:20px 18px}
 .pban:after{background:linear-gradient(90deg,rgba(58,6,16,.95) 0%,rgba(90,10,21,.8) 60%,rgba(90,10,21,.45) 100%)}
 .pban p{font-size:14px}
 body.r-shop #products{padding-top:14px!important}
}
.pcode{font-size:13.5px;color:var(--muted);letter-spacing:.3px;margin-top:-4px}
.pcode b{color:var(--em2);font-family:"CGBn","Poppins","Hind Siliguri",sans-serif;font-weight:600;background:#f4f4f4;border:1px solid #f4f4f4;border-radius:8px;padding:2px 9px;margin-left:4px}
/* size tag moved bottom-left so the ♡ button never covers it */
.card .img .size{top:auto!important;right:auto!important;left:10px;bottom:10px;background:rgba(58,6,16,.82);color:#ffffff;backdrop-filter:blur(4px)}

/* logo mark (Dec 3) */
.brand{gap:10px}.brand .lm{height:46px;width:auto;flex:none;filter:drop-shadow(0 2px 3px rgba(110,15,31,.18))}
@media (max-width:520px){.brand .lm{height:36px}.brand{gap:8px}}

/* speed: skip rendering off-screen parts until needed (Dec 3) */
#reviews,#how,#contact,footer,section.count{content-visibility:auto;contain-intrinsic-height:auto 600px}
#pgrid .card,#tgrid .card,.trees .card{content-visibility:auto;contain-intrinsic-height:auto 360px}

/* highlight badges (Dec 3) */
.badges{gap:5px}.badge.fd{background:#c8102e;color:#fff}.badge.hl{background:#a3182b;color:#2b1a08}
.hlrow{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0 4px}.hlc{display:inline-flex;align-items:center;gap:6px;background:#f4f4f4;border:1px solid #e0e0e0;color:#5a0a15;border-radius:999px;padding:6px 13px;font-size:13.5px;font-weight:600}.hlc.fd{background:#fff;border-color:#f3c9cd;color:#c8102e}
@media (max-width:520px){.badge{font-size:10px;padding:3px 8px;letter-spacing:.3px}}

/* tagline in Bangla, Shuvo bhai (Dec 3) + very small phones */
.brand small{text-transform:none;letter-spacing:.2px;font-size:12.5px;color:#8a1020;font-weight:500}
@media (max-width:360px){.brand .lm{height:30px}.brand{gap:6px}.brand b{font-size:15px}.brand small{font-size:10.5px}.lang{height:36px;padding:0 8px;font-size:12px}.cartbtn,.burger{width:36px;height:36px}.nav>div{gap:5px!important}}
@media (max-width:330px){.lang svg{display:none}.brand b{font-size:14px}}

/* empty shop (Dec 3): hide empty sections, friendly message */
#trees.nohas{display:none!important}
body.noprod .fbar,body.noprod #flash{display:none!important}
.noitems{grid-column:1/-1;text-align:center;padding:38px 18px;background:#fff7f7;border:1px dashed #e0e0e0;border-radius:18px;color:#5a0a15;font-size:16px;line-height:1.7}
body.notree a[href="#trees"]{display:none!important}

/* Bangla must never be letter-spaced (it breaks joined letters) - Dec 3 */
body *{letter-spacing:normal!important}
.brand small,.kick,.eyebrow,small{text-transform:none!important}
@media (max-width:760px){.brand small{display:block!important;font-size:12px;margin-top:2px;white-space:nowrap}}
@media (max-width:360px){.brand small{font-size:10px}}

button,input,select,textarea,option{font-family:inherit}

/* Dec 10: product details as spec table + feature list */
.details2{margin:6px 0 18px;display:flex;flex-direction:column;gap:12px}
.details2 .dp{margin:0;color:var(--ink,#2a1a1a);line-height:1.75}
.details2 .spec{width:100%;border-collapse:separate;border-spacing:0;border:1px solid rgba(138,16,32,.14);border-radius:14px;overflow:hidden;background:#fff}
.details2 .spec th,.details2 .spec td{padding:11px 14px;text-align:left;vertical-align:top;font-size:15px;line-height:1.55;border-bottom:1px solid rgba(138,16,32,.08)}
.details2 .spec tr:last-child th,.details2 .spec tr:last-child td{border-bottom:0}
.details2 .spec th{width:38%;background:#fdeced;color:#7a1020;font-weight:600}
.details2 .spec td{color:#2a1a1a}
.details2 .feat{list-style:none;margin:0;padding:0;display:grid;gap:9px}
.details2 .feat li{position:relative;padding:11px 14px 11px 42px;background:#fff;border:1px solid rgba(138,16,32,.22);border-radius:12px;line-height:1.6;font-size:15px}
.details2 .feat li:before{content:"";position:absolute;left:14px;top:15px;width:16px;height:16px;border-radius:50%;background:#8a1020 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='3.5'%3E%3Cpath d='m6 12 4 4 8-8'/%3E%3C/svg%3E") center/11px no-repeat}
/* ===== Dec 10: WHITE THEME (owner: pura web white, golden bad) ===== */
:root{--ivory:#ffffff;--sand:#f7f7f7;--line:#ececec;--muted:#666;--gold:#c8102e;--gold2:#a3182b}
body{background:#fff}
header{background:rgba(255,255,255,.97)!important;border-bottom:1px solid #eee}
.hero{background:#fff!important;color:#1f1b17}
.hero .slide-grid h1,.hero .slide-grid h2{color:#1f1b17!important;text-shadow:none!important}
.hero .slide-grid p{color:#555!important}
.hero .tag{color:#c8102e!important}
.hero .pill{background:#c8102e!important;color:#fff!important;animation:none!important}
.hero .slide-grid .btns .btn-gold{color:#c8102e!important;border-bottom-color:#c8102e!important}
.hero .slide-grid .pic img{-webkit-mask-image:linear-gradient(90deg,transparent 0,#000 30%)!important;mask-image:linear-gradient(90deg,transparent 0,#000 30%)!important}
.hero .slide-grid .pic:after{display:none!important}
.hero .dots button{background:none!important}.hero .dots button:before{background:#e6cdd0}.hero .dots button.on:before{background:#c8102e}
.btn-gold{background:#c8102e!important;color:#fff!important;box-shadow:0 8px 20px rgba(200,16,46,.22)!important}.btn-gold:hover{background:#a3182b!important}
.hero .slide-grid .btns .btn-gold{background:none!important;box-shadow:none!important}
.trees{background:#fff!important;color:#1f1b17}
.trees .head h2,.trees .card h3{color:#1f1b17!important}
.trees .head p{color:#666!important}
.trees .head .xmas{color:#c8102e!important}
.trees .card .img{background:#f7f7f7!important}
.trees .card .price,.trees .card .price.ask{color:#c8102e!important}
.trees .card .opts,.trees .card .lowq{color:#666!important}
.trees .card .btn-cart{color:#c8102e!important;border-color:#c8102e!important}
.trees .card .btn-cart:hover{background:#c8102e!important;color:#fff!important}
.trees .card .order .btn-wa,.trees .card .order .btn-wa.btn-sq{color:#fff!important;background:#c8102e!important;border-color:#c8102e!important}
.count{background:#fff5f5!important;color:#1f1b17!important;border-top:1px solid #f6dfe2;border-bottom:1px solid #f6dfe2}
.count h2{color:#1f1b17!important}
.count *{text-shadow:none!important}
.cta{background:#fff5f5!important;color:#1f1b17!important;border:1px solid #f3d3d8}
.cta h2{color:#1f1b17!important}
.cta p{color:#555!important}
.cta .xmas,.cta .ph{color:#c8102e!important}
.cta .btn-wa{background:#c8102e!important;color:#fff!important;border:0!important}
footer{background:#f7f7f7!important;color:#444!important;border-top:1px solid #e6e6e6!important;border-image:none!important}
footer h3,footer .fbrand{color:#1f1b17!important}
footer a{color:#444}
footer a:hover{color:#c8102e!important}
.pban{background:#f7f7f7}
.hlc{background:#fff5f5;border-color:#f3c9cd;color:#8a1020}
.noitems{background:#fff;border-color:#f3c9cd;color:#8a1020}
.sig{color:#777!important;border-top-color:#e4e4e4!important}
.sig a{color:#1f1b17!important}
.sig a:hover{color:#c8102e!important}
footer .copy,footer small,footer p{color:#555}
.pban{box-shadow:0 10px 30px rgba(0,0,0,.06)!important;border:1px solid #eee}
.pban:after{background:linear-gradient(90deg,rgba(255,255,255,.97) 0%,rgba(255,255,255,.88) 45%,rgba(255,255,255,.2) 100%)!important}
.pban .crumb{color:#777!important}.pban .crumb a{color:#555!important}.pban .crumb b{color:#1f1b17!important}
.pban h1{color:#1f1b17!important}
.pban p{color:#555!important}
.pban .xmas,.pban .kick{color:#c8102e!important}
@media (max-width:600px){.pban:after{background:linear-gradient(90deg,rgba(255,255,255,.97) 0%,rgba(255,255,255,.9) 60%,rgba(255,255,255,.55) 100%)!important}}
.pban .pkick{color:#c8102e!important}
.pban .pcount{background:#c8102e!important;color:#fff!important}
/* Dec 10b: ONLY Christmas red + white */
.cats .cat{--tc:#8a1020!important}
.btn-wa,.fab,.tb-wa .ic,.hero .btn-wa,.cta .btn-wa{background:#c8102e!important;color:#fff!important;border-color:#c8102e!important}
.btn-call{background:#fff!important;color:#c8102e!important;border:1.5px solid #c8102e!important}
.hbtn{color:#c8102e!important;border-color:#c8102e!important}.hbtn svg,.hbtn path{fill:currentColor}
.tb-wa,.tb-wa span{color:#c8102e!important}
.sig .sg-i{background:#c8102e!important}
.size,.card .size{background:rgba(255,255,255,.94)!important;color:#8a1020!important;border:1px solid #f3c9cd}
.badge.nw{background:#c8102e!important;color:#fff!important}
.arrow{background:rgba(255,255,255,.92)!important;color:#8a1020!important;border:1px solid #eee}
.chip.on,button.chip.on{background:#c8102e!important;border-color:#c8102e!important;color:#fff!important}
.toast{background:#1f1b17!important}
.dhead{background:#c8102e!important}
.xmas,.head .xmas,.pkick{color:#c8102e!important}
.head h2,h2,h3{color:#1f1b17}
.count{background:#fff!important}.count *{color:#1f1b17}.count .num,.count b,.count strong{color:#c8102e!important}
.count .box,.count .cd>div{background:#fff!important;border:1px solid #f3c9cd!important}
/* Dec 10c: clean category tiles (no muddy overlay), pure white boxes */
.cat{display:flex!important;flex-direction:column;align-items:stretch;background:#fff;border:1px solid #eee;border-radius:16px;overflow:hidden;box-shadow:0 4px 14px rgba(0,0,0,.05)}
.cat .c{border-radius:0!important;box-shadow:none!important;background:#fff!important;aspect-ratio:1/1!important}
.cat .c:after{display:none!important}
.cat .cn{grid-area:auto!important;position:static!important;align-self:auto!important;margin:8px 6px 0!important;color:#1f1b17!important;text-shadow:none!important;font-size:15px}
.cat small{position:static!important;display:block;margin:2px 6px 10px!important;background:none!important;color:#c8102e!important;font-weight:600;font-size:12.5px;padding:0!important;border:0!important}
@media (max-width:600px){.cat .cn{font-size:13px}.cat small{font-size:11.5px}}
.cta,.count{background:#fff!important;border-color:#eee!important}
.cta:after{display:none!important}
section,.trust,#reviews,#how,#contact{background-color:#fff}
.brand .lm{height:44px!important;width:44px!important;filter:drop-shadow(0 4px 8px rgba(200,16,46,.22))!important}
.brand b{font-family:"Playfair Display","CGBnSerif",Georgia,serif!important;color:#1f1b17!important;font-weight:700!important;letter-spacing:.2px}
.brand b em{font-style:italic;color:#c8102e;font-weight:600}
.brand small{color:#888!important;font-weight:400!important}
@media (max-width:520px){.brand .lm{height:36px!important;width:36px!important}}
@media (max-width:360px){.brand .lm{height:30px!important;width:30px!important}}
.tabbar{background:rgba(255,255,255,.98)!important}
.pvt .price s{display:inline!important;margin-left:8px!important;font-size:.62em}
.price s{color:#999!important}
/* ===== Dec 10d: big-shop layout (clean sans headings, see-all, uniform white cards) ===== */
.head{text-align:left!important;display:grid;grid-template-columns:1fr auto;align-items:end;column-gap:16px;margin:0 0 22px!important;padding-bottom:14px;border-bottom:1px solid #eee;max-width:none!important}
.head .xmas{display:none!important}
.head h2{grid-column:1;font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif!important;font-weight:700!important;font-size:clamp(21px,2.4vw,28px)!important;line-height:1.3;color:#1f1b17!important;margin:0!important}
#cats .head h2:after{display:none!important}
.head p{grid-column:1;margin:4px 0 0!important;font-size:14px!important;color:#777!important;font-weight:400!important;max-width:none!important}
.head .seeall{grid-column:2;grid-row:1/span 2;align-self:end;color:#c8102e;font-weight:600;font-size:14.5px;white-space:nowrap;padding:6px 0}
.head .seeall:hover{text-decoration:underline}
section.sec,#cats,#trees,#products,#reviews,#how,#contact{padding-top:44px!important;padding-bottom:44px!important}
@media (max-width:760px){section.sec,#cats,#trees,#products,#reviews,#how,#contact{padding-top:30px!important;padding-bottom:30px!important}.head{margin-bottom:16px!important;padding-bottom:10px}.head p{font-size:13px!important}}
/* cards */
.card{background:#fff!important;border:1px solid #eee!important;border-radius:14px!important;overflow:hidden!important;box-shadow:none!important;transition:box-shadow .25s,transform .25s}
.card:hover{box-shadow:0 12px 30px rgba(0,0,0,.08)!important;transform:translateY(-2px)}
.card .img{aspect-ratio:1/1!important;border-radius:0!important;background:#f6f6f6!important}
.card .body{padding:12px 12px 14px!important}
.card h3{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif!important;font-weight:600!important;font-size:15px!important;line-height:1.35!important;color:#1f1b17!important;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.7em}
.card .desc{display:none!important}
.card .price{font-family:"CGBn","Poppins",sans-serif!important;font-weight:700!important;color:#c8102e!important;font-size:16px}
.card .price.ask{font-size:13.5px!important;font-weight:600!important}
@media (max-width:600px){.card .body{padding:10px 9px 12px!important}.card h3{font-size:13.5px!important}.card .price{font-size:15px}}
.trees .card{border:1px solid #eee!important}
/* titles everywhere in one clean family */
.pvt h1,.pv h1,.pban h1,.cta h2,.count h2,footer h3,footer .fbrand{font-family:"CGBn","Poppins","Noto Sans Bengali",system-ui,sans-serif!important;font-weight:700!important;letter-spacing:0!important}
.pvt h1,.pv h1{font-size:clamp(24px,3vw,32px)!important;color:#1f1b17!important;line-height:1.25!important}
.cta .ph{font-family:"Poppins","CGBn",sans-serif!important;font-weight:700!important}
.trust{border-top:1px solid #eee;border-bottom:1px solid #eee}
.xmas,.pkick{display:none!important}
.hero .slide-grid h1,.hero .slide-grid h2{font-family:"Poppins","CGBn",system-ui,sans-serif!important;font-weight:700!important;letter-spacing:-.3px!important}
.brand b{font-family:"Playfair Display","CGBn",Georgia,serif!important}
/* ===== Dec 10e: Bata / Apex style (black text, red only for logo, sale & key buttons) ===== */
body{color:#111}
.menu a{color:#111!important;font-weight:500}
.menu a:hover{color:#c8102e!important}
.card .body{text-align:left}
.card h3{font-weight:500!important;color:#111!important;font-size:14.5px!important}
.card .price{color:#111!important;font-weight:700!important}
.card .price s{color:#999!important;font-weight:400}
.card .price:has(s){color:#c8102e!important}
.card .price.ask{color:#555!important;font-weight:500!important;font-size:13px!important}
.card .opts{color:#888!important;font-size:12px}
.card .order .btn,.trees .card .order .btn{background:#fff!important;color:#111!important;border:1px solid #111!important;box-shadow:none!important;border-radius:8px!important;font-weight:600}
.card .order .btn svg{color:currentColor}
.card .order .btn:hover,.trees .card .order .btn:hover{background:#111!important;color:#fff!important}
.badge.nw,.badge.bs{background:#111!important;color:#fff!important;border-radius:4px!important;font-weight:600;letter-spacing:.3px}
.badge.off,.badge.fd{background:#c8102e!important;color:#fff!important;border-radius:4px!important}
.size,.card .size{background:#fff!important;color:#111!important;border:0!important;border-radius:4px!important;font-weight:500}
.head h2{color:#111!important}
.head .seeall{color:#111!important;text-decoration:underline;text-underline-offset:4px}
.cat .cn{color:#111!important;font-weight:600!important}
.cat small{color:#777!important;font-weight:400!important}
.pvt .price,.pv .price{color:#111!important}
.pvt .price:has(s){color:#c8102e!important}
.badge.hl{background:#c8102e!important;color:#fff!important}
footer h3,footer .fbrand{color:#111!important}footer a{color:#333!important}
.trees .card .price.ask,.card .price.ask{color:#555!important}
.trees .card .price{color:#111!important}
.trust b,.trust h4,.trust strong,.trust .t b{color:#111!important}
.trust svg{color:#c8102e}
.pvt h1,.pv h1{color:#111!important}
/* Dec 10f: WhatsApp tab like other tabs (no red circle) */
.tabbar .tb-wa,.tabbar .tb-wa span{color:inherit!important}
.tabbar .tb-wa svg,.tb-wa .ic{background:none!important;box-shadow:none!important;padding:0!important;margin-top:0!important;width:24px!important;height:24px!important;color:inherit!important;border-radius:0!important}
.fab,.fab:hover{background:#111!important;color:#fff!important;box-shadow:0 8px 20px rgba(0,0,0,.2)!important}
/* Dec 10g: stylish wordmark, no tagline, plain language switch */
.brand .wm{display:flex;flex-direction:column;line-height:1}
.brand .wm b{font-family:"Poppins","CGBn",sans-serif!important;font-weight:700!important;font-size:19px!important;letter-spacing:3.5px!important;text-transform:uppercase;color:#111!important}
.brand .wm i{font-family:"Poppins","CGBn",sans-serif;font-style:normal;font-weight:500;font-size:10.5px;letter-spacing:7.4px;text-transform:uppercase;color:#c8102e;margin-top:5px}
@media (max-width:520px){.brand .wm b{font-size:16px!important;letter-spacing:2.6px!important}.brand .wm i{font-size:9px;letter-spacing:6px;margin-top:4px}}
@media (max-width:360px){.brand .wm b{font-size:14px!important;letter-spacing:2px!important}.brand .wm i{letter-spacing:4.6px}}
.brand small{display:none!important}
.lang{border:0!important;background:none!important;color:#111!important;font-weight:600!important;padding:0 6px!important;text-decoration:underline;text-underline-offset:4px;font-size:13px!important}
.lang svg{display:none!important}
.cartbtn,.burger{border:0!important;background:none!important;color:#111!important}
/* phone banner: photo card on top, text below */
@media (max-width:760px){
.hero .slide-grid{display:flex!important;flex-direction:column!important;aspect-ratio:auto!important;min-height:0!important;padding:14px 0 34px!important}
.hero .slide-grid .pic{position:relative!important;inset:auto!important;width:100%!important;aspect-ratio:16/11!important;order:-1!important;border-radius:18px;overflow:hidden;margin:0 0 16px!important}
.hero .slide-grid .pic img{-webkit-mask-image:none!important;mask-image:none!important;object-position:center!important}
.hero .slide-grid>div:first-child{max-width:100%!important;text-align:left}
.hero .slide-grid h1,.hero .slide-grid h2{font-size:28px!important;line-height:1.1!important}
.hero .slide-grid p{display:block!important;font-size:14px!important;margin:8px 0 0!important}
.hero .pill{margin-top:12px!important}
.hero .slide-grid .btns{margin-top:14px!important;gap:10px!important}
.hero .slide-grid .btns .btn-gold{background:#c8102e!important;color:#fff!important;border:0!important;border-radius:10px!important;padding:11px 18px!important}
.hero .dots{bottom:10px!important}
.hero .arrow{display:none!important}
}
/* categories: round photos like big shops */
.cat{background:none!important;border:0!important;box-shadow:none!important;border-radius:0!important;overflow:visible!important;align-items:center!important}
.cat .c{aspect-ratio:1/1!important;width:100%;max-width:150px;border-radius:50%!important;margin:0 auto!important;box-shadow:0 0 0 1px #eee,0 6px 16px rgba(0,0,0,.08)!important;overflow:hidden}
.cat:hover .c{box-shadow:0 0 0 2px #c8102e,0 6px 16px rgba(0,0,0,.1)!important}
.cat .cn{text-align:center!important;margin:10px 2px 0!important;font-size:14.5px}
.cat small{text-align:center;margin:2px 0 0!important}
@media (max-width:600px){.cat .c{max-width:96px}.cat .cn{font-size:13px}}
/* ===== Dec 10h: PREMIUM LUXURY pass ===== */
.card{border:0!important;border-radius:0!important;background:transparent!important}
.card:hover{box-shadow:none!important;transform:none}
.card .img{aspect-ratio:4/5!important;border-radius:6px!important;background:#f4f4f4!important}
.card .img img{width:100%;height:100%;object-fit:cover!important;transition:transform .8s cubic-bezier(.2,.7,.2,1)}
.card:hover .img img{transform:scale(1.04)}
.card .body{padding:12px 2px 6px!important;cursor:pointer}
.card .order{display:none!important}
.card h3{font-size:14.5px!important;font-weight:500!important;min-height:0}
.card .price{font-size:15px!important;margin-top:2px}
.card .opts,.card .lowq,.card .rc{font-size:12px!important;color:#888!important}
.badge{font-size:10.5px!important;letter-spacing:0!important;text-transform:uppercase;padding:4px 8px!important}
.size,.card .size{font-size:11px!important;padding:3px 8px!important}
.wish{background:rgba(255,255,255,.9)!important;box-shadow:none!important}
.grid,#pgrid,#tgrid{gap:34px 20px!important}
@media (max-width:600px){.grid,#pgrid,#tgrid{gap:22px 12px!important}.card h3{font-size:13.5px!important}}
.pvmain{border-radius:8px!important;box-shadow:none!important;background:#f4f4f4!important}
.pvmain img{aspect-ratio:4/5!important;object-fit:cover!important}
.pvthumbs img,.pthumbs img{object-fit:cover}
/* calmer trust row */
.trust .ic,.trust i,.trust svg{border:0!important;background:none!important;box-shadow:none!important}
.trust b,.trust h4,.trust strong{font-weight:600!important;font-size:14px!important}
/* filter chips refined */
.chip,button.chip{border-radius:999px!important;border:1px solid #ddd!important;background:#fff!important;color:#111!important;font-weight:500}
.chip.on,button.chip.on{background:#111!important;border-color:#111!important;color:#fff!important}
.trees .card,#tgrid .card{border:0!important;background:transparent!important;box-shadow:none!important}
.trees .card .body{padding:12px 2px 6px!important}
.brand .wm i{letter-spacing:7.4px!important;font-size:10.5px!important;font-weight:600!important}
@media (max-width:520px){.brand .wm i{letter-spacing:6px!important;font-size:9px!important}}
@media (max-width:360px){.brand .wm i{letter-spacing:4.6px!important}}
/* Dec 10i: PC banner = full-width framed photo, neat borders */
@media (min-width:761px){
.hero{padding:22px 0 8px!important}
.hero .slide-grid{position:relative!important;min-height:480px!important;padding:0!important;border-radius:22px;overflow:hidden;border:1px solid #e9e9e9;box-shadow:0 0 0 6px #fff,0 0 0 7px #f1d3d7,0 18px 40px rgba(0,0,0,.06)}
.hero .slide-grid .pic{position:absolute!important;inset:0!important;width:100%!important;height:100%!important;margin:0!important}
.hero .slide-grid .pic img{width:100%!important;height:100%!important;object-fit:cover!important;object-position:70% 50%!important;-webkit-mask-image:none!important;mask-image:none!important}
.hero .slide-grid .pic:after{display:block!important;content:""!important;position:absolute;inset:0;background:linear-gradient(90deg,rgba(255,255,255,.97) 0%,rgba(255,255,255,.9) 32%,rgba(255,255,255,.35) 55%,rgba(255,255,255,0) 72%)!important}
.hero .slide-grid>div:first-child{position:relative!important;z-index:2!important;max-width:48%!important;padding:0 0 0 56px!important;align-self:center!important;margin:0!important}
.hero .dots{bottom:18px!important}
.hero .arrow{background:#fff!important;border:1px solid #e5e5e5!important}
}
/* neat borders */
.card .img{border:1px solid #ececec!important}
.cat .c{box-shadow:0 0 0 4px #fff,0 0 0 5px #ead0d3,0 8px 18px rgba(0,0,0,.07)!important}
.cat:hover .c{box-shadow:0 0 0 4px #fff,0 0 0 6px #c8102e,0 8px 18px rgba(0,0,0,.1)!important}
.pvmain{border:1px solid #ececec!important}
.trust .wrap{border:1px solid #eee;border-radius:16px}
.trust{border:0!important}
.cta{border:1px solid #eee!important;box-shadow:0 0 0 6px #fff,0 0 0 7px #f1d3d7!important}
@media (min-width:761px){
.hero .slide-grid>div:first-child{position:absolute!important;left:0!important;top:50%!important;transform:translateY(-50%)!important;max-width:520px!important;width:46%!important;padding:0 0 0 60px!important}
.hero .slide-grid .pic:after{background:linear-gradient(90deg,#fff 0%,rgba(255,255,255,.96) 36%,rgba(255,255,255,.55) 52%,rgba(255,255,255,0) 68%)!important}
.hero .slide-grid h1,.hero .slide-grid h2{font-size:clamp(40px,4.6vw,64px)!important}
}
/* Dec 10j: sliding banner + product photo arrows */
@keyframes cgInR{from{transform:translateX(70px);opacity:0}to{transform:none;opacity:1}}
@keyframes cgInL{from{transform:translateX(-70px);opacity:0}to{transform:none;opacity:1}}
.hero .slide.on.from-r .slide-grid{animation:cgInR .6s cubic-bezier(.2,.7,.2,1) both}
.hero .slide.on.from-l .slide-grid{animation:cgInL .6s cubic-bezier(.2,.7,.2,1) both}
.pvmain{position:relative}
.pva{position:absolute;top:50%;transform:translateY(-50%);z-index:3;width:42px;height:42px;border-radius:50%;background:rgba(255,255,255,.95);border:1px solid #e5e5e5;color:#111;font-size:28px;line-height:1;display:grid;place-items:center;box-shadow:0 4px 14px rgba(0,0,0,.12);cursor:pointer}
.pva:hover{background:#c8102e;color:#fff;border-color:#c8102e}
.pva.l{left:12px}.pva.r{right:12px}
#pimg.sl-r{animation:cgInR .45s cubic-bezier(.2,.7,.2,1) both}
#pimg.sl-l{animation:cgInL .45s cubic-bezier(.2,.7,.2,1) both}
@media (max-width:760px){
.hero{position:relative}
.hero .arrow{display:grid!important;place-items:center;position:absolute!important;top:calc(14px + (100vw - 40px) * 11 / 32)!important;transform:translateY(-50%);width:36px!important;height:36px!important;border-radius:50%;background:rgba(255,255,255,.95)!important;border:1px solid #e5e5e5!important;color:#111!important;z-index:5;box-shadow:0 4px 12px rgba(0,0,0,.12)}
.hero .arrow.l{left:28px!important;right:auto!important}.hero .arrow.r{right:28px!important;left:auto!important}
.pva{width:36px;height:36px;font-size:24px}
}
/* Dec 10k: square category photos (owner: 4 kona), centered count */
.cat .c,.cat .c img{border-radius:14px!important}
.cat .c{max-width:160px}
.cat .cn,.cat small{display:block!important;width:100%!important;text-align:center!important;justify-self:center!important;align-self:center!important;margin-left:0!important;margin-right:0!important}
/* Dec 10l: category row centred whatever the count (no big empty sides) */
.cats{display:flex!important;flex-wrap:wrap!important;justify-content:center!important;gap:26px 22px!important;overflow:visible!important}
.cats .cat{flex:0 0 calc((100% - 5 * 22px) / 6)!important;max-width:180px}
@media (max-width:760px){.cats{gap:18px 12px!important}.cats .cat{flex:0 0 calc((100% - 2 * 12px) / 3)!important}}
</style>
</head>
<body>
<?php $WAIC = '<svg class="ic" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2m0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2m4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.4a.5.5 0 0 0 0-.4l-.8-1.9c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 12 12 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7a2.8 2.8 0 0 0 1.8-1.3 2.3 2.3 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3"/></svg>';
$PHIC = '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>'; ?>
<?php if (defined('CG_DEMO')): ?><div style="background:#111;color:#fff;font-size:14px;text-align:center;padding:8px 12px"><?= bi('🔎 এটা ডেমো ভার্সন (দামগুলো নমুনা)। অর্ডার দিয়ে দেখুন, তারপর Admin প্যানেলও দেখুন।', '🔎 This is a demo (sample prices). Try an order, then look at the Admin panel.') ?> <a href="admin/" style="color:#ffffff;font-weight:700;text-decoration:underline">Admin →</a></div><?php endif; ?>
<header>
 <div class="wrap nav">
  <a class="brand" href="#top">
   <svg class="lm" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="16" fill="#c8102e"/><g transform="translate(12.5 7) scale(.61)"><path fill="#fff" d="M32 4l2.4 5.2 5.6.6-4.2 3.8 1.2 5.5L32 16.3l-5 2.8 1.2-5.5-4.2-3.8 5.6-.6z"/><path fill="#fff" d="M32 20L18 38h7L13 53h8L6 70h52L43 53h8L39 38h7z"/><rect x="28" y="70" width="8" height="8" rx="1.5" fill="#fff"/><circle cx="27" cy="45" r="2.4" fill="#c8102e"/><circle cx="38" cy="58" r="2.4" fill="#c8102e"/><circle cx="35" cy="33" r="2" fill="#c8102e"/></g></svg>

   <span class="wm"><?php $sw = explode(' ', $store, 2); ?><b><?= h($sw[0]) ?></b><?php if (!empty($sw[1])): ?><i><?= h($sw[1]) ?></i><?php endif; ?></span>
  </a>
  <nav class="menu" id="menu">
   <?= bi('হোম', 'Home', 'a', ' href="#top"') ?>
   <?= bi('Christmas Tree', 'Christmas Tree', 'a', ' href="#trees"') ?>
   <?= bi('প্রোডাক্ট', 'Products', 'a', ' href="#shop"') ?>
   <?php if ($on('cms_reviews')): ?><?= bi('রিভিউ', 'Reviews', 'a', ' href="#reviews"') ?><?php endif; ?>
   <?= bi('যোগাযোগ', 'Contact', 'a', ' href="#contact"') ?>
  </nav>
  <div style="display:flex;gap:8px;align-items:center">
   <a class="hbtn" href="https://wa.me/<?= h($wa) ?>" target="_blank" rel="noopener" data-contact><?= $WAIC ?><span>WhatsApp</span></a>
   <button class="lang" id="lang"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg><span id="langt">English</span></button>
   <button class="cartbtn" data-cart aria-label="Cart"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.6 12.4a2 2 0 0 0 2 1.6h8.1a2 2 0 0 0 2-1.5L22 8H6"/></svg><span class="cart-n">০</span></button>
   <button class="burger" id="burger" aria-label="Menu"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
  </div>
 </div>
</header>

<div class="hero" id="top">
 <canvas id="snow"></canvas>
 <div class="slides" id="slides">
  <?php if ($heroMain): ?>
  <div class="slide"><div class="wrap slide-banner">
   <h1 style="position:absolute;left:-9999px"><?= h($store) ?></h1>
   <picture><source media="(max-width:700px)" srcset="img/banner-s.webp"><img src="img/banner.webp" alt="<?= h($store) ?> banner" width="2048" height="758"></picture>
   <div class="bcap"><?= $T('cms_hero_caption', 'h2') ?><div class="btns"><a class="btn btn-gold" href="#products"><?= bi('কেনাকাটা শুরু করুন', 'Start shopping') ?></a><a class="btn btn-wa" href="https://wa.me/<?= h($wa) ?>" target="_blank" rel="noopener" data-contact>WhatsApp</a></div></div>
  </div></div>
  <?php endif; ?>
  <?php $bi = 0; foreach ($banners as $b): ?>
  <div class="slide"><div class="wrap slide-grid">
   <div>
    <?php if ($b['tag']): ?><?= bi($b['tag'], $b['tag_en'] ?: $b['tag'], 'span', ' class="tag"') ?><?php endif; ?>
    <?= bi($b['title'], $b['title_en'] ?: $b['title'], ($bi === 0 && !$heroMain) ? 'h1' : 'h2') ?>
    <span class="pill">Cash on Delivery</span><?php if ($b['subtitle']): ?><?= bi($b['subtitle'], $b['subtitle_en'] ?: $b['subtitle'], 'p') ?><?php endif; ?>
    <div class="btns"><?php if ($b['btn_text']): ?><a class="btn btn-gold" href="<?= h($b['btn_link'] ?: '#products') ?>"><?= bi($b['btn_text'], $b['btn_en'] ?: $b['btn_text']) ?> →</a><?php endif; ?><a class="btn btn-wa" href="https://wa.me/<?= h($wa) ?>" target="_blank" rel="noopener" data-contact><?= bi('WhatsApp এ অর্ডার', 'Order on WhatsApp') ?></a></div>
   </div>
   <div class="pic"><span class="ring"></span><img src="<?= h(img_url(thumb_path($b['img']))) ?>" srcset="<?= h(img_url(thumb_path($b['img']))) ?> 480w, <?= h(img_url($b['img'])) ?> 1000w" sizes="(max-width:760px) 60vw, 58vw" alt="<?= h($b['title']) ?>" width="400" height="500"<?= $bi++ ? ' loading="lazy"' : ' fetchpriority="high"' ?>><span class="note">💵<span><b>Cash on Delivery</b><?= bi('সারা দেশে ডেলিভারি', 'All over Bangladesh') ?></span></span></div>
  </div></div>
  <?php endforeach; ?>
 </div>
 <button class="arrow l" data-dir="-1" aria-label="Previous">‹</button>
 <button class="arrow r" data-dir="1" aria-label="Next">›</button>
 <div class="dots" id="dots"></div>
</div>
<?php if ($on('cms_cats') && $cats): ?>
<section id="cats">
 <div class="wrap">
  <div class="head"><span class="xmas">Shop by category</span><?= bi('কোনটা খুঁজছেন?', 'What are you looking for?', 'h2') ?></div>
  <div class="cats" style="--n:<?= min(8, max(3, count($cats))) ?>">
   <?php foreach ($cats as $c): $n = count(array_filter($list, fn($p) => $p['cat'] === $c['id'])); ?>
   <a class="cat" href="#shop/<?= h($c['id']) ?>"><div class="c"><img src="<?= h(img_url(thumb_path($c['img']))) ?>" alt="" loading="lazy" width="170" height="170"></div><span class="cn"><?= h($c['name']) ?></span><small><?= bi(bn_num($n) . 'টি আইটেম', $n . ' items') ?></small></a>
   <?php endforeach; ?>
  </div>
 </div>
</section>
<?php endif; ?>
<div class="trust"><div class="wrap">
 <div><span class="ti"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg></span><span><b>Cash on Delivery</b><small><?= bi('পণ্য হাতে পেয়ে টাকা', 'Pay when you receive') ?></small></span></div>
 <div><span class="ti"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 7h11v10H3zM14 10h4l3 3v4h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg></span><span><b>Fast Delivery</b><small><?= $T('delivery_time') ?></small></span></div>
 <div><span class="ti"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg></span><span><b>Premium Quality</b><small><?= bi('বাছাই করা সুন্দর জিনিস', 'Hand picked decorations') ?></small></span></div>
 <div><span class="ti"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5h16v11H8l-4 4z"/></svg></span><span><b>WhatsApp Support</b><small><?= bi('যেকোনো প্রশ্নে মেসেজ করুন', 'Message us any time') ?></small></span></div>
</div></div>
<svg class="hero-wave" viewBox="0 0 1440 40" preserveAspectRatio="none" style="background:var(--red2)"><path d="M0 40V18c180 18 360 22 540 10S900 0 1080 6s270 20 360 22v12z" fill="currentColor"/></svg>



<?php if ($on('cms_flash')): ?>
<section class="flash" id="flash" hidden>
 <div class="wrap">
  <div class="fh"><div><span class="xmas" style="color:#5a0a15;font-size:19px">Limited Offer</span><h2><?= bi('ফ্ল্যাশ সেল', 'Flash sale') ?> <?= bi('সীমিত সময়', 'Limited time', 'em') ?></h2></div><a class="btn btn-cart" href="#products"><?= bi('সব দেখুন', 'See all') ?></a></div>
  <div class="hscroll" id="fgrid"></div>
 </div>
</section>
<?php endif; ?>

<section class="trees" id="trees">
 <div class="wrap">
  <div class="head"><span class="xmas">Christmas trees</span><?= $T('cms_trees_title', 'h2') ?><?= $T('cms_trees_sub', 'p') ?><a class="seeall" href="#shop/tree"><?= bi('সব দেখুন', 'See all') ?> &rarr;</a></div>
  <div class="grid" id="tgrid"></div>
 </div>
</section>

<section id="products" style="padding-top:28px">
 <div class="wrap">
  <div class="head homehead"><span class="xmas">The Collection</span><?= $T('cms_products_title', 'h2') ?><?= $T('cms_products_sub', 'p') ?></div>
  <div class="phead" id="phead"></div>
  <div class="fbar">
      <div class="chips" id="chips"></div>
   <div class="ftools"><input id="q" type="search" placeholder="খুঁজুন..." data-en-ph="Search..." aria-label="Search"><select id="sort" aria-label="Sort"><option value="" data-en="Popular">জনপ্রিয়</option><option value="new" data-en="Newest">নতুন আগে</option><option value="lo" data-en="Price: low to high">দাম: কম থেকে বেশি</option><option value="hi" data-en="Price: high to low">দাম: বেশি থেকে কম</option></select></div>
  </div>
  <div class="grid" id="pgrid"></div>
 </div>
</section>

<section class="pview" id="pview">
 <div class="wrap">
  <nav class="crumb" id="pcrumb" aria-label="Breadcrumb"></nav>
  <div class="pv"><div class="pvimg"><div class="pvmain"><img id="pimg" alt="" width="800" height="800"><button class="wish pvwish" id="pvwish" data-wish="" aria-label="Wishlist"><svg viewBox="0 0 24 24" width="20" height="20"><path d="M12 21s-7.5-4.6-9.5-9.2C1 8.2 3.3 4.5 7 4.5c2 0 3.4 1.1 5 3 1.6-1.9 3-3 5-3 3.7 0 6 3.7 4.5 7.3C19.5 16.4 12 21 12 21z"/></svg></button></div><div class="thumbs" id="pthumbs"></div></div><div class="pvt" id="pt"></div></div>
  <div class="rel"><div class="head"><span class="xmas">You may also like</span><?= bi('আরও দেখুন', 'More to see', 'h2') ?></div><div class="grid" id="rgrid"></div></div>
 </div>
</section>


<?php if ($on('cms_countdown')): ?>
<section class="count">
 <div class="wrap">
  <span class="xmas" style="font-size:22px;color:var(--gold2)">Merry Christmas</span>
  <?= $T('cms_count_title', 'h2') ?>
  <div class="timer" id="timer"><div><b id="cd-d">00</b><?= bi('দিন', 'Days', 'small') ?></div><div><b id="cd-h">00</b><?= bi('ঘণ্টা', 'Hours', 'small') ?></div><div><b id="cd-m">00</b><?= bi('মিনিট', 'Minutes', 'small') ?></div><div><b id="cd-s">00</b><?= bi('সেকেন্ড', 'Seconds', 'small') ?></div></div>
  <?= $T('cms_count_text', 'p', ' style="margin-bottom:20px;opacity:.95"') ?>
  <a class="btn btn-gold" href="#products"><?= bi('এখনই অর্ডার করুন', 'Order now') ?></a>
 </div>
</section>
<?php endif; ?>

<?php if ($on('cms_reviews')): ?>
<section id="reviews">
 <div class="wrap">
  <?php if (!$allRev): ?><div class="revband"><div><span class="xmas" style="color:#5a0a15;font-size:17px">Happy customers</span><?= bi('কিনে কেমন লাগলো? জানিয়ে দিন', 'Bought from us? Tell others', 'h2') ?><?= bi('আপনার মতামত অন্যদের বেছে নিতে সাহায্য করে', 'Your words help others choose', 'p') ?></div><button class="btn" data-review="0">★ <?= bi('রিভিউ লিখুন', 'Write a review') ?></button></div>
  <?php else: ?><div class="head"><span class="xmas">Happy customers</span><?= bi('কাস্টমারদের মতামত', 'What customers say', 'h2') ?></div><?php endif; ?>
  <?php if ($allRev): ?><div class="rgrid">
   <?php foreach ($allRev as $r): ?><div class="rcard"><span class="stars"><?= str_repeat('★', $r['r']) ?><i><?= str_repeat('★', 5 - $r['r']) ?></i></span><p><?= nl2br(h($r['b'])) ?></p><b><?= h($r['n']) ?></b><br><small><?= h($r['p']) ?></small></div><?php endforeach; ?>
  </div><?php endif; ?>
  <?php if ($allRev): ?><p style="text-align:center;margin-top:24px"><button class="btn btn-cart" data-review="0">★ <?= bi('রিভিউ লিখুন', 'Write a review') ?></button></p><?php endif; ?>
 </div>
</section>
<?php endif; ?>

<?php if ($on('cms_steps')): ?>
<section id="how" style="padding-top:<?= $on('cms_reviews') ? '10px' : '64px' ?>">
 <div class="wrap">
  <div class="head"><span class="xmas">How it works</span><?= bi('কিভাবে অর্ডার করবেন', 'How to order', 'h2') ?></div>
  <div class="steps">
   <div class="step"><div class="n"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></div><?= bi('১. পছন্দ করুন', '1. Choose', 'h3') ?><?= bi('ওয়েবসাইট থেকে আপনার পছন্দের আইটেম দেখুন', 'Browse the items you like on the website', 'p') ?></div>
   <div class="step"><div class="n"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.6 12.4a2 2 0 0 0 2 1.6h8.1a2 2 0 0 0 2-1.5L22 8H6"/></svg></div><?= bi('২. কার্টে নিন', '2. Add to cart', 'h3') ?><?= bi('“কার্টে নিন” চাপুন, অথবা সরাসরি WhatsApp এ অর্ডার দিন', 'Tap “Add to cart”, or order straight on WhatsApp', 'p') ?></div>
   <div class="step"><div class="n"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/><circle cx="12" cy="7" r="4"/></svg></div><?= bi('৩. ঠিকানা দিন', '3. Give your address', 'h3') ?><?= bi('নাম, মোবাইল নম্বর আর ঠিকানা লিখে অর্ডার কনফার্ম করুন', 'Write your name, mobile number and address to confirm', 'p') ?></div>
   <div class="step"><div class="n"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7h11v10H3zM14 10h4l3 3v4h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg></div><?= bi('৪. হাতে পান', '4. Receive it', 'h3') ?><?= bi('ফোনে কনফার্ম করে পৌঁছে দেব, টাকা দেবেন পণ্য হাতে পেয়ে', 'We confirm by phone and deliver. Pay when you get it', 'p') ?></div>
  </div>
 </div>
</section>
<?php endif; ?>

<section id="contact" style="padding-top:10px">
 <div class="wrap">
  <div class="cta">
   <div>
    <span class="xmas" style="font-size:20px">Call or WhatsApp</span>
    <?= $T('cms_contact_title', 'h2') ?>
    <?= $T('cms_contact_text', 'p') ?>
    <a class="ph" href="tel:<?= h($tel) ?>" data-contact><?= h($phone) ?></a>
    <div class="btns"><a class="btn btn-wa" href="https://wa.me/<?= h($wa) ?>?text=<?= rawurlencode('হ্যালো Christmas Gallery, Christmas এর জিনিস অর্ডার করতে চাই।') ?>" target="_blank" rel="noopener" data-contact><?= bi('WhatsApp এ মেসেজ', 'Message on WhatsApp') ?></a><a class="btn btn-gold" href="tel:<?= h($tel) ?>" data-contact><?= bi('কল করুন', 'Call us') ?></a></div>
   </div>
   <img src="img/p5-s.webp" alt="Santa Claus" loading="lazy" width="500" height="500">
  </div>
 </div>
</section>

<footer>
 <div class="wrap">
  <div class="fgrid">
   <div><div class="fbrand"><?= h($store) ?></div><?= $T('cms_footer', 'p') ?><div class="paychips"><span>Cash on Delivery</span><?php if ($pay['bkash']): ?><span>bKash</span><?php endif; ?><?php if ($pay['nagad']): ?><span>Nagad</span><?php endif; ?></div></div>
   <div><?= bi('লিংক', 'Links', 'h3') ?><?= bi('Christmas Tree', 'Christmas Tree', 'a', ' href="#trees"') ?><?= bi('প্রোডাক্ট', 'Products', 'a', ' href="#shop"') ?><?php if ($on('cms_steps')): ?><?= bi('কিভাবে অর্ডার', 'How to order', 'a', ' href="#how"') ?><?php endif; ?></div>
   <div><?= bi('যোগাযোগ', 'Contact', 'h3') ?><a href="tel:<?= h($tel) ?>" data-contact>📞 <?= h($phone) ?></a><a href="https://wa.me/<?= h($wa) ?>" target="_blank" rel="noopener" data-contact>💬 WhatsApp</a><?php if ($fb): ?><a href="<?= h($fb) ?>" target="_blank" rel="noopener">📘 Facebook</a><?php endif; ?><?php if ($email): ?><a href="mailto:<?= h($email) ?>">✉️ <?= h($email) ?></a><?php endif; ?><?php if ($addr): ?><span style="display:block;padding:3px 0">📍 <?= h($addr) ?></span><?php endif; ?></div>
  </div>
  <div class="copy">© <span id="yr">2026</span> <?= h($store) ?>. Merry Christmas! 🎄</div>
  <div class="sig"><?= bi('ডিজাইন ও ডেভেলপমেন্ট:', 'Designed & developed by') ?>
   <a href="https://www.linkedin.com/in/abid-islam-a926ab2b5/" target="_blank" rel="noopener author"><span class="sg-i sg-li"><svg width="9" height="9" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9.5h4V21H3zM9.5 9.5h3.8v1.6h.06c.53-1 1.83-2.06 3.77-2.06 4.03 0 4.77 2.65 4.77 6.1V21h-4v-5.1c0-1.22-.02-2.78-1.7-2.78-1.7 0-1.96 1.33-1.96 2.7V21h-4z"/></svg></span>Abid Islam</a>
   <a href="https://boostnixmedia.com/" target="_blank" rel="noopener"><span class="sg-i sg-bx">B</span>Boostnix Media</a></div>
 </div>
</footer>

<nav class="tabbar" aria-label="<?= $EN ? 'Shortcuts' : 'শর্টকাট' ?>">
 <a href="#top" data-tab="home"><svg viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg><?= bi('হোম', 'Home') ?></a>
 <a href="#shop" data-tab="shop"><svg viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/></svg><?= bi('শপ', 'Shop') ?></a>
 <a href="#wish" data-tab="wish"><svg viewBox="0 0 24 24"><path d="M12 20.5s-7.5-4.6-9.2-9C1.5 8 3.6 4.8 7 4.8c2 0 3.3 1 5 2.9 1.7-1.9 3-2.9 5-2.9 3.4 0 5.5 3.2 4.2 6.7-1.7 4.4-9.2 9-9.2 9z"/></svg><?= bi('পছন্দ', 'Wishlist') ?><i class="wish-n">০</i></a>
 <a href="#" data-cart data-tab="bag" onclick="return false"><svg viewBox="0 0 24 24"><path d="M5 8h14l-1.2 12.1a1 1 0 0 1-1 .9H7.2a1 1 0 0 1-1-.9z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/></svg><?= bi('ব্যাগ', 'Bag') ?><i class="cart-n">০</i></a>
 <a class="tb-wa" href="https://wa.me/<?= h($wa) ?>?text=<?= rawurlencode('হ্যালো, Christmas Gallery থেকে অর্ডার করতে চাই।') ?>" target="_blank" rel="noopener" data-contact><svg viewBox="0 0 24 24" class="f"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2m0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2m4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.4a.5.5 0 0 0 0-.4l-.8-1.9c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 12 12 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7a2.8 2.8 0 0 0 1.8-1.3 2.3 2.3 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3"/></svg><span>WhatsApp</span></a>
</nav>
<a class="fab" href="https://wa.me/<?= h($wa) ?>?text=<?= rawurlencode('হ্যালো, Christmas Gallery থেকে অর্ডার করতে চাই।') ?>" target="_blank" rel="noopener" aria-label="WhatsApp" data-contact><svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2m0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2m4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.4a.5.5 0 0 0 0-.4l-.8-1.9c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 12 12 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7a2.8 2.8 0 0 0 1.8-1.3 2.3 2.3 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3"/></svg></a>

<div class="drawer" id="drawer"><div class="dpanel" role="dialog" aria-modal="true" aria-labelledby="dtitle">
 <div class="dhead"><b id="dtitle">আপনার কার্ট</b><button data-close aria-label="Close">×</button></div>
 <div class="dstep" id="st-cart" style="display:flex;flex-direction:column;flex:1;min-height:0">
  <div class="dbody" id="citems"></div>
  <div class="dfoot" id="cfoot">
   <div class="freebar" id="freebar"></div>
   <div class="sumrow"><?= bi('প্রোডাক্টের দাম', 'Items total') ?><b id="c-sub2"></b></div>
   <button class="btn btn-gold" id="to-form"><?= bi('অর্ডার করতে এগিয়ে যান →', 'Proceed to order →') ?></button>
  </div>
 </div>
 <form class="dstep f" id="st-form" hidden style="flex:1;overflow:auto" novalidate>
  <div class="dbody" style="overflow:visible">
   <input class="hp" name="cg_trap_x7" tabindex="-1" autocomplete="off" aria-hidden="true">
   <label for="f-name"><?= bi('আপনার নাম *', 'Your name *') ?></label><input id="f-name" name="cname" required maxlength="80" autocomplete="name">
   <label for="f-phone"><?= bi('মোবাইল নম্বর *', 'Mobile number *') ?></label><input id="f-phone" name="phone" required inputmode="tel" maxlength="16" placeholder="01XXXXXXXXX" autocomplete="tel">
   <label for="f-addr"><?= bi('পুরো ঠিকানা *', 'Full address *') ?></label><textarea id="f-addr" name="address" required rows="3" maxlength="400" placeholder="বাসা, রোড, এলাকা, থানা, জেলা" data-en-ph="House, road, area, thana, district"></textarea>
   <label><?= bi('ডেলিভারি এলাকা', 'Delivery area') ?></label>
   <div class="areas"><label><input type="radio" name="area" value="dhaka" checked> <?= bi('ঢাকার ভিতরে', 'Inside Dhaka') ?> <span class="num" data-n="<?= $dd ?>"></span></label><label><input type="radio" name="area" value="outside"> <?= bi('ঢাকার বাইরে', 'Outside Dhaka') ?> <span class="num" data-n="<?= $do ?>"></span></label></div>
   <label><?= bi('পেমেন্ট পদ্ধতি', 'Payment method') ?></label>
   <div class="pays">
    <?php if ($pay['cod']): ?><label><input type="radio" name="pay" value="cod" checked> 💵 <?= bi('ক্যাশ অন ডেলিভারি (পণ্য হাতে পেয়ে টাকা)', 'Cash on delivery (pay when you get it)') ?></label><?php endif; ?>
    <?php if ($pay['bkash']): ?><label><input type="radio" name="pay" value="bkash" <?= $pay['cod'] ? '' : 'checked' ?>> 📱 bKash</label><?php endif; ?>
    <?php if ($pay['nagad']): ?><label><input type="radio" name="pay" value="nagad" <?= ($pay['cod'] || $pay['bkash']) ? '' : 'checked' ?>> 📱 Nagad</label><?php endif; ?>
   </div>
   <div class="paybox" id="paybox" hidden><div id="payno"></div><div style="margin-top:4px"><?= h($pay['note']) ?></div>
    <label for="f-trx"><?= bi('Transaction ID *', 'Transaction ID *') ?></label><input id="f-trx" name="trx" maxlength="40" autocomplete="off" placeholder="যেমন 8N7A6B5C4D" data-en-ph="e.g. 8N7A6B5C4D"></div>
   <label for="f-note"><?= bi('কিছু বলার থাকলে (ঐচ্ছিক)', 'Anything to tell us (optional)') ?></label><input id="f-note" name="note" maxlength="400" placeholder="যেমন: কোন রঙ/ডিজাইন চান" data-en-ph="e.g. colour or design you want">
  </div>
  <div class="dfoot">
   <div class="sumrow"><?= bi('প্রোডাক্টের দাম', 'Items total') ?><b id="c-sub"></b></div>
   <div class="sumrow"><?= bi('ডেলিভারি চার্জ', 'Delivery charge') ?><b id="c-del"></b></div>
   <div class="sumrow t"><?= bi('মোট', 'Total') ?><span id="c-tot"></span></div>
   <div class="err" id="cerr" role="alert"></div>
   <button type="submit" class="btn btn-cart" style="margin-top:4px" id="submitbtn"><?= defined('CG_STATIC') ? bi('WhatsApp এ অর্ডার পাঠান', 'Send order on WhatsApp') : bi('অর্ডার কনফার্ম করুন', 'Confirm order') ?></button>
   <button type="button" class="btn" id="to-cart" style="background:none;color:var(--muted);margin-top:4px"><?= bi('← কার্টে ফিরে যান', '← Back to cart') ?></button>
  </div>
 </form>
 <div class="dstep dbody" id="st-done" hidden>
  <div class="done"><div class="ok">✓</div><?php if (defined('CG_STATIC')): ?><?= bi('ধন্যবাদ! আর এক ধাপ বাকি', 'Thank you! One more step', 'h3') ?><?php else: ?><?= bi('ধন্যবাদ! অর্ডার পেয়েছি', 'Thank you! We got your order', 'h3') ?><?php endif; ?><div id="d-nobox"><?= bi('অর্ডার নম্বর', 'Order number', 'p') ?><div class="code" id="d-code"></div></div><p id="d-wahint" hidden style="color:var(--muted)"><?= bi('WhatsApp এ অর্ডারের মেসেজ তৈরি হয়ে আছে। নিচের বাটনে চাপুন, তারপর Send করুন। আমরা কল করে কনফার্ম করব।', 'Your order message is ready on WhatsApp. Tap the button below and press Send. We will call to confirm.') ?></p><p><?= bi('মোট:', 'Total:') ?> <b id="d-total"></b></p><?= bi('আমরা শীঘ্রই ফোন করে অর্ডার কনফার্ম করব। দ্রুত কনফার্ম করতে WhatsApp এও পাঠাতে পারেন।', 'We will call you soon to confirm. For a faster confirmation you can also send it on WhatsApp.', 'p') ?>
  <a class="btn btn-wa" id="d-wa" target="_blank" rel="noopener"><?= bi('WhatsApp এ অর্ডার পাঠান', 'Send order on WhatsApp') ?></a><button class="btn btn-gold" data-close><?= bi('আরও কেনাকাটা করুন', 'Continue shopping') ?></button></div>
 </div>
</div></div>
<div class="toast" id="toast" role="status"></div>
<div class="modal" id="modal"><div class="mbox" role="dialog" aria-modal="true" aria-label="Product"><button class="x" id="mx" aria-label="Close">×</button><div class="mi"><img id="mimg" alt=""><div class="thumbs" id="thumbs"></div></div><div class="mt" id="mt"></div></div></div>
<div class="modal" id="rmodal"><div class="mbox mform" role="dialog" aria-modal="true" aria-label="Review"><button class="x" data-rclose aria-label="Close">×</button>
 <form class="mt f" id="rform" novalidate>
  <?= bi('রিভিউ লিখুন', 'Write a review', 'h3') ?>
  <input class="hp" name="cg_trap_x7" tabindex="-1" autocomplete="off" aria-hidden="true">
  <label for="r-p"><?= bi('কোন প্রোডাক্ট', 'Which product') ?></label><select id="r-p" name="pid"></select>
  <label><?= bi('রেটিং', 'Rating') ?></label>
  <div class="rate"><?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" name="rating" id="rt<?= $i ?>" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>><label for="rt<?= $i ?>" title="<?= $i ?>">★</label><?php endfor; ?></div>
  <label for="r-n"><?= bi('আপনার নাম *', 'Your name *') ?></label><input id="r-n" name="rname" maxlength="60" required>
  <label for="r-ph"><?= bi('মোবাইল নম্বর (সাইটে দেখাবে না)', 'Mobile number (not shown)') ?></label><input id="r-ph" name="rphone" inputmode="tel" maxlength="16">
  <label for="r-b"><?= bi('আপনার মতামত *', 'Your review *') ?></label><textarea id="r-b" name="body" rows="3" maxlength="1000" required></textarea>
  <div class="err" id="rerr" role="alert"></div>
  <button class="btn btn-cart" type="submit"><?= bi('রিভিউ পাঠান', 'Send review') ?></button>
 </form></div></div>
<script>
var CFG = <?= $json ?>;
var DEMO = <?= defined('CG_DEMO') ? 'true' : 'false' ?>, STATIC = <?= defined('CG_STATIC') ? 'true' : 'false' ?>;
var WA = CFG.wa, PRODUCTS = CFG.items, TREES = CFG.trees, ALL = {};
PRODUCTS.concat(TREES).forEach(function(p){ALL[p.id]=p});
var LANG='bn';try{LANG=localStorage.getItem('cg_lang')||'bn'}catch(e){}
var qm=/[?&]lang=(en|bn)/.exec(location.search);if(qm)LANG=qm[1];
function L(b,e){var o=CFG.tx&&CFG.tx[b];if(o){e=o.e||e;b=o.b||b}return LANG==='en'?e:b}
var bn=function(n){return String(n).replace(/\d/g,function(d){return "০১২৩৪৫৬৭৮৯"[d]})};
function num(n){return LANG==='en'?String(n):bn(n)}
function tk(n){return '৳ '+num(Number(n).toLocaleString('en-IN'))}
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function en2(s){return String(s).replace(/[০-৯]/g,function(d){return "০১২৩৪৫৬৭৮৯".indexOf(d)})}
function px(ev,data,eid){try{if(window.fbq&&CFG.pixel){if(eid)fbq('track',ev,data||{},{eventID:eid});else fbq('track',ev,data||{})}}catch(e){}}
function uid(){return 'cg'+Date.now().toString(36)+Math.random().toString(36).slice(2,8)}

var WAIC='<svg class="ic" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2m0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2m4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.4a.5.5 0 0 0 0-.4l-.8-1.9c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 12 12 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7a2.8 2.8 0 0 0 1.8-1.3 2.3 2.3 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3"/></svg>';
var CARTIC='<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.6 12.4a2 2 0 0 0 2 1.6h8.1a2 2 0 0 0 2-1.5L22 8H6"/></svg>';
var PHIC='<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>';

/* ===== product helpers ===== */
function fmtDetails(t){/* Dec 10: "Label: value" lines -> spec table, "• x" lines -> feature list, blank line -> new block */var out='',rows=[],li=[];function flush(){if(rows.length)out+='<table class="spec">'+rows.join('')+'</table>';if(li.length)out+='<ul class="feat">'+li.join('')+'</ul>';rows=[];li=[]}
String(t).split(/\n/).forEach(function(l){l=l.trim();if(!l){flush();return}var m=l.match(/^[•\-\*]\s*(.+)$/);if(m){if(rows.length)flush();li.push('<li>'+esc(m[1])+'</li>');return}var k=l.match(/^([^:]{2,28}):\s*(.+)$/);if(k){if(li.length)flush();rows.push('<tr><th>'+esc(k[1])+'</th><td>'+esc(k[2])+'</td></tr>');return}flush();out+='<p class="dp">'+esc(l)+'</p>'});flush();return '<div class="details2">'+out+'</div>'}
function desc(p){return LANG==='en'&&p.desc_en?p.desc_en:p.desc}
function off(p){return p.price&&p.old>p.price?Math.round(100-p.price/p.old*100):0}
function pick(p){return p.sizes.length||p.colors.length}
function stars(r){r=Math.round(r);return '<span class="stars">'+'★'.repeat(r)+'<i>'+'★'.repeat(5-r)+'</i></span>'}
function priceHTML(p){return p.price?'<span class="price">'+tk(p.price)+(p.old>p.price?' <s>'+tk(p.old)+'</s>':'')+'</span>':'<span class="price ask">'+L('দাম জানতে মেসেজ করুন','Message us for price')+'</span>'}
function pcode(p){return 'CG-'+String(p.id).replace(/^cg/i,'').toUpperCase()}
function absu(u){try{return new URL(u,location.href).href}catch(e){return u}}
function plink(p){return absu('#product/'+p.id).replace(/#.*#/,'#')}
function waLink(p,q,s,c){/* Dec 4: plain Bangla, no emoji (emoji showed as broken boxes in some WhatsApp apps); photo link first for the preview */var T=function(n){return bn(Number(n).toLocaleString('en-IN'))};var t=absu(/(^|\/)img\/p\//.test(String(p.img))?String(p.img):String(p.img).replace(/\.webp$/i,'.jpg'))+"\n\nহ্যালো, Christmas Gallery থেকে এই প্রোডাক্টটা নিতে চাই।\n\nপ্রোডাক্ট: "+p.name+(p.size?" ("+p.size+")":"")+"\nকোড: "+pcode(p)+(s?"\nসাইজ: "+s:"")+(c?"\nকালার: "+c:"")+"\nপরিমাণ: "+bn(q)+"টি"+(p.price?"\nদাম: ৳"+T(p.price*q):"\nদামটা জানাবেন, প্লিজ।")+"\nলিংক: "+plink(p)+"\n\nআমার নাম:\nফোন নম্বর:\nঠিকানা:";return "https://wa.me/"+WA+"?text="+encodeURIComponent(t)}
function badges(p,tree){var o=off(p),b='',n=0;
 if(o){b+='<span class="badge off">-'+num(o)+'%</span>';n++}
 if(p.fd){b+='<span class="badge fd">'+L('ফ্রি ডেলিভারি','Free delivery')+'</span>';n++}
 (p.hl||[]).forEach(function(t){if(n<3){b+='<span class="badge hl">'+esc(t)+'</span>';n++}});
 if(!n){if(p.fl)b='<span class="badge">'+L('ফ্ল্যাশ সেল','Flash sale')+'</span>';else if(p.nw)b='<span class="badge nw">New</span>';else if(p.bs)b='<span class="badge bs">Best Seller</span>';else if(p.badge)b='<span class="badge'+(tree?' g':'')+'">'+esc(p.badge)+'</span>'}
 return b?'<div class="badges">'+b+'</div>':''}
function hlRow(p){var h=[];if(p.fd)h.push('<span class="hlc fd">🚚 '+L('এই প্রোডাক্টে ডেলিভারি চার্জ ফ্রি','Free delivery on this product')+'</span>');(p.hl||[]).forEach(function(t){h.push('<span class="hlc">✦ '+esc(t)+'</span>')});return h.length?'<div class="hlrow">'+h.join('')+'</div>':''}
function lowq(p){return p.stock&&p.qty!==null&&p.qty<10?'<span class="lowq">'+L('মাত্র '+num(p.qty)+'টি বাকি','Only '+p.qty+' left')+'</span>':''}
function buyBtns(p){
 var w='<a class="btn btn-wa btn-sq" target="_blank" rel="noopener" href="'+waLink(p,1)+'" aria-label="WhatsApp">'+WAIC+'</a>';
 if(!p.stock)return '<div class="order"><span class="btn btn-off">'+L('স্টক শেষ','Out of stock')+'</span>'+w+'</div>';
 if(!p.price)return '<div class="order"><a class="btn btn-wa" target="_blank" rel="noopener" href="'+waLink(p,1)+'">'+WAIC+' '+L('অর্ডার করুন','Order')+'</a></div>';
 if(pick(p))return '<div class="order"><button class="btn btn-cart" data-open="'+p.id+'">'+CARTIC+' '+L('বেছে নিন','Choose')+'</button>'+w+'</div>';
 return '<div class="order"><button class="btn btn-cart" data-add="'+p.id+'">'+CARTIC+' '+L('কার্টে নিন','Add to cart')+'</button>'+w+'</div>'}
function card(p,tree){
 var opt=[];if(p.sizes.length)opt.push(L(num(p.sizes.length)+'টি সাইজ',p.sizes.length+' sizes'));if(p.colors.length)opt.push(L(num(p.colors.length)+'টি কালার',p.colors.length+' colours'));
 return '<article class="card" data-id="'+p.id+'">'+
  '<div class="img '+(p.cls==='contain'?'contain ':'')+(p.cls&&p.cls!=='contain'?esc(p.cls):'')+'" data-open="'+p.id+'">'+wishBtn(p)+'<img src="'+esc(p.th||p.img)+'" alt="'+esc(p.name)+'" loading="lazy" width="600" height="600">'+
  badges(p,tree)+(p.size?'<span class="size">'+esc(p.size)+'</span>':'')+(!p.stock?'<span class="soldout">'+L('স্টক শেষ','Out of stock')+'</span>':'')+'</div>'+
  '<div class="body" data-open="'+p.id+'"><h3>'+esc(p.name)+'</h3>'+(p.rc?'<div class="rc">'+stars(p.rating)+' ('+num(p.rc)+')</div>':'')+'<p class="desc">'+esc(desc(p))+'</p>'+(opt.length?'<span class="opts">'+opt.join(' · ')+'</span>':'')+lowq(p)+
  '<div class="row">'+priceHTML(p)+'</div>'+
  buyBtns(p)+'</div></article>'}

/* ===== wishlist (saved in this browser) ===== */
var WISH=[],WMODE=false;try{WISH=JSON.parse(localStorage.getItem('cg_wish')||'[]').map(String)}catch(e){}
function isW(id){return WISH.indexOf(String(id))>-1}
function wishBtn(p){return '<button class="wish'+(isW(p.id)?' on':'')+'" data-wish="'+p.id+'" aria-label="'+L('পছন্দে রাখুন','Save to wishlist')+'"><svg viewBox="0 0 24 24" width="18" height="18"><path d="M12 21s-7.5-4.6-9.5-9.2C1 8.2 3.3 4.5 7 4.5c2 0 3.4 1.1 5 3 1.6-1.9 3-3 5-3 3.7 0 6 3.7 4.5 7.3C19.5 16.4 12 21 12 21z"/></svg></button>'}
function renderWishN(){document.querySelectorAll('.wish-n').forEach(function(e){e.textContent=num(WISH.length);e.style.display=WISH.length?'grid':'none'})}
function toggleWish(id){id=String(id);var i=WISH.indexOf(id);if(i>-1)WISH.splice(i,1);else WISH.push(id);try{localStorage.setItem('cg_wish',JSON.stringify(WISH))}catch(e){}
 document.querySelectorAll('[data-wish="'+id+'"]').forEach(function(b){b.classList.toggle('on',i<0)});renderWishN();if(WMODE)renderGrids()}

/* ===== pages: home, shop, product (hash routes) ===== */
var ROUTE='home',BASETITLE=document.title;
function renderPhead(n){var h=document.getElementById('phead');if(!h)return;if(ROUTE==='home'){h.innerHTML='';return}
 var ck=CFG.cats.find(function(k){return k.id===CAT}),t=WMODE?L('আমার পছন্দের তালিকা','My wishlist'):ck?ck.name:L('সব প্রোডাক্ট','All products');
 var bg=ck&&ck.img?ck.img:(TREES[0]&&TREES[0].img)||'';
 var sub=WMODE?L('আপনার ♡ দেওয়া প্রোডাক্টগুলো এখানে','Products you saved with ♡'):ck?L('Christmas Gallery-র বাছাই করা '+ck.name,'Handpicked '+ck.name+' from Christmas Gallery'):L('সব Christmas আইটেম এক জায়গায়','Every Christmas item in one place');
 h.innerHTML='<div class="pban"'+(bg?' style="--bg:url(\''+esc(bg)+'\')"':'')+'><div class="pbin"><nav class="crumb"><a href="#top">'+L('হোম','Home')+'</a><span>/</span>'+(WMODE||ck?'<a href="#shop">'+L('শপ','Shop')+'</a><span>/</span>':'')+'<b>'+esc(t)+'</b></nav><span class="pkick">'+(WMODE?'Wishlist':ck?'Shop by category':'The Collection')+'</span><h1>'+esc(t)+'</h1><p>'+esc(sub)+'</p><span class="pcount">'+L(num(n)+'টি প্রোডাক্ট',n+' products')+'</span></div></div>';
 h.classList.remove('anim');void h.offsetWidth;h.classList.add('anim')}
function route(){var h=decodeURIComponent(location.hash.replace(/^#\/?/,'')),m,prev=ROUTE;
 WMODE=false;
 if(h==='products'||h==='shop'){ROUTE='shop';CAT=''}
 else if(h==='trees'){ROUTE='shop';CAT=(TREES[0]&&TREES[0].cat)||''}
 else if((m=h.match(/^shop\/(.+)$/))){ROUTE='shop';CAT=m[1]}
 else if(h==='wish'){ROUTE='shop';CAT='';WMODE=true}
 else if((m=h.match(/^product\/(.+)$/))&&ALL[m[1]]){ROUTE='product'}
 else ROUTE='home';
 var b=document.body;b.classList.toggle('r-page',ROUTE!=='home');b.classList.toggle('r-shop',ROUTE==='shop');b.classList.toggle('r-product',ROUTE==='product');
 if(ROUTE==='product')showProduct(m[1]);else{MP=null;document.title=ROUTE==='shop'?(WMODE?L('পছন্দের তালিকা','Wishlist'):(CFG.cats.find(function(k){return k.id===CAT})||{name:L('শপ','Shop')}).name)+' | '+CFG.store:BASETITLE}
 if(ROUTE!=='home'||prev!=='home'){Q='';var qi=document.getElementById('q');if(qi)qi.value=''}
 if(ROUTE==='home')CAT='';
 renderChips();renderGrids();tabOn(ROUTE==='product'?'':WMODE?'wish':ROUTE==='shop'?'shop':(h===''||h==='top'?'home':''));
 document.getElementById('menu').classList.remove('open');
 if(ROUTE!=='home')window.scrollTo(0,0);
 else if(h&&h!=='top'){var el=document.getElementById(h);if(el&&prev!=='home'){var go=function(){el.scrollIntoView({behavior:'instant',block:'start'})};setTimeout(go,30);setTimeout(go,350)}}
 else if(prev!=='home'||h==='top')window.scrollTo(0,0)}
window.addEventListener('hashchange',route);

/* ===== listing, filters ===== */
var CAT='',Q='',SORT='';
function renderChips(){var c=document.getElementById('chips');if(!c)return;
 c.innerHTML='<button class="chip'+(CAT?'':' on')+'" data-chip="0">'+L('সব','All')+'</button>'+CFG.cats.map(function(k){return '<button class="chip'+(CAT===k.id?' on':'')+'" data-chip="'+k.id+'">'+esc(k.name)+'</button>'}).join('')}
function sortList(a){a=a.slice();
 if(SORT==='new')a.sort(function(x,y){return y.id-x.id});
 else if(SORT==='lo'||SORT==='hi')a.sort(function(x,y){if(!x.price)return 1;if(!y.price)return -1;return SORT==='lo'?x.price-y.price:y.price-x.price});
 else a.sort(function(x,y){return ((y.type==='tree')-(x.type==='tree'))||(y.ft-x.ft)||(y.bs-x.bs)});
 return a}
function renderGrids(){
 var q=Q.trim().toLowerCase(),filtered=!!(CAT||q);
 var src=(filtered||ROUTE!=='home')?TREES.concat(PRODUCTS):PRODUCTS;
 if(WMODE)src=PRODUCTS.concat(TREES);
 var list=src.filter(function(p){return (!WMODE||isW(p.id))&&(!CAT||p.cat===CAT)&&(!q||(p.name+' '+p.desc+' '+p.desc_en+' '+p.badge).toLowerCase().indexOf(q)>-1)});
 document.getElementById('pgrid').innerHTML=sortList(list).map(function(p){return card(p,p.type==='tree')}).join('')||'<div class="noitems">'+(WMODE?L('পছন্দের তালিকা খালি। প্রোডাক্টের ছবিতে ♡ চাপলে এখানে জমা থাকবে।','Your wishlist is empty. Tap ♡ on a product to save it.'):(!PRODUCTS.length&&!TREES.length?L('🎄 নতুন প্রোডাক্ট খুব শিগগিরই আসছে। দাম বা স্টক জানতে WhatsApp এ মেসেজ করুন।','🎄 New products are coming very soon. Message us on WhatsApp for price or stock.'):L('কিছু পাওয়া যায়নি। অন্য কিছু লিখে খুঁজুন।','Nothing found. Try another word.')))+'</div>';
 renderPhead(list.length);
 document.getElementById('tgrid').innerHTML=sortList(TREES).map(function(p){return card(p,true)}).join('');document.getElementById('trees').classList.toggle('nohas',!TREES.length);document.body.classList.toggle('noprod',!PRODUCTS.length&&!TREES.length);document.body.classList.toggle('notree',!TREES.length);
 document.getElementById('trees').style.display=TREES.length&&!filtered&&ROUTE==='home'?'':'none';
 var fs=document.getElementById('flash');if(fs){var fl=PRODUCTS.concat(TREES).filter(function(p){return p.fl&&p.price&&p.stock});fs.hidden=!fl.length;document.getElementById('fgrid').innerHTML=fl.map(function(p){return card(p,p.type==='tree')}).join('')}
}

/* ===== cart (saved in this browser) ===== */
var CART=[];try{CART=JSON.parse(localStorage.getItem('cg_cart')||'[]')}catch(e){}
CART=CART.filter(function(c){var p=ALL[c.id];return p&&p.price&&p.stock&&c.qty>0}).map(function(c){return {id:String(c.id),qty:+c.qty,s:c.s||'',c:c.c||''}});
function maxQ(p){return p.qty!==null?Math.max(1,Math.min(50,p.qty)):50}
function save(){try{localStorage.setItem('cg_cart',JSON.stringify(CART))}catch(e){}renderCart()}
function addCart(id,q,s,c){var p=ALL[id];s=s||'';c=c||'';var it=CART.find(function(x){return x.id==id&&x.s===s&&x.c===c});
 if(it)it.qty=Math.min(maxQ(p),it.qty+q);else CART.push({id:String(id),qty:Math.min(maxQ(p),q),s:s,c:c});save();toast(L('কার্টে যোগ হয়েছে ✓','Added to cart ✓'));
 px('AddToCart',{content_ids:[String(id)],content_name:p.name,content_type:'product',value:p.price*q,currency:'BDT'})}
function sub(){return CART.reduce(function(s,c){return s+ALL[c.id].price*c.qty},0)}
function delivery(){var s=sub();if(CFG.free>0&&s>=CFG.free)return 0;if(CART.some(function(c){return ALL[c.id]&&ALL[c.id].fd}))return 0;return area()==='outside'?CFG.do:CFG.dd}
function tabOn(k){document.querySelectorAll('.tabbar [data-tab]').forEach(function(a){a.classList.toggle('on',a.dataset.tab===k)})}
function renderCart(){renderWishN();
 var n=CART.reduce(function(s,c){return s+c.qty},0);
 document.querySelectorAll('.cart-n').forEach(function(e){e.textContent=num(n);e.style.display=n?'grid':'none'});
 var box=document.getElementById('citems');
 if(!CART.length){box.innerHTML='<div class="empty">🎄<p>'+L('কার্ট খালি','Your cart is empty')+'</p><a class="btn btn-gold" href="#products" data-close>'+L('প্রোডাক্ট দেখুন','See products')+'</a></div>';document.getElementById('cfoot').style.display='none';return}
 document.getElementById('cfoot').style.display='';
 box.innerHTML=CART.map(function(c,i){var p=ALL[c.id];var v=[c.s?L('সাইজ: ','Size: ')+esc(c.s):'',c.c?L('কালার: ','Colour: ')+esc(c.c):''].filter(Boolean).join(' · ');
  return '<div class="ci"><img src="'+esc(p.th||p.img)+'" alt=""><div><b>'+esc(p.name)+(p.size?' ('+esc(p.size)+')':'')+'</b>'+(v?'<div class="var">'+v+'</div>':'')+'<div class="cp">'+tk(p.price)+' × '+num(c.qty)+' = <strong>'+tk(p.price*c.qty)+'</strong></div><div class="qty sm"><button data-cq="-1" data-i="'+i+'">−</button><span>'+num(c.qty)+'</span><button data-cq="1" data-i="'+i+'">+</button></div></div><button class="rm" data-rm="'+i+'" aria-label="remove">×</button></div>'}).join('');
 calc()}
function area(){var r=document.querySelector('input[name=area]:checked');return r?r.value:'dhaka'}
function payv(){var r=document.querySelector('input[name=pay]:checked');return r?r.value:'cod'}
function calc(){var s=sub(),d=delivery();
 document.getElementById('c-sub').textContent=tk(s);document.getElementById('c-sub2').textContent=tk(s);
 document.getElementById('c-del').textContent=d?tk(d):L('ফ্রি','Free');document.getElementById('c-tot').textContent=tk(s+d);
 var fb=document.getElementById('freebar');fb.textContent=CFG.free>0?(s>=CFG.free?L('🎉 আপনার ডেলিভারি ফ্রি!','🎉 Your delivery is free!'):L('আরও '+tk(CFG.free-s)+' কিনলে ডেলিভারি ফ্রি','Buy '+tk(CFG.free-s)+' more for free delivery')):''}
function payUI(){var v=payv(),b=document.getElementById('paybox');b.hidden=v==='cod';
 if(v!=='cod'){var no=v==='bkash'?CFG.pay.bkash_no:CFG.pay.nagad_no;document.getElementById('payno').innerHTML=(v==='bkash'?'bKash':'Nagad')+' '+L('নম্বর','number')+': <b>'+esc(no||'-')+'</b> (Send Money)'}}
function openCart(step){document.getElementById('toast').classList.remove('on');document.getElementById('drawer').classList.add('open');document.body.style.overflow='hidden';showStep(step||'cart')}
function closeCart(){document.getElementById('drawer').classList.remove('open');document.body.style.overflow=''}
var STEP='cart';
function showStep(s){STEP=s;['cart','form','done'].forEach(function(k){document.getElementById('st-'+k).style.display=(k!==s)?'none':(k==='done'?'block':'flex');if(k==='form')document.getElementById('st-form').style.flexDirection='column'});
 document.getElementById('dtitle').textContent={cart:L('আপনার কার্ট','Your cart'),form:L('অর্ডার তথ্য','Order details'),done:L('অর্ডার সম্পন্ন','Order placed')}[s];if(s==='form'){calc();payUI()}}
var tt;function toast(m){var t=document.getElementById('toast');t.textContent=m;t.classList.add('on');clearTimeout(tt);tt=setTimeout(function(){t.classList.remove('on')},1800)}

/* ===== product view ===== */
var MP=null;
function openProduct(id){if(ALL[id])location.hash='product/'+id}
function showProduct(id){var p=ALL[id];if(!p)return false;MP={p:p,s:p.sizes[0]||'',c:p.colors[0]||'',q:1};renderModal();
 var imgs=[p.img].concat(p.gal||[]).filter(function(u,i,a){return a.indexOf(u)===i}),mi=document.getElementById('pimg');mi.src=imgs[0];mi.alt=p.name;
 var pm=document.querySelector('.pvmain');pm.querySelectorAll('.pva').forEach(function(b){b.remove()});if(imgs.length>1){pm.insertAdjacentHTML('beforeend','<button class="pva l" data-pv="-1" aria-label="'+L('আগের ছবি','Previous photo')+'">&#8249;</button><button class="pva r" data-pv="1" aria-label="'+L('পরের ছবি','Next photo')+'">&#8250;</button>')}
 document.getElementById('pthumbs').innerHTML=imgs.length>1?imgs.map(function(u,i){return '<img src="'+esc(u)+'" alt="" data-th="'+esc(u)+'"'+(i?'':' class="on"')+' width="70" height="70">'}).join(''):'';
 var wb=document.getElementById('pvwish');wb.dataset.wish=p.id;wb.classList.toggle('on',isW(p.id));
 var ck=CFG.cats.find(function(k){return k.id===p.cat});
 document.getElementById('pcrumb').innerHTML='<a href="#top">'+L('হোম','Home')+'</a><span>/</span><a href="#shop">'+L('শপ','Shop')+'</a>'+(ck?'<span>/</span><a href="#shop/'+esc(ck.id)+'">'+esc(ck.name)+'</a>':'')+'<span>/</span><b>'+esc(p.name)+'</b>';
 var all=PRODUCTS.concat(TREES),rel=all.filter(function(x){return x.id!==p.id&&x.cat===p.cat});rel=rel.concat(all.filter(function(x){return x.id!==p.id&&x.cat!==p.cat})).slice(0,4);
 document.getElementById('rgrid').innerHTML=rel.map(function(x){return card(x,x.type==='tree')}).join('');
 document.title=p.name+' | '+CFG.store;px('ViewContent',{content_ids:[String(p.id)],content_name:p.name,content_type:'product',value:p.price,currency:'BDT'});return true}
function renderModal(){if(!MP)return;var p=MP.p,o=off(p),mt=document.getElementById('pt');
 var h=(p.size?'<span class="ptag">'+esc(p.size)+'</span>':'')+'<h1 class="pvh">'+esc(p.name)+'</h1>'+'<div class="pcode">'+L('প্রোডাক্ট কোড','Product code')+': <b>'+pcode(p)+'</b></div>'+
  (p.rc?'<div class="rc">'+stars(p.rating)+' '+num(p.rating)+' ('+L(num(p.rc)+'টি রিভিউ',p.rc+' reviews')+')</div>':'')+
  '<div>'+priceHTML(p)+(o?' <span class="badge off" style="position:static;display:inline-block;margin-left:6px">-'+num(o)+'%</span>':'')+'</div>'+hlRow(p)+lowq(p)+
  '<p style="color:var(--muted)">'+esc(desc(p))+'</p>';
 if(p.sizes.length)h+='<div class="ml">'+L('সাইজ','Size')+'</div><div class="pick">'+p.sizes.map(function(s){return '<button data-ps="'+esc(s)+'" class="'+(s===MP.s?'on':'')+'">'+esc(s)+'</button>'}).join('')+'</div>';
 if(p.colors.length)h+='<div class="ml">'+L('কালার','Colour')+'</div><div class="pick">'+p.colors.map(function(c){return '<button data-pc="'+esc(c)+'" class="'+(c===MP.c?'on':'')+'">'+esc(c)+'</button>'}).join('')+'</div>';
 if(p.price&&p.stock)h+='<div class="qty" style="align-self:flex-start"><button data-mq="-1">−</button><span>'+num(MP.q)+'</span><button data-mq="1">+</button></div><div class="order"><button class="btn btn-cart" data-madd="0">'+CARTIC+' '+L('কার্টে নিন','Add to cart')+'</button><button class="btn btn-gold" data-madd="1">'+L('এখনই কিনুন','Buy now')+'</button></div>';
 else if(!p.stock)h+='<span class="btn btn-off">'+L('স্টক শেষ','Out of stock')+'</span>';
 h+='<div class="order"><a class="btn btn-wa" target="_blank" rel="noopener" href="'+waLink(p,MP.q,MP.s,MP.c)+'">'+WAIC+' '+L('WhatsApp এ অর্ডার','Order on WhatsApp')+'</a><a class="btn btn-call" href="tel:'+CFG.tel+'" aria-label="Call">'+PHIC+'</a></div>';
 if(p.details)h+='<div class="ml">'+L('বিস্তারিত','Details')+'</div>'+fmtDetails(p.details);
 h+='<div class="mrev"><div class="ml">'+L('রিভিউ','Reviews')+(p.rc?' ('+num(p.rc)+')':'')+'</div>'+(p.rv.length?p.rv.map(function(r){return '<div class="rv">'+stars(r.r)+' <b>'+esc(r.n)+'</b><div>'+esc(r.b)+'</div></div>'}).join(''):'<p style="color:var(--muted);font-size:14.5px">'+L('এখনো কোনো রিভিউ নেই।','No reviews yet.')+'</p>')+'<button class="linkbtn" data-review="'+p.id+'">'+L('রিভিউ লিখুন','Write a review')+'</button></div>';
 mt.innerHTML=h}
function closeModal(){document.getElementById('modal').classList.remove('open');MP=null}

/* ===== reviews ===== */
function openReview(pid){var s=document.getElementById('r-p');s.innerHTML=PRODUCTS.concat(TREES).map(function(p){return '<option value="'+p.id+'"'+(p.id==pid?' selected':'')+'>'+esc(p.name)+'</option>'}).join('');
 document.getElementById('rerr').textContent='';closeModal();document.getElementById('rmodal').classList.add('open')}
document.getElementById('rform').addEventListener('submit',function(e){e.preventDefault();var f=e.target,er=document.getElementById('rerr'),b=f.querySelector('button[type=submit]');
 if(!f.rname.value.trim()||!f.body.value.trim()){er.textContent=L('নাম আর মতামত লিখুন','Please write your name and review');return}
 var rp=ALL[f.pid.value];var d={pid:f.pid.value,product:rp?rp.name:'',name:f.rname.value,phone:en2(f.rphone.value),rating:+(f.querySelector('input[name=rating]:checked')||{value:5}).value,body:f.body.value,hp:f.cg_trap_x7.value};
 b.disabled=true;
 (STATIC?Promise.resolve(waReview(d)):DEMO?Promise.resolve({ok:true}):fetch('shop-api.php?a=review',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(d)}).then(function(r){return r.json()}))
 .then(function(r){if(!r.ok)throw new Error(r.error||r.msg);f.reset();document.getElementById('rmodal').classList.remove('open');toast(L('ধন্যবাদ! যাচাইয়ের পর রিভিউ সাইটে দেখাবে','Thank you! Your review will show after a check'))})
 .catch(function(x){er.textContent=(x&&x.message&&x.message!=='Failed to fetch')?x.message:L('পাঠানো যায়নি, আবার চেষ্টা করুন','Could not send, please try again')}).finally(function(){b.disabled=false})});

/* ===== clicks ===== */
document.addEventListener('click',function(e){
 var t=e.target;
 var wb=t.closest('[data-wish]');if(wb){e.preventDefault();toggleWish(wb.dataset.wish);return}
 var ch=t.closest('[data-chip]');if(ch){location.hash=ch.dataset.chip==='0'?'shop':'shop/'+ch.dataset.chip;return}
 var pv=t.closest('[data-pv]');if(pv){pvStep(+pv.dataset.pv);return}
 var th=t.closest('[data-th]');if(th){document.getElementById('pimg').src=th.dataset.th;document.querySelectorAll('#pthumbs img').forEach(function(i){i.classList.toggle('on',i===th)});return}
 var ps=t.closest('[data-ps]');if(ps){MP.s=ps.dataset.ps;renderModal();return}
 var pc=t.closest('[data-pc]');if(pc){MP.c=pc.dataset.pc;var gm=(MP.p.galc||[]).find(function(g){return g.c&&g.c.toLowerCase()===MP.c.toLowerCase()});if(gm){document.getElementById('pimg').src=gm.s;document.querySelectorAll('#pthumbs img').forEach(function(i){i.classList.toggle('on',i.dataset.th===gm.s)})}renderModal();return}
 var mq=t.closest('[data-mq]');if(mq){MP.q=Math.max(1,Math.min(maxQ(MP.p),MP.q+(+mq.dataset.mq)));renderModal();return}
 var ma=t.closest('[data-madd]');if(ma){addCart(MP.p.id,MP.q,MP.s,MP.c);if(ma.dataset.madd==='1'){openCart()}return}
 var rv=t.closest('[data-review]');if(rv){openReview(rv.dataset.review);return}
 if(t.closest('[data-rclose]')||t.id==='rmodal'){document.getElementById('rmodal').classList.remove('open');return}
 var q=t.closest('[data-q]');
 if(q){var c=q.closest('.card'),s=c.querySelector('.qty span'),p=ALL[c.dataset.id],n=(+c.dataset.qty||1)+(+q.dataset.q);n=Math.max(1,Math.min(maxQ(p),n));c.dataset.qty=n;s.textContent=num(n);var w=c.querySelector('.btn-wa');if(w)w.href=waLink(p,n);return}
 var a=t.closest('[data-add]');if(a){var c2=a.closest('[data-id]');addCart(a.dataset.add,+(c2&&c2.dataset.qty)||1);return}
 var cq=t.closest('[data-cq]');if(cq){var it=CART[+cq.dataset.i];it.qty=Math.max(1,Math.min(maxQ(ALL[it.id]),it.qty+(+cq.dataset.cq)));save();return}
 var rm=t.closest('[data-rm]');if(rm){CART.splice(+rm.dataset.rm,1);save();return}
 if(t.closest('[data-cart]')){openCart();return}
 if(t.closest('[data-close]')||t.id==='drawer'){closeCart();return}
 if(t.closest('#to-form')){showStep('form');px('InitiateCheckout',{value:sub(),currency:'BDT',num_items:CART.reduce(function(s,c){return s+c.qty},0),content_ids:CART.map(function(c){return String(c.id)})});return}
 if(t.closest('#to-cart')){showStep('cart');return}
 var o=t.closest('[data-open]');if(o){openProduct(o.dataset.open);return}
 if(t.id==='modal'||t.closest('#mx')){closeModal()}
 if(t.closest('.menu a')){document.getElementById('menu').classList.remove('open')}
 var lk=t.closest('a[href*="wa.me"],a[href^="tel:"]');if(lk)px('Contact');
});
document.addEventListener('change',function(e){if(e.target.name==='area')calc();if(e.target.name==='pay')payUI();if(e.target.id==='sort'){SORT=e.target.value;renderGrids()}});
document.getElementById('q').addEventListener('input',function(e){Q=e.target.value;renderGrids()});
document.addEventListener('keydown',function(e){if(e.key==='Escape'){closeModal();document.getElementById('rmodal').classList.remove('open');closeCart()}});
document.addEventListener('click',function(e){var a=e.target.closest('a[href="#top"]');if(a&&(location.hash==='#top'||location.hash==='')){e.preventDefault();if(location.hash==='#top')route();else location.hash='top'}});
document.getElementById('burger').onclick=function(){document.getElementById('menu').classList.toggle('open')};

/* ===== order ===== */
document.getElementById('st-form').addEventListener('submit',function(e){
 e.preventDefault();var f=e.target,btn=document.getElementById('submitbtn'),er=document.getElementById('cerr');er.textContent='';
 if(!CART.length){showStep('cart');return}
 if(!f.cname.value.trim()){er.textContent=L('আপনার নাম লিখুন','Please write your name');f.cname.focus();return}
 var ph=en2(f.phone.value).replace(/[^0-9]/g,'').replace(/^88/,'');
 if(!/^01[3-9]\d{8}$/.test(ph)){er.textContent=L('সঠিক ১১ সংখ্যার মোবাইল নম্বর দিন','Please give a correct 11 digit mobile number');f.phone.focus();return}
 if(f.address.value.trim().length<5){er.textContent=L('পুরো ঠিকানা লিখুন','Please write your full address');f.address.focus();return}
 var pay=payv();if(pay!=='cod'&&f.trx.value.trim().length<6){er.textContent=L('Transaction ID লিখুন','Please write the Transaction ID');f.trx.focus();return}
 var old=btn.innerHTML;btn.disabled=true;btn.textContent=L('পাঠানো হচ্ছে...','Sending...');
 var lines=CART.map(function(c){var p=ALL[c.id];return {id:p.id,name:p.name,size:p.size,v:[c.s,c.c].filter(Boolean).join(' / '),price:p.price,qty:c.qty}});
 var payload={name:f.cname.value,phone:ph,address:f.address.value,area:area()==='outside'?'out':'in',note:f.note.value,hp:f.cg_trap_x7.value,pay:pay,trx:f.trx.value,items:lines.map(function(i){return {id:i.id,q:i.qty,v:i.v}})};
 (STATIC?Promise.resolve({ok:1,no:'',total:sub()+delivery(),ship:delivery(),wa:1}):DEMO?demoOrder(payload):fetch('shop-api.php?a=order',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)}).then(function(r){return r.json()}))
 .then(function(r){
  if(!r.ok)throw new Error(r.error||'error');
  var T=function(n){return '৳'+bn(Number(n).toLocaleString('en-IN'))};var txt=lines.map(function(i,k){return bn(k+1)+'. '+i.name+(i.size?' ('+i.size+')':'')+(i.v?' ['+i.v+']':'')+'\n   কোড: '+pcode(i)+' | '+bn(i.qty)+'টি'+(i.price?' = '+T(i.price*i.qty):'')}).join('\n');
  var msg='হ্যালো, আমি Christmas Gallery ওয়েবসাইট থেকে অর্ডার করেছি।'+(r.no?'\nঅর্ডার নম্বর: '+r.no:'')+'\n\n'+txt+'\n\nডেলিভারি চার্জ: '+T(r.ship)+'\nমোট: '+T(r.total)+'\nপেমেন্ট: '+(pay==='cod'?'ক্যাশ অন ডেলিভারি':pay+' (TrxID '+f.trx.value+')')+'\n\nনাম: '+f.cname.value+'\nফোন: '+ph+'\nঠিকানা: '+f.address.value;
  document.getElementById('d-code').textContent=r.no;document.getElementById('d-total').textContent=tk(r.total);
  var wl='https://wa.me/'+WA+'?text='+encodeURIComponent(msg);document.getElementById('d-wa').href=wl;
  if(r.wa){document.getElementById('d-nobox').hidden=true;document.getElementById('d-wahint').hidden=false;try{window.open(wl,'_blank')}catch(e){}}
  px('Purchase',{value:r.total,currency:'BDT',content_type:'product',content_ids:lines.map(function(i){return String(i.id)}),num_items:lines.reduce(function(s,i){return s+i.qty},0)},r.no);
  CART=[];save();f.reset();showStep('done');
 }).catch(function(x){er.textContent=(x&&x.message&&x.message!=='Failed to fetch'&&x.message!=='error')?x.message:L('অর্ডার পাঠানো যায়নি। ইন্টারনেট চেক করে আবার চেষ্টা করুন, অথবা WhatsApp এ অর্ডার দিন।','Could not send the order. Check your internet and try again, or order on WhatsApp.')})
 .finally(function(){btn.disabled=false;btn.innerHTML=old;applyLang()});
});
function waReview(d){try{window.open('https://wa.me/'+WA+'?text='+encodeURIComponent('রিভিউ ('+d.product+')\n'+'★'.repeat(d.rating)+'\n'+d.body+'\n- '+d.name),'_blank')}catch(e){}return {ok:1}}
function demoOrder(d){var subtotal=d.items.reduce(function(s,i){return s+ALL[i.id].price*i.q},0),del=delivery();
 return Promise.resolve({ok:1,no:'CG-'+Math.random().toString(16).slice(2,8).toUpperCase(),total:subtotal+del,ship:del})}

/* ===== language ===== */
function applyLang(){
 document.documentElement.lang=LANG==='en'?'en':'bn';
 document.querySelectorAll('[data-en]').forEach(function(el){if(el.dataset.bn===undefined)el.dataset.bn=el.textContent;el.textContent=LANG==='en'?el.dataset.en:el.dataset.bn});
 document.querySelectorAll('[data-en-ph]').forEach(function(el){if(el.dataset.bnph===undefined)el.dataset.bnph=el.placeholder;el.placeholder=LANG==='en'?el.dataset.enPh:el.dataset.bnph});
 document.querySelectorAll('.num[data-n]').forEach(function(el){el.textContent=tk(el.dataset.n)});
 document.getElementById('langt').textContent=LANG==='en'?'বাংলা':'English';
}
function setLang(l){LANG=l;try{localStorage.setItem('cg_lang',l)}catch(e){}applyLang();renderChips();renderGrids();renderCart();if(ROUTE==='product'&&MP)showProduct(MP.p.id);if(document.getElementById('drawer').classList.contains('open'))showStep(STEP);if(MP)renderModal();cd&&cd()}
document.getElementById('lang').onclick=function(){setLang(LANG==='en'?'bn':'en')};

/* product photo left/right */
function pvStep(dir){var th=[].slice.call(document.querySelectorAll('#pthumbs img'));if(th.length<2)return;var k=th.findIndex(function(x){return x.classList.contains('on')});k=(k+dir+th.length)%th.length;var mi=document.getElementById('pimg');mi.src=th[k].dataset.th;th.forEach(function(x,j){x.classList.toggle('on',j===k)});mi.classList.remove('sl-l','sl-r');void mi.offsetWidth;mi.classList.add(dir>0?'sl-r':'sl-l')}
(function(){var x0=null;document.addEventListener('touchstart',function(e){if(e.target.closest&&e.target.closest('.pvmain'))x0=e.touches[0].clientX},{passive:true});document.addEventListener('touchend',function(e){if(x0===null)return;var dx=e.changedTouches[0].clientX-x0;if(Math.abs(dx)>40)pvStep(dx<0?1:-1);x0=null})})();
/* hero slider */
(function(){var s=document.querySelectorAll('.slide'),d=document.getElementById('dots'),i=0,t;
 if(!s.length)return;
 if(s.length<2){document.querySelectorAll('.arrow').forEach(function(a){a.style.display='none'})}
 s.forEach(function(_,k){var b=document.createElement('button');b.setAttribute('aria-label','Slide '+(k+1));b.onclick=function(){go(k)};d.appendChild(b)});
 if(s.length<2)d.style.display='none';
 function go(k){var dir=k<i?'from-l':'from-r';if(k===i)dir='';s.forEach(function(x){x.classList.remove('from-l','from-r')});s[i].classList.remove('on');d.children[i].classList.remove('on');i=(k+s.length)%s.length;s[i].classList.add('on');if(dir)s[i].classList.add(dir);d.children[i].classList.add('on');clearInterval(t);if(s.length>1)t=setInterval(function(){go(i+1)},5000)}
 document.querySelectorAll('.arrow').forEach(function(a){a.onclick=function(){go(i+(+a.dataset.dir))}});
 var x0=null,h=document.querySelector('.hero');h.addEventListener('touchstart',function(e){x0=e.touches[0].clientX},{passive:true});
 h.addEventListener('touchend',function(e){if(x0===null)return;var dx=e.changedTouches[0].clientX-x0;if(Math.abs(dx)>45)go(i+(dx<0?1:-1));x0=null});
 go(0);
 function fit(){var m=0;var w=document.getElementById('slides');w.style.minHeight='';s.forEach(function(x){x.style.display='block';x.style.position='absolute';x.style.visibility='hidden';x.style.width='100%';m=Math.max(m,x.offsetHeight);x.style.display='';x.style.position='';x.style.visibility='';x.style.width=''});w.style.minHeight=m+'px'}
 window.addEventListener('load',fit);window.addEventListener('resize',fit);document.getElementById('lang').addEventListener('click',function(){setTimeout(fit,50)})})();

/* countdown to 25 December */
var cd=null;
(function(){if(!document.getElementById('cd-d'))return;cd=function(){var now=new Date(),y=now.getFullYear(),end=new Date(y,11,25);if(now>=new Date(y,11,26))end=new Date(y+1,11,25);
 var ms=Math.max(0,end-now),d=Math.floor(ms/864e5),h=Math.floor(ms/36e5)%24,m=Math.floor(ms/6e4)%60,s=Math.floor(ms/1e3)%60;
 function p(n){return num(String(n).padStart(2,'0'))}
 document.getElementById('cd-d').textContent=p(d);document.getElementById('cd-h').textContent=p(h);document.getElementById('cd-m').textContent=p(m);document.getElementById('cd-s').textContent=p(s)};
 cd();setInterval(cd,1000)})();
document.getElementById('yr').textContent=new Date().getFullYear();

<?php if ($on('cms_snow')): ?>
/* light snowfall in hero */
(function(){var c=document.getElementById('snow'),x=c.getContext('2d'),f=[],W,H;
 if(window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
 function rs(){W=c.width=c.offsetWidth;H=c.height=c.offsetHeight}rs();addEventListener('resize',rs);
 var N=innerWidth<600?35:70;for(var k=0;k<N;k++)f.push({x:Math.random()*W,y:Math.random()*H,r:Math.random()*2.4+.8,v:Math.random()*.7+.3,w:Math.random()*.6-.3});
 (function loop(){x.clearRect(0,0,W,H);x.fillStyle='rgba(255,255,255,.85)';f.forEach(function(p){p.y+=p.v;p.x+=p.w;if(p.y>H){p.y=-5;p.x=Math.random()*W}x.beginPath();x.arc(p.x,p.y,p.r,0,6.3);x.fill()});requestAnimationFrame(loop)})();})();
<?php endif; ?>

route();renderCart();applyLang();
</script>
</body>
</html>
