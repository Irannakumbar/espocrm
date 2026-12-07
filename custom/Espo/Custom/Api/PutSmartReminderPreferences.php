<?php

namespace Espo\Custom\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\Exceptions\BadRequest;
use Espo\Custom\Tools\SmartReminder\SmartReminderPreferencesService;
use JsonException;

/**
 * Authenticated API endpoint updating the current user's Smart Reminder preferences.
 *
 * Route: PUT /api/v1/SmartReminder/preferences
 */
class PutSmartReminderPreferences implements Action
{
    public function __construct(
        private SmartReminderPreferencesService $preferencesService,
    ) {}

    public function process(Request $request): Response
    {
        $rawBody = $request->getBodyContents();

        if ($rawBody === null || trim($rawBody) === '') {
            throw new BadRequest('Request body is required and must be valid JSON.');
        }

        try {
            $decoded = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new BadRequest('Request body must contain valid JSON.');
        }

        if (!is_array($decoded) || array_is_list($decoded)) {
            throw new BadRequest('Request body must be a JSON object.');
        }

        $updated = $this->preferencesService->updateMyPreferences($decoded);

        return ResponseComposer::json([
            'success' => true,
            'preferences' => $updated,
        ]);
    }
}
