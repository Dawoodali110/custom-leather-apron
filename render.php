<?php
/* Server-side version of product.html?id=… and shop.html?cat=…
   Search engines and AI crawlers that don't run JavaScript get the right title, description,
   canonical, product text, price and structured data. Browsers get the same page; site.js then
   takes over as usual. Product data comes from api/lib/catalog.php and the copy in assets/site.js. */
declare(strict_types=1);
define('CLA_API', true);
require __DIR__ . '/api/lib/catalog.php';

const R_SITE = 'https://customleatherapron.us/';
const R_BRAND = 'Custom Leather Apron';

function r_e(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
function r_js_obj(string $js, string $name): array {
    return preg_match('/var ' . $name . ' = (\{.*?\});\n/', $js, $m) ? (json_decode($m[1], true) ?: []) : [];
}
function r_site(): string {
    // use the address saved in the dashboard if it has been published
    $f = __DIR__ . '/assets/site-settings.js';
    if (is_file($f) && preg_match('/"site":"(https?:[^"]+)"/', (string)file_get_contents($f), $m)) return rtrim(stripslashes($m[1]), '/') . '/';
    return R_SITE;
}
function r_set_head(string $html, string $title, string $desc, string $url, ?string $img = null): string {
    $t = r_e($title); $d = r_e($desc); $u = r_e($url);
    $html = preg_replace('#<title>.*?</title>#s', "<title>$t</title>", $html, 1);
    $html = preg_replace('#<link rel="canonical" href="[^"]*">#', '<link rel="canonical" href="' . $u . '">', $html, 1);
    foreach (['name="description"' => $d, 'property="og:title"' => $t, 'property="og:description"' => $d, 'property="og:url"' => $u,
              'name="twitter:title"' => $t, 'name="twitter:description"' => $d] as $attr => $val) {
        $html = preg_replace('#<meta ' . preg_quote($attr, '#') . ' content="[^"]*">#', '<meta ' . $attr . ' content="' . $val . '">', $html, 1);
    }
    if ($img) foreach (['property="og:image"', 'name="twitter:image"'] as $attr) {
        $html = preg_replace('#<meta ' . preg_quote($attr, '#') . ' content="[^"]*">#', '<meta ' . $attr . ' content="' . r_e($img) . '">', $html, 1);
    }
    return $html;
}
function r_fill(string $html, string $id, string $inner): string {
    return preg_replace_callback('#(<([a-z0-9]+)\b[^>]*\bid="' . preg_quote($id, '#') . '"[^>]*>)(</\2>)#', fn($m) => $m[1] . $inner . $m[3], $html, 1);
}
function r_brand(string $t): string { return mb_strlen($t . ' | ' . R_BRAND) <= 60 ? $t . ' | ' . R_BRAND : $t; }
function r_out(string $html, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-cache');
    echo $html;
    exit;
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$site = r_site();
$base = rtrim($site, '/');
function r_moved(string $to): void { header('Location: ' . $to, true, 301); exit; }
// Pages live at /products/<name> and /collections/<name>. Old addresses (/product?id=…, /shop?cat=…, and their .html forms) move there permanently.
if (preg_match('#^/products/([a-z0-9-]+)/?$#', $path, $m)) {
    $page = 'product';
    $_GET['id'] = array_flip(array_map(fn($v) => $v['slug'], CATALOG))[$m[1]] ?? '-';
} elseif (preg_match('#^/collections/([a-z0-9-]+)/?$#', $path, $m)) {
    $page = 'shop';
    $_GET['cat'] = array_flip(CAT_SLUGS)[$m[1]] ?? 'unknown';
} elseif (isset($_GET['id']) && preg_match('#^/product(\.html)?$#', $path)) {
    $id = preg_replace('/[^a-z0-9-]/', '', strtolower((string)$_GET['id']));
    $col = preg_replace('/[^a-z]/', '', (string)($_GET['color'] ?? ''));
    if (isset(CATALOG[$id])) r_moved($base . product_path($id, isset(CATALOG[$id]['photos'][$col]) && count(CATALOG[$id]['photos']) > 1 ? $col : ''));
    $page = 'product';
} elseif (preg_match('#^/shop(\.html)?$#', $path)) {
    $cat = preg_replace('/[^a-z]/', '', strtolower((string)($_GET['cat'] ?? '')));
    if ($cat !== '' && isset(CAT_SLUGS[$cat])) r_moved($base . collection_path($cat));
    if ($cat !== '' || str_ends_with($path, '.html')) r_moved($base . '/shop');
    $page = 'shop';
} else {
    $page = 'product';
}
$js = (string)@file_get_contents(__DIR__ . '/assets/site.js');

if ($page === 'shop') {
    $html = (string)file_get_contents(__DIR__ . '/shop.html');
    $cat = preg_replace('/[^a-z]/', '', strtolower((string)($_GET['cat'] ?? '')));
    $cc = r_js_obj($js, 'CAT_COPY');
    // structured data: what's listed on this page, and where it sits in the site
    $list = function (string $name, string $url, ?string $only) use ($site, $base): string {
        $items = []; $i = 0;
        foreach (CATALOG as $id => $p) {
            if ($only && $p['cat'] !== $only) continue;
            $items[] = ['@type' => 'ListItem', 'position' => ++$i, 'url' => $base . product_path($id), 'name' => $p['name']];
        }
        $ld = ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $name, 'url' => $url,
            'isPartOf' => ['@id' => $site . '#website'], 'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => count($items), 'itemListElement' => $items]];
        return '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . "</script>\n";
    };
    if ($cat === '' || $cat === 'all') r_out(str_replace('</head>', $list('Shop Leather Aprons', $site . 'shop', null) . '</head>', $html));
    if (!isset($cc[$cat])) r_out($html, 404);
    $c = $cc[$cat];
    $html = r_set_head($html, r_brand($c['title']), $c['meta'], $base . collection_path($cat));
    $crumbs = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $site],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Shop', 'item' => $site . 'shop'],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $c['h1'], 'item' => $base . collection_path($cat)]]];
    $crumbJson = json_encode($crumbs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    $html = preg_replace_callback('#<script type="application/ld\+json">\{"@context":\s*"https://schema.org",\s*"@type":\s*"BreadcrumbList".*?</script>#s',
        fn() => '<script type="application/ld+json">' . $crumbJson . '</script>', $html, 1);
    $html = str_replace('</head>', $list($c['h1'], $base . collection_path($cat), $cat) . '</head>', $html);
    $html = preg_replace('#(<h1 id="shop-h1"[^>]*>).*?(</h1>)#s', '$1' . r_e($c['h1']) . '$2', $html, 1);
    $html = preg_replace('#(<p id="shop-intro"[^>]*>).*?(</p>)#s', '$1' . r_e($c['intro']) . '$2', $html, 1);
    $html = preg_replace('#(<nav class="crumbs" id="shop-crumbs"[^>]*>).*?(</nav>)#s', '$1<a href="/">Home</a><span aria-hidden="true">›</span><a href="/shop">Shop</a><span aria-hidden="true">›</span><span id="shop-crumb" style="color:var(--ink)">' . r_e($c['h1']) . '</span>$2', $html, 1);
    $g = r_js_obj($js, 'CAT_GUIDE')[$cat] ?? null;
    if ($g) {
        $html = preg_replace('#(<h2 id="guide-title"[^>]*>).*?(</h2>)#s', '$1' . r_e($g['h2']) . '$2', $html, 1);
        $html = preg_replace_callback('#(<div class="guide-grid" id="shop-guide">).*?(</div>\s*</section>)#s', function ($m) use ($g) {
            $in = '';
            foreach ($g['items'] as $it) $in .= '<div><h3>' . r_e($it[0]) . '</h3><p>' . r_e($it[1]) . '</p></div>';
            return $m[1] . $in . $m[2];
        }, $html, 1);
    }
    $cards = '';
    foreach (CATALOG as $id => $p) {
        if ($p['cat'] !== $cat) continue;
        $img = reset($p['photos']);
        $cards .= '<a class="card" href="' . r_e(product_path($id)) . '"><img src="' . r_e($img) . '" alt="' . r_e($p['name']) . '" loading="lazy"><h3>' . r_e($p['name']) . '</h3><p>' .
            ($p['price'] === null ? 'Request a quote' : '$' . number_format((float)$p['price'], 2)) . '</p></a>';
    }
    $n = substr_count($cards, 'class="card"');
    $html = preg_replace('#(<span id="shown">)\d+(</span> <span id="shown-word">)aprons#', '${1}' . $n . '${2}' . ($n === 1 ? 'apron' : 'aprons'), $html, 1);
    r_out(r_fill($html, 'shop-grid', $cards));
}

/* ---------- product page ---------- */
$html = (string)file_get_contents(__DIR__ . '/product.html');
$id = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($_GET['id'] ?? '')));
if (!isset(CATALOG[$id])) {
    $html = str_replace('<meta name="robots" content="index, follow">', '<meta name="robots" content="noindex, follow">', $html);
    r_out($html, 404);
}
$p = CATALOG[$id];
$copy = r_js_obj($js, 'COPY')[$id] ?? [];
$colors = array_keys($p['photos']);
$multi = count($colors) > 1;
$color = in_array($_GET['color'] ?? '', $colors, true) ? $_GET['color'] : $colors[0];
$cname = COLOR_NAMES[$color] ?? ucfirst($color);
$photo = $p['photos'][$color];
$url = $base . product_path($id);
$vurl = $url . ($multi && isset($_GET['color']) ? '?color=' . $color : '');
$title = r_brand($copy['title'] ?? $p['name']);
$desc = $copy['meta'] ?? $p['desc'];
$canvas = stripos($p['desc'], 'canvas') !== false;

