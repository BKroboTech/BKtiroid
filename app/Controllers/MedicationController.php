<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ChangeEventRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\SettingsRepository;
use App\Services\DosePlan;
use App\Services\MedicationCatalog;
use App\Services\MedicationService;
use App\Support\App;
use App\Support\Kernel;
use App\Support\LocalTime;
use App\Support\Request;
use App\Support\Response;
use App\Support\Session;
use App\Support\View;

/**
 * "İlacım": current medication, tablets in hand, dose plan, change timeline (F20–F23).
 */
final class MedicationController
{
    public function index(Request $request): Response
    {
        $user = $this->user();
        $db = App::db();
        $medications = new MedicationRepository($db);
        $active = $medications->active((int) $user['id']);
        if ($active === null) {
            return Response::redirect('/medication/choose');
        }
        $today = LocalTime::today((string) $user['timezone']);
        $plan = (new DosePlanRepository($db))->effectiveOn((int) $user['id'], $today);
        if ($plan !== null && $plan->medicationId !== (int) $active['id']) {
            $plan = null;
        }
        $old = $_SESSION['plan_form'] ?? null;
        unset($_SESSION['plan_form']);

        return Response::html(View::render('medication/index', [
            'title' => t('medication.title'),
            'user' => $user,
            'medication' => $active,
            'strengths' => $medications->strengths((int) $active['id']),
            'plan' => $plan,
            'prefill' => is_array($old) ? $old['qty'] : self::prefill($plan),
            'plan_type' => is_array($old) ? $old['type'] : ($plan->type ?? DosePlan::DAILY),
            'effective_from' => is_array($old) ? $old['from'] : $today,
            'plan_note' => is_array($old) ? $old['note'] : '',
            'today' => $today,
            'events' => self::timeline((int) $user['id'], $db),
            'flash' => Session::flash('medication'),
            'error' => Session::flash('medication_error'),
            'nav' => 'settings',
        ]));
    }

    /**
     * Change events, newest first. Plans saved before the timeline existed (v0.2.0) get
     * a start entry built from the earliest plan.
     *
     * @return list<array<string, mixed>>
     */
    private static function timeline(int $userId, \App\Support\Database $db): array
    {
        $events = (new ChangeEventRepository($db))->all($userId);
        foreach ($events as $ev) {
            if ($ev['type'] === ChangeEventRepository::PLAN && $ev['old'] === null) {
                return $events;
            }
        }
        $plans = (new DosePlanRepository($db))->all($userId);
        if ($plans !== []) {
            $first = $plans[0];
            $events[] = ['type' => ChangeEventRepository::PLAN, 'event_date' => $first->effectiveFrom, 'old' => null, 'new' => $first->summary(), 'note' => $first->note];
        }

        return $events;
    }

    /**
     * Form values for every plan type from the current plan, so switching type keeps
     * the user's tablets: weekly days and A/B start from the daily composition.
     *
     * @return array<string, array<int, int>>
     */
    private static function prefill(?DosePlan $plan): array
    {
        $out = [];
        if ($plan === null) {
            return $out;
        }
        $base = match ($plan->type) {
            DosePlan::DAILY => $plan->sets['all'],
            DosePlan::WEEKLY => $plan->sets['1'],
            DosePlan::ALTERNATE => $plan->sets['a'],
        };
        foreach (array_merge(['all', 'a', 'b'], array_map('strval', range(1, 7))) as $key) {
            $tablets = $plan->sets[$key] ?? $base;
            foreach ($tablets as $t) {
                $out[$key][$t['strength_id']] = $t['qty'];
            }
        }

        return $out;
    }

    public function choose(Request $request): Response
    {
        $user = $this->user();
        $active = (new MedicationRepository(App::db()))->active((int) $user['id']);
        $old = $_SESSION['medication_form'] ?? [];
        unset($_SESSION['medication_form']);

        return Response::html(View::render('medication/choose', [
            'title' => t('medication.choose.title'),
            'user' => $user,
            'catalog' => (new MedicationCatalog())->all(),
            'active' => $active,
            'today' => LocalTime::today((string) $user['timezone']),
            'old' => is_array($old) ? $old : [],
            'error' => Session::flash('medication_error'),
            'nav' => 'settings',
        ]));
    }

    public function saveChoice(Request $request): Response
    {
        $user = $this->user();
        $choice = (string) $request->input('choice', '');
        $manual = $choice === 'manual';
        $strengthsInput = (string) $request->input('strengths', '');
        $form = [
            'choice' => $choice,
            'name' => (string) $request->input('name', ''),
            'strengths' => $strengthsInput,
            'started_on' => (string) $request->input('started_on', ''),
        ];
        $result = $this->service()->choose(
            $user,
            $manual ? null : $choice,
            $manual ? $form['name'] : null,
            $manual ? MedicationCatalog::parseStrengths($strengthsInput) : null,
            $form['started_on']
        );
        if (is_string($result)) {
            $_SESSION['medication_form'] = $form;
            Session::flash('medication_error', $result);

            return Response::redirect('/medication/choose');
        }
        Session::flash('medication', 'medication.flash.chosen');

        return Response::redirect('/medication');
    }

    public function toggleStrength(Request $request): Response
    {
        $error = $this->service()->toggleStrength($this->user(), (int) $request->param('id'));
        if ($error !== null) {
            Session::flash('medication_error', $error);
        }

        return Response::redirect('/medication#tablets');
    }

    public function addStrength(Request $request): Response
    {
        $error = $this->service()->addCustomStrength($this->user(), (string) $request->input('strength_ug', ''));
        if ($error !== null) {
            Session::flash('medication_error', $error);
        }

        return Response::redirect('/medication#tablets');
    }

    public function savePlan(Request $request): Response
    {
        $user = $this->user();
        $repo = new MedicationRepository(App::db());
        $active = $repo->active((int) $user['id']);
        $type = (string) $request->input('plan_type', DosePlan::DAILY);
        $keys = match ($type) {
            DosePlan::WEEKLY => array_map('strval', range(1, 7)),
            DosePlan::ALTERNATE => ['a', 'b'],
            default => ['all'],
        };
        $quantities = [];
        foreach ($active === null ? [] : $repo->strengths((int) $active['id'], true) as $s) {
            foreach ($keys as $key) {
                $raw = (string) $request->input('qty_' . $key . '_' . (int) $s['id'], '0');
                $quantities[$key][(int) $s['id']] = preg_match('/^\d{1,2}$/', $raw) === 1 ? (int) $raw : -1;
            }
        }
        $from = (string) $request->input('effective_from', '');
        $note = (string) $request->input('note', '');
        $error = $this->service()->savePlan($user, $type, $quantities, $from, $note);
        if ($error !== null) {
            $_SESSION['plan_form'] = ['type' => $type, 'qty' => $quantities, 'from' => $from, 'note' => $note];
            Session::flash('medication_error', $error);

            return Response::redirect('/medication#plan');
        }
        Session::flash('today', 'medication.flash.plan_saved');

        return Response::redirect('/');
    }

    /** @return array<string, mixed> */
    private function user(): array
    {
        return (array) Kernel::auth()->user();
    }

    private function service(): MedicationService
    {
        $db = App::db();

        return new MedicationService(
            new MedicationRepository($db),
            new DosePlanRepository($db),
            new SettingsRepository($db),
            new MedicationCatalog(),
            new ChangeEventRepository($db),
        );
    }
}
