# Frog Pages Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Generate a static HTML page per frog (#1–#2500), a gallery, sitemap, robots.txt and 404 page for frogs.shadowkite.io, and serve them next to the existing landing page.

**Architecture:** `site/lib.php` holds pure functions (load + validate one frog, render a frog page, the gallery, the sitemap); `site/generate.php` is the CLI that loops over 1–2500 and writes `site/dist/`; `site/deploy.sh` rsyncs dist to the server; the nginx vhost stops falling back to the landing page.

**Tech Stack:** PHP 8.3 CLI without extensions beyond core (no mbstring: local PHP lacks it), plain HTML/CSS. Tests: `site/tests/run.php`, a dependency-free assert script, run with `php site/tests/run.php` (or `docker run --rm -v "$PWD":/r -w /r php:8.3-cli php site/tests/run.php`).

**Spec:** `docs/superpowers/specs/2026-11-26-frog-pages-design.md`

## Global Constraints

- All 2,500 frogs (#1–#2500) get a page at `/<id>/` (served as `/<id>`); English text only.
- Traits shown: every attribute whose value is not `None`; show `Rarify score: N` when `rarify_score` exists.
- "How to get one" copy, verbatim: *All frogs found their owners during the mint. To adopt one now, ask around in the Telegram group: holders sometimes part with theirs. Already own a frog? Send it to another chain with the Frog bridge.* — links `https://t.me/counciloffrogs` and `https://leap.shadowkite.io/`.
- Base URL `https://frogs.shadowkite.io`; images served from `/img/<id>.png` (copied from `images/<id>.png`).
- Every value from JSON is HTML-escaped with `htmlspecialchars(..., ENT_QUOTES)`.
- A missing/invalid `json/<id>.json` or `images/<id>.png` aborts generation (exit 1) naming the id; nothing is deployed from a failed run.
- Deploy never deletes the landing page files (rsync without `--delete`).

## Review Focus

- A name or trait containing `<`, `&` or quotes must render as text, not markup. → Task 1 test `escapes metadata`.
- Frog #1 has no previous link and #2500 no next link. → Task 1 test `first and last frog navigation`.
- A frog without `rarify_score` renders without the score line. → Task 1 test `optional rarify score`.
- Unknown paths must return 404 after deploy, not the landing page. → Task 3 live check.
- The landing page (`/`) must keep working after deploy. → Task 3 live check.

---

### Task 1: Frog rendering library

**Files:** Create `site/lib.php`, `site/tests/run.php`, `site/tests/fixtures/json/{1,2,3}.json`, `site/tests/fixtures/images/{1,2,3}.png` (tiny PNGs).

**Interfaces — produces:**
- `loadFrog(string $root, int $id): array` → `['id' => int, 'name' => string, 'traits' => list<array{0:string,1:string}>, 'rarify' => ?int, 'image' => string /* absolute source png path */]`; throws `RuntimeException("Frog {$id}: …")` when the json or png is missing, or `name`/`attributes` are absent.
- `renderFrogPage(array $frog, int $total): string` — full HTML document: `<title>{name} | Council of Frogs</title>`, meta description `"{name}: " . traits joined as "Body: Poisonous, Eyes: Mad, …"`, `<link rel="canonical" href="https://frogs.shadowkite.io/{id}">`, `og:title`, `og:image` = `https://frogs.shadowkite.io/img/{id}.png`, `<img src="/img/{id}.png" alt="{name}">`, a trait list, the score line, the how-to-get-one block (Global Constraints copy), a Telegram button, previous/next links (`/{id-1}`, `/{id+1}`) and a link to `/frogs/`.
- `renderGallery(array $frogs): string` — grid of links `/{id}` with `<img loading="lazy" src="/img/{id}.png" alt="{name}">`.
- `renderSitemap(array $ids): string` — `<urlset>` with `https://frogs.shadowkite.io/`, `/frogs/` and `/{id}` for each id.

- [ ] **Step 1: Failing tests** in `site/tests/run.php` (tiny `check(bool $ok, string $label)` helper, exit 1 on any failure), using the fixtures (1: normal with rarify, 2: name `Frog <b>&"x"</b>` and a trait value `A & B`, 3: no rarify, one `None` trait):
  - `loads a frog` — traits exclude `None`, rarify 23 for #1, image path ends `fixtures/images/1.png`.
  - `rejects a missing image` — deleting nothing; call `loadFrog` with id 4 → RuntimeException containing `Frog 4`.
  - `escapes metadata` — page for #2 contains `Frog &lt;b&gt;&amp;&quot;x&quot;&lt;/b&gt;` and `A &amp; B`, not `<b>`.
  - `first and last frog navigation` — page for #1 with total 3 has no `href="/0"` and has `href="/2"`; #3 has `href="/2"` and no `href="/4"`.
  - `optional rarify score` — #3 page has no `Rarify score`; #1 has `Rarify score: 23`.
  - `seo tags` — canonical, og:image and `<title>Council of Frogs #1 | Council of Frogs</title>` present; the how-to-get-one sentence and `https://t.me/counciloffrogs` present.
  - `gallery and sitemap` — gallery has 3 `loading="lazy"` images; sitemap has 5 `<loc>` (root, /frogs/, 3 frogs).
- [ ] **Step 2: Run** `php site/tests/run.php` → fails (functions undefined).
- [ ] **Step 3: Implement** `site/lib.php`. Pages link one stylesheet `/frog-style.css`; keep markup simple and mobile-friendly.
- [ ] **Step 4: Run** → all checks pass. **Commit** `feat: frog page rendering`.

### Task 2: Generator CLI and assets

**Files:** Create `site/generate.php`, `site/style.css`, `site/404.html`; Test: extend `site/tests/run.php`.

**Interfaces — consumes** Task 1. **Produces** `php site/generate.php [--root=<repo root>] [--out=<dir>] [--count=2500]` writing `<out>/<id>/index.html`, `<out>/frogs/index.html`, `<out>/img/<id>.png`, `<out>/frog-style.css`, `<out>/404.html`, `<out>/sitemap.xml`, `<out>/robots.txt` (`User-agent: *` / `Allow: /` / `Sitemap: https://frogs.shadowkite.io/sitemap.xml`). Prints `Generated N frog pages`. On any `RuntimeException`: prints it, exit 1, and leaves no partial `<out>` (write to `<out>.tmp`, rename at the end).

- [ ] **Step 1: Failing test** `generates a site from fixtures` — run the CLI against the fixtures with `--count=3 --out=<tmp>`; assert the files above exist, `<tmp>/2/index.html` contains the escaped name, robots.txt has the Sitemap line; and `fails cleanly on a missing frog` — `--count=4` exits 1 and `<tmp2>` does not exist.
- [ ] **Step 2: Run** → fails. **Step 3: Implement.** 404.html: "This frog hopped away." with links to `/` and `/frogs/`.
- [ ] **Step 4: Run** tests → pass; then run for real `php site/generate.php` → `Generated 2500 frog pages`; spot-check `site/dist/1502/index.html` in a browser-free way (grep title, image, traits). **Commit** `feat: generate frog site`.

### Task 3: Deploy and nginx

**Files:** Create `site/deploy.sh`; modify the server's `/etc/nginx/sites-available/frogs.shadowkite.io` (not in the repo).

- [ ] **Step 1:** `deploy.sh`: abort if `site/dist/sitemap.xml` is missing; `rsync -az -e "ssh -p 60000" site/dist/ root@188.166.116.164:/var/www/frogs/` (no `--delete`); `chown -R` to match the existing owner of `/var/www/frogs`.
- [ ] **Step 2:** On the server: back up the vhost, change `try_files $uri $uri/ /index.html;` to `try_files $uri $uri/ =404;` and add `error_page 404 /404.html;`; `nginx -t`, reload.
- [ ] **Step 3: Verify live:** `/` 200 (landing), `/1502` 200 with title `Council of Frogs #1502 | Council of Frogs`, `/img/1502.png` 200 image/png, `/frogs/` 200, `/sitemap.xml` 2,502 `<loc>`, `/9999` 404 with the 404 page, `/robots.txt` has the Sitemap line, GoatCounter script present on `/1502`.
- [ ] **Step 4: Commit** `feat: deploy script for the frog site`; push after the owner's go.
