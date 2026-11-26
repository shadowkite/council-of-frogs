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
check(! str_contains($p1, 'href="/0"') && str_contains($p1, 'href="/2"'), 'first frog has no previous link');
check(str_contains($p3, 'href="/2"') && ! str_contains($p3, 'href="/4"'), 'last frog has no next link');

// optional rarify score
check(! str_contains($p3, 'Rarify score') && str_contains($p1, 'Rarify score: 23'), 'optional rarify score');

// seo tags and copy
check(str_contains($p1, '<title>Council of Frogs #1 | Council of Frogs</title>')
    && str_contains($p1, '<link rel="canonical" href="https://frogs.shadowkite.io/1">')
    && str_contains($p1, '<meta property="og:image" content="https://frogs.shadowkite.io/img/1.png">')
    && str_contains($p1, 'All frogs found their owners during the mint.')
    && str_contains($p1, 'https://t.me/counciloffrogs')
    && str_contains($p1, 'https://leap.shadowkite.io/')
    && str_contains($p1, 'href="/frogs/"'), 'seo tags and copy');

// gallery and sitemap
$frogs = [$f1, loadFrog($root, 2), $f3];
check(substr_count(renderGallery($frogs), 'loading="lazy"') === 3, 'gallery lists every frog');
check(substr_count(renderSitemap([1, 2, 3]), '<loc>') === 5, 'sitemap has root, gallery and frogs');

echo $failures ? "\n{$failures} failed\n" : "\nall passed\n";
exit($failures ? 1 : 0);
