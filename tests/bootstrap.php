<?php

declare(strict_types=1);

use App\Support\App;
use App\Support\Config;
use App\Support\I18n;
use App\Support\Paths;

require dirname(__DIR__) . '/vendor/autoload.php';

Paths::setRoot(dirname(__DIR__));
date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');

App::init(new Config(), new I18n(dirname(__DIR__) . '/lang', 'tr'));