$html = r_set_head($html, $title, $desc, $url, $site . $photo);
$html = r_fill($html, 'p-crumb', r_e($p['name']));
$catName = (r_js_obj($js, 'CAT_COPY')[$p['cat']]['h1'] ?? 'Shop');
$html = str_replace('<a id="p-catcrumb" href="/shop"></a>', '<a id="p-catcrumb" href="' . r_e(collection_path($p['cat'])) . '">' . r_e($catName) . '</a>', $html);
$html = r_fill($html, 'p-name', r_e($p['name']));
$html = r_fill($html, 'p-price', $p['price'] === null ? 'Request a quote' : '$' . number_format((float)$p['price'], 2));
$html = r_fill($html, 'p-desc', r_e($copy['intro'] ?? $p['desc']));
$html = r_fill($html, 'p-color', r_e($cname));
$html = r_fill($html, 'p-main', '<img class="pdp-photo" src="' . r_e($photo) . '" alt="' . r_e($p['name'] . ' in ' . $cname) . '" fetchpriority="high">');
// start downloading the main photo straight away (it's the largest thing on the page)
$html = str_replace('<link rel="stylesheet"', '<link rel="preload" as="image" href="' . r_e($photo) . '" fetchpriority="high">' . "\n" . '<link rel="stylesheet"', $html);
// thumbnails, drawn the same way site.js draws them, so the gallery doesn't grow after the page appears
$views = [['Front view', '1', '50% 50%'], ['Logo patch detail', '2.3', '50% 20%'], ['Pocket detail', '1.9', '50% 55%'], ['Corner and stitching detail', '2.6', '12% 92%']];
$zoom = fn($v, $i) => '<button type="button" aria-label="' . $v[0] . '" data-view="' . $i . '" class="' . ($i === 0 ? 'on' : '') . '" style="overflow:hidden"><img src="' . r_e($photo) . '" alt="" style="width:100%;height:100%;object-fit:contain;transform:scale(' . $v[1] . ');transform-origin:' . $v[2] . '"></button>';
if ($multi) {
    $thumbs = '';
    foreach ($colors as $c) $thumbs .= '<button type="button" aria-label="' . r_e(COLOR_NAMES[$c] ?? $c) . ' apron" data-thumbcolor="' . r_e($c) . '" class="' . ($c === $color ? 'on' : '') . '" style="overflow:hidden"><img src="' . r_e($p['photos'][$c]) . '" alt="" style="width:100%;height:100%;object-fit:contain"></button>';
    if (count($colors) <= 3) $thumbs .= $zoom($views[1], 1) . $zoom($views[2], 2);
} else {
    $thumbs = implode('', array_map($zoom, $views, array_keys($views)));
}
$html = r_fill($html, 'p-thumbs', $thumbs);

