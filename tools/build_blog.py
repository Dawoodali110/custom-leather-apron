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
    'slug': 'bbq-apron-guide',
    'title': 'BBQ Apron Guide: What a Pitmaster Apron Really Needs',
    'seo_title': 'BBQ Apron Guide: Leather, Pockets & Grill Safety for Pitmasters',
    'desc': 'Why leather works at the grill, why it is not fireproof, which pockets earn their place, and the clothing safety tip fire departments repeat every summer.',
    'date': '2026-12-27', 'read': 6, 'tag': 'Buying guide',
    'image': '/assets/img/blog-bbq-apron.jpg', 'image_alt': 'Pitmaster in a brown leather apron with tongs, fork, spatula and thermometer in its pockets beside a smoker and sliced brisket', 'image_size': (1600, 818), 'card_pos': 'left center', 'hero': '/assets/img/detail-buckle.jpg',
    'sections': [
      ('why', 'Why leather works at the grill', """
<p>A grill throws a little of everything at you: popping fat, sauce splatter, ash when you rake coals and the odd spark from a chimney starter. Thick full-grain leather handles that well. Grease sits on the surface long enough to wipe off, a stray spark doesn't melt a hole in it the way it can in a polyester apron, and it doesn't soak up marinade like thin cotton.</p>
<p>It also lasts. A cotton apron used every weekend is usually stained and thin within a season or two, while a looked-after leather apron darkens and softens instead.</p>"""),
      ('not-fireproof', 'Leather is tougher, not fireproof', """
<p>It is worth being clear about this: no everyday apron, leather included, is fire protective gear. Leather resists brief heat and sparks better than most fabrics, but it will scorch and burn if it sits against a flame or a hot grate.</p>
<ul>
<li>Don't lean over the grill when you open the lid or when there's a flare-up.</li>
<li>Use long tongs and heat-resistant gloves or mitts for hot grates, vents and chimney starters.</li>
<li>Keep the apron (and you) a step back from open flames when you are not actively cooking.</li>
</ul>"""),
      ('loose', 'The clothing tip fire departments repeat every summer', """
<p>Grilling safety advice from fire services always includes the same point: loose, baggy clothing can catch fire near an open flame, and long hanging ties are part of that. Fire and safety guides specifically mention avoiding hanging shirt tails, frills and apron strings near the grill.</p>
<p>That is one practical reason pitmasters like cross-back straps: they hold the bib close to the body, and the waist ties can be wrapped around and tied at the front so nothing dangles towards the coals. Whatever apron you wear, tuck the ends away before you light up.</p>"""),
      ('pockets', 'Pockets and loops that earn their place', """
<ul>
<li><strong>Thermometer pocket.</strong> The single most useful pocket. Colour and "feel" are unreliable; USDA guidance is to check doneness with a food thermometer.</li>
<li><strong>Tong ring or loop</strong>, so the tongs hang at your side instead of on a greasy side table.</li>
<li><strong>Towel ring.</strong> A clean towel at your hip for hands and handles. Swap it as soon as it has touched raw meat juices.</li>
<li><strong>Brush and spatula pockets</strong>, deep enough that tools don't fall out when you bend over the firebox.</li>
<li><strong>A sauce or spray-bottle sleeve</strong> for long smokes where you mop or spritz every hour.</li>
</ul>
<p>Our <a href="/products/bbq-pitmaster-leather-apron">BBQ Pitmaster Leather Apron</a> is built around this list: pockets for a spatula, fork, brush and thermometer, a sauce-bottle sleeve and tong and towel rings.</p>"""),
      ('temps', 'Quick reference: safe internal temperatures', """
<p>Since the thermometer lives in your apron, here are the USDA safe minimum internal temperatures worth memorising:</p>
<ul>
<li><strong>Beef, pork, veal and lamb steaks, chops and roasts:</strong> 145°F (63°C), then rest for at least 3 minutes.</li>
<li><strong>Ground meats</strong> such as burgers and sausage: 160°F (71°C).</li>
<li><strong>All poultry</strong>, whole or in pieces, including ground chicken and turkey: 165°F (74°C).</li>
</ul>
<p>These are safety minimums. Brisket and pork shoulder are taken much higher for tenderness, but the minimums still apply.</p>"""),
      ('comfort', 'Comfort on a long smoke', """
<p>A brisket cook can run 10 hours or more, and a heavy apron hanging from a neck strap gets old fast. Cross-back straps spread the weight across your shoulders instead. Check that the bib covers you from chest to above the knee, and that you can bend, squat at the firebox and lift a cooler without the apron riding up.</p>"""),
      ('clean', 'Cleaning off smoke and grease', """
<p>After a cook, let the apron cool, brush off ash, then wipe it with a damp cloth. For grease spots, blot and dust a little cornstarch on overnight to draw the oil out. Hang it to dry at room temperature, away from the smoker's heat, and condition it every few months. Never put leather in a washing machine. Our <a href="/blog/leather-apron-care-guide">leather apron care guide</a> walks through it step by step.</p>
<p>Ready to cook? See the <a href="/collections/leather-bbq-aprons">BBQ apron collection</a>, or add a name or nickname like "Pitmaster" to the chest patch.</p>
<p class="post-sources"><small>Sources: USDA Food Safety and Inspection Service, safe minimum internal temperature chart; fire service grilling safety guidance (City of Saskatoon Fire, Virginia Department of Health, NFPA).</small></p>"""),
    ],
    'faq': [
      ('Is a leather apron fireproof?', 'No. Thick leather resists sparks, splatter and brief heat better than most fabrics, but it can scorch and burn. Keep a safe distance from open flames and use gloves for hot grates.'),
      ('What pockets does a BBQ apron need?', 'A thermometer pocket first, then a tong loop, a towel ring and pockets deep enough for a brush and spatula. A sauce-bottle sleeve helps on long smokes.'),
      ('How do I get grease off a leather BBQ apron?', 'Blot it, sprinkle cornstarch on the spot, leave it overnight and brush it off. Then wipe with a damp cloth and let it dry slowly. Never machine-wash leather.'),
    ],
  },
  {
    'slug': 'leather-chef-apron-guide',
    'title': 'Leather Aprons in the Kitchen: A Practical Guide for Cooks and Chefs',
    'seo_title': 'Is a Leather Apron Good for Cooking? Chef Apron Guide & Hygiene Tips',
    'desc': 'Where a leather apron shines in a kitchen, where a washable apron is the better choice, the hygiene habits food codes expect, and how to pick a chef apron that lasts.',
    'date': '2026-12-27', 'read': 7, 'tag': 'Buying guide',
    'image': '/assets/img/blog-chef-apron.jpg', 'image_alt': 'Chef in whites wearing a brown leather bib apron with a thermometer in the chest pocket and a towel on the ring', 'image_size': (1600, 818), 'card_pos': 'left center', 'hero': '/assets/img/detail-stitch.jpg',
    'sections': [
      ('good', 'Where leather shines in a kitchen', """
<p>Leather aprons have become a fixture in open kitchens, coffee bars and pizza places, and not only for the look. Full-grain leather shrugs off hot splashes from the stove, doesn't soak up oil the way cotton does, and wipes clean in seconds between tasks. It also takes years of daily use, where a cloth apron is often worn out in months.</p>
<p>It is especially good for work at the line, the grill, the pizza oven, the pass and the coffee bar, where the main mess is splashes, flour and steam.</p>"""),
      ('honest', 'Where a washable apron is the better choice', """
<p>Leather can be wiped and spot-cleaned, but it can't go through a hot wash. So for jobs where raw meat or poultry juices may soak into the front of your apron, such as breaking down chickens or a butchery shift, many cooks wear a washable or disposable apron for that task, or over the top, and change it afterwards. Food-safety training warns that an apron worn through raw poultry and then vegetable prep can spread germs.</p>
<p>Think of a leather apron as the everyday layer for cooking and service, not a replacement for a fresh apron after heavy raw-meat work.</p>"""),
      ('rules', 'What food codes and health inspectors expect', """
<p>In the US, the FDA Food Code, which most states adopt, requires food employees to wear clean outer clothing. It doesn't require an apron or say what one must be made of, but local health departments can add their own rules, so if you run a commercial kitchen, check with yours.</p>
<p>The habits food-safety training teaches apply to any apron:</p>
<ul>
<li><strong>Take it off when you leave the prep area</strong>, including for breaks and the bathroom.</li>
<li><strong>Don't wipe your hands on it.</strong> Wiping hands on an apron moves dirt and germs back onto your hands.</li>
<li><strong>Change your towel often.</strong> A towel tucked into an apron is a known source of contamination; replace it once you have wiped your hands on it.</li>
<li><strong>Wipe it down</strong> when it gets dirty, and at the end of every shift.</li>
</ul>"""),
      ('features', 'Features to look for in a chef apron', """
<ul>
<li><strong>Full bib coverage</strong>, from the chest to above the knee, for line work. A half or waist apron suits servers and bartenders better.</li>
<li><strong>Cross-back straps</strong> that take the weight off your neck over a 10-hour shift.</li>
<li><strong>Utensil pockets</strong> sized for a thermometer, tasting spoons, a pen and a marker.</li>
<li><strong>A towel ring</strong>, so the towel isn't tucked into your waistband.</li>
<li><strong>Reinforced pocket corners and rivets</strong>, which is where cheaper aprons tear first.</li>
</ul>
<p>Only carry a knife in a sheath or a purpose-made knife sleeve, never loose in a pocket.</p>"""),
      ('which', 'Classic or Chef Pro?', """
<p>Our <a href="/products/classic-leather-apron">Classic Leather Apron</a> ($119, five colours) is the all-rounder: cross-back straps, a deep double front pocket, a towel ring and reinforced corners. It suits home cooks, cafés and baristas.</p>
<p>The <a href="/products/chef-pro-leather-apron">Chef Pro Leather Apron</a> ($149, brown or black) is our heaviest full-bib apron, with deep utensil pockets, a knife sleeve, a towel ring and the embossed Chef Collection patch. It is built for long shifts on the line.</p>
<p>Both can be engraved with a name or your restaurant's logo. See the <a href="/collections/leather-chef-aprons">chef apron collection</a>, or read our guide to <a href="/blog/custom-logo-aprons-for-business">custom logo aprons for businesses</a>.</p>"""),
      ('care', 'Keeping a kitchen apron clean', """
<p>Wipe it down with a damp cloth after every shift, and spot-clean grease with a little mild soap, then wipe the soap off. Hang it to dry at room temperature, away from ovens and the dish machine. Condition it every few months, more often if you work near heat. Avoid harsh kitchen chemicals, bleach and degreasers on the leather; they dry it out. Full steps are in our <a href="/blog/leather-apron-care-guide">care guide</a>.</p>
<p class="post-sources"><small>Sources: FDA Food Code, outer clothing and employee hygiene; state and local food-safety guidance on aprons and work clothing.</small></p>"""),
    ],
    'faq': [
      ('Is a leather apron hygienic for cooking?', 'Yes, for everyday cooking and service, as long as you wipe it down regularly, take it off when you leave the prep area and don\'t wipe your hands on it. For heavy raw meat or poultry work, many cooks switch to a washable or disposable apron for that task.'),
      ('Are leather aprons allowed in restaurants?', 'The FDA Food Code requires clean outer clothing but does not specify apron material. Local health departments can add rules, so check with yours if you run a commercial kitchen.'),
      ('Can I put a leather chef apron in the washing machine?', 'No. Wipe it with a damp cloth, spot-clean with mild soap, let it dry slowly at room temperature and condition it every few months.'),
    ],
  },
  {
    'slug': 'artist-apron-guide',
    'title': 'Artist Apron Guide for Painters and Potters',
    'seo_title': 'Best Apron for Painters & Potters: Leather Artist Apron Guide',
    'desc': 'What painters and potters need from an apron: brush pockets, a surface that wipes clean, and why clay dust changes how you should clean any studio apron.',
    'date': '2026-12-27', 'read': 6, 'tag': 'Buying guide',
    'image': '/assets/img/blog-artist-apron.jpg', 'image_alt': 'Paint-splattered brown leather artist apron with brushes, a palette knife and a sponge in its pockets, beside a pottery wheel', 'image_size': (1600, 819), 'card_pos': 'left center', 'hero': '/assets/img/detail-corner.jpg',
    'sections': [
      ('why', 'What an artist apron is for', """
<p>A studio apron has two jobs: keep paint, glaze and clay off your clothes, and keep your most-used tools within reach so you aren't putting a wet brush down on the table every few minutes. A good one does both without getting in the way when you reach across a canvas or lean over a wheel.</p>"""),
      ('painters', 'For painters: acrylic, oil and watercolour', """
<ul>
<li><strong>Acrylic</strong> wipes off leather easily while it is still wet. Once it dries it forms a plastic film, so wipe drips as you go rather than at the end of the session.</li>
<li><strong>Oil paint</strong> can be wiped off with a dry cloth, but don't scrub leather with turpentine or mineral spirits; solvents strip the leather's oils and finish.</li>
<li><strong>Watercolour and gouache</strong> barely mark leather and wipe off with a damp cloth.</li>
</ul>
<p>One safety note for oil painters: rags soaked in linseed oil or oil-based mediums can heat up and catch fire on their own as they dry. Don't stuff used rags into an apron pocket or a pile; lay them flat to dry outside or keep them in a sealed metal container with water.</p>"""),
      ('potters', 'For potters: clay dust changes the rules', """
<p>Dried clay and powdered glazes contain crystalline silica, and the fine dust is harmful to breathe over the long term. Studio safety guidance from health agencies says the same things again and again: keep things wet, wet-wipe and mop instead of sweeping, and keep dust off your clothing.</p>
<p>That has two consequences for aprons:</p>
<ul>
<li><strong>Fabric aprons trap clay in the weave</strong> and need washing often; university studio guidance specifically says to launder aprons frequently to remove dried clay.</li>
<li><strong>Wipe-clean surfaces are easier to keep dust-free.</strong> Australian silica safety guidance recommends an apron that can be wiped down often. Leather can be wiped with a damp cloth the same way.</li>
</ul>
<p>Whatever your apron is made of, never brush or shake dried clay off it, because that throws the dust into the air you breathe. Wipe it with a damp cloth instead.</p>"""),
      ('wheel', 'Wheel throwing: an honest note', """
<p>Throwing on the wheel is wet work, and slip runs down into your lap for hours. Leather handles splashes, but long soaking isn't good for it. If you throw for long sessions, a fully waterproof or split-leg apron may suit the wheel better, and a leather apron is a great fit for hand-building, trimming, glazing, decorating and the rest of studio life. If you do wear leather at the wheel, wipe it down afterwards and let it dry slowly at room temperature.</p>"""),
      ('features', 'Features to look for', """
<ul>
<li><strong>Wide, deep brush pockets</strong> that hold brushes upright, bristles up.</li>
<li><strong>A slot for a palette knife</strong> or trimming tool.</li>
<li><strong>A towel ring</strong>, so a rag is always at your hip.</li>
<li><strong>Cross-back straps</strong> that don't pull on your neck when you lean forward to paint or work at the bench.</li>
<li><strong>Reinforced corners</strong>, because pocket corners take the most strain.</li>
</ul>
<p>Our <a href="/products/artist-studio-leather-apron">Artist Studio Leather Apron</a> is made to order in full-grain leather with wide brush pockets, a palette-knife slot, a towel ring and reinforced corners. Browse the <a href="/collections/leather-artist-aprons">artist apron collection</a>.</p>"""),
      ('care', 'Care between sessions', """
<p>Wipe off wet paint, glaze or slip as you go, give the apron a damp-cloth wipe at the end of the day, and hang it to dry away from kilns and heaters. Condition it every few months. Paint marks that won't come off are part of an artist apron's character; many painters like theirs that way. See the full <a href="/blog/leather-apron-care-guide">care guide</a>.</p>
<p class="post-sources"><small>Sources: Australian Government silica safety guidance for pottery and ceramics; Washington State Department of Health, ceramics safety; NIOSH studio safety reference; Eastern Washington University ceramics safety guidance.</small></p>"""),
    ],
    'faq': [
      ('Is a leather apron good for painting?', 'Yes. Wet acrylic, watercolour and oil paint wipe off full-grain leather easily, and brush pockets keep tools close. Avoid scrubbing leather with solvents like turpentine.'),
      ('What apron is best for pottery?', 'One that keeps clay dust off your clothes and is easy to clean without making dust. Wipe-clean aprons, including leather, can be wiped with a damp cloth; fabric aprons should be washed often. For long wheel sessions, a waterproof apron may suit better.'),
      ('How do I clean clay off a leather apron?', 'Wipe it with a damp cloth. Never brush or shake dried clay off, because that puts silica dust into the air. Let the apron dry slowly at room temperature.'),
    ],
  },
  {
    'slug': 'leather-apron-care-guide',
    'title': 'How to Clean and Care for a Leather Apron',
    'seo_title': 'How to Clean & Care for a Leather Apron (Simple Guide)',
    'desc': 'Wipe it, dry it slowly, condition it every few months and never machine-wash it. A simple care routine that keeps a full-grain leather apron going for years.',
    'date': '2026-12-25', 'read': 6, 'tag': 'Care guide',
    'image': '/assets/img/blog-leather-apron-care.jpg', 'image_alt': 'Brown leather apron on a workbench with a brush, cloth, leather conditioner and balm for cleaning and care', 'image_size': (1600, 819), 'card_pos': 'left center', 'hero': '/assets/img/step-2.jpg',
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
    'image': '/assets/img/blog-leather-vs-canvas.jpg', 'image_alt': 'Brown leather apron and tan canvas apron hanging side by side for comparison', 'image_size': (1600, 819), 'card_pos': 'center', 'hero': '/assets/img/tile-workshop.jpg',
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
    'image': '/assets/img/blog-choose-leather-apron.jpg', 'image_alt': 'Brown leather apron with tool pockets, with examples of woodworking, metalworking, pottery and culinary work', 'image_size': (1600, 818), 'card_pos': 'left center', 'hero': '/assets/img/tile-chef.jpg',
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

  {
    'slug': 'full-grain-vs-top-grain-vs-genuine-leather',
    'title': 'Full-Grain vs Top-Grain vs Genuine Leather: What\'s the Difference?',
    'seo_title': 'Full-Grain vs Top-Grain vs Genuine Leather Explained',
    'desc': 'What full-grain, top-grain, corrected-grain, "genuine" and bonded leather really mean, how to tell them apart, and which one makes sense for a work apron.',
    'date': '2026-12-25', 'read': 6, 'tag': 'Leather 101',
    'image': '/assets/img/blog-leather-grades.jpg', 'image_alt': 'Full-grain, top-grain and genuine leather hides side by side with their key differences', 'image_size': (1600, 818), 'card_pos': 'center', 'hero': '/assets/img/about-craft.jpg',
    'sections': [
      ('why', 'Why leather labels are confusing', """
<p>"Full-grain", "top-grain" and "genuine leather" all sound like quality, but they describe very different materials. They come from different layers of the hide and are processed in different ways, and that decides how long a leather product lasts and how it ages. Here is what each term means, in plain language.</p>"""),
      ('layers', 'A quick look at the hide', """
<p>A cowhide is thick, so tanneries split it into layers. The outermost layer, the <strong>grain</strong>, has the tightest, strongest fibres and the natural surface texture. The layers underneath, the <strong>splits</strong>, have looser fibres and are weaker. Almost every leather grade comes down to two questions: which layer is used, and how much the surface is sanded, coated or embossed.</p>"""),
      ('full', 'Full-grain leather', """
<p>Full-grain leather keeps the entire grain layer, with the surface left intact rather than sanded smooth. Small marks, scars and variations in the grain stay visible, which is how you can recognise it.</p>
<ul><li><strong>Strongest and most durable</strong> grade, because the tightest fibres are kept.</li>
<li><strong>Develops a patina</strong>, darkening and softening with use.</li>
<li><strong>Costs more</strong>, because only the best hides can be used without correcting the surface.</li></ul>"""),
      ('top', 'Top-grain leather', """
<p>Top-grain leather also comes from the grain layer, but the very top surface is sanded or buffed to remove imperfections, and it is often finished with a coating. The result is smoother and more uniform.</p>
<ul><li>Still a good, durable leather and a sensible value choice.</li>
<li>Usually a little less tough than full-grain, because some of the strongest fibres are removed.</li>
<li>Tends to age less dramatically, since the coating limits patina.</li></ul>
<p>You will also see <strong>corrected-grain</strong> leather: it is sanded more heavily and then embossed with an artificial grain pattern to make it look even.</p>"""),
      ('genuine', 'What "genuine leather" really means', """
<p>"Genuine leather" sounds like a promise of quality, but it mostly means "this is real leather" and little else. In practice the term is often used for lower layers of the hide (split leather), usually with a heavily processed and coated surface. It is real leather, but generally less durable than full-grain or top-grain.</p>"""),
      ('bonded', 'Bonded leather', """
<p>Bonded leather is made from leftover leather scraps and fibres glued together with an adhesive, often onto a fabric backing, and then given a coated surface. It is the cheapest option and tends to peel and crack with regular use, so it is a poor fit for anything that has to work hard, like an apron.</p>"""),
      ('compare', 'Side-by-side comparison', """
<div class="policy-table-wrap"><table class="policy-table">
<thead><tr><th>Grade</th><th>Layer</th><th>Surface</th><th>Durability</th><th>Ages with a patina?</th></tr></thead>
<tbody>
<tr><th>Full-grain</th><td>Whole grain layer</td><td>Natural, not sanded</td><td>Highest</td><td>Yes</td></tr>
<tr><th>Top-grain</th><td>Grain layer</td><td>Lightly sanded, often coated</td><td>High</td><td>Somewhat</td></tr>
<tr><th>Corrected-grain</th><td>Grain layer</td><td>Heavily sanded and embossed</td><td>Medium</td><td>Little</td></tr>
<tr><th>"Genuine" / split</th><td>Lower layers</td><td>Processed and coated</td><td>Lower</td><td>Little</td></tr>
<tr><th>Bonded</th><td>Scraps and adhesive</td><td>Coated</td><td>Lowest</td><td>No</td></tr>
</tbody></table></div>"""),
      ('spot', 'How to tell them apart', """
<ul>
<li><strong>Look at the surface.</strong> Full-grain shows natural pores, small marks and variation. A perfectly uniform, plastic-looking surface suggests a corrected or coated leather.</li>
<li><strong>Check the cut edges.</strong> Real leather edges look fibrous; bonded leather often shows a fabric backing.</li>
<li><strong>Read the listing carefully.</strong> Brands using full-grain usually say so. Vague wording like "premium leather" or "genuine leather" without a grade is a hint to ask.</li>
<li><strong>Compare prices.</strong> A leather apron priced far below others is unlikely to be full-grain.</li>
<li><strong>Ask the seller.</strong> A maker who uses full-grain leather will happily tell you.</li>
</ul>"""),
      ('apron', 'Which leather is best for an apron?', """
<p>An apron is rubbed, splashed, scraped and stretched every working day, so the strength of full-grain leather matters more here than in many other products. It holds stitches and rivets well, resists scuffs, and gets better looking as it wears. That is why every apron we make uses <a href="/shop">full-grain leather</a>, from the <a href="/products/classic-leather-apron">Classic Leather Apron</a> to the <a href="/products/chef-pro-leather-apron">Chef Pro</a>. To keep it in good shape, see our <a href="/blog/leather-apron-care-guide">leather apron care guide</a>.</p>"""),
    ],
    'faq': [
      ('Is full-grain leather better than top-grain?', 'For durability and ageing, yes. Full-grain keeps the whole grain layer, so it is the strongest grade and develops a patina. Top-grain is lightly sanded and often coated, which makes it more uniform but usually a little less tough.'),
      ('Is "genuine leather" real leather?', 'Yes, it is real leather, but the term says little about quality. It is often used for lower, split layers of the hide with a processed surface, which are generally less durable than full-grain or top-grain.'),
      ('What is bonded leather?', 'Bonded leather is made from leather scraps and fibres glued together with an adhesive, often on a fabric backing, with a coated surface. It is the cheapest grade and tends to peel and crack with heavy use.'),
    ],
  },
  {
    'slug': 'barber-apron-guide',
    'title': 'What to Look For in a Barber Apron',
    'seo_title': 'Barber Apron Guide: What to Look For in a Leather Barber Apron',
    'desc': 'Clipper sleeves, shear pockets, hair-shedding leather and cross-back straps: what makes a good barber apron, and how to keep a leather one looking sharp behind the chair.',
    'date': '2026-12-25', 'read': 5, 'tag': 'Buying guide',
    'image': '/assets/img/blog-barber-apron.jpg', 'image_alt': 'Brown leather barber apron with shears, comb, clippers and brush in its pockets on a barber chair', 'image_size': (1600, 819), 'card_pos': 'right center', 'hero': '/assets/img/tile-barber.jpg',
    'sections': [
      ('why', 'Why barbers wear aprons', """
<p>A barber apron does three jobs at once: it keeps hair, product and water off your clothes, it puts your most-used tools within reach, and it is part of how your chair looks to clients. A good one should disappear while you work and still look sharp at the end of a long day.</p>"""),
      ('material', 'Material: why leather works behind the chair', """
<ul>
<li><strong>Hair doesn't cling.</strong> Cut hair sticks to many fabrics, especially textured cotton. On smooth leather it brushes off in a second.</li>
<li><strong>Wipe-clean surface.</strong> Water splashes and most styling products can be wiped away between clients.</li>
<li><strong>Holds sharp tools safely.</strong> Shears and razors won't poke through a leather pocket the way they can through thin fabric.</li>
<li><strong>Looks the part.</strong> A leather apron suits a classic or modern shop and gets more character with time.</li>
</ul>
<p>One caution: bleach, colour and strong chemical treatments can mark leather. If you do a lot of colour work, wipe splashes off straight away, or keep a separate apron for colour sessions.</p>"""),
      ('pockets', 'Pockets and tool storage', """
<p>Think about what you reach for in every cut:</p>
<ul>
<li><strong>Clipper and trimmer sleeves</strong> that are slim and deep, so tools sit upright and don't fall out when you bend.</li>
<li><strong>A shear pocket</strong>, ideally lined or reinforced so blades don't wear through.</li>
<li><strong>A comb pocket</strong> and space for a neck duster or brush.</li>
<li><strong>A towel ring or loop</strong> for a small towel within reach.</li>
</ul>
<p>Fewer, well-placed pockets beat lots of shallow ones that collect hair.</p>"""),
      ('fit', 'Fit and straps', """
<p>You are on your feet all day, so weight distribution matters. <strong>Cross-back straps</strong> spread the weight across your shoulders instead of hanging it from your neck. Look for adjustable straps with solid buckles so the bib sits close to your body; a loose apron flaps into the client's space when you lean in. The length should cover your thighs without getting in the way when you crouch to check a line.</p>"""),
      ('brand', 'Branding your shop', """
<p>An apron with your shop's name or logo is a small detail clients notice, and it makes a team look like a team. Engraving on a leather chest patch gives a clean, permanent mark that doesn't peel or fade. Many shops also add each barber's name. See our guide to <a href="/blog/custom-logo-aprons-for-business">custom logo aprons for businesses</a>.</p>"""),
      ('care', 'Keeping a leather barber apron clean', """
<ul>
<li>Brush hair off between clients with a soft brush or dry towel.</li>
<li>Wipe with a damp cloth at the end of the day and hang it to dry.</li>
<li>Condition it every few months so it stays supple.</li>
<li>Never machine-wash it.</li>
</ul>
<p>More detail in our <a href="/blog/leather-apron-care-guide">leather apron care guide</a>.</p>"""),
      ('ours', 'Our barber apron', """
<p>We designed the <a href="/products/barber-leather-apron">Barber Leather Apron</a> around these points: black full-grain leather, tan cross-back straps, slim clipper and trimmer sleeves, shear and comb pockets, and a chest patch ready for your shop's logo. Browse all <a href="/collections/leather-barber-aprons">leather barber aprons</a>.</p>"""),
    ],
    'faq': [
      ('Is leather good for a barber apron?', 'Yes. Cut hair brushes off smooth leather easily, the surface wipes clean, and leather pockets hold shears and razors safely. Wipe off bleach or colour splashes straight away, as strong chemicals can mark leather.'),
      ('What pockets does a barber apron need?', 'Slim, deep sleeves for clippers and trimmers, a reinforced shear pocket, a comb pocket and a towel loop. A few well-placed pockets are better than many shallow ones that collect hair.'),
      ('How do I clean hair off a leather barber apron?', 'Brush it off with a soft brush or dry towel between clients, and wipe the apron with a damp cloth at the end of the day.'),
    ],
  },
  {
    'slug': 'woodworking-apron-guide',
    'title': 'Woodworking Apron Guide: Features That Actually Matter',
    'seo_title': 'Woodworking Apron Guide: Pockets, Straps, Materials & Safety',
    'desc': 'Pocket layout, cross-back straps, leather or waxed canvas, and the safety point most guides skip. What to look for in a woodworking or shop apron.',
    'date': '2026-12-25', 'read': 6, 'tag': 'Buying guide',
    'image': '/assets/img/blog-woodworking-apron.jpg', 'image_alt': 'Woodworker in a brown leather shop apron with chisels, a steel rule, pencil and tape measure in its pockets', 'image_size': (1600, 819), 'card_pos': 'left center', 'hero': '/assets/img/apron-workshop.jpg',
    'sections': [
      ('why', 'What a shop apron is for', """
<p>A good shop apron keeps sawdust, glue and finish off your clothes, takes the knocks from tools and offcuts, and keeps the things you reach for most within arm's length, so you are not walking back to the bench for a pencil every five minutes.</p>"""),
      ('pockets', 'Pocket layout', """
<p>Before buying, empty your pockets after a shop session and look at what you actually carry. For most woodworkers that is a pencil, a small rule or square, a tape measure, a utility knife and perhaps safety glasses.</p>
<ul>
<li><strong>Chest pockets</strong> for pencils, a rule and a marking knife, where they are easy to grab.</li>
<li><strong>Lower pockets</strong> for heavier items like a tape measure or a block plane.</li>
<li><strong>A hammer loop</strong> if you do carpentry or assembly.</li>
<li><strong>Sawdust-resistant pockets.</strong> Pockets with flaps, or ones that open to the side, fill up with dust far less than open-top pockets.</li>
</ul>"""),
      ('straps', 'Straps: save your neck', """
<p>A loaded apron gets heavy. Neck-strap aprons hang all of that weight from your neck, which is tiring over a long session. <strong>Cross-back straps</strong> move the load onto your shoulders and back. Adjustable straps with solid buckles let you set the fit once and slip it on and off quickly.</p>"""),
      ('material', 'Leather, waxed canvas or both?', """
<ul>
<li><strong>Full-grain leather</strong> resists sharp chisels, screws and hot shavings, lasts for many years and wipes clean.</li>
<li><strong>Waxed canvas</strong> is lighter and cooler but wears through faster at the pockets.</li>
<li><strong>A combination</strong> puts leather where tools rub and canvas elsewhere to save weight.</li>
</ul>
<p>Read more in <a href="/blog/leather-vs-canvas-aprons">leather vs canvas aprons</a>.</p>"""),
      ('build', 'Build quality to check', """
<ul>
<li><strong>Rivets at pocket corners</strong>, where tools pull hardest.</li>
<li><strong>Double stitching</strong> on pockets and strap joins.</li>
<li><strong>Solid metal hardware</strong> rather than plastic clips.</li>
<li><strong>The right length</strong>: long enough to protect your thighs at the bench, short enough to kneel and climb a step stool.</li>
</ul>"""),
      ('safety', 'A safety point most guides skip', """
<p>Around a lathe, drill press, table saw or any spinning machine, loose straps and dangling ties can get caught. Keep straps adjusted snug, tuck in loose ends, and don't wear anything that hangs near rotating parts. An apron also isn't a replacement for proper protective equipment: wear eye and ear protection, and use the guards your machines came with.</p>"""),
      ('ours', 'Our workshop apron', """
<p>The <a href="/products/workshop-leather-apron">Workshop Leather Apron</a> combines a waxed-canvas body with full-grain leather tool pockets, a hammer loop, a pencil holder, a towel ring and riveted corners, with cross-back straps. Add your name or workshop logo on the chest patch. See all <a href="/collections/leather-workshop-aprons">workshop aprons</a>.</p>"""),
    ],
    'faq': [
      ('What is the best material for a woodworking apron?', 'Full-grain leather lasts longest and resists sharp tools, while waxed canvas is lighter. A mix, with leather pockets on a canvas body, gives durability where it matters and saves weight.'),
      ('Are cross-back aprons better for woodworking?', 'Yes, for most people. Cross-back straps move the weight of a loaded apron off your neck and onto your shoulders and back, which is more comfortable over a long session.'),
      ('Is it safe to wear an apron near power tools?', 'Yes, if it fits snugly. Keep straps adjusted, tuck in loose ends and keep anything hanging away from rotating parts such as lathes and drill presses.'),
    ],
  },
  {
    'slug': 'custom-logo-aprons-for-business',
    'title': 'Custom Logo Leather Aprons for Restaurants, Cafés and Barbershops',
    'seo_title': 'Custom Logo Leather Aprons for Your Business: A Buyer\'s Guide',
    'desc': 'Why branded leather aprons work for restaurants, cafés, breweries and barbershops, how engraving compares with embroidery and print, and how to prepare your logo and order for a team.',
    'date': '2026-12-25', 'read': 6, 'tag': 'For business',
    'image': '/assets/img/blog-custom-logo-aprons.jpg', 'image_alt': 'Illustration of a chef, barista and barber in brown leather aprons with example engraved business logos', 'image_size': (1600, 818), 'card_pos': 'left center', 'hero': '/assets/img/detail-patch.jpg',
    'sections': [
      ('why', 'Why branded aprons are worth it', """
<p>Your team's aprons are on show for every customer, at the counter, behind the bar, at the chair or in an open kitchen. Matching aprons with your logo make a team look put-together, make staff easy to spot, and quietly repeat your brand in every photo customers take. A leather apron also signals the kind of quality you want people to associate with your business.</p>"""),
      ('methods', 'Engraving, embroidery or print?', """
<div class="policy-table-wrap"><table class="policy-table">
<thead><tr><th>Method</th><th>Best on</th><th>Look</th><th>Lasts</th></tr></thead>
<tbody>
<tr><th>Engraving on a leather patch</th><td>Leather aprons</td><td>Clean, tonal, premium</td><td>Permanent; won't peel or wash out</td></tr>
<tr><th>Embroidery</th><td>Canvas and fabric</td><td>Textured, colourful</td><td>Good, but can fray over time</td></tr>
<tr><th>Screen or heat print</th><td>Fabric</td><td>Flat, full colour</td><td>Can crack or fade with washing</td></tr>
</tbody></table></div>
<p>Engraving suits logos with clear shapes and works in a single tone, which reads as understated and upmarket.</p>"""),
      ('logo', 'Preparing your logo', """
<ul>
<li><strong>Send a vector file</strong> if you have one (SVG, PDF, AI or EPS). A high-resolution PNG with a transparent background also works.</li>
<li><strong>Keep it simple.</strong> Very thin lines and tiny text can fill in at patch size. A simplified version of your logo often engraves better than the full one.</li>
<li><strong>Think in one colour.</strong> Engraving doesn't reproduce colour gradients, so check your logo works as a single-colour mark.</li>
<li><strong>Add names if you like.</strong> Many teams add each person's first name under the logo.</li>
</ul>
<p>Want to see it first? Try your logo on different colours in our <a href="/design-ai">apron designer</a>.</p>"""),
      ('choose', 'Choosing styles and colours', """
<ul>
<li><strong>Kitchens and cafés:</strong> a full bib with a towel ring, such as the <a href="/products/classic-leather-apron">Classic Leather Apron</a> in five colours or the heavier <a href="/products/chef-pro-leather-apron">Chef Pro</a>.</li>
<li><strong>Barbershops and salons:</strong> the <a href="/products/barber-leather-apron">Barber Leather Apron</a> with clipper and shear pockets.</li>
<li><strong>Breweries, workshops and maker spaces:</strong> the <a href="/products/workshop-leather-apron">Workshop Leather Apron</a> with tool pockets.</li>
</ul>
<p>Darker colours like black or brown hide everyday marks best in busy back-of-house areas; lighter tan can look great front of house.</p>"""),
      ('order', 'How ordering for a team works', """
<ol>
<li><strong>Tell us what you need</strong>: styles, colours, how many and your logo, through our <a href="/contact">contact form</a> (choose the bulk order topic).</li>
<li><strong>Get a quote</strong> with pricing and a production timeline for your quantity.</li>
<li><strong>Approve a digital proof</strong> of the engraving. Nothing is engraved until you approve it.</li>
<li><strong>Production and shipping.</strong> Personalized aprons usually take 3–5 business days to make before shipping; we confirm the timeline for larger team orders with your quote.</li>
</ol>"""),
      ('budget', 'Budget and value', """
<p>Leather aprons cost more than fabric ones up front, but they don't need replacing every year or two, and an engraved logo never fades in the wash. Over the life of the apron the cost per year often compares well, and you avoid re-ordering and re-branding. Engraving adds $15 per apron; team pricing is quoted by quantity.</p>"""),
      ('care', 'Help your team look after them', """
<p>Share a few simple rules with staff: brush or wipe the apron after each shift, hang it to dry instead of folding it, condition it every few months, and never put it in the washing machine. Our <a href="/blog/leather-apron-care-guide">care guide</a> is a good one to send round.</p>"""),
    ],
    'faq': [
      ('Can you put my business logo on a leather apron?', 'Yes. We engrave your logo, and optionally each person\'s name, on the leather chest patch. We send a digital proof for approval before anything is engraved.'),
      ('What file format should my logo be in?', 'A vector file (SVG, PDF, AI or EPS) is best. A high-resolution PNG with a transparent background also works. Simple, single-colour versions of a logo engrave best.'),
      ('Do you offer bulk pricing for teams?', 'Yes. Contact us with the styles, colours and quantity you need and we will send a quote with pricing and a production timeline.'),
    ],
  },
  {
    'slug': 'personalized-leather-apron-gift-guide',
    'title': 'Personalized Leather Apron Gift Ideas',
    'seo_title': 'Personalized Leather Apron Gift Ideas for Cooks, Makers & More',
    'desc': 'A personalized leather apron makes a lasting gift for home cooks, grill lovers, woodworkers, barbers and artists. Ideas for who to give it to, what to engrave and when to order.',
    'date': '2026-12-25', 'read': 5, 'tag': 'Gift guide',
    'image': '/assets/img/blog-gift-guide.jpg', 'image_alt': 'Personalized brown leather apron with an embossed name in a gift box with a gift tag', 'image_size': (1600, 818), 'card_pos': 'left center', 'hero': '/assets/img/tile-bbq.jpg',
    'sections': [
      ('why', 'Why a leather apron makes a good gift', """
<p>Most gifts get used for a while and forgotten. A full-grain leather apron is the opposite: it is used every time they cook, build or create, and it gets better looking the more they use it. Add their name or initials and it becomes something that is clearly theirs.</p>"""),
      ('who', 'Who it\'s perfect for', """
<ul>
<li><strong>The home cook</strong> who takes Sunday dinner seriously: the <a href="/products/classic-leather-apron">Classic Leather Apron</a>, in five colours.</li>
<li><strong>The grill and BBQ lover:</strong> the <a href="/products/bbq-pitmaster-leather-apron">BBQ Pitmaster Leather Apron</a>, made to order with pockets for tongs, a brush and a thermometer.</li>
<li><strong>The woodworker or maker</strong> with a garage workshop: the <a href="/products/workshop-leather-apron">Workshop Leather Apron</a>.</li>
<li><strong>The professional chef:</strong> the full-bib <a href="/products/chef-pro-leather-apron">Chef Pro Leather Apron</a>.</li>
<li><strong>The barber or stylist:</strong> the <a href="/products/barber-leather-apron">Barber Leather Apron</a>.</li>
<li><strong>The painter or potter:</strong> the <a href="/products/artist-studio-leather-apron">Artist Studio Leather Apron</a>, made to order.</li>
<li><strong>Someone opening a café, shop or restaurant:</strong> an apron engraved with their new business logo.</li>
</ul>"""),
      ('engrave', 'What to engrave', """
<ul>
<li>Their initials or first name</li>
<li>A family name for the family grill master, like "The Garcia Grill"</li>
<li>A nickname or title: "Chef Dad", "Pitmaster", "Head Baker"</li>
<li>A business or workshop name and logo</li>
<li>A year, like "Est. 2026", for a new home, a new business or a milestone</li>
</ul>
<p>Short text engraves most cleanly. Engraving adds $15, and we email you a proof before anything is engraved, so you can check the spelling.</p>"""),
      ('occasions', 'Occasions it suits', """
<ul>
<li><strong>Christmas and birthdays</strong> for anyone who cooks, grills or makes things.</li>
<li><strong>Father's Day and Mother's Day</strong>, especially for the family cook or grill master.</li>
<li><strong>Third wedding anniversary.</strong> Leather is the traditional gift for a third anniversary.</li>
<li><strong>Retirement</strong>, for someone finally getting time for their hobby.</li>
<li><strong>A new business or new home.</strong></li>
<li><strong>Graduation from culinary, barber or trade school.</strong></li>
</ul>"""),
      ('timing', 'Order early: timing for personalized gifts', """
<p>Personalized aprons are made to order. Allow 3–5 business days for engraving after you approve the proof, plus shipping (3–7 business days in the US, 7–21 internationally). For holidays and birthdays, ordering two to three weeks ahead is a safe margin. See our <a href="/shipping">shipping policy</a> for details.</p>
<p>Because personalized aprons are made just for the recipient, they can't be returned unless they arrive damaged, defective or with an engraving error on our part. That's why we send a proof first; take a moment to check it.</p>"""),
      ('extras', 'Make it extra special', """
<ul>
<li>Add a small tin of leather conditioner and a note pointing to our <a href="/blog/leather-apron-care-guide">care guide</a>.</li>
<li>Pair a cooking apron with a good knife or a favourite cookbook.</li>
<li>Pair a workshop apron with a marking knife or a quality pencil and rule.</li>
</ul>
<p>Ready to choose? <a href="/shop">Shop personalized leather aprons</a>, or preview colours and text with our <a href="/design-ai">apron designer</a>.</p>"""),
    ],
    'faq': [
      ('Can I personalize a leather apron as a gift?', 'Yes. We engrave a name, initials, short text or a logo on the chest patch for $15 and email a proof for you to approve first.'),
      ('How long does a personalized leather apron take?', 'Allow 3–5 business days for engraving after you approve the proof, plus shipping: 3–7 business days in the US and 7–21 internationally.'),
      ('Can I return a personalized apron?', 'Personalized aprons can\'t be returned unless they arrive damaged, defective or with an engraving error on our part. Non-personalized aprons can be returned within 30 days if unused.'),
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
  <img src="{p['image']}" alt="{e(p['image_alt'])}" loading="lazy" width="800" height="500"{(' style="object-position:' + p['card_pos'] + '"') if p.get('card_pos') else ''}>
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
    others = ''.join(card(o) for o in [x for x in POSTS if x['slug'] != p['slug']][:3])
    out = head(f"{p['seo_title']} | Custom Leather Apron", p['desc'], url, p['image'], 'article', ld) + f'''  <section class="policy-hero post-hero">
    <img class="ph-bg" src="{p.get('hero', p['image'])}" alt="" aria-hidden="true">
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
      <img class="post-img" src="{p['image']}" alt="{e(p['image_alt'])}" width="{p.get('image_size', (1200, 750))[0]}" height="{p.get('image_size', (1200, 750))[1]}"{' style="aspect-ratio:auto"' if p.get('image_size') else ''}>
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
    out = head('Leather Apron Blog: Care Guides & Buying Advice | Custom Leather Apron', desc, url, next(p['image'] for p in POSTS if p['image'].startswith('/assets/img/blog-')), 'website', ld) + f'''  <section class="policy-hero post-hero">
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
