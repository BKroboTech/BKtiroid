<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\DoseLogRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\InventoryRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\SettingsRepository;
use App\Services\CalendarService;
use App\Services\DoseService;
use App\Support\App;
use App\Support\Kernel;
use App\Support\LocalTime;
use App\Support\Request;
use App\Support\Response;
use App\Support\Session;
use App\Support\View;

/**
 * Calendar (F10, F11) and day detail with history editing (F13).
 */
final class CalendarController
{
    public function index(Request $request): Response
    {
        $user = $this->user();
        $view = (string) $request->query('view', 'month');
        $data = $this->calendar()->build($user, $view, $request->query('date'));

        return Response::html(View::render('calendar/index', [
            'title' => t('nav.calendar'),
            'user' => $user,
            'cal' => $data,
            'nav' => 'calendar',
        ]));
    }

    public function day(Request $request): Response
    {
        $user = $this->user();
        $date = (string) $request->param('date');
        if (!LocalTime::isDate($date) || $date > $this->doses()->todayDate($user)) {
            return Response::redirect('/calendar');
        }

        return Response::html(View::render('calendar/day', [
            'title' => format_date($date),
            'user' => $user,
            'state' => $this->doses()->day($user, $date),
            'flash' => Session::flash('day'),
            'error' => Session::flash('day_error'),
            'nav' => 'calendar',
        ]));
    }

    public function take(Request $request): Response
    {
        $user = $this->user();
        $date = (string) $request->param('date');
        $strengthId = (int) ($request->input('strength_id') ?? 0);
        $time = (string) $request->input('time', '');
        $result = $this->doses()->take($user, $strengthId, $request->input('confirm') === '1', $date, $time);

        if ($result['status'] === 'confirm') {
            return Response::html(View::render('today/confirm', [
                'title' => t('today.confirm.title'),
                'user' => $user,
                'result' => $result,
                'strength_id' => $strengthId,
                'action' => '/calendar/day/' . $date . '/take',
                'time' => $time,
                'cancel' => '/calendar/day/' . $date,
                'nav' => 'calendar',
            ]));
        }
        if ($result['status'] !== 'ok') {
            Session::flash('day_error', $result['status'] === 'invalid_time' ? 'today.time.invalid' : 'today.flash.invalid');
        } else {
            Session::flash('day', 'calendar.day.saved');
        }

        return Response::redirect('/calendar/day/' . $date);
    }

    public function takeAll(Request $request): Response
    {
        $user = $this->user();
        $date = (string) $request->param('date');
        if ($this->doses()->takeAll($user, $date, (string) $request->input('time', '')) > 0) {
            Session::flash('day', 'calendar.day.saved');
        } else {
            Session::flash('day_error', 'calendar.day.nothing_added');
        }

        return Response::redirect('/calendar/day/' . $date);
    }

    public function editTime(Request $request): Response
    {
        $user = $this->user();
        $date = (string) $request->param('date');
        if (!LocalTime::isDate($date) || !$this->doses()->isEditable($user, $date)) {
            return Response::redirect('/calendar');
        }
        $state = $this->doses()->day($user, $date);
        if ($state['entries'] === []) {
            return Response::redirect('/calendar/day/' . $date);
        }

        return Response::html(View::render('today/time', [
            'title' => t('today.time.title'),
            'user' => $user,
            'state' => $state,
            'error' => Session::flash('day_time'),
            'action' => '/calendar/day/' . $date . '/time',
            'back' => '/calendar/day/' . $date,
            'back_label' => format_date($date),
            'nav' => 'calendar',
        ]));
    }

    public function saveTime(Request $request): Response
    {
        $user = $this->user();
        $date = (string) $request->param('date');
        if (!LocalTime::isDate($date)) {
            return Response::redirect('/calendar');
        }
        $state = $this->doses()->day($user, $date);
        $times = [];
        foreach ($state['entries'] as $entry) {
            $value = $request->input('time_' . (int) $entry['id']);
            if ($value !== null) {
                $times[(int) $entry['id']] = $value;
            }
        }
        if (!$this->doses()->updateTimes($user, $times, $date)) {
            Session::flash('day_time', 'today.time.invalid');

            return Response::redirect('/calendar/day/' . $date . '/time');
        }
        Session::flash('day', 'today.flash.time_saved');

        return Response::redirect('/calendar/day/' . $date);
    }

    /** @return array<string, mixed> */
    private function user(): array
    {
        return (array) Kernel::auth()->user();
    }

    private function doses(): DoseService
    {
        $db = App::db();

        return new DoseService(new MedicationRepository($db), new DosePlanRepository($db), new DoseLogRepository($db), new SettingsRepository($db), null, new InventoryRepository($db));
    }

    private function calendar(): CalendarService
    {
        $db = App::db();

        return new CalendarService(new DosePlanRepository($db), new DoseLogRepository($db), new SettingsRepository($db), $this->doses());
    }
}
