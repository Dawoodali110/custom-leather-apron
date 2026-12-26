#!/usr/bin/env python3
"""Builds the blog: blog.html (the list) and blog-posts/<slug>.html (one page per article).

Pages are served at /blog and /blog/<slug> (see .htaccess). Run from the repo root:
    python3 tools/build_blog.py
To add an article, add an entry to POSTS and run the script again.
"""
import html, json, os, re

SITE = 'https://customleatherapron.us'
ORG = {'@type': 'Organization', '@id': SITE + '/#organization', 'name': 'Custom Leather Apron', 'url': SITE + '/'}
SEP = '<span aria-hidden="true">›</span>'

POSTS = [
  {
    'slug': 'leather-apron-care-guide',
    'title': 'How to Clean and Care for a Leather Apron',
    'seo_title': 'How to Clean & Care for a Leather Apron (Simple Guide)',
    'desc': 'Wipe it, dry it slowly, condition it every few months and never machine-wash it. A simple care routine that keeps a full-grain leather apron going for years.',
    'date': '2026-12-25', 'read': 6, 'tag': 'Care guide',
    'image': '/assets/img/step-2.jpg', 'image_alt': 'Full-grain leather hides in brown, black, olive and oxblood with a solid brass buckle',
    'sections': [
      ('why', 'Why a little care goes a long way', '''
<p>Full-grain leather is the outer layer of the hide, with the natural grain left on. It is tough, but it is still skin: dirt, grease, heat and repeated soaking slowly pull out the oils that keep it supple. A few minutes of care every week or two is what separates an apron that cracks in a year from one that softens, darkens and looks better the longer you wear it.</p>
<p>The good news is that leather needs far less attention than most people think. The routine below is all most aprons ever need.</p>'''),
      ('everyday', 'Everyday cleaning after a shift', '''
<ol>
<li><strong>Shake or brush off</strong> sawdust, hair clippings, flour or ash with a soft brush or dry cloth.</li>
<li><strong>Wipe with a damp cloth.</strong> Wring the cloth out well so it is damp, not wet, and wipe the whole panel with even strokes.</li>
<li><strong>Spot-clean grease or sauce</strong> with a few drops of mild soap or a leather cleaner (such as saddle soap) on a damp cloth. Work gently in small circles, then wipe the soap away with a clean damp cloth.</li>
<li><strong>Test first.</strong> Try any new cleaner on a hidden spot, like the back of a pocket, before using it on the front.</li>
</ol>'''),
      ('drying', 'Drying it the right way', '''
<p>How leather dries matters as much as how it is cleaned. Hang the apron on a wide hanger or a hook at room temperature and let it dry on its own, ideally overnight.</p>
<ul>
<li>Keep it away from radiators, heaters, ovens, hair dryers and strong direct sun. Fast heat makes leather stiff and can cause cracking.</li>
<li>Don't fold or roll a damp apron. Hang it flat so it keeps its shape.</li>
<li>If it got soaked, stuff the pockets with paper towel so they hold their shape while drying.</li>
</ul>'''),
      ('conditioning', 'Conditioning every few months', '''
<p>Conditioning puts back the oils that cleaning and daily wear remove. For most aprons, every few months is enough. Do it more often if you work around heat, live in a dry climate, or the leather starts to look pale, dry or feels stiff.</p>
<ol>
<li>Start with a clean, completely dry apron.</li>
<li>Apply a thin layer of a leather conditioner or leather balm with a soft cloth, working it in with small circles.</li>
<li>Let it soak in for 15–30 minutes (or as the product label says).</li>
<li>Buff off any excess with a clean, dry cloth so the surface isn't sticky.</li>
</ol>
<p>Conditioner usually darkens leather slightly at first. That's normal and evens out. Avoid cooking oils such as olive or vegetable oil: they can go rancid and leave the leather smelling and attracting dirt.</p>'''),
      ('stains', 'Dealing with common stains', '''
<ul>
<li><strong>Grease and oil:</strong> blot (don't rub) as soon as you can, then sprinkle a little cornstarch or talc on the spot, leave it overnight to draw the oil out, and brush it off.</li>
<li><strong>Water spots:</strong> dampen the whole panel evenly with a damp cloth and let it dry slowly, so it dries to one even colour instead of leaving a ring.</li>
<li><strong>Paint, ink or dye:</strong> act fast and blot. For anything that has set, ask a leather-care specialist rather than reaching for solvents.</li>
</ul>
<p>Never use bleach, alcohol wipes, acetone or strong household cleaners on leather. They strip the finish and dry it out.</p>'''),
      ('never', 'What never to do', '''
<ul>
<li>Don't put a leather apron in the washing machine or tumble dryer.</li>
<li>Don't soak it in water or leave it wet.</li>
<li>Don't dry it with direct heat.</li>
<li>Don't store it in a plastic bag. Leather needs to breathe.</li>
</ul>
<p>These are also the kinds of damage our <a href="/returns">1-year craftsmanship warranty</a> can't cover, so they are worth avoiding twice over.</p>'''),
      ('storage', 'Storage, straps and brass hardware', '''
<p>Between shifts, hang your apron somewhere cool, dry and airy. For longer storage, a breathable cotton bag keeps dust off.</p>
<p>Wipe straps the same way as the bib, since they collect the most sweat and skin oils. Solid brass hardware darkens naturally over time. If you prefer it bright, a little brass polish on a cloth works well; keep it off the leather around the buckle.</p>'''),
      ('patina', 'Patina is a feature, not a flaw', '''
<p>Over months of wear, full-grain leather softens, darkens and picks up small marks where you lean, reach and wipe your hands. This patina is what makes a well-used leather apron look like yours. Clean it, condition it, and let it age.</p>
<p>Looking for an apron that will age like this? Browse our <a href="/shop">full-grain leather aprons</a>, or see the <a href="/products/classic-leather-apron">Classic Leather Apron</a> in five colours.</p>'''),
    ],
    'faq': [
      ('Can I put a leather apron in the washing machine?', 'No. Machine washing and tumble drying soak and overheat the leather, which can make it stiff, shrink it or crack it. Wipe it with a damp cloth instead and let it air-dry.'),
      ('How often should I condition a leather apron?', 'Every few months is enough for most aprons. Condition more often if you work around heat, live in a dry climate, or the leather looks pale or feels stiff.'),
      ('What is the best way to dry a wet leather apron?', 'Hang it at room temperature, away from heaters and direct sun, and let it dry slowly overnight. Stuff the pockets with paper towel so they keep their shape.'),
    ],
  },
  {
    'slug': 'leather-vs-canvas-aprons',
    'title': 'Leather vs Canvas Aprons: Which Should You Choose?',
    'seo_title': 'Leather vs Canvas Aprons: Which Is Right for Your Work?',
    'desc': 'Leather lasts longer and handles heat, sparks and sharp tools better; canvas is lighter and machine-washable. A practical comparison to help you pick.',
    'date': '2026-12-25', 'read': 5, 'tag': 'Buying guide',
    'image': '/assets/img/tile-workshop.jpg', 'image_alt': 'Woodworker wearing a canvas and leather workshop apron with tool pockets',
    'sections': [
      ('short', 'The short answer', '''
<p>Choose <strong>leather</strong> if you want an apron that lasts for years, shrugs off sharp tools, hot splatter and sparks better than fabric, and looks better with age. Choose <strong>canvas</strong> if you want something light and cheap that you can throw in the washing machine. Many people end up with a mix of both, like our <a href="/products/workshop-leather-apron">Workshop apron</a>: a waxed-canvas body with full-grain leather tool pockets where the wear is heaviest.</p>'''),
      ('durability', 'Durability and protection', '''
<p>Full-grain leather is much more resistant to abrasion and punctures than cotton canvas. Chisels, shears, knives and screwdrivers in a leather pocket won't poke through the way they eventually do in fabric, and stray sparks or hot fat are less likely to burn straight through.</p>
<p>That said, a work apron is not certified protective equipment. If your job needs a welding apron or other rated gear, use it.</p>'''),
      ('comfort', 'Comfort and weight', '''
<p>Leather is heavier than canvas. A good leather apron puts that weight on your shoulders and back with cross-back straps instead of a single neck strap, so you don't end a long shift with a sore neck. Canvas is lighter and cooler, which some people prefer in very hot kitchens.</p>'''),
      ('cleaning', 'Cleaning and care', '''
<p>Canvas wins on easy cleaning: most canvas aprons can go in the washing machine. Leather can't, but it doesn't need to. A wipe with a damp cloth after a shift and a little conditioner every few months is enough (see our <a href="/blog/leather-apron-care-guide">leather apron care guide</a>). Grease and liquids tend to sit on the surface of leather long enough to be wiped away, instead of soaking straight in.</p>'''),
      ('aging', 'How they age', '''
<p>Canvas fades, frays at the seams and wears thin at the pockets. Leather softens and darkens into a patina that is unique to how you work. A leather apron that is cared for often looks better in year three than on day one.</p>'''),
      ('branding', 'Logos and personalization', '''
<p>Both can carry your name or logo, but they do it differently. Canvas is usually printed or embroidered. Leather can be engraved on a leather chest patch, which gives a clean, permanent mark that doesn't peel or fade in the wash, and looks premium on a team in a restaurant, barbershop or brewery.</p>'''),
      ('cost', 'Cost over time', '''
<p>A leather apron costs more up front. If a canvas apron needs replacing every year or two and a leather one lasts many years, the leather apron often ends up costing less per year of use, and you avoid the hassle of re-ordering and re-branding.</p>'''),
      ('compare', 'Side-by-side comparison', '''
<div class="policy-table-wrap"><table class="policy-table">
<thead><tr><th>&nbsp;</th><th>Leather</th><th>Canvas</th></tr></thead>
<tbody>
<tr><th>Lifespan</th><td>Many years with basic care</td><td>Often 1–2 years of daily use</td></tr>
<tr><th>Sharp tools &amp; sparks</th><td>Handles them better</td><td>Wears through faster</td></tr>
<tr><th>Weight</th><td>Heavier, best with cross-back straps</td><td>Light</td></tr>
<tr><th>Cleaning</th><td>Wipe clean, condition occasionally</td><td>Machine-washable</td></tr>
<tr><th>Ageing</th><td>Develops patina</td><td>Fades and frays</td></tr>
<tr><th>Logo</th><td>Engraved leather patch</td><td>Printed or embroidered</td></tr>
<tr><th>Price</th><td>Higher up front</td><td>Lower up front</td></tr>
</tbody></table></div>'''),
      ('which', 'Which one is right for you?', '''
<ul>
<li><strong>Chefs and BBQ cooks:</strong> leather for heat, splatter and a look that front-of-house guests notice. See <a href="/collections/leather-chef-aprons">leather chef aprons</a>.</li>
<li><strong>Barbers and stylists:</strong> leather keeps hair from sticking and holds shears and clippers safely. See the <a href="/products/barber-leather-apron">Barber Leather Apron</a>.</li>
<li><strong>Woodworkers and makers:</strong> leather or a canvas-and-leather mix for tool pockets that won't wear through. See <a href="/collections/leather-workshop-aprons">workshop aprons</a>.</li>
<li><strong>Light, occasional use:</strong> canvas is fine if you want the cheapest option.</li>
</ul>'''),
    ],
    'faq': [
      ('Is a leather apron better than a canvas apron?', 'For daily, heavy work, usually yes: leather lasts longer and handles sharp tools, heat and splatter better. Canvas is lighter, cheaper and machine-washable, which suits light or occasional use.'),
      ('Are leather aprons heavy?', 'They are heavier than canvas. Cross-back straps spread the weight across your shoulders and back, which makes a leather apron comfortable for a full shift.'),
      ('Can a leather apron be washed?', 'Not in a machine. Wipe it with a damp cloth, let it air-dry, and condition it every few months.'),
    ],
  },
  {
    'slug': 'how-to-choose-a-leather-apron',
    'title': 'How to Choose the Right Leather Apron for Your Trade',
    'seo_title': 'How to Choose a Leather Apron: Chef, Barber, Workshop & More',
    'desc': 'Leather type, straps, pockets, length and personalization: what to look for in a leather apron, with recommendations for chefs, barbers, woodworkers, BBQ cooks and artists.',
    'date': '2026-12-25', 'read': 6, 'tag': 'Buying guide',
    'image': '/assets/img/tile-chef.jpg', 'image_alt': 'Chef wearing a brown leather apron in a kitchen',
    'sections': [
      ('start', 'Start with what you do all day', '''
<p>The best apron is the one built around your work. Before looking at colours, think about what you carry, what you need protection from, and how long you wear it. A barber needs slim sleeves for clippers and a surface hair won't cling to; a woodworker needs deep pockets and a hammer loop; a chef needs a full bib and a towel within reach.</p>'''),
      ('features', 'Five things to compare', '''
<ol>
<li><strong>The leather.</strong> Full-grain leather keeps the strongest outer layer of the hide. It lasts longest and develops a patina. Lower grades are thinner and wear out faster.</li>
<li><strong>The straps.</strong> Cross-back straps spread the weight over your shoulders and back. A single neck strap is fine for short wear but tiring over a long shift.</li>
<li><strong>The pockets.</strong> Count what you actually carry. Too few pockets means tools in your back pocket; too many adds weight you don't need.</li>
<li><strong>The length.</strong> A full bib that reaches the knee protects clothes from splatter and dust; a shorter apron is lighter and easier to move in.</li>
<li><strong>The hardware and stitching.</strong> Solid brass buckles and rivets, and double stitching at stress points, are what keep straps and pocket corners from failing.</li>
</ol>'''),
      ('chef', 'Chefs and home cooks', '''
<p>Look for a full bib, a towel ring, and pockets for a thermometer, pen and tasting spoons. The <a href="/products/classic-leather-apron">Classic Leather Apron</a> is our everyday all-rounder in five colours; the <a href="/products/chef-pro-leather-apron">Chef Pro Leather Apron</a> is our heaviest full-bib chef apron for busy service. See all <a href="/collections/leather-chef-aprons">leather chef aprons</a>.</p>'''),
      ('barber', 'Barbers and stylists', '''
<p>You want slim sleeves that hold clippers and trimmers securely, shear and comb pockets, and leather that hair doesn't stick to. The <a href="/products/barber-leather-apron">Barber Leather Apron</a> is designed around exactly that.</p>'''),
      ('workshop', 'Woodworkers, carpenters and makers', '''
<p>Prioritise deep, reinforced tool pockets, a hammer loop, a pencil holder and rivets at the corners. The <a href="/products/workshop-leather-apron">Workshop Leather Apron</a> combines a waxed-canvas body with full-grain leather pockets where tools wear hardest. See <a href="/collections/leather-workshop-aprons">workshop aprons</a>.</p>'''),
      ('bbq', 'BBQ and grill cooks', '''
<p>Heat and splatter are the main concern, so go for a full leather bib, plus pockets sized for a spatula, tongs, brush and thermometer. Our <a href="/products/bbq-pitmaster-leather-apron">BBQ Pitmaster Leather Apron</a> is made to order; <a href="/contact">contact us</a> for a quote.</p>'''),
      ('artist', 'Painters, potters and studio artists', '''
<p>Choose wide brush pockets, a palette-knife slot and a towel ring, in leather that wipes clean. The <a href="/products/artist-studio-leather-apron">Artist Studio Leather Apron</a> is also made to order; <a href="/contact">ask us for a quote</a>.</p>'''),
      ('fit', 'Getting the fit right', '''
<p>Our aprons use adjustable cross-back straps and fit most adults in one size. Adjust the straps so the top of the bib sits just below your collarbone and the pockets fall where your hands naturally rest. If you are very tall or petite, <a href="/contact">get in touch</a> before ordering and we'll help.</p>'''),
      ('personalize', 'Personalization and team orders', '''
<p>A name, initials or business logo engraved on the chest patch turns an apron into a gift or a uniform. Engraving adds $15 per apron, and we email a proof for you to approve before anything is engraved. Outfitting a restaurant, barbershop, café or workshop? <a href="/contact">Ask for a team quote</a>, or try different colours and logos first with our <a href="/design-ai">apron designer</a>.</p>'''),
      ('checklist', 'Quick checklist', '''
<ul>
<li>Full-grain leather (or leather where the wear is heaviest)</li>
<li>Cross-back straps for long shifts</li>
<li>Pockets that match the tools you carry</li>
<li>The right length for your work</li>
<li>Solid brass hardware and reinforced stitching</li>
<li>Your name or logo, if it's a gift or for a team</li>
</ul>
<p>Ready to choose? <a href="/shop">Shop all leather aprons</a>.</p>'''),
    ],
    'faq': [
      ('What should I look for in a leather apron?', 'Full-grain leather, cross-back straps for comfort, pockets that match the tools you carry, the right length, and solid brass hardware with reinforced stitching.'),
      ('Do leather aprons come in sizes?', 'Ours fit most adults in one size thanks to adjustable cross-back straps. Contact us before ordering if you are very tall or petite.'),
      ('Can I add my logo to a leather apron?', 'Yes. We engrave a name, initials or logo on the chest patch for $15 per apron and email a proof for approval before engraving.'),
    ],
  },
]


