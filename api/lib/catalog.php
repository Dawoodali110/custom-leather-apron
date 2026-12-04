<?php
/* Product catalogue used for server-side pricing and the Google Merchant feed.
   Keep in sync with PRODUCTS in assets/site.js. */
declare(strict_types=1);
if (!defined('CLA_API')) { http_response_code(403); exit; }

const CATALOG = [
    'classic' => ['slug' => 'classic-leather-apron', 'name' => 'Classic Leather Apron', 'price' => 119, 'cat' => 'chef', 'desc' => 'A timeless full-grain leather bib with cross-back straps, brass buckles, a deep double front pocket, a towel ring and reinforced corners — built for chefs, makers and everyday professionals.', 'photos' => ['brown' => 'assets/img/product-classic-brown.webp', 'black' => 'assets/img/product-classic-black.webp', 'tan' => 'assets/img/product-classic-tan.webp', 'oxblood' => 'assets/img/product-classic-oxblood.webp', 'olive' => 'assets/img/product-classic-olive.webp']],
    'barber' => ['slug' => 'barber-leather-apron', 'name' => 'Barber Leather Apron', 'price' => 129, 'cat' => 'barber', 'desc' => 'Black full-grain leather with tan cross-back straps, slim clipper and trimmer sleeves, shear and comb pockets, and the embossed Barber patch.', 'photos' => ['black' => 'assets/img/product-barber.webp']],
    'workshop' => ['slug' => 'workshop-leather-apron', 'name' => 'Workshop Leather Apron', 'price' => 139, 'cat' => 'workshop', 'desc' => 'Waxed-canvas body with full-grain leather tool pockets, a hammer loop, pencil holder, towel ring and reinforced corners — made for woodworkers and makers.', 'photos' => ['black' => 'assets/img/product-workshop.webp']],
    'chefpro' => ['slug' => 'chef-pro-leather-apron', 'name' => 'Chef Pro Leather Apron', 'price' => 149, 'cat' => 'chef', 'desc' => 'Our heaviest full-bib chef apron: cross-back straps, deep utensil pockets, a knife sleeve, towel ring and the embossed Chef Collection patch.', 'photos' => ['brown' => 'assets/img/product-chefpro-brown.webp', 'black' => 'assets/img/product-chefpro-black.webp']],
    'artist' => ['slug' => 'artist-studio-leather-apron', 'name' => 'Artist Studio Leather Apron', 'price' => null, 'cat' => 'artist', 'desc' => 'Paint-friendly full-grain leather with wide brush pockets, a palette-knife slot, a towel ring and reinforced corners.', 'photos' => ['brown' => 'assets/img/product-artist.webp']],
    'bbq' => ['slug' => 'bbq-pitmaster-leather-apron', 'name' => 'BBQ Pitmaster Leather Apron', 'price' => null, 'cat' => 'bbq', 'desc' => 'Heat-resistant leather bib with tool pockets for spatula, fork, brush and thermometer, a sauce-bottle sleeve, towel and tong rings, and reinforced corners.', 'photos' => ['brown' => 'assets/img/product-bbq.webp']],
];

const CAT_SLUGS = ['chef' => 'leather-chef-aprons', 'barber' => 'leather-barber-aprons', 'workshop' => 'leather-workshop-aprons', 'artist' => 'leather-artist-aprons', 'bbq' => 'leather-bbq-aprons'];

/* Address of a product or collection page: /products/classic-leather-apron, /collections/leather-chef-aprons */
function product_path(string $id, string $color = ''): string { return '/products/' . (CATALOG[$id]['slug'] ?? $id) . ($color !== '' ? '?color=' . $color : ''); }
function collection_path(string $cat): string { return isset(CAT_SLUGS[$cat]) ? '/collections/' . CAT_SLUGS[$cat] : '/shop'; }

const COLOR_NAMES = ['brown' => 'Brown', 'black' => 'Black', 'tan' => 'Tan', 'cognac' => 'Cognac', 'chocolate' => 'Chocolate', 'olive' => 'Olive', 'oxblood' => 'Oxblood'];
