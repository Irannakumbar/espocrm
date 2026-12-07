<?php

namespace Espo\Custom\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Custom\Tools\SmartReminder\SmartReminderDashboardService;

/**
 * Authenticated API endpoint returning Smart Reminder dashboard metrics and Lead rows.
 *
 * Route: GET /api/v1/SmartReminder/dashboard
 */
class GetSmartReminderDashboard implements Action
{
    public function __construct(
        private SmartReminderDashboardService $dashboardService,
    ) {}

    public function process(Request $request): Response
    {
        $status = $request->getQueryParam('status');
        $search = $request->getQueryParam('search');

        $payload = $this->dashboardService->getDashboard(
            is_string($status) ? $status : null,
            is_string($search) ? $search : null,
        );

        return ResponseComposer::json($payload);
    }
}