def e(s):
    return html.escape(s, quote=True)


def nice_date(d):
    import datetime
    return datetime.date.fromisoformat(d).strftime('%B %-d, %Y')


def head(title, desc, url, image, og_type, ld):
    v = re.search(r'\?v=(\d+)', open('index.html').read()).group(1)
    return f'''<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<base href="/">
<!-- seo:start -->
<title>{e(title)}</title>
<meta name="description" content="{e(desc)}">
<meta name="robots" content="index, follow, max-image-preview:large">
<link rel="canonical" href="{url}">
<meta property="og:site_name" content="Custom Leather Apron">
<meta property="og:type" content="{og_type}">
<meta property="og:title" content="{e(title)}">
<meta property="og:description" content="{e(desc)}">
<meta property="og:url" content="{url}">
<meta property="og:image" content="{SITE}{image}">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#16120F">
<link rel="icon" href="favicon.ico" sizes="any">
<link rel="icon" href="assets/img/favicon-32.png" sizes="32x32" type="image/png">
<link rel="icon" href="assets/img/favicon-16.png" sizes="16x16" type="image/png">
<link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
<link rel="manifest" href="site.webmanifest">
{''.join('<script type="application/ld+json">' + json.dumps(x, ensure_ascii=False) + '</script>' for x in ld)}
<!-- seo:end -->
<link rel="preload" href="assets/fonts/inter.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="assets/fonts/playfair.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/styles.css?v={v}">
<script src="assets/config.js?v={v}" defer></script>
<script src="assets/site-settings.js" defer></script>
<script src="assets/db.js?v={v}" defer></script>
<script src="assets/site.js?v={v}" defer></script>
</head>
<body data-page="blog">
<div id="site-header"></div>
<main>
'''