$long = '<h2 class="p-h2">About the ' . r_e($p['name']) . '</h2>';
foreach ($copy['long'] ?? [$p['desc']] as $para) $long .= '<p>' . r_e($para) . '</p>';
if (!empty($copy['features'])) $long .= '<ul>' . implode('', array_map(fn($f) => '<li>' . r_e($f) . '</li>', $copy['features'])) . '</ul>';
if (!empty($copy['best'])) $long .= '<p><b>Best for:</b> ' . r_e($copy['best']) . '</p>';
$html = r_fill($html, 'p-long', $long);

$specs = preg_match('/var SPECS = (\[.*?\]);\n/', $js, $m) ? (json_decode($m[1], true) ?: []) : [];
$sp = '';
foreach ($specs as $r) {
    if ($canvas && $r[0] === 'Leather') $r = ['Materials', 'Waxed-canvas body with full-grain leather tool pockets'];
    $sp .= '<dt>' . r_e($r[0]) . '</dt><dd>' . r_e($r[1]) . '</dd>';
}
$sp .= '<dt>Colours</dt><dd>' . r_e(implode(', ', array_map(fn($c) => COLOR_NAMES[$c] ?? ucfirst($c), $colors))) . '</dd>';
$html = r_fill($html, 'p-specs', $sp);

