<?php
/* Writes dashboard settings into the public website: settings script, <head> tags, contact details,
   home banner, canonical address, sitemap/robots and the Google Merchant product feed. */
declare(strict_types=1);
if (!defined('CLA_API')) { http_response_code(403); exit; }

function web_root(): string { return dirname(__DIR__, 2); }

const DEFAULT_HERO = '<img class="hero-bg" src="assets/img/hero-banner.jpg" srcset="assets/img/hero-banner-sm.jpg 900w, assets/img/hero-banner.jpg 1774w" sizes="100vw" alt="Craftsman wearing a hand-stitched brown leather apron with brass hardware and tool pockets in a workshop" fetchpriority="high">';

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function tel(string $phone): string { $d = preg_replace('/[^\d+]/', '', $phone); if ($d !== '' && $d[0] !== '+') $d = (strlen($d) === 10 ? '+1' : '+') . $d; return $d; }
function maps_q(string $addr): string { return str_replace('%2C', ',', str_replace('%20', '+', rawurlencode($addr))); }

/** Everything that goes between <!-- cla:head --> markers on every public page. */
function head_block(array $s): string {
    $h = [];
    if ($s['gsc_code']) $h[] = '<meta name="google-site-verification" content="' . e($s['gsc_code']) . '">';
    if ($s['merchant_verify'] && $s['merchant_verify'] !== $s['gsc_code']) $h[] = '<meta name="google-site-verification" content="' . e($s['merchant_verify']) . '">';
    if ($s['bing_code']) $h[] = '<meta name="msvalidate.01" content="' . e($s['bing_code']) . '">';
    if ($s['gtm_id']) $h[] = "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . e($s['gtm_id']) . "');</script>";
    $gt = array_values(array_filter([$s['ga4_id'], $s['gads_id']]));
    if ($gt) $h[] = '<script async src="https://www.googletagmanager.com/gtag/js?id=' . e($gt[0]) . '"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag("js",new Date());' . implode('', array_map(fn($id) => 'gtag("config","' . e($id) . '");', $gt)) . '</script>';
    if ($s['meta_pixel']) $h[] = "<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','" . e($s['meta_pixel']) . "');fbq('track','PageView');</script>";
    return "<!-- cla:head -->" . ($h ? "\n" . implode("\n", $h) . "\n" : '') . "<!-- /cla:head -->";
}

