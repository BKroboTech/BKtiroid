<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\NotificationFactory;
use App\Support\Kernel;
use App\Support\Request;
use App\Support\Response;
use App\Support\Session;
use App\Support\View;

/**
 * Next lab test and doctor appointments (F09).
 */
final class AppointmentController
{
    public function index(Request $request): Response
    {
        $user = (array) Kernel::auth()->user();
        $values = $_SESSION['appointment_form'] ?? null;
        unset($_SESSION['appointment_form']);
        $kind = (string) ($request->query('kind') ?? 'lab');

        return Response::html(View::render('appointments/index', [
            'title' => t('appointment.title'),
            'user' => $user,
            'a' => NotificationFactory::make()->appointments($user),
            'values' => is_array($values) ? $values : ['kind' => in_array($kind, ['lab', 'doctor'], true) ? $kind : 'lab', 'date' => '', 'time' => '', 'note' => ''],
            'flash' => Session::flash('appointment'),
            'error' => Session::flash('appointment_error'),
            'nav' => 'labs',
        ]));
    }

    public function add(Request $request): Response
    {
        $in = [];
        foreach (['kind', 'date', 'time', 'note'] as $k) {
            $in[$k] = (string) ($request->input($k) ?? '');
        }
        $error = NotificationFactory::make()->addAppointment((array) Kernel::auth()->user(), $in['kind'], $in['date'], $in['time'], $in['note']);
        if ($error !== null) {
            $_SESSION['appointment_form'] = $in;
            Session::flash('appointment_error', $error);
        } else {
            Session::flash('appointment', 'appointment.flash.saved');
        }

        return Response::redirect('/appointments');
    }

    public function delete(Request $request): Response
    {
        if (NotificationFactory::make()->deleteAppointment((array) Kernel::auth()->user(), (int) $request->param('id'))) {
            Session::flash('appointment', 'appointment.flash.deleted');
        }

        return Response::redirect('/appointments');
    }
}
