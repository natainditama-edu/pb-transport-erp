<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;

class Audit extends BaseController
{
    public function logs()
    {
        $action = trim((string) $this->request->getGet('action'));

        return view('audit/logs', $this->viewData([
            'title'          => t('audit.title'),
            'logs'           => model(ActivityLogModel::class)->listFilteredWithUsers($action),
            'selectedAction' => $action,
        ]));
    }
}