function publish(): array {
    $s = settings();
    $root = web_root();
    $done = []; $fail = [];
    $ver = (string)time();

    // 1) settings script for the browser
    $js = "/* Written by the store dashboard. Do not edit by hand. */\nwindow.CLA_SITE = " . json_encode(public_settings(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ";\n";
    if (@file_put_contents("$root/assets/site-settings.js", $js) !== false) $done[] = 'settings'; else $fail[] = 'assets/site-settings.js';

    // values to swap: repo defaults and whatever was published last time → current values
    $prev = json_decode(setting('published_values') ?: '{}', true) ?: [];
    $cur = ['site' => site_url(), 'email' => $s['contact_email'], 'phone' => $s['contact_phone'], 'address' => $s['contact_address']];
    $swaps = [];
    foreach (['site' => DEFAULT_SITE_URL, 'email' => DEFAULT_CONTACT['email'], 'phone' => DEFAULT_CONTACT['phone'], 'address' => DEFAULT_CONTACT['address']] as $k => $def) {
        foreach (array_unique(array_filter([$def, $prev[$k] ?? ''])) as $old) {
            if ($old === $cur[$k] || $cur[$k] === '') continue;
            if ($k === 'phone') { $swaps[tel($old)] = tel($cur[$k]); $swaps[$old] = $cur[$k]; }
            elseif ($k === 'address') { $swaps[maps_q($old)] = maps_q($cur[$k]); $swaps[$old] = $cur[$k]; }
            else $swaps[$old] = $cur[$k];
        }
    }
    $social = $s['social_links'] ? explode("\n", $s['social_links']) : [];

    // 2) every public page
    foreach (array_merge(glob("$root/*.html"), glob("$root/blog-posts/*.html") ?: []) as $file) {
        $name = basename($file);
        $isPost = basename(dirname($file)) === 'blog-posts';
        $html = file_get_contents($file);
        if ($html === false) { $fail[] = $name; continue; }
        $orig = $html;
        if ($swaps) $html = strtr($html, $swaps);
        $html = preg_replace('#assets/(config|site-settings)\.js(\?v=\d+)?#', 'assets/$1.js?v=' . $ver, $html);
        if ($name !== 'admin.html') {
            if (strpos($html, 'assets/site-settings.js') === false) $html = preg_replace('#(<script src="assets/config\.js[^"]*" defer></script>)#', '$1' . "\n" . '<script src="assets/site-settings.js?v=' . $ver . '" defer></script>', $html, 1);
            $block = head_block($s);
            $html = strpos($html, '<!-- cla:head -->') !== false ? preg_replace('#<!-- cla:head -->.*?<!-- /cla:head -->#s', str_replace('$', '\$', $block), $html) : str_replace('</head>', $block . "\n</head>", $html);
            if ($s['social_image'] && $name !== 'product.html' && $name !== 'blog.html' && !$isPost) {
                $img = e(abs_url($s['social_image']));
                $html = preg_replace('#(<meta property="og:image" content=")[^"]*(")#', '${1}' . $img . '$2', $html);
                $html = preg_replace('#(<meta name="twitter:image" content=")[^"]*(")#', '${1}' . $img . '$2', $html);
            }
            // structured data: contact details and social profiles
            $html = preg_replace_callback('#<script type="application/ld\+json">(.*?)</script>#s', function ($m) use ($s, $social) {
                $d = json_decode($m[1], true);
                if (!is_array($d)) return $m[0];
                $walk = function (&$x) use (&$walk, $s, $social) {
                    if (!is_array($x)) return;
                    if (in_array($x['@type'] ?? '', ['Organization', 'OnlineStore'], true) && ($x['name'] ?? '') === 'Custom Leather Apron') {
                        if ($s['contact_email']) $x['email'] = $s['contact_email'];
                        if ($s['contact_phone']) $x['telephone'] = tel($s['contact_phone']);
                        if ($social) $x['sameAs'] = $social; else unset($x['sameAs']);
                        if (isset($x['contactPoint'][0])) {
                            if ($s['contact_email']) $x['contactPoint'][0]['email'] = $s['contact_email'];
                            if ($s['contact_phone']) $x['contactPoint'][0]['telephone'] = tel($s['contact_phone']);
                        }
                        if (preg_match('/^(.+?),\s*([^,]+?),\s*([A-Z]{2})\s+(\d{5}(?:-\d{4})?)(?:,\s*(USA|US|United States))?$/i', $s['contact_address'], $a))
                            $x['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $a[1], 'addressLocality' => $a[2], 'addressRegion' => strtoupper($a[3]), 'postalCode' => $a[4], 'addressCountry' => 'US'];
                    }
                    foreach ($x as &$v) $walk($v);
                };
                $walk($d);
                return '<script type="application/ld+json">' . json_encode($d, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
            }, $html);
        }
        if ($name === 'index.html') {
            $hero = DEFAULT_HERO;
            if ($s['banner_desktop'] || $s['banner_mobile']) {
                $d = e($s['banner_desktop'] ?: $s['banner_mobile']); $mb = e($s['banner_mobile'] ?: $s['banner_desktop']);
                $alt = e($s['banner_alt'] ?: 'Custom leather aprons by Custom Leather Apron');
                $hero = '<picture><source media="(max-width:700px)" srcset="' . $mb . '"><img class="hero-bg" src="' . $d . '" alt="' . $alt . '" fetchpriority="high"></picture>';
            } elseif ($s['banner_alt']) {
                $hero = preg_replace('/alt="[^"]*"/', 'alt="' . e($s['banner_alt']) . '"', DEFAULT_HERO);
            }
            $marked = '<!-- cla:hero -->' . $hero . '<!-- /cla:hero -->';
            if (strpos($html, '<!-- cla:hero -->') !== false) $html = preg_replace('#<!-- cla:hero -->.*?<!-- /cla:hero -->#s', str_replace('$', '\$', $marked), $html);
            else $html = preg_replace('#<img class="hero-bg"[^>]*>#', str_replace('$', '\$', $marked), $html, 1);
        }
        if ($html !== $orig) { if (@file_put_contents($file, $html) !== false) $done[] = $name; else $fail[] = $name; }
    }

    // 3) sitemap & robots
    foreach (['sitemap.xml', 'robots.txt'] as $f) {
        $p = "$root/$f";
        if (!is_file($p)) continue;
        $t = file_get_contents($p); $n = $swaps ? strtr($t, $swaps) : $t;
        if ($n !== $t && @file_put_contents($p, $n) === false) $fail[] = $f;
    }

    // 4) llms.txt — plain-text summary of the shop for AI assistants
    if (@file_put_contents("$root/llms.txt", llms_txt()) !== false) $done[] = 'llms'; else $fail[] = 'llms.txt';

    // 5) Google Merchant feed
    if (!is_dir("$root/feeds")) @mkdir("$root/feeds", 0755);
    if (@file_put_contents("$root/feeds/google-merchant.xml", merchant_feed()) !== false) $done[] = 'feed'; else $fail[] = 'feeds/google-merchant.xml';

    save_setting('published_values', json_encode($cur, JSON_UNESCAPED_SLASHES));
    save_setting('published_at', now());
    setting('__reset');
    return ['updated' => $done, 'failed' => $fail];
}

/** llms.txt (https://llmstxt.org): what the shop sells, prices, policies and contact, in plain Markdown. */
function llms_txt(): string {
    $s = settings(); $u = site_url();
    $name = $s['store_name'] ?: 'Custom Leather Apron';
    $o = "# $name\n\n> Handmade full-grain leather aprons for chefs, barbers, woodworkers, BBQ pitmasters and artists, with your logo, business name or initials engraved on the chest patch. Based in Rosamond, California. Free shipping on orders over \$99.\n\n";
    $o .= "## Products\n\n";
    foreach (CATALOG as $id => $p) {
        $colors = implode(', ', array_map(fn($c) => COLOR_NAMES[$c] ?? ucfirst($c), array_keys($p['photos'])));
        $price = $p['price'] === null ? 'price on request (custom quote)' : '$' . number_format((float)$p['price'], 2) . ' USD';
        $o .= "- [{$p['name']}]($u" . product_path($id) . "): $price. Colours: $colors. " . str_replace(' — ', ', ', $p['desc']) . "\n";
    }
    $o .= "\nEngraving of a name, logo or text adds \$15 per apron, and we email a proof for approval before engraving. Team and bulk orders get a quote: $u/contact\n\n";
    $o .= "## Policies\n\n- [Shipping]($u/shipping): free on orders over \$99; US standard \$10 under \$99, 3–7 business days after dispatch; ships worldwide (7–21 business days).\n";
    $o .= "- [Returns & refunds]($u/returns): 30-day returns on unused, non-personalized aprons; personalized aprons can't be returned unless damaged, defective or engraved incorrectly. 1-year craftsmanship warranty.\n";
    $o .= "- [Privacy]($u/privacy) · [Terms]($u/terms)\n\n";
    $o .= "## Pages\n\n- [Shop all aprons]($u/shop)\n- [Design your apron with AI]($u/design-ai)\n- [About us]($u/about)\n- [Contact]($u/contact)\n\n";
    $o .= "## Blog\n\n- [How to clean and care for a leather apron]($u/blog/leather-apron-care-guide)\n- [Leather vs canvas aprons: which should you choose?]($u/blog/leather-vs-canvas-aprons)\n- [How to choose the right leather apron for your trade]($u/blog/how-to-choose-a-leather-apron)\n- [Full-grain vs top-grain vs genuine leather]($u/blog/full-grain-vs-top-grain-vs-genuine-leather)\n- [What to look for in a barber apron]($u/blog/barber-apron-guide)\n- [Woodworking apron guide]($u/blog/woodworking-apron-guide)\n- [Custom logo leather aprons for businesses]($u/blog/custom-logo-aprons-for-business)\n- [Personalized leather apron gift ideas]($u/blog/personalized-leather-apron-gift-guide)\n- [BBQ apron guide: what a pitmaster apron needs]($u/blog/bbq-apron-guide)\n- [Leather aprons in the kitchen: a guide for cooks and chefs]($u/blog/leather-chef-apron-guide)\n- [Artist apron guide for painters and potters]($u/blog/artist-apron-guide)\n- [All articles]($u/blog)\n\n";
    $o .= "## Contact\n\n- Email: " . ($s['contact_email'] ?: DEFAULT_CONTACT['email']) . "\n- Phone: " . ($s['contact_phone'] ?: DEFAULT_CONTACT['phone']) . "\n- Address: " . ($s['contact_address'] ?: DEFAULT_CONTACT['address']) . "\n";
    foreach (preg_split('/\s+/', trim($s['social_links'] ?? '')) as $l) if ($l !== '') $o .= "- $l\n";
    return $o;
}

/** Products with a price, one item per colour, in Google Merchant RSS format. */
function merchant_feed(): string {
    $s = settings();
    $photos = json_decode($s['product_photos'] ?: '{}', true) ?: [];
    $x = fn($v) => htmlspecialchars((string)$v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $items = '';
    foreach (CATALOG as $id => $p) {
        if ($p['price'] === null) continue;
        $multi = count($p['photos']) > 1;
        foreach ($p['photos'] as $color => $img) {
            $own = $photos["$id:$color"] ?? $photos[$id] ?? '';
            $cname = COLOR_NAMES[$color] ?? ucfirst($color);
            $canvas = stripos($p['desc'], 'canvas') !== false;
            $extra = $canvas ? ' Optional engraving of your name or logo.' : ' Full-grain leather, solid brass hardware. Optional engraving of your name or logo on the chest patch.';
            $items .= "  <item>\n" .
                '    <g:id>' . $x($multi ? "$id-$color" : $id) . "</g:id>\n" .
                ($multi ? '    <g:item_group_id>' . $x($id) . "</g:item_group_id>\n" : '') .
                '    <title>' . $x($p['name'] . ($multi ? " — $cname" : '')) . "</title>\n" .
                '    <description>' . $x(str_replace(' — ', ', ', $p['desc']) . $extra) . "</description>\n" .
                '    <link>' . $x(site_url() . product_path($id, $multi ? $color : '')) . "</link>\n" .
                '    <g:image_link>' . $x(abs_url($own ?: $img)) . "</g:image_link>\n" .
                "    <g:availability>in_stock</g:availability>\n" .
                '    <g:price>' . number_format((float)$p['price'], 2, '.', '') . " USD</g:price>\n" .
                "    <g:condition>new</g:condition>\n" .
                '    <g:brand>' . $x($s['store_name'] ?: 'Custom Leather Apron') . "</g:brand>\n" .
                "    <g:identifier_exists>no</g:identifier_exists>\n" .
                "    <g:google_product_category>6764</g:google_product_category>\n" .
                '    <g:product_type>' . $x('Leather Aprons > ' . ucfirst($p['cat'])) . "</g:product_type>\n" .
                '    <g:color>' . $x($cname) . "</g:color>\n" .
                "    <g:material>" . ($canvas ? 'Waxed canvas/Leather' : 'Leather') . "</g:material>\n    <g:size>One size</g:size>\n    <g:age_group>adult</g:age_group>\n    <g:gender>unisex</g:gender>\n" .
                "    <g:shipping><g:country>US</g:country><g:service>Standard</g:service><g:price>0.00 USD</g:price><g:min_handling_time>1</g:min_handling_time><g:max_handling_time>5</g:max_handling_time><g:min_transit_time>3</g:min_transit_time><g:max_transit_time>7</g:max_transit_time></g:shipping>\n" .
                "  </item>\n";
        }
    }
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">' . "\n<channel>\n" .
        '  <title>' . $x($s['store_name'] ?: 'Custom Leather Apron') . "</title>\n  <link>" . $x(site_url()) . "</link>\n  <description>Full-grain leather aprons</description>\n" . $items . "</channel>\n</rss>\n";
}

/** Re-publish automatically after a fresh upload of the website files overwrote the published pages. */
function publish_if_needed(): void {
    $idx = web_root() . '/index.html';
    if (is_file($idx) && strpos((string)file_get_contents($idx), '<!-- cla:head -->') === false) publish();
}
