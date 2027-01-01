<?php

foreach (['bootstrap/cache', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'storage/app/private'] as $dir) {
    $path = dirname(__DIR__).'/'.$dir;
    if (! is_dir($path)) {
        mkdir($path, 0750, true);
    }
}
