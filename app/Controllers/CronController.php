<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\CronRunner;
use App\Support\App;
use App\Support\Request;
use App\Support\Response;

/**
 * Web-cron endpoint: GET /cron/run?token=... (SPEC §9.2).
 */
final class CronController
{
    public function run(Request $request): Response
    {
        $expected = (string) App::config()->get('cron.token', '');
        $token = (string) $request->query('token', '');
        if ($expected === '' || $expected === 'CHANGE_ME' || !hash_equals($expected, $token)) {
            return Response::text('Forbidden', 403)->withHeader('X-Robots-Tag', 'noindex, nofollow');
        }

        $report = (new CronRunner())->run();

        return Response::text($report)->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
