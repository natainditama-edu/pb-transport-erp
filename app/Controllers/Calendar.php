<?php

namespace App\Controllers;

use App\Models\CalendarEventModel;

class Calendar extends BaseController
{
    public function index()
    {
        return view('calendar/index', $this->viewData([
            'title' => t('calendar.title'),
        ]));
    }

    public function events()
    {
        $start = (string) ($this->request->getGet('start') ?: date('Y-m-01'));
        $end   = (string) ($this->request->getGet('end') ?: date('Y-m-t'));

        $events = model(CalendarEventModel::class)->listEventsInRange($start, $end);
        return $this->response->setJSON($events);
    }
}
