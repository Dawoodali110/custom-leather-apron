# GEO / AI Search Analysis — customleatherapron.us

**Date tested:** 2026-12-03  **Recheck:** 2027-01-02 (re-run the same 6 queries below)
**Scope:** Google AI Overviews & AI Mode, ChatGPT Search, Perplexity, Claude, Bing Copilot

> Google's own position (AI optimization guide, Search Central): optimizing for generative AI search *is* SEO.
> Everything below is ordinary SEO, applied to the places AI tools pull answers from.
> The score is this audit's own checklist score, not a measured citation rate. No paid AI-visibility tool was used.

---

## 1. GEO Readiness Score: **60 / 100** (once the pending upload is live)

| Area | Weight | Score | Why |
|---|---|---|---|
| Citability (clear, quotable answers) | 25 | 15 | Home FAQ, category buying guides and a new 5-question Q&A on every product page. No original data or first-hand stories yet. |
| Structure (headings, lists, Q&A) | 20 | 16 | One H1 per page, H2s on every product page, lists for features and specs. No comparison table between aprons. |
| Multi-modal | 15 | 8 | Good product photos and an interactive designer. No video. |
| Authority & brand signals | 20 | 5 | No named people, no reviews, no third-party mentions, a generic brand name, and a broken email domain (see §6). |
| Technical access | 20 | 16 | Server-rendered product and category pages, every AI crawler allowed, image sitemap, fast pages. Header and footer still need JavaScript. |

Live today the score is lower (~52) because the product Q&A, H2s and related links are waiting to be uploaded.

## 2. Platform readiness (qualitative — not measured)

| Platform | Readiness | Main blocker |
|---|---|---|
| Google AI Overviews / AI Mode | Fair | The site is ~1 day old and not yet indexed for brand or category searches. AI Overviews mostly cite pages that already rank. |
| ChatGPT Search | Fair (technical) / Poor (entity) | Pages are readable without JavaScript and OAI-SearchBot is allowed, but nothing on the web mentions the brand yet. |
| Perplexity | Poor | Perplexity leans heavily on community sources (Reddit, forums) — the brand has none. |
| Claude | Fair (technical) | Claude-SearchBot allowed; same entity gap. |
| Bing Copilot | Unknown | Not checked in Bing Webmaster Tools; the site should be added and the sitemap submitted there. |

## 3. Search & Entity Grounding Check (WebSearch Proxy)

Point-in-time disclaimer: AI and search answers change by session, location and model. These 6 searches are directional evidence, not a ranking.

