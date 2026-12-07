<?php

namespace Espo\Custom\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Custom\Tools\SmartReminder\SmartReminderPreferencesService;

/**
 * Authenticated API endpoint returning the current user's Smart Reminder preferences.
 *
 * Route: GET /api/v1/SmartReminder/preferences
 */
class GetSmartReminderPreferences implements Action
{
    public function __construct(
        private SmartReminderPreferencesService $preferencesService,
    ) {}

    public function process(Request $request): Response
    {
        $requestedUserId = $request->getQueryParam('userId');
        $preferences = $this->preferencesService->getMyPreferences(
            is_string($requestedUserId) ? $requestedUserId : null
        );

        return ResponseComposer::json([
            'success' => true,
            'preferences' => $preferences,
        ]);
    }
}