// short, self-contained answers to the questions buyers ask (facts from the shipping, returns and product pages)
$nm = r_e($p['name']);
$faq = [
    ['Can I put my logo or name on the ' . $p['name'] . '?', 'Yes. We engrave your logo, business name, initials or a short message on the chest patch for $15 per apron, and we email you a proof to approve before anything is engraved.'],
    ['How long does the ' . $p['name'] . ' take to arrive?', 'Orders ship in 1–3 business days, or 3–5 business days for personalized aprons. US delivery then takes 3–7 business days, and shipping is free on orders over $99.'],
    ['Will it fit me?', 'Yes, for most adults. The apron has adjustable cross-back straps and comes in one size, so you can also order for a whole team without collecting sizes.'],
    ['Can I return it?', 'Unused, non-personalized aprons can be returned within 30 days. Personalized aprons can\'t be returned unless they arrive damaged, defective or engraved incorrectly. Every apron has a 1-year craftsmanship warranty.'],
    ['How do I look after it?', $canvas ? 'Brush off dust and wipe the canvas and leather with a damp cloth. Condition the leather pockets every few months so they stay supple.' : 'Wipe it with a damp cloth after use and condition the leather every few months. Full-grain leather softens and darkens with wear.'],
];
$fq = '<h2 class="p-h2">' . $nm . ' — Questions &amp; Answers</h2><div class="faq-list">';
foreach ($faq as $i => $q) $fq .= '<details class="pfaq"' . ($i < 2 ? ' open' : '') . '><summary>' . r_e($q[0]) . '</summary><p>' . r_e($q[1]) . '</p></details>';
$fq .= '</div><p class="rel-more">More answers on our <a href="/shipping">Shipping</a> and <a href="/returns">Returns</a> pages, or <a href="/contact">ask us directly</a>.</p>';
$html = r_fill($html, 'p-faq', $fq);