TAIL = '''</main>
<div id="site-footer"></div>
</body>
</html>
'''


def crumbs(items):
    return {'@context': 'https://schema.org', '@type': 'BreadcrumbList', 'itemListElement': [
        {'@type': 'ListItem', 'position': i + 1, 'name': n, 'item': u} for i, (n, u) in enumerate(items)]}


def card(p):
    return f'''<a class="blog-card" href="/blog/{p['slug']}">
  <img src="{p['image']}" alt="{e(p['image_alt'])}" loading="lazy" width="800" height="500">
  <div class="bc-body"><span class="bc-tag">{e(p['tag'])}</span><h2>{e(p['title'])}</h2><p>{e(p['desc'])}</p><span class="bc-meta">{nice_date(p['date'])} · {p['read']} min read</span></div>
</a>'''


def build_post(p):
    url = f"{SITE}/blog/{p['slug']}"
    ld = [
        crumbs([('Home', SITE + '/'), ('Blog', SITE + '/blog'), (p['title'], url)]),
        {'@context': 'https://schema.org', '@type': 'BlogPosting', 'headline': p['title'], 'description': p['desc'],
         'image': SITE + p['image'], 'datePublished': p['date'], 'dateModified': p.get('updated', p['date']),
         'author': ORG, 'publisher': {'@id': SITE + '/#organization'}, 'mainEntityOfPage': url, 'inLanguage': 'en-US',
         'isPartOf': {'@type': 'Blog', '@id': SITE + '/blog#blog'}},
        {'@context': 'https://schema.org', '@type': 'FAQPage', 'mainEntity': [
            {'@type': 'Question', 'name': q, 'acceptedAnswer': {'@type': 'Answer', 'text': a}} for q, a in p['faq']]},
    ]
    toc = ''.join(f'<li><a href="/blog/{p["slug"]}#{sid}">{e(h)}</a></li>' for sid, h, _ in p['sections'])
    toc += f'<li><a href="/blog/{p["slug"]}#faq">FAQ</a></li>'
    body = ''.join(f'<section id="{sid}"><h2>{e(h)}</h2>{content.strip()}</section>\n' for sid, h, content in p['sections'])
    faq = ''.join(f'<details class="pfaq"><summary>{e(q)}</summary><p>{e(a)}</p></details>' for q, a in p['faq'])
    body += f'<section id="faq"><h2>Frequently asked questions</h2>{faq}</section>\n'
    others = ''.join(card(o) for o in POSTS if o['slug'] != p['slug'])
    out = head(f"{p['seo_title']} | Custom Leather Apron", p['desc'], url, p['image'], 'article', ld) + f'''  <section class="policy-hero post-hero">
    <img class="ph-bg" src="{p['image']}" alt="" aria-hidden="true">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb" style="color:#CFC3B4"><a href="/" style="color:#CFC3B4">Home</a>{SEP}<a href="/blog" style="color:#CFC3B4">Blog</a>{SEP}<span>{e(p['title'])}</span></nav>
      <span class="bc-tag light">{e(p['tag'])}</span>
      <h1>{e(p['title'])}</h1>
      <p>{e(p['desc'])}</p>
      <div class="ph-meta"><div class="policy-updated">By Custom Leather Apron · <time datetime="{p['date']}">{nice_date(p['date'])}</time> · {p['read']} min read</div></div>
    </div>
  </section>
  <div class="wrap policy-layout">
    <aside class="policy-side">
      <div class="policy-box"><b>In this article</b><ol>{toc}</ol></div>
      <div class="policy-box dark"><b>Built to be worn for years</b><p>Full-grain leather, solid brass and waxed stitching, engraved with your name or logo. <a href="/shop">Shop aprons →</a></p></div>
    </aside>
    <article class="policy-body doc post-body">
      <img class="post-img" src="{p['image']}" alt="{e(p['image_alt'])}" width="1200" height="750">
{body}      <div class="post-cta"><h2>Find your apron</h2><p>Full-grain leather aprons for chefs, barbers, makers, pitmasters and artists, with free shipping on orders over $99.</p><a class="btn btn-primary" href="/shop">Shop leather aprons</a></div>
    </article>
  </div>
  <section class="wrap post-more"><h2>More from the blog</h2><div class="blog-grid">{others}</div></section>
''' + TAIL
    os.makedirs('blog-posts', exist_ok=True)
    open(f"blog-posts/{p['slug']}.html", 'w').write(out)


