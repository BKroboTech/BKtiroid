<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AttachmentRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\LabRepository;
use App\Repositories\LabTestRepository;
use App\Repositories\WeightRepository;
use App\Services\AttachmentStore;
use App\Services\LabCatalog;
use App\Services\LabService;
use App\Support\App;
use App\Support\Kernel;
use App\Support\Request;
use App\Support\Response;
use App\Support\Session;
use App\Support\View;

/**
 * "Tahliller": lab results, documents, chart with dose strip, weight (F14–F19).
 */
final class LabController
{
    public function index(Request $request): Response
    {
        $user = $this->user();
        $page = $this->service()->page($user, $request->query('test'));

        return Response::html(View::render('labs/index', [
            'title' => t('nav.labs'),
            'user' => $user,
            'p' => $page,
            'now' => $this->service()->now($user),
            'appointments' => array_slice(\App\Services\NotificationFactory::make()->appointments($user)['upcoming'], 0, 2),
            'flash' => Session::flash('labs'),
            'error' => Session::flash('labs_error'),
            'nav' => 'labs',
        ]));
    }

    public function addForm(Request $request): Response
    {
        $user = $this->user();
        $service = $this->service();
        $old = $_SESSION['lab_form'] ?? null;
        unset($_SESSION['lab_form']);
        $now = $service->now($user);
        $first = (string) ($request->query('test') ?? '');

        return Response::html(View::render('labs/add', [
            'title' => t('lab.add.title'),
            'user' => $user,
            'tests' => $service->tests($user),
            'values' => is_array($old) ? $old : [
                'date' => $now['date'], 'time' => $now['time'], 'laboratory' => '', 'note' => '',
                'rows' => [['test_id' => $first, 'value' => '', 'unit' => '', 'ref_low' => '', 'ref_high' => '']],
            ],
            'today' => $now['date'],
            'error' => Session::flash('labs_error'),
            'nav' => 'labs',
        ]));
    }

    public function add(Request $request): Response
    {
        $user = $this->user();
        $session = $this->sessionInput($request);
        $rows = $this->rowsInput($request);
        $result = $this->service()->createSession($user, $session, $rows, $this->upload('document'));
        if ($result['error'] !== null) {
            $_SESSION['lab_form'] = $session + ['rows' => $rows];
            Session::flash('labs_error', $result['error']);

            return Response::redirect('/labs/add');
        }
        Session::flash('lab_session', 'lab.flash.saved');

        return Response::redirect('/labs/session/' . $result['session_id']);
    }

    public function session(Request $request): Response
    {
        $user = $this->user();
        $id = (string) $request->param('id');
        $data = ctype_digit($id) ? $this->service()->session($user, (int) $id) : null;
        if ($data === null) {
            Session::flash('labs_error', 'lab.error.not_found');

            return Response::redirect('/labs');
        }

        return Response::html(View::render('labs/session', [
            'title' => t('lab.session.title'),
            'user' => $user,
            'd' => $data,
            'today' => $this->service()->now($user)['date'],
            'flash' => Session::flash('lab_session'),
            'error' => Session::flash('lab_session_error'),
            'nav' => 'labs',
        ]));
    }

    public function updateSession(Request $request): Response
    {
        $id = (int) $request->param('id');
        $error = $this->service()->updateSession($this->user(), $id, $this->sessionInput($request));

        return $this->back($id, $error, 'lab.flash.updated');
    }

    public function deleteSession(Request $request): Response
    {
        $ok = $this->service()->deleteSession($this->user(), (int) $request->param('id'));
        Session::flash($ok ? 'labs' : 'labs_error', $ok ? 'lab.flash.session_deleted' : 'lab.error.not_found');

        return Response::redirect('/labs');
    }

    public function addResults(Request $request): Response
    {
        $id = (int) $request->param('id');
        $error = $this->service()->addResults($this->user(), $id, $this->rowsInput($request));

        return $this->back($id, $error, 'lab.flash.saved');
    }

    public function deleteResult(Request $request): Response
    {
        $sessionId = $this->service()->deleteResult($this->user(), (int) $request->param('id'));
        if ($sessionId === null) {
            Session::flash('labs_error', 'lab.error.not_found');

            return Response::redirect('/labs');
        }

        return $this->back($sessionId, null, 'lab.flash.result_deleted');
    }

    public function addFile(Request $request): Response
    {
        $id = (int) $request->param('id');
        $file = $this->upload('document');
        $error = $file === null ? 'lab.error.file_upload' : $this->service()->addAttachment($this->user(), $id, $file);

        return $this->back($id, $error, 'lab.flash.file_added');
    }

    public function deleteFile(Request $request): Response
    {
        $sessionId = $this->service()->deleteAttachment($this->user(), (int) $request->param('id'));
        if ($sessionId === null) {
            Session::flash('labs_error', 'lab.error.not_found');

            return Response::redirect('/labs');
        }

        return $this->back($sessionId, null, 'lab.flash.file_deleted');
    }

    /**
     * Serves a stored document to its owner only (SPEC §10.3). The file is never HTML
     * (content-checked PDF/JPG/PNG, nosniff); its own CSP lets the browser's PDF and
     * image viewers render it.
     */
    public function download(Request $request): Response
    {
        $id = (string) $request->param('id');
        $found = ctype_digit($id) ? $this->service()->attachmentFile($this->user(), (int) $id) : null;
        if ($found === null) {
            return Response::text(t('lab.error.not_found'), 404);
        }

        return self::fileResponse($found, $request->query('download') === '1');
    }