// links to the other aprons (same trade first)
$others = array_filter(CATALOG, fn($o, $k) => $k !== $id, ARRAY_FILTER_USE_BOTH);
uasort($others, fn($a, $b) => ($b['cat'] === $p['cat']) <=> ($a['cat'] === $p['cat']));
$rel = '<h2 class="p-h2">More Leather Aprons</h2><div class="rel-grid">';
foreach (array_slice($others, 0, 4, true) as $k => $o) {
    $rel .= '<a class="rel-card" href="' . r_e(product_path($k)) . '"><img src="' . r_e(reset($o['photos'])) . '" alt="' . r_e($o['name']) . '" loading="lazy" width="300" height="315"><span>' . r_e($o['name']) .
        '</span><b>' . ($o['price'] === null ? 'Request a quote' : '$' . number_format((float)$o['price'], 2)) . '</b></a>';
}
$rel .= '</div><p class="rel-more"><a href="' . r_e(collection_path($p['cat'])) . '">Shop all ' . r_e($p['cat'] === 'bbq' ? 'BBQ' : ucfirst($p['cat'])) . ' aprons</a> · <a href="/shop">Shop all leather aprons</a></p>';
$html = r_fill($html, 'p-related', $rel);

// structured data, the same as site.js writes (id ld-product, so the script replaces it rather than adding a second one)
$ld = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p['name'] . ($multi ? ' — ' . $cname : ''), 'description' => $desc,
    'sku' => $multi ? "$id-$color" : $id, 'brand' => ['@type' => 'Brand', 'name' => R_BRAND], 'category' => 'Aprons',
    'material' => $canvas ? 'Waxed canvas and full-grain leather' : 'Full-grain leather', 'color' => $cname,
    'url' => $multi ? "$url?color=$color" : $url, 'image' => [$site . $photo]];
if ($multi) $ld['inProductGroupWithID'] = $id;
if ($p['price'] !== null) $ld['offers'] = ['@type' => 'Offer', 'price' => number_format((float)$p['price'], 2, '.', ''), 'priceCurrency' => 'USD',
    'url' => $ld['url'], 'availability' => 'https://schema.org/InStock', 'itemCondition' => 'https://schema.org/NewCondition',
    'seller' => ['@type' => 'OnlineStore', '@id' => $site . '#organization', 'name' => R_BRAND],
    'shippingDetails' => ['@type' => 'OfferShippingDetails', 'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => $p['price'] >= 99 ? '0.00' : '10.00', 'currency' => 'USD'],
        'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'US'],
        'deliveryTime' => ['@type' => 'ShippingDeliveryTime', 'handlingTime' => ['@type' => 'QuantitativeValue', 'minValue' => 1, 'maxValue' => 5, 'unitCode' => 'DAY'],
            'transitTime' => ['@type' => 'QuantitativeValue', 'minValue' => 3, 'maxValue' => 7, 'unitCode' => 'DAY']]],
    'hasMerchantReturnPolicy' => ['@type' => 'MerchantReturnPolicy', 'applicableCountry' => 'US', 'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
        'merchantReturnDays' => 30, 'returnPolicyCountry' => 'US', 'returnMethod' => 'https://schema.org/ReturnByMail', 'returnFees' => 'https://schema.org/ReturnFeesCustomerResponsibility', 'url' => $site . 'returns']];
$crumbs = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $site],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Shop', 'item' => $site . 'shop'],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $catName, 'item' => $base . collection_path($p['cat'])],
    ['@type' => 'ListItem', 'position' => 4, 'name' => $p['name'], 'item' => $url]]];
$flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG;
$html = str_replace('</head>', ($p['price'] !== null ? '<script type="application/ld+json" id="ld-product">' . json_encode($ld, $flags) . "</script>\n" : '') .
    '<script type="application/ld+json" id="ld-crumbs">' . json_encode($crumbs, $flags) . "</script>\n</head>", $html);
r_out($html);