| # | Query | Type | Appeared? | Domain cited? | Sources returned | Factual errors |
|---|---|---|---|---|---|---|
| 1 | Custom Leather Apron customleatherapron.us | Brand | No | No | custommade.com (Kerry's Custom Leather), mahileather.com, ebay.com, etsy.com, popularwoodworking.com | None observed — but the brand phrase returns other makers (see §6) |
| 2 | "Custom Leather Apron" Rosamond California | Brand | No | No | bbb.org, ebay.com, custommade.com, mahileather.com, angelusdirect.com, weaverleathersupply.com | None observed |
| 3 | best custom leather apron with logo engraving | Category | No | No | mahileather.com, etsy.com, chefscotton.com, customink.com | None observed |
| 4 | personalized leather barber apron with clipper pockets | Category | No | No | etsy.com, notonthehighstreet.com, mahileather.com, wayfair.ie | None observed |
| 5 | how to choose a leather chef apron | Use-case | No | No | dalstrong.com, americastestkitchen.com, souschef.co.uk, droppe.com, chefscotton.com | None observed |
| 6 | how to clean and care for a leather apron | Use-case | No | No | lusini.com, boska.com, chefscotton.com, hedleyandbennett.com | None observed |

**Reading:** expected for a brand-new domain. Competitors that do appear (MAHI Leather, ChefsCotton) win with dedicated how-to articles (cleaning, choosing, logo engraving) and many marketplace listings.

## 4. AI Crawler Access (robots.txt, live)

Search citability and model training are separate — each line is a separate finding.

**Search / answer citability**

| Crawler | Governs | Status |
|---|---|---|
| Googlebot | Google Search, AI Overviews, AI Mode | Allowed |
| OAI-SearchBot | ChatGPT Search citations | Allowed |
| Claude-SearchBot | Claude search citations | Allowed |
| PerplexityBot | Perplexity answers | Allowed |
| Bingbot | Bing / Copilot | Allowed |
| Applebot | Siri / Spotlight / Safari | Allowed (default `*` group) |

**User-triggered fetchers:** ChatGPT-User, Claude-User, Perplexity-User — Allowed.

**Model training (licensing choice, not visibility)**

| Crawler | Governs | Status |
|---|---|---|
| GPTBot | OpenAI training | Allowed |
| ClaudeBot | Anthropic training | Allowed |
| Google-Extended | Gemini / Vertex training & grounding (not Search) | Allowed |
| Applebot-Extended | Apple Intelligence training | Allowed |
| CCBot | Common Crawl | Allowed (default `*` group) |

Blocked for everyone: `/admin.html`, `/api/` (correct). No hidden text or AI-directed instructions found anywhere on the site.

## 5. llms.txt Status

Present at `/llms.txt`, generated from the live catalogue whenever settings are saved (products, prices, colours, policies, contact, social links). Google states it does not use llms.txt; it may help other tools. **No ranking weight given in this score.** Note: it currently publishes the broken `sales@customleatherapron.com` address — it will update automatically once the email is changed in the dashboard.

## 6. Off-Site Entity Consistency

| Platform | URL | Links to site | Name match | Facts | Notes |
|---|---|---|---|---|---|
| Instagram | instagram.com/customleatherapron | Not verified | Yes | Not verified | Login wall; check the bio link points to https://customleatherapron.us |
| Facebook | facebook.com/customleatherapron | Not verified | Yes | Not verified | Add website, phone and Rosamond address in Page info |
| Pinterest | pinterest.com/customleatherapron | Not verified | Yes | Not verified | Claim the website in Pinterest so pins show your domain |
| Email domain | customleatherapron.com | **No** | — | **Contradiction** | Redirects to calaveratoolworks.com (Calavera Tool Works, a different leather brand). **No MX record → email to this domain cannot be delivered.** |
| Google Business Profile | — | — | — | — | None found |
| Wikipedia / Wikidata | — | — | — | — | None (normal for a new small business; don't create one) |

**fact_contradictions**
1. **Critical (business, not only SEO):** the site, schema, footer, policies and llms.txt all list `sales@customleatherapron.com`, but that domain has no mail server and forwards to another company's website. Customer emails will bounce, and if the dashboard alert address is still this one, order alerts are lost too.
2. The brand name "Custom Leather Apron" is a generic product phrase. Searches for it return other makers (Kerry's Custom Leather, Custom Leather Craft). AI tools will struggle to treat it as one business unless the name, domain, address and phone appear together, consistently, on several profiles.

## 7. Passage-Level Citability

Good answer blocks already live or pending:
- Home FAQ: "Can I put my own logo on a leather apron?" — direct "Yes…" answer with the $15 price and proof step.
- Category guides (pending): e.g. "Hair brushes right off" on the barber page.
- **New (pending):** 5 Q&As on every product page — logo engraving, delivery time, fit, returns, care — each answer starts with the direct answer and uses exact facts from the policy pages.

Weak spots: About page has no named maker or workshop story (Google's "Who / How / Why" test); no page answers "how to clean a leather apron" in depth, which competitors rank for.

## 8. Server-Side Rendering Check

| Content | Without JavaScript |
|---|---|
| Home, About, Contact, policies, Design-with-AI | Full text present |
| Product pages | Name, price, photo, thumbnails, description, specs, Q&A, related products, Product + Breadcrumb schema (via render.php) |
| Category pages | H1, intro, product cards, category guide |
| Header menu and footer (links, contact, social icons) | **Missing** — drawn by JavaScript only |

## 9. Top 5 Highest-Impact Changes

1. **Fix the email address (critical).** Create `sales@customleatherapron.us` in hosting.com → Emails, then change it in Dashboard → Settings → Contact details and Email. Every page, the schema and llms.txt update automatically.
2. **Upload the pending work** (product Q&A, H2s, related links, category guides, layout fixes) — waiting only for a hosting.com sign-in.
3. **Build the entity off-site:** Google Business Profile with the Rosamond address; website + phone + address on Facebook, Instagram and Pinterest; list the aprons on Etsy/Amazon Handmade linking back. Use exactly "Custom Leather Apron" + customleatherapron.us everywhere.
4. **Collect real reviews** (Judge.me, Google reviews) and show them on product pages; add `aggregateRating` only when real reviews exist.
5. **Publish 2–3 first-hand guides:** how you engrave a logo (with real workshop photos), how to clean and condition a leather apron, chef vs barber vs workshop apron comparison table.

## 10. Schema Recommendations

- Organization: add `sameAs` (Instagram, Facebook, Pinterest — published by the dashboard), `contactPoint` with the corrected email, and `foundingDate` / `founder` only if real.
- Product: done (offers, shipping, returns, sku per colour). Add `aggregateRating`/`review` only from genuine reviews.
- LocalBusiness or Store with the Rosamond address and opening hours, if customers can visit or call during set hours.
- **No FAQPage schema on product pages** — Google limits FAQ rich results to government/health sites; the visible Q&A is what matters.
- If product photos are AI-generated, Merchant Center requires IPTC `DigitalSourceType: TrainedAlgorithmicMedia` metadata in the image files.

## 11. Content Reformatting Suggestions

- **About page:** add who makes the aprons (real name or "our two-person workshop in Rosamond"), how long you have done leatherwork, and 2–3 real workshop photos. Do not invent history.
- **Home hero:** "Built for a Lifetime of Work" sits next to a 1-year warranty; consider "Built for Years of Hard Work" to avoid a claim AI tools may quote against you.
- **Comparison table** on shop.html: apron, best for, material, pockets, price — easy for AI tools to lift whole.
- **Care guide page:** expand the About-page care section into its own page with a direct first-paragraph answer.

---
Sources checked: live site files, robots.txt, llms.txt, DNS for customleatherapron.com (MX: none; NS: domaincontrol.com), redirect to calaveratoolworks.com, 6 WebSearch queries on 2026-12-03.
