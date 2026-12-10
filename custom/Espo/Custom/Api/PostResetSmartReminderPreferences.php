<?php

namespace Espo\Custom\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Custom\Tools\SmartReminder\SmartReminderPreferencesService;

/**
 * Authenticated API endpoint resetting the current user's Smart Reminder preferences to defaults.
 *
 * Route: POST /api/v1/SmartReminder/preferences/reset
 */
class PostResetSmartReminderPreferences implements Action
{
    public function __construct(
        private SmartReminderPreferencesService $preferencesService,
    ) {}

    public function process(Request $request): Response
    {
        $requestedUserId = null;
        $rawBody = $request->getBodyContents();

        if ($rawBody !== null && trim($rawBody) !== '') {
            $decoded = json_decode($rawBody, true);
            if (is_array($decoded) && isset($decoded['userId']) && is_string($decoded['userId'])) {
                $requestedUserId = $decoded['userId'];
            }
        }

        $preferences = $this->preferencesService->resetMyPreferences($requestedUserId);

        return ResponseComposer::json([
            'success' => true,
            'preferences' => $preferences,
        ]);
    }
}
