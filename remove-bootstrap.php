<?php
// Run once from the project folder: php remove-bootstrap.php
$root = __DIR__;
if (!is_file("$root/assets/css/base.css") || !is_file("$root/assets/js/ui.js")) {
    exit("First copy base.css into assets/css and ui.js into assets/js.\n");
}
$changed = [];
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    $path = str_replace('\\', '/', $file->getPathname());
    if (substr($path, -4) !== '.php' || $path === str_replace('\\', '/', __FILE__) || strpos($path, '/vendor/') !== false) {
        continue;
    }
    $old = file_get_contents($path);
    // Folder depth decides how many ../ are needed
    $relative = substr($path, strlen(str_replace('\\', '/', $root)) + 1);
    $up = str_repeat('../', substr_count($relative, '/'));
    $css = strpos($relative, 'includes/') === 0 ? "<?php echo appUrl('assets/css/base.css'); ?>" : $up . 'assets/css/base.css';
    $js = strpos($relative, 'includes/') === 0 ? "<?php echo appUrl('assets/js/ui.js'); ?>" : $up . 'assets/js/ui.js';
    $new = preg_replace('~https://[^"\']*/bootstrap(?:@|/)[^"\']*bootstrap(?:\.min)?\.css~', $css, $old);
    $new = preg_replace('~https://[^"\']*/bootstrap(?:@|/)[^"\']*bootstrap(?:\.bundle)?(?:\.min)?\.js~', $js, $new);
    $new = preg_replace('~(<(?:link|script)[^>]*(?:base\.css|ui\.js)[^>]*?)\s+(?:integrity|crossorigin)="[^"]*"~', '$1', $new);
    if ($new !== $old) {
        file_put_contents($path, $new);
        $changed[] = $relative;
    }
}
echo count($changed) . " files changed:\n" . implode("\n", $changed) . "\n";
