<?php

declare(strict_types=1);

/*
 * BKtiroid front controller — the only PHP entry point in the web root.
 */

/** @var \App\Support\Kernel $kernel */
$kernel = require dirname(__DIR__) . '/app/bootstrap.php';

$kernel->handle(\App\Support\Request::fromGlobals())->send();
