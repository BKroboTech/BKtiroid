<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\DosePlanRepository;
use App\Repositories\InventoryRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\PrescriptionRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\SupplyRepository;
use App\Services\SupplyService;
use App\Support\App;
use App\Support\Kernel;
use App\Support\Request;
use App\Support\Response;
use App\Support\Session;
use App\Support\View;

/**
 * "İlacım · Kutu ve tedarik" (F24–F26).
 */
final class SupplyController
{
    public function index(Request $request): Response
    {
        $user = $this->user();
        $overview = $this->service()->overview($user);
        if ($overview['medication'] === null) {
            return Response::redirect('/medication/choose');
        }

        return Response::html(View::render('supply/index', [
            'title' => t('supply.title'),
            'user' => $user,
            'o' => $overview,
            'flash' => Session::flash('supply'),
            'error' => Session::flash('supply_error'),
            'nav' => 'settings',
        ]));
    }

    public function addForm(Request $request): Response
    {
        $user = $this->user();
        $service = $this->service();
        $overview = $service->overview($user);
        if ($overview['items'] === []) {
            return Response::redirect('/supply');
        }
        $old = $_SESSION['supply_form'] ?? null;
        unset($_SESSION['supply_form']);
        $uid = (int) $user['id'];

        return Response::html(View::render('supply/add', [
            'title' => t('supply.add.title'),
            'user' => $user,
            'items' => $overview['items'],
            'values' => is_array($old) ? $old : [
                'strength_id' => (int) ($request->query('strength') ?? 0),
                'quantity' => '',
                'date' => $overview['today'],
                'time' => $service->nowLocalTime($user),
                'pharmacy' => '',
                'price' => '',
                'currency' => $service->lastCurrency($uid),
                'note' => '',
            ],
            'today' => $overview['today'],
            'pharmacies' => $service->pharmacies($uid),
            'error' => Session::flash('supply_error'),
            'nav' => 'settings',
        ]));
    }

    public function add(Request $request): Response
    {
        $in = [
            'strength_id' => (int) ($request->input('strength_id') ?? 0),
            'quantity' => (string) $request->input('quantity', ''),
            'date' => (string) $request->input('date', ''),
            'time' => (string) $request->input('time', ''),
            'pharmacy' => (string) $request->input('pharmacy', ''),
            'price' => (string) $request->input('price', ''),
            'currency' => (string) $request->input('currency', 'TRY'),
            'note' => (string) $request->input('note', ''),
        ];
        $error = $this->service()->addSupply($this->user(), $in);
        if ($error !== null) {
            $_SESSION['supply_form'] = $in;
            Session::flash('supply_error', $error);

            return Response::redirect('/supply/add');
        }
        Session::flash('supply', 'supply.flash.added');

        return Response::redirect('/supply');
    }

    public function delete(Request $request): Response
    {
        $id = (string) $request->param('id');
        $ok = ctype_digit($id) && $this->service()->deleteSupply($this->user(), (int) $id);
        Session::flash($ok ? 'supply' : 'supply_error', $ok ? 'supply.flash.deleted' : 'supply.error.not_found');

        return Response::redirect('/supply#supplies');
    }

    public function stockForm(Request $request): Response
    {
        $user = $this->user();
        $overview = $this->service()->overview($user);
        if ($overview['items'] === []) {
            return Response::redirect('/supply');
        }

        return Response::html(View::render('supply/stock', [
            'title' => t('supply.stock.title'),
            'user' => $user,
            'items' => $overview['items'],
            'error' => Session::flash('supply_error'),
            'nav' => 'settings',
        ]));
    }

    public function saveStock(Request $request): Response
    {
        $user = $this->user();
        $rows = [];
        foreach ($this->service()->overview($user)['items'] as $item) {
            $sid = (int) $item['strength_id'];
            $rows[$sid] = [
                'count' => (string) $request->input('count_' . $sid, ''),
                'warn_limit' => (string) $request->input('limit_' . $sid, ''),
            ];
        }
        $error = $rows === [] ? 'supply.error.stock' : $this->service()->setStock($user, $rows);
        if ($error !== null) {
            Session::flash('supply_error', $error);

            return Response::redirect('/supply/stock');
        }
        Session::flash('supply', 'supply.flash.stock_saved');

        return Response::redirect('/supply');
    }

    public function prescriptionForm(Request $request): Response
    {
        $user = $this->user();
        $service = $this->service();
        $overview = $service->overview($user);
        $current = $request->query('new') === '1' ? null : $overview['prescription'];
        $old = $_SESSION['prescription_form'] ?? null;
        unset($_SESSION['prescription_form']);

        return Response::html(View::render('supply/prescription', [
            'title' => t('supply.prescription.title'),
            'user' => $user,
            'id' => $current !== null ? (int) $current['id'] : null,
            'values' => is_array($old) ? $old : [
                'starts_on' => $current['starts_on'] ?? $overview['today'],
                'ends_on' => $current['ends_on'] ?? '',
                'number' => $current['number'] ?? '',
                'note' => $current['note'] ?? '',
                'warn_days' => (string) $service->warnDays((int) $user['id']),
            ],
            'has_current' => $overview['prescription'] !== null,
            'error' => Session::flash('supply_error'),
            'nav' => 'settings',
        ]));
    }

    public function savePrescription(Request $request): Response
    {
        $rawId = (string) $request->input('id', '');
        $id = ctype_digit($rawId) ? (int) $rawId : null;
        $values = [
            'starts_on' => (string) $request->input('starts_on', ''),
            'ends_on' => (string) $request->input('ends_on', ''),
            'number' => (string) $request->input('number', ''),
            'note' => (string) $request->input('note', ''),
            'warn_days' => (string) $request->input('warn_days', ''),
        ];
        $error = $this->service()->savePrescription(
            $this->user(), $id, $values['starts_on'], $values['ends_on'], $values['number'], $values['note'], $values['warn_days']
        );
        if ($error !== null) {
            $_SESSION['prescription_form'] = $values;
            Session::flash('supply_error', $error);

            return Response::redirect('/supply/prescription' . ($id === null ? '?new=1' : ''));
        }
        Session::flash('supply', 'supply.flash.prescription_saved');

        return Response::redirect('/supply');
    }

    /** @return array<string, mixed> */
    private function user(): array
    {
        return (array) Kernel::auth()->user();
    }

    private function service(): SupplyService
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
}
