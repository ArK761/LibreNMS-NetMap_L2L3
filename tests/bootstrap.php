<?php

// Pure logic tests: no LibreNMS needed. Uses the plugin autoloader if composer installed it, else a tiny PSR-4 loader.
$composer = __DIR__.'/../vendor/autoload.php';
if (is_file($composer)) {
    require $composer;

    return;
}

spl_autoload_register(function (string $class): void {
    foreach (['ArK761\\NetMapL2L3\\Tests\\' => __DIR__.'/', 'ArK761\\NetMapL2L3\\' => __DIR__.'/../src/'] as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $dir.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
            if (is_file($file)) {
                require $file;
            }

            return;
        }
    }
});