def build_index():
    url = SITE + '/blog'
    desc = 'Care guides, buying advice and ideas for full-grain leather aprons, from the makers of Custom Leather Apron.'
    ld = [
        crumbs([('Home', SITE + '/'), ('Blog', url)]),
        {'@context': 'https://schema.org', '@type': 'Blog', '@id': url + '#blog', 'name': 'Custom Leather Apron Blog', 'url': url,
         'description': desc, 'publisher': {'@id': SITE + '/#organization'}, 'inLanguage': 'en-US',
         'blogPost': [{'@type': 'BlogPosting', 'headline': p['title'], 'url': f"{SITE}/blog/{p['slug']}", 'datePublished': p['date'], 'image': SITE + p['image']} for p in POSTS]},
    ]
    cards = ''.join(card(p) for p in POSTS)
    out = head('Leather Apron Blog: Care Guides & Buying Advice | Custom Leather Apron', desc, url, POSTS[0]['image'], 'website', ld) + f'''  <section class="policy-hero post-hero">
    <img class="ph-bg" src="/assets/img/about-banner.jpg" alt="" aria-hidden="true">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb" style="color:#CFC3B4"><a href="/" style="color:#CFC3B4">Home</a>{SEP}<span>Blog</span></nav>
      <h1>The Leather Apron Blog</h1>
      <p>{e(desc)}</p>
    </div>
  </section>
  <section class="wrap blog-list"><div class="blog-grid">{cards}</div></section>
''' + TAIL
    open('blog.html', 'w').write(out)


if __name__ == '__main__':
    for p in POSTS:
        build_post(p)
    build_index()
    print('built blog.html and', len(POSTS), 'posts')
