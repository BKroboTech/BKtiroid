<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\DoseLogRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\InventoryRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\PrescriptionRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\SupplyRepository;
use App\Services\DoseService;
use App\Services\NotificationFactory;
use App\Services\SupplyService;
use App\Support\App;
use App\Support\Kernel;
use App\Support\Request;
use App\Support\Response;
use App\Support\Session;
use App\Support\View;

/**
 * "Bugün" screen (F01–F04, F12).
 */
final class TodayController
{
    public function index(Request $request): Response
    {
        $user = $this->user();
        $state = $this->service()->today($user);

        return Response::html(View::render('today/index', [
            'title' => t('nav.today'),
            'user' => $user,
            'state' => $state,
            'warnings' => $state['setup'] === null ? $this->supply()->warnings($user) : [],
            'notify' => $state['setup'] === null ? NotificationFactory::make()->todayInfo($user, $state) : null,
            'flash' => Session::flash('today'),
            'nav' => 'today',
        ]));
    }

    public function take(Request $request): Response
    {
        $user = $this->user();
        $strengthId = (int) ($request->input('strength_id') ?? 0);
        $result = $this->service()->take($user, $strengthId, $request->input('confirm') === '1');

        if ($result['status'] === 'confirm') {
            return Response::html(View::render('today/confirm', [
                'title' => t('today.confirm.title'),
                'user' => $user,
                'result' => $result,
                'strength_id' => $strengthId,
                'action' => '/dose/take',
                'time' => '',
                'cancel' => '/',
                'nav' => 'today',
            ]));
        }
        if ($result['status'] === 'invalid') {
            Session::flash('today', 'today.flash.invalid');
        }

        return Response::redirect('/');
    }

    public function takeAll(Request $request): Response
    {
        $this->service()->takeAll($this->user());

        return Response::redirect('/');
    }

    /** F07 — remind again in N minutes (delivered by the next cron run). */
    public function snooze(Request $request): Response
    {
        $until = NotificationFactory::make()->snooze($this->user());
        if ($until !== null) {
            Session::flash('today', 'notify.flash.snoozed');
        }

        return Response::redirect('/');
    }

    public function undo(Request $request): Response
    {
        if ($this->service()->undoLast($this->user())) {
            Session::flash('today', 'today.flash.undone');
        }

        return Response::redirect('/');
    }

    public function delete(Request $request): Response
    {
        $user = $this->user();
        $date = $this->service()->delete($user, (int) $request->param('id'));
        if ($date !== null && $date !== $this->service()->todayDate($user)) {
            Session::flash('day', 'today.flash.deleted');

            return Response::redirect('/calendar/day/' . $date);
        }
        if ($date !== null) {
            Session::flash('today', 'today.flash.deleted');
        }

        return Response::redirect('/');
    }

    public function editTime(Request $request): Response
    {
        $user = $this->user();
        $state = $this->service()->today($user);
        if ($state['entries'] === []) {
            return Response::redirect('/');
        }

        return Response::html(View::render('today/time', [
            'title' => t('today.time.title'),
            'user' => $user,
            'state' => $state,
            'error' => Session::flash('today_time'),
            'action' => '/dose/time',
            'back' => '/',
            'back_label' => t('nav.today'),
            'nav' => 'today',
        ]));
    }

    public function saveTime(Request $request): Response
    {
        $user = $this->user();
        $state = $this->service()->today($user);
        $times = [];
        foreach ($state['entries'] as $entry) {
            $value = $request->input('time_' . (int) $entry['id']);
            if ($value !== null) {
                $times[(int) $entry['id']] = $value;
            }
        }
        if (!$this->service()->updateTimes($user, $times)) {
            Session::flash('today_time', 'today.time.invalid');

            return Response::redirect('/dose/time');
        }
        Session::flash('today', 'today.flash.time_saved');

        return Response::redirect('/');
    }

    /** @return array<string, mixed> */
    private function user(): array
    {
        return (array) Kernel::auth()->user();
    }

    private function supply(): SupplyService
    {
        $db = App::db();

        return new SupplyService(
            new MedicationRepository($db),
            new DosePlanRepository($db),
            new InventoryRepository($db),
            new SupplyRepository($db),
            new PrescriptionRepository($db),
            new SettingsRepository($db),
        );
    }

    private function service(): DoseService
    {
        $db = App::db();

        return new DoseService(
            new MedicationRepository($db),
            new DosePlanRepository($db),
            new DoseLogRepository($db),
            new SettingsRepository($db),
            null,
            new InventoryRepository($db),
        );
    }
}