    /**
     * Serves a stored document inline (or as a download) with a locked-down CSP.
     * Also used by the read-only share view.
     *
     * @param array{path: string, row: array<string, mixed>} $found
     */
    public static function fileResponse(array $found, bool $download): Response
    {
        $row = $found['row'];
        $name = (string) $row['original_name'];

        return (new Response((string) file_get_contents($found['path']), 200, [
            'Content-Type' => (string) $row['mime'],
            'Content-Length' => (string) filesize($found['path']),
            'Content-Disposition' => ($download ? 'attachment' : 'inline') . "; filename=\"document\"; filename*=UTF-8''" . rawurlencode($name),
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]))->withHeader('Content-Security-Policy', "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; object-src 'self'; frame-ancestors 'none'");
    }

    public function testsForm(Request $request): Response
    {
        $user = $this->user();
        $old = $_SESSION['lab_test_form'] ?? null;
        unset($_SESSION['lab_test_form']);

        return Response::html(View::render('labs/tests', [
            'title' => t('lab.tests.title'),
            'user' => $user,
            'tests' => $this->service()->tests($user),
            'values' => is_array($old) ? $old : ['name' => '', 'unit' => '', 'ref_low' => '', 'ref_high' => ''],
            'flash' => Session::flash('lab_tests'),
            'error' => Session::flash('lab_tests_error'),
            'nav' => 'labs',
        ]));
    }

    public function addTest(Request $request): Response
    {
        $values = [
            'name' => (string) $request->input('name', ''),
            'unit' => (string) $request->input('unit', ''),
            'ref_low' => (string) $request->input('ref_low', ''),
            'ref_high' => (string) $request->input('ref_high', ''),
        ];
        $error = $this->service()->addCustomTest($this->user(), $values['name'], $values['unit'], $values['ref_low'], $values['ref_high']);
        if ($error !== null) {
            $_SESSION['lab_test_form'] = $values;
        }
        Session::flash($error === null ? 'lab_tests' : 'lab_tests_error', $error ?? 'lab.flash.test_added');

        return Response::redirect('/labs/tests');
    }

    public function toggleTest(Request $request): Response
    {
        $this->service()->toggleTest($this->user(), (int) $request->param('id'));

        return Response::redirect('/labs/tests');
    }

    public function addWeight(Request $request): Response
    {
        $error = $this->service()->addWeight(
            $this->user(),
            (string) $request->input('date', ''),
            (string) $request->input('time', ''),
            (string) $request->input('kg', ''),
            (string) $request->input('note', ''),
        );
        Session::flash($error === null ? 'labs' : 'labs_error', $error ?? 'weight.flash.saved');

        return Response::redirect('/labs?test=weight');
    }

    public function deleteWeight(Request $request): Response
    {
        $ok = $this->service()->deleteWeight($this->user(), (int) $request->param('id'));
        Session::flash($ok ? 'labs' : 'labs_error', $ok ? 'weight.flash.deleted' : 'lab.error.not_found');

        return Response::redirect('/labs?test=weight');
    }

    private function back(int $sessionId, ?string $error, string $ok): Response
    {
        Session::flash($error === null ? 'lab_session' : 'lab_session_error', $error ?? $ok);

        return Response::redirect('/labs/session/' . $sessionId);
    }

    /** @return array{date: string, time: string, laboratory: string, note: string} */
    private function sessionInput(Request $request): array
    {
        return [
            'date' => (string) $request->input('date', ''),
            'time' => (string) $request->input('time', ''),
            'laboratory' => (string) $request->input('laboratory', ''),
            'note' => (string) $request->input('note', ''),
        ];
    }

    /** @return list<array{test_id: string, value: string, unit: string, ref_low: string, ref_high: string}> */
    private function rowsInput(Request $request): array
    {
        $rows = [];
        for ($i = 0; $i < LabService::MAX_ROWS; $i++) {
            if ($request->input('test_id_' . $i) === null) {
                continue;
            }
            $rows[] = [
                'test_id' => (string) $request->input('test_id_' . $i, ''),
                'value' => (string) $request->input('value_' . $i, ''),
                'unit' => (string) $request->input('unit_' . $i, ''),
                'ref_low' => (string) $request->input('ref_low_' . $i, ''),
                'ref_high' => (string) $request->input('ref_high_' . $i, ''),
            ];
        }

        return $rows;
    }

    /** @return array{tmp: string, name: string, error: int, uploaded: bool}|null */
    private function upload(string $field): ?array
    {
        $f = $_FILES[$field] ?? null;
        if (!is_array($f) || !is_string($f['tmp_name'] ?? null) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return ['tmp' => $f['tmp_name'], 'name' => (string) ($f['name'] ?? ''), 'error' => (int) $f['error'], 'uploaded' => true];
    }

    /** @return array<string, mixed> */
    private function user(): array
    {
        return (array) Kernel::auth()->user();
    }

    private function service(): LabService
    {
        $db = App::db();

        return new LabService(
            new LabTestRepository($db),
            new LabRepository($db),
            new AttachmentRepository($db),
            new WeightRepository($db),
            new DosePlanRepository($db),
            new LabCatalog(),
            new AttachmentStore(),
        );
    }
}
