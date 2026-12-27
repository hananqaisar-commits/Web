<?php

const OUTPUT_DIR = __DIR__.'/../../dist';

function publish(string $path, string $contents): void {
    $file = OUTPUT_DIR.$path;
    if (!is_dir(dirname($file))) mkdir(dirname($file), 0755, true);
    file_put_contents($file, $contents);
}

// Only clear a generated directory owned by this build.
function prepareOutput(): void {
    if (is_link(OUTPUT_DIR)) throw new RuntimeException('Refusing symlink output');
    if (is_dir(OUTPUT_DIR)) {
        $headers = OUTPUT_DIR.'/_headers';
        if (!is_file(OUTPUT_DIR.'/_routes.json') || !is_file($headers)
            || !str_starts_with(file_get_contents($headers), '# Axxis Travel static build')) {
            throw new RuntimeException('Unexpected existing dist directory');
        }
        $files = new RecursiveDirectoryIterator(OUTPUT_DIR, FilesystemIterator::SKIP_DOTS);
        foreach (new RecursiveIteratorIterator($files, RecursiveIteratorIterator::CHILD_FIRST) as $entry) {
            if ($entry->isLink() || !$entry->isDir()) unlink($entry->getPathname());
            else rmdir($entry->getPathname());
        }
    }
    publish('/_headers', file_get_contents(dirname(__DIR__, 2).'/deploy/headers'));
    publish('/_routes.json', json_encode(['version' => 1, 'include' => ['/api/enquiry'], 'exclude' => []]));
}
