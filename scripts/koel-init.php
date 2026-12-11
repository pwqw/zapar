#!/usr/bin/env php
<?php

$args = array_slice($argv, 1);
$skipComposer = in_array('--no-composer', $args, true);
$args = array_values(array_filter($args, static fn (string $arg): bool => $arg !== '--no-composer'));

if (!$skipComposer && !is_file(__DIR__ . '/../vendor/autoload.php')) {
    passthru('composer install --ansi');
}

passthru('php artisan koel:init --ansi ' . implode(' ', $args));
