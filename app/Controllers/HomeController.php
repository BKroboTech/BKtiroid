<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\Kernel;
use App\Support\Request;
use App\Support\Response;
use App\Support\Version;
use App\Support\View;

/**
 * Placeholder home screen until the "Bugün" screen lands in v0.2.0.
 */
final class HomeController
{
    public function index(Request $request): Response
    {
        $user = Kernel::auth()->user();

        return Response::html(View::render('home/index', [
            'title' => t('nav.today'),
            'user' => $user,
            'version' => Version::current(),
        ]));
    }
}
