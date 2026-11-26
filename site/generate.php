<?php

// Builds the static frog site: php site/generate.php [--root=<repo>] [--out=<dir>] [--count=2500]
// Writes to <out>.tmp and only renames it to <out> when every frog loaded, so a failed run leaves nothing behind.

require __DIR__.'/lib.php';

$options = getopt('', ['root:', 'out:', 'count:']);
$root = rtrim($options['root'] ?? dirname(__DIR__), '/');
$out = rtrim($options['out'] ?? __DIR__.'/dist', '/');
$count = (int) ($options['count'] ?? 2500);
$tmp = "{$out}.tmp";

function removeTree(string $dir): void
{
    if (! file_exists($dir)) {
        return;
    }
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($items as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($dir);
}

function write(string $path, string $content): void
{
    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0755, true);
    }
    file_put_contents($path, $content);
}

removeTree($tmp);
try {
    $frogs = [];
    for ($id = 1; $id <= $count; $id++) {
        $frogs[] = loadFrog($root, $id);
    }

    foreach ($frogs as $frog) {
        write("{$tmp}/{$frog['id']}/index.html", renderFrogPage($frog, $count));
        write("{$tmp}/img/{$frog['id']}.png", (string) file_get_contents($frog['image']));
    }
    write("{$tmp}/frogs/index.html", renderGallery($frogs));
    write("{$tmp}/sitemap.xml", renderSitemap(array_column($frogs, 'id')));
    write("{$tmp}/robots.txt", "User-agent: *\nAllow: /\n\nSitemap: ".SITE_URL."/sitemap.xml\n");
    write("{$tmp}/frog-style.css", (string) file_get_contents(__DIR__.'/style.css'));
    write("{$tmp}/404.html", (string) file_get_contents(__DIR__.'/404.html'));
} catch (Throwable $e) {
    removeTree($tmp);
    fwrite(STDERR, $e->getMessage()."\n");
    exit(1);
}

removeTree($out);
rename($tmp, $out);
echo "Generated {$count} frog pages in {$out}\n";
