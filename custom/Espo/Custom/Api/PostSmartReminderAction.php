<?php

namespace Espo\Custom\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\Exceptions\BadRequest;
use Espo\Custom\Tools\SmartReminder\SmartReminderDashboardService;
use JsonException;

/**
 * Authenticated API endpoint for executing reminder actions (complete, snooze, refresh).
 *
 * Route: POST /api/v1/SmartReminder/action
 */
class PostSmartReminderAction implements Action
{
    public function __construct(
        private SmartReminderDashboardService $dashboardService,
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

        $leadId = $decoded['leadId'] ?? null;
        $action = $decoded['action'] ?? null;

        if (!is_string($leadId) || trim($leadId) === '') {
            throw new BadRequest('Field `leadId` is required and must be a string.');
        }

        if (!is_string($action) || trim($action) === '') {
            throw new BadRequest('Field `action` is required and must be a string.');
        }

        $snoozeHours = null;
        if (array_key_exists('snoozeHours', $decoded) && $decoded['snoozeHours'] !== null) {
            if (is_int($decoded['snoozeHours'])) {
                $snoozeHours = $decoded['snoozeHours'];
            } elseif (is_string($decoded['snoozeHours']) && ctype_digit(trim($decoded['snoozeHours']))) {
                $snoozeHours = (int) trim($decoded['snoozeHours']);
            } else {
                throw new BadRequest('Field `snoozeHours` must be an integer.');
            }
        }

        $result = $this->dashboardService->performAction($leadId, $action, $snoozeHours);

        return ResponseComposer::json($result);
    }
}
