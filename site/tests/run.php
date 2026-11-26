<?php

// Dependency-free tests for the frog site: php site/tests/run.php

require __DIR__.'/../lib.php';

$failures = 0;
function check(bool $ok, string $label): void
{
    global $failures;
    echo ($ok ? '  ok   ' : '  FAIL ').$label."\n";
    $failures += $ok ? 0 : 1;
}

$root = __DIR__.'/fixtures';

// loads a frog
$f1 = loadFrog($root, 1);
$f3 = loadFrog($root, 3);
check($f1['name'] === 'Council of Frogs #1' && $f1['rarify'] === 23 && str_ends_with($f1['image'], 'fixtures/images/1.png'), 'loads a frog');
check($f3['traits'] === [['Body', 'Poisonous']] && $f3['rarify'] === null, 'hides None traits');

// rejects a missing image
try {
    loadFrog($root, 4);
    check(false, 'rejects a missing frog');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), 'Frog 4'), 'rejects a missing frog');
}

// escapes metadata
$p2 = renderFrogPage(loadFrog($root, 2), 3);
check(str_contains($p2, 'Frog &lt;b&gt;&amp;&quot;x&quot;&lt;/b&gt;') && str_contains($p2, 'A &amp; B') && ! str_contains($p2, '<b>&'), 'escapes metadata');

// first and last frog navigation
$p1 = renderFrogPage($f1, 3);
$p3 = renderFrogPage($f3, 3);
check(! str_contains($p1, 'href="/0/"') && str_contains($p1, 'href="/2/"'), 'first frog has no previous link');
check(str_contains($p3, 'href="/2/"') && ! str_contains($p3, 'href="/4/"'), 'last frog has no next link');

// optional rarify score
check(! str_contains($p3, 'Rarify score') && str_contains($p1, 'Rarify score: 23'), 'optional rarify score');

// seo tags and copy
check(str_contains($p1, '<title>Council of Frogs #1 | Council of Frogs</title>')
    && str_contains($p1, '<link rel="canonical" href="https://frogs.shadowkite.io/1/">')
    && str_contains($p1, '<meta property="og:image" content="https://frogs.shadowkite.io/img/1.png">')
    && str_contains($p1, 'All frogs found their owners during the mint.')
    && str_contains($p1, 'https://t.me/counciloffrogs')
    && str_contains($p1, 'https://leap.shadowkite.io/')
    && str_contains($p1, 'href="/frogs/"'), 'seo tags and copy');

// gallery and sitemap
$frogs = [$f1, loadFrog($root, 2), $f3];
check(substr_count(renderGallery($frogs), 'loading="lazy"') === 3, 'gallery lists every frog');
check(substr_count(renderSitemap([1, 2, 3]), '<loc>') === 5, 'sitemap has root, gallery and frogs');
check(str_contains(renderSitemap([1]), '<loc>https://frogs.shadowkite.io/1/</loc>') && str_contains(renderGallery($frogs), 'href="/1/"'), 'sitemap and gallery use the slash URLs nginx serves');

// generates a site from fixtures
$out = sys_get_temp_dir().'/frogsite-'.uniqid();
exec('php '.escapeshellarg(__DIR__.'/../generate.php').' --root='.escapeshellarg($root).' --out='.escapeshellarg($out).' --count=3 2>&1', $lines, $code);
$files = ['1/index.html', '2/index.html', '3/index.html', 'frogs/index.html', 'img/3.png', 'frog-style.css', '404.html', 'sitemap.xml', 'robots.txt'];
check($code === 0 && array_filter($files, fn ($f) => ! is_file("{$out}/{$f}")) === [], 'generates every file');
check(str_contains((string) @file_get_contents("{$out}/2/index.html"), 'Frog &lt;b&gt;'), 'generated page is escaped');
check(str_contains((string) @file_get_contents("{$out}/robots.txt"), 'Sitemap: https://frogs.shadowkite.io/sitemap.xml'), 'robots.txt points to the sitemap');

// fails cleanly on a missing frog
$out2 = sys_get_temp_dir().'/frogsite-'.uniqid();
exec('php '.escapeshellarg(__DIR__.'/../generate.php').' --root='.escapeshellarg($root).' --out='.escapeshellarg($out2).' --count=4 2>&1', $lines2, $code2);
check($code2 === 1 && ! file_exists($out2) && ! file_exists("{$out2}.tmp") && str_contains(implode("\n", $lines2), 'Frog 4'), 'fails cleanly on a missing frog');

echo $failures ? "\n{$failures} failed\n" : "\nall passed\n";
exit($failures ? 1 : 0);
