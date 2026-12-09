<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\DosePlanRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\SettingsRepository;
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
 * "İlacım": current medication, tablets in hand, daily dose, medication change (F20, F21).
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
        if ($plan !== null && (int) ($plan['medication_id'] ?? 0) !== (int) $active['id']) {
            $plan = null;
        }
        $planned = [];
        foreach ($plan['data']['tablets'] ?? [] as $t) {
            $planned[$t['strength_id']] = $t['qty'];
        }

        return Response::html(View::render('medication/index', [
            'title' => t('medication.title'),
            'user' => $user,
            'medication' => $active,
            'strengths' => $medications->strengths((int) $active['id']),
            'plan' => $plan,
            'planned' => $planned,
            'days' => LocalTime::daysBetween((string) $active['started_on'], $today),
            'flash' => Session::flash('medication'),
            'error' => Session::flash('medication_error'),
            'nav' => 'settings',
        ]));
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
        $active = (new MedicationRepository(App::db()))->active((int) $user['id']);
        $quantities = [];
        foreach ($active === null ? [] : (new MedicationRepository(App::db()))->strengths((int) $active['id'], true) as $s) {
            $raw = (string) $request->input('qty_' . (int) $s['id'], '0');
            $quantities[(int) $s['id']] = preg_match('/^\d{1,2}$/', $raw) === 1 ? (int) $raw : -1;
        }
        $error = $this->service()->saveDailyPlan($user, $quantities);
        if ($error !== null) {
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
        );
    }
}
