<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\DoctorService;
use App\Services\ReportPdf;
use App\Support\App;
use App\Support\I18n;
use App\Support\Kernel;
use App\Support\LocalTime;
use App\Support\Request;
use App\Support\Response;
use App\Support\Session;
use App\Support\View;

/**
 * Doctor screen, PDF report and share links (F27–F29).
 */
final class DoctorController
{
    public function index(Request $request): Response
    {
        $user = $this->user();
        $service = DoctorService::make();
        $page = $service->page($user, DoctorService::period($request->query('days')));
        $today = $page['today'];

        return Response::html(View::render('doctor/index', [
            'title' => t('nav.doctor'),
            'user' => $user,
            'd' => $page,
            'shares' => $service->shares($user),
            'shareUrl' => Session::flash('share_url'),
            'report' => ['from' => LocalTime::addDays($today, -(DoctorService::DEFAULT_PERIOD - 1)), 'to' => $today],
            'flash' => Session::flash('doctor'),
            'error' => Session::flash('doctor_error'),
            'nav' => 'doctor',
        ]));
    }

    public function report(Request $request): Response
    {
        $user = $this->user();
        $service = DoctorService::make();
        $range = $service->reportRange($user, (string) ($request->query('from') ?? ''), (string) ($request->query('to') ?? ''));
        if (is_string($range)) {
            Session::flash('doctor_error', $range);

            return Response::redirect('/doctor');
        }
        $i18n = App::i18n();
        $previous = $i18n->locale();
        $lang = (string) ($request->query('lang') ?? '');
        if (I18n::isSupported($lang)) {
            $i18n->setLocale($lang);
        }
        try {
            $pdf = (new ReportPdf())->render($service->report($user, $range[0], $range[1]));
            $filename = t('report.filename', ['from' => $range[0], 'to' => $range[1]]) . '.pdf';
        } finally {
            $i18n->setLocale($previous);
        }

        return new Response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Length' => (string) strlen($pdf),
            'Content-Disposition' => "attachment; filename=\"report.pdf\"; filename*=UTF-8''" . rawurlencode($filename),
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function share(Request $request): Response
    {
        $token = DoctorService::make()->createShare($this->user(), (int) ($request->input('days') ?? 0));
        if ($token === null) {
            Session::flash('doctor_error', 'share.error.days');
        } else {
            // Shown once: only the hash is stored (SPEC §10.4).
            Session::flash('share_url', $this->baseUrl($request) . '/s/' . $token);
        }

        return Response::redirect('/doctor');
    }

    public function revoke(Request $request): Response
    {
        if (DoctorService::make()->revokeShare($this->user(), (int) $request->param('id'))) {
            Session::flash('doctor', 'share.flash.revoked');
        }

        return Response::redirect('/doctor');
    }

    private function baseUrl(Request $request): string
    {
        $configured = rtrim((string) App::config()->get('app.url', ''), '/');

        return $configured !== '' && $configured !== 'https://example.com' ? $configured : $request->baseUrl();
    }

    /** @return array<string, mixed> */
    private function user(): array
    {
        return (array) Kernel::auth()->user();
    }
}
