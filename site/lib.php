<?php

// Building blocks for the static frog site (frogs.shadowkite.io): one page per frog, a gallery and a sitemap.
// Pure functions; site/generate.php writes the files.

const SITE_URL = 'https://frogs.shadowkite.io';
const TELEGRAM_URL = 'https://t.me/counciloffrogs';
const BRIDGE_URL = 'https://leap.shadowkite.io/';

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * One frog from json/<id>.json and images/<id>.png under $root.
 *
 * @return array{id: int, name: string, traits: list<array{0: string, 1: string}>, rarify: ?int, image: string}
 */
function loadFrog(string $root, int $id): array
{
    $json = "{$root}/json/{$id}.json";
    $image = "{$root}/images/{$id}.png";
    if (! is_file($json)) {
        throw new RuntimeException("Frog {$id}: missing {$json}");
    }
    if (! is_file($image)) {
        throw new RuntimeException("Frog {$id}: missing {$image}");
    }
    $data = json_decode((string) file_get_contents($json), true);
    if (! is_array($data) || ! is_string($data['name'] ?? null) || ! is_array($data['attributes'] ?? null)) {
        throw new RuntimeException("Frog {$id}: {$json} has no name or attributes");
    }

    $traits = [];
    foreach ($data['attributes'] as $attribute) {
        $value = (string) ($attribute['value'] ?? '');
        if ($value !== '' && $value !== 'None') {
            $traits[] = [(string) ($attribute['trait_type'] ?? ''), $value];
        }
    }

    return [
        'id' => $id,
        'name' => $data['name'],
        'traits' => $traits,
        'rarify' => is_int($data['rarify_score'] ?? null) ? $data['rarify_score'] : null,
        'image' => $image,
    ];
}

/** The shared page frame: head with SEO tags, header with the gallery link, footer. */
function layout(string $title, string $description, string $path, string $body, ?string $image = null): string
{
    $url = SITE_URL.$path;
    $og = $image ? "\n<meta property=\"og:image\" content=\"".e($image).'">' : '';
    $telegram = e(TELEGRAM_URL);

    return <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$title}</title>
<meta name="description" content="{$description}">
<link rel="canonical" href="{$url}">
<meta property="og:title" content="{$title}">
<meta property="og:description" content="{$description}">
<meta property="og:url" content="{$url}">{$og}
<link rel="icon" href="/favicon.ico">
<link rel="stylesheet" href="/frog-style.css">
</head>
<body>
<header class="top"><a class="brand" href="/">Council of Frogs</a><a href="/frogs/">All frogs</a></header>
<main>
{$body}
</main>
<footer class="bottom"><a href="/">Council of Frogs</a> · <a href="/frogs/">All frogs</a> · <a href="{$telegram}">Telegram</a></footer>
</body>
</html>

HTML;
}

function renderFrogPage(array $frog, int $total): string
{
    $id = $frog['id'];
    $name = e($frog['name']);
    $summary = implode(', ', array_map(fn ($t) => "{$t[0]}: {$t[1]}", $frog['traits']));
    $description = e($summary === '' ? $frog['name'] : "{$frog['name']}: {$summary}");

    $traits = '';
    foreach ($frog['traits'] as [$type, $value]) {
        $traits .= '<li><span>'.e($type).'</span> '.e($value)."</li>\n";
    }
    $score = $frog['rarify'] !== null ? '<p class="score">Rarify score: '.$frog['rarify']."</p>\n" : '';
    // Frog pages live at /<id>/ (a directory with index.html); nginx redirects /<id> there.
    $prev = $id > 1 ? '<a href="/'.($id - 1).'/">&larr; #'.($id - 1).'</a>' : '<span></span>';
    $next = $id < $total ? '<a href="/'.($id + 1).'/">#'.($id + 1).' &rarr;</a>' : '<span></span>';
    $telegram = e(TELEGRAM_URL);
    $bridge = e(BRIDGE_URL);

    $body = <<<HTML
<article class="frog">
<img class="portrait" src="/img/{$id}.png" alt="{$name}" width="512" height="512">
<div class="details">
<h1>{$name}</h1>
<ul class="traits">
{$traits}</ul>
{$score}<section class="adopt">
<h2>How to get one</h2>
<p>All frogs found their owners during the mint. To adopt one now, ask around in the Telegram group: holders sometimes part with theirs. Already own a frog? Send it to another chain with the <a href="{$bridge}">Frog bridge</a>.</p>
<a class="button" href="{$telegram}">Join the Council on Telegram</a>
</section>
</div>
</article>
<nav class="pager">{$prev}<a href="/frogs/">All frogs</a>{$next}</nav>
HTML;

    return layout("{$name} | Council of Frogs", $description, "/{$id}/", $body, SITE_URL."/img/{$id}.png");
}

function renderGallery(array $frogs): string
{
    $items = '';
    foreach ($frogs as $frog) {
        $name = e($frog['name']);
        $items .= "<li><a href=\"/{$frog['id']}/\"><img loading=\"lazy\" src=\"/img/{$frog['id']}.png\" alt=\"{$name}\" width=\"160\" height=\"160\"><span>#{$frog['id']}</span></a></li>\n";
    }
    $count = count($frogs);
    $body = "<h1>All {$count} frogs</h1>\n<ul class=\"gallery\">\n{$items}</ul>";

    return layout('All frogs | Council of Frogs', "All {$count} members of the Council of Frogs.", '/frogs/', $body);
}

/** @param list<int> $ids */
function renderSitemap(array $ids): string
{
    $urls = [SITE_URL.'/', SITE_URL.'/frogs/'];
    foreach ($ids as $id) {
        $urls[] = SITE_URL."/{$id}/";
    }
    $locs = implode("\n", array_map(fn ($u) => "  <url><loc>{$u}</loc></url>", $urls));

    return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n{$locs}\n</urlset>\n";
}
