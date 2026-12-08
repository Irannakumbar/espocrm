<?php

namespace Espo\Custom\Tools\SmartReminder;

use DateTimeImmutable;
use DateTimeZone;
use Espo\Core\Field\LinkParent;
use Espo\Core\Mail\Exceptions\SendingError;
use Espo\Core\Utils\Log;
use Espo\Entities\Notification;
use Espo\Entities\User;
use Espo\Modules\Crm\Entities\Lead;
use Espo\ORM\EntityManager;
use Throwable;

/**
 * Evaluates Lead inactivity and sends idempotent reminder emails/notifications respecting user preferences.
 */
class SmartReminderService
{
    /** @var string[] */
    private const array INELIGIBLE_STATUSES = [
        Lead::STATUS_CONVERTED,
        Lead::STATUS_RECYCLED,
        Lead::STATUS_DEAD,
    ];

    public function __construct(
        private EntityManager $entityManager,
        private LeadHistoryReader $historyReader,
        private SmartReminderConfig $config,
        private EspoReminderEmailDispatcher $emailDispatcher,
        private Log $log,
        private SmartReminderPreferencesService $preferencesService,
    ) {}

    /**
     * Evaluate reminder eligibility and inactivity metrics for a single Lead without sending notifications.
     *
     * @param ?array<string, mixed> $userPreferences
     * @param ?array{lastContactedAt: ?DateTimeImmutable, referenceAt: DateTimeImmutable, hasContactHistory: bool} $preloadedHistory
     * @return array<string, mixed>
     */
    public function evaluateLead(
        Lead $lead,
        ?DateTimeImmutable $now = null,
        ?array $userPreferences = null,
        ?array $preloadedHistory = null,
        ?User $preloadedAssignedUser = null,
    ): array {
        $utc = new DateTimeZone('UTC');
        $nowUtc = ($now ?? new DateTimeImmutable('now', $utc))->setTimezone($utc);

        $assignedUserId = $this->nullableString($lead->get('assignedUserId'));
        $prefs = $userPreferences;
        if ($prefs === null && $assignedUserId !== null) {
            $prefs = $this->preferencesService->getForUserId($assignedUserId);
        }

        $displayTz = $this->resolveDisplayTimeZone($prefs);
        $thresholdDays = $this->resolveThresholdDays($prefs);

        $history = $preloadedHistory ?? $this->historyReader->read($lead, $nowUtc);
        /** @var ?DateTimeImmutable $lastContactedAt */
        $lastContactedAt = $history['lastContactedAt'];
        /** @var DateTimeImmutable $referenceAt */
        $referenceAt = $history['referenceAt'];
        $hasContactHistory = (bool) $history['hasContactHistory'];

        $elapsedSeconds = max(0, $nowUtc->getTimestamp() - $referenceAt->getTimestamp());
        $inactiveDays = intdiv($elapsedSeconds, 86400);

        $referenceKey = $this->buildReferenceKey($referenceAt, $hasContactHistory);
        $storedReference = $this->nullableString($lead->get('smartReminderLastContactReference'));
        $storedStatus = $this->nullableString($lead->get('smartReminderStatus'));
        $lastSentRaw = $this->nullableString($lead->get('smartReminderLastSentAt'));
        $alreadyRemindedForPeriod = $storedReference !== null
            && $storedReference === $referenceKey
            && ($storedStatus === 'Reminded' || $lastSentRaw !== null);
        $isCompletedForPeriod = $storedStatus === 'Completed' && $storedReference === $referenceKey;

        $snoozedUntilUtc = $this->parseUtcDateTime($this->nullableString($lead->get('smartReminderSnoozedUntil')));
        $isSnoozed = $snoozedUntilUtc !== null && $snoozedUntilUtc > $nowUtc;

        $eligibility = $this->checkEligibility(
            $lead,
            $inactiveDays,
            $thresholdDays,
            $alreadyRemindedForPeriod,
            $isCompletedForPeriod,
            $isSnoozed,
            $preloadedAssignedUser
        );

        $leadEmail = $this->extractValidEmailString($lead->get('emailAddress'));

        if ($isCompletedForPeriod) {
            $reminderStatus = 'Completed';
        } elseif ($isSnoozed) {
            $reminderStatus = 'Snoozed';
        } elseif (!$eligibility['eligible'] && $eligibility['reason'] === 'already_reminded') {
            $reminderStatus = 'Reminded';
        } elseif ($inactiveDays < $thresholdDays && $hasContactHistory) {
            $reminderStatus = 'Contacted';
        } elseif ($storedStatus !== null && $alreadyRemindedForPeriod) {
            $reminderStatus = $storedStatus;
        } elseif (!$eligibility['eligible'] && in_array($eligibility['reason'], ['converted_or_inactive_status', 'deleted', 'missing_assigned_user', 'missing_salesperson_email'], true)) {
            $reminderStatus = 'Skipped';
        } else {
            $reminderStatus = 'Pending';
        }

        $lastSentFormatted = $this->formatStoredDate($this->nullableString($lead->get('smartReminderLastSentAt')), $utc, $displayTz);
        $snoozedUntilFormatted = $snoozedUntilUtc?->setTimezone($displayTz)->format(DateTimeImmutable::ATOM);
        $completedAtFormatted = $this->formatStoredDate($this->nullableString($lead->get('smartReminderCompletedAt')), $utc, $displayTz);
        $aiSuggestedFormatted = $this->formatStoredDate($this->nullableString($lead->get('smartReminderAiSuggestedAt')), $utc, $displayTz);

        return [
            'leadId' => (string) $lead->getId(),
            'leadName' => $this->resolveLeadName($lead),
            'companyName' => $this->nullableString($lead->get('accountName')),
            'emailAddress' => $leadEmail,
            'status' => $this->nullableString($lead->get('status')) ?? Lead::STATUS_NEW,
            'assignedUserId' => $eligibility['assignedUserId'],
            'assignedUserName' => $eligibility['assignedUserName'],
            'assignedUserEmail' => $eligibility['assignedUserEmail'],
            'hasContactHistory' => $hasContactHistory,
            'lastContactedAt' => $lastContactedAt?->setTimezone($displayTz)->format(DateTimeImmutable::ATOM),
            'referenceAt' => $referenceAt->setTimezone($displayTz)->format(DateTimeImmutable::ATOM),
            'referenceKey' => $referenceKey,
            'inactiveDays' => $inactiveDays,
            'thresholdDays' => $thresholdDays,
            'alreadyReminded' => $alreadyRemindedForPeriod,
            'eligible' => $eligibility['eligible'],
            'ineligibilityReason' => $eligibility['reason'],
            'reminderStatus' => $reminderStatus,
            'lastReminderSentAt' => $lastSentFormatted,
            'snoozedUntil' => $snoozedUntilFormatted,
            'completedAt' => $completedAtFormatted,
            'aiSuggestedFollowUp' => $aiSuggestedFormatted,
            'aiRecommendedAction' => $this->nullableString($lead->get('smartReminderAiAction')),
            'aiReason' => $this->nullableString($lead->get('smartReminderAiReason')),
            'timeZone' => $displayTz->getName(),
            'suggestedNextAction' => $this->determineNextAction($lead, $leadEmail !== null, $hasContactHistory, $inactiveDays),
            'recordUrl' => $this->buildRecordUrl((string) $lead->getId()),
        ];
    }

    /**
     * Evaluate and (when eligible) dispatch reminder notifications for a single Lead.
     *
     * @return array<string, mixed>
     */
    public function processLead(Lead $lead, ?DateTimeImmutable $now = null, bool $dryRun = false): array
    {
        $utc = new DateTimeZone('UTC');
        $nowUtc = ($now ?? new DateTimeImmutable('now', $utc))->setTimezone($utc);

        $assignedUserId = $this->nullableString($lead->get('assignedUserId'));
        $prefs = $assignedUserId !== null
            ? $this->preferencesService->getForUserId($assignedUserId)
            : null;

        $evaluation = $this->evaluateLead($lead, $nowUtc, $prefs);

        if (!$evaluation['eligible']) {
            return [
                'leadId' => $evaluation['leadId'],
                'action' => 'skipped',
                'reason' => $evaluation['ineligibilityReason'],
                'evaluation' => $evaluation,
            ];
        }

        if ($prefs !== null && !($prefs['enabled'] ?? true)) {
            return [
                'leadId' => $evaluation['leadId'],
                'action' => 'skipped',
                'reason' => 'reminders_disabled_by_user',
                'evaluation' => $evaluation,
            ];
        }

        if ($prefs !== null && !$this->isWithinOrPastPreferredWindow($nowUtc, $prefs)) {
            return [
                'leadId' => $evaluation['leadId'],
                'action' => 'skipped',
                'reason' => 'before_preferred_reminder_time',
                'evaluation' => $evaluation,
            ];
        }

        $sendEmail = $prefs === null || (bool) ($prefs['emailNotifications'] ?? true);
        $sendInApp = $prefs !== null && (bool) ($prefs['inAppNotifications'] ?? false);

        if (!$sendEmail && !$sendInApp) {
            return [
                'leadId' => $evaluation['leadId'],
                'action' => 'skipped',
                'reason' => 'notifications_disabled_by_user',
                'evaluation' => $evaluation,
            ];
        }

        if ($sendEmail && !$this->emailDispatcher->isConfigured() && !$sendInApp) {
            $this->log->warning('Smart lead reminder skipped: outbound CRM email is not configured.', [
                'leadId' => $evaluation['leadId'],
            ]);

            return [
                'leadId' => $evaluation['leadId'],
                'action' => 'skipped',
                'reason' => 'email_not_configured',
                'evaluation' => $evaluation,
            ];
        }

        $subject = $this->buildEmailSubject($evaluation);
        $body = $this->buildEmailBody($evaluation);
        $recipient = (string) $evaluation['assignedUserEmail'];

        if ($dryRun) {
            return [
                'leadId' => $evaluation['leadId'],
                'action' => 'dry_run',
                'recipient' => $recipient,
                'subject' => $subject,
                'body' => $body,
                'evaluation' => $evaluation,
            ];
        }

        $emailSent = false;
        $lastException = null;

        if ($sendEmail && $this->emailDispatcher->isConfigured()) {
            $maxRetries = $this->config->getMaxRetries();

            for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
                try {
                    $this->emailDispatcher->send(
                        $recipient,
                        $subject,
                        $body,
                        Lead::ENTITY_TYPE,
                        (string) $lead->getId()
                    );
                    $emailSent = true;
                    break;
                } catch (SendingError $e) {
                    $lastException = $e;
                    $this->log->warning('Transient error sending smart lead reminder email.', [
                        'leadId' => $evaluation['leadId'],
                        'attempt' => $attempt + 1,
                        'maxAttempts' => $maxRetries + 1,
                        'error' => $this->truncateError($e->getMessage()),
                    ]);
                } catch (Throwable $e) {
                    $lastException = $e;
                    $this->log->error('Unexpected failure sending smart lead reminder email.', [
                        'leadId' => $evaluation['leadId'],
                        'error' => $this->truncateError($e->getMessage()),
                    ]);
                    break;
                }
            }

            if (!$emailSent && !$sendInApp) {
                $errorMsg = $lastException !== null ? $this->truncateError($lastException->getMessage()) : 'Email delivery failed.';
                $lead->set('smartReminderLastError', $errorMsg);
                $this->entityManager->saveEntity($lead, ['silent' => true]);

                return [
                    'leadId' => $evaluation['leadId'],
                    'action' => 'failed',
                    'reason' => 'email_delivery_failed',
                    'error' => $errorMsg,
                    'evaluation' => $evaluation,
                ];
            }
        }

        $inAppSent = false;
        if ($sendInApp && $evaluation['assignedUserId'] !== null) {
            $inAppSent = $this->createInAppNotification($lead, $evaluation);
        }

        if (!$emailSent && !$inAppSent) {
            $errorMsg = $lastException !== null
                ? $this->truncateError($lastException->getMessage())
                : 'No reminder notification channel succeeded.';
            $lead->set('smartReminderLastError', $errorMsg);
            $this->entityManager->saveEntity($lead, ['silent' => true]);

            return [
                'leadId' => $evaluation['leadId'],
                'action' => 'failed',
                'reason' => 'email_delivery_failed',
                'error' => $errorMsg,
                'evaluation' => $evaluation,
            ];
        }

        $sentAtStr = $nowUtc->format('Y-m-d H:i:s');
        $lead->set('smartReminderStatus', 'Reminded');
        $lead->set('smartReminderLastSentAt', $sentAtStr);
        $lead->set('smartReminderLastContactReference', $evaluation['referenceKey']);
        $lead->set('smartReminderLastError', null);
        $this->entityManager->saveEntity($lead, ['silent' => true]);

        $this->log->info('Sent automated smart follow-up reminder for inactive Lead.', [
            'leadId' => $evaluation['leadId'],
            'assignedUserId' => $evaluation['assignedUserId'],
            'inactiveDays' => $evaluation['inactiveDays'],
            'emailSent' => $emailSent,
            'inAppSent' => $inAppSent,
        ]);

        return [
            'leadId' => $evaluation['leadId'],
            'action' => 'reminded',
            'recipient' => $recipient,
            'subject' => $subject,
            'body' => $body,
            'emailSent' => $emailSent,
            'inAppSent' => $inAppSent,
            'evaluation' => $evaluation,
        ];
    }

    /**
     * Scan active, assigned Leads and process smart reminders in bounded batches.
     *
     * @return array{scanned: int, reminded: int, skipped: int, failed: int}
     */
    public function processAllEligibleLeads(?DateTimeImmutable $now = null, bool $dryRun = false): array
    {
        $batchSize = $this->config->getBatchSize();
        $leads = $this->entityManager
            ->getRDBRepository(Lead::ENTITY_TYPE)
            ->where([
                'deleted' => false,
                'status!=' => self::INELIGIBLE_STATUSES,
                'assignedUserId!=' => null,
            ])
            ->order('modifiedAt', 'ASC')
            ->limit(0, $batchSize)
            ->find();

        $summary = [
            'scanned' => 0,
            'reminded' => 0,
            'skipped' => 0,
            'failed' => 0,
        ];

        foreach ($leads as $lead) {
            if (!$lead instanceof Lead) {
                continue;
            }

            $summary['scanned']++;
            $result = $this->processLead($lead, $now, $dryRun);

            if ($result['action'] === 'reminded' || $result['action'] === 'dry_run') {
                $summary['reminded']++;
            } elseif ($result['action'] === 'failed') {
                $summary['failed']++;
            } else {
                $summary['skipped']++;
            }
        }

        return $summary;
    }

    /**
     * @param array<string, mixed> $evaluation
     */
    private function createInAppNotification(Lead $lead, array $evaluation): bool
    {
        try {
            $notification = $this->entityManager->getNewEntity(Notification::ENTITY_TYPE);

            if (!$notification instanceof Notification) {
                return false;
            }

            $userId = (string) $evaluation['assignedUserId'];
            $days = (int) $evaluation['inactiveDays'];

            $notification
                ->setType(Notification::TYPE_MESSAGE)
                ->setUserId($userId)
                ->setMessage(sprintf('Smart Reminder: {entity} has had no logged contact for %d day(s).', $days))
                ->setData((object) [
                    'entityType' => Lead::ENTITY_TYPE,
                    'entityId' => $evaluation['leadId'],
                    'entityName' => $evaluation['leadName'],
                    'userId' => $userId,
                    'userName' => $evaluation['assignedUserName'] ?? 'Sales Rep',
                    'style' => 'warning',
                ])
                ->setRelated(LinkParent::create(Lead::ENTITY_TYPE, (string) $evaluation['leadId']));

            $this->entityManager->saveEntity($notification);

            return true;
        } catch (Throwable $e) {
            $this->log->warning('Unable to create in-app notification for smart lead reminder.', [
                'leadId' => $evaluation['leadId'],
                'error' => $this->truncateError($e->getMessage()),
            ]);

            return false;
        }
    }

    /**
     * @param array<string, mixed> $prefs
     */
    private function isWithinOrPastPreferredWindow(DateTimeImmutable $nowUtc, array $prefs): bool
    {
        $preferredTime = isset($prefs['preferredTime']) && is_string($prefs['preferredTime'])
            ? $prefs['preferredTime']
            : SmartReminderPreferencesService::DEFAULT_PREFERRED_TIME;

        if (preg_match('/^(\d{2}):(\d{2})$/', $preferredTime, $matches) !== 1) {
            return true;
        }

        $tz = $this->resolveDisplayTimeZone($prefs);
        $nowLocal = $nowUtc->setTimezone($tz);
        $targetMinutes = ((int) $matches[1]) * 60 + ((int) $matches[2]);
        $currentMinutes = ((int) $nowLocal->format('H')) * 60 + ((int) $nowLocal->format('i'));

        return $currentMinutes >= $targetMinutes;
    }

    /**
     * @param ?array<string, mixed> $prefs
     */
    private function resolveDisplayTimeZone(?array $prefs): DateTimeZone
    {
        if ($prefs !== null && isset($prefs['timeZone']) && is_string($prefs['timeZone']) && trim($prefs['timeZone']) !== '') {
            try {
                return new DateTimeZone(trim($prefs['timeZone']));
            } catch (Throwable) {
                // Fall back to global config timezone.
            }
        }

        return $this->config->getTimeZone();
    }

    /**
     * @param ?array<string, mixed> $prefs
     */
    private function resolveThresholdDays(?array $prefs): int
    {
        if ($prefs !== null && isset($prefs['inactivityDays']) && is_int($prefs['inactivityDays']) && $prefs['inactivityDays'] >= 1) {
            return $prefs['inactivityDays'];
        }

        return $this->config->getInactivityDays();
    }

    /**
     * @return array{
     *   eligible: bool,
     *   reason: ?string,
     *   assignedUserId: ?string,
     *   assignedUserName: ?string,
     *   assignedUserEmail: ?string
     * }
     */
    private function checkEligibility(
        Lead $lead,
        int $inactiveDays,
        int $thresholdDays,
        bool $alreadyRemindedForPeriod,
        bool $isCompletedForPeriod,
        bool $isSnoozed,
        ?User $preloadedAssignedUser = null,
    ): array {
        $assignedUserId = $this->nullableString($lead->get('assignedUserId'));
        $assignedUserName = $this->nullableString($lead->get('assignedUserName'));
        $assignedUserEmail = null;

        if ($assignedUserId !== null) {
            $user = $preloadedAssignedUser ?? $this->entityManager->getEntityById(User::ENTITY_TYPE, $assignedUserId);
            if ($user instanceof User) {
                if ($assignedUserName === null) {
                    $assignedUserName = $this->nullableString($user->get('name')) ?? $this->nullableString($user->get('userName'));
                }
                if ($user->get('isActive') !== false) {
                    $assignedUserEmail = $this->extractValidEmailString($user->get('emailAddress'));
                }
            } else {
                $assignedUserId = null;
            }
        }

        if ($lead->get('deleted')) {
            return $this->ineligible('deleted', $assignedUserId, $assignedUserName, $assignedUserEmail);
        }

        $status = (string) ($lead->get('status') ?? '');
        $convertedAt = $this->nullableString($lead->get('convertedAt'));
        if (in_array($status, self::INELIGIBLE_STATUSES, true) || $convertedAt !== null) {
            return $this->ineligible('converted_or_inactive_status', $assignedUserId, $assignedUserName, $assignedUserEmail);
        }

        if ($isCompletedForPeriod) {
            return $this->ineligible('already_completed', $assignedUserId, $assignedUserName, $assignedUserEmail);
        }

        if ($isSnoozed) {
            return $this->ineligible('snoozed', $assignedUserId, $assignedUserName, $assignedUserEmail);
        }

        if ($assignedUserId === null) {
            return $this->ineligible('missing_assigned_user', null, null, null);
        }

        if ($assignedUserEmail === null) {
            return $this->ineligible('missing_salesperson_email', $assignedUserId, $assignedUserName, null);
        }

        if ($inactiveDays < $thresholdDays) {
            return $this->ineligible('below_inactivity_threshold', $assignedUserId, $assignedUserName, $assignedUserEmail);
        }

        if ($alreadyRemindedForPeriod) {
            return $this->ineligible('already_reminded', $assignedUserId, $assignedUserName, $assignedUserEmail);
        }

        return [
            'eligible' => true,
            'reason' => null,
            'assignedUserId' => $assignedUserId,
            'assignedUserName' => $assignedUserName,
            'assignedUserEmail' => $assignedUserEmail,
        ];
    }

    /**
     * @return array{
     *   eligible: false,
     *   reason: string,
     *   assignedUserId: ?string,
     *   assignedUserName: ?string,
     *   assignedUserEmail: ?string
     * }
     */
    private function ineligible(
        string $reason,
        ?string $assignedUserId,
        ?string $assignedUserName,
        ?string $assignedUserEmail,
    ): array {
        return [
            'eligible' => false,
            'reason' => $reason,
            'assignedUserId' => $assignedUserId,
            'assignedUserName' => $assignedUserName,
            'assignedUserEmail' => $assignedUserEmail,
        ];
    }

    /**
     * @param array<string, mixed> $evaluation
     */
    private function buildEmailSubject(array $evaluation): string
    {
        return sprintf(
            '[EspoCRM Follow-Up Reminder] %s inactive for %d day(s)',
            $evaluation['leadName'],
            $evaluation['inactiveDays']
        );
    }

    /**
     * @param array<string, mixed> $evaluation
     */
    private function buildEmailBody(array $evaluation): string
    {
        $leadName = $this->escapeHtml($evaluation['leadName']);
        $companyName = $this->escapeHtml($evaluation['companyName'] ?? 'Not specified');
        $emailAddress = $this->escapeHtml($evaluation['emailAddress'] ?? 'Not provided');
        $lastContactText = $evaluation['lastContactedAt'] !== null
            ? $this->escapeHtml($evaluation['lastContactedAt'])
            : $this->escapeHtml('No prior logged contact (created ' . $evaluation['referenceAt'] . ')');
        $inactiveDays = (int) $evaluation['inactiveDays'];
        $nextAction = $this->escapeHtml($evaluation['suggestedNextAction']);
        $recordUrl = $this->escapeHtml($evaluation['recordUrl']);

        return <<<HTML
<p>Hello,</p>
<p>This is an automated follow-up reminder for an active Lead that has had no logged contact for <strong>{$inactiveDays} day(s)</strong>.</p>
<table cellpadding="6" cellspacing="0" border="1" style="border-collapse:collapse;border-color:#dcdcdc;">
  <tr><th align="left">Lead Name</th><td>{$leadName}</td></tr>
  <tr><th align="left">Company Name</th><td>{$companyName}</td></tr>
  <tr><th align="left">Email Address</th><td>{$emailAddress}</td></tr>
  <tr><th align="left">Last Contacted</th><td>{$lastContactText}</td></tr>
  <tr><th align="left">Inactive Days</th><td>{$inactiveDays}</td></tr>
  <tr><th align="left">Suggested Next Action</th><td>{$nextAction}</td></tr>
</table>
<p><a href="{$recordUrl}">Open Lead Record in EspoCRM</a></p>
HTML;
    }

    private function determineNextAction(Lead $lead, bool $hasLeadEmail, bool $hasContactHistory, int $inactiveDays): string
    {
        if (!$hasLeadEmail) {
            return 'Lead has no valid email address; place a phone call or verify contact details in CRM.';
        }

        if ($lead->get('doNotCall')) {
            return 'Send a concise follow-up email (Do Not Call is enabled on this lead).';
        }

        if (!$hasContactHistory) {
            return sprintf('Send an introductory outreach email or call after %d days of waiting.', $inactiveDays);
        }

        return sprintf('Send a personalized follow-up email or schedule a check-in call (%d days since last contact).', $inactiveDays);
    }

    private function buildReferenceKey(DateTimeImmutable $referenceAt, bool $hasContactHistory): string
    {
        $prefix = $hasContactHistory ? 'contact:' : 'created:';

        return $prefix . $referenceAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    private function resolveLeadName(Lead $lead): string
    {
        $name = $this->nullableString($lead->get('name'));

        if ($name !== null) {
            return $name;
        }

        $first = $this->nullableString($lead->get('firstName')) ?? '';
        $last = $this->nullableString($lead->get('lastName')) ?? '';
        $combined = trim($first . ' ' . $last);

        if ($combined !== '') {
            return $combined;
        }

        return $this->nullableString($lead->get('accountName'))
            ?? $this->nullableString($lead->get('emailAddress'))
            ?? 'Lead #' . (string) $lead->getId();
    }

    private function buildRecordUrl(string $leadId): string
    {
        return $this->config->getSiteUrl() . '/#Lead/view/' . rawurlencode($leadId);
    }

    private function extractValidEmailString(mixed $raw): ?string
    {
        $email = $this->nullableString($raw);

        if ($email === null || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return $email;
    }

    private function nullableString(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function parseUtcDateTime(?string $raw): ?DateTimeImmutable
    {
        if ($raw === null) {
            return null;
        }

        try {
            return new DateTimeImmutable($raw, new DateTimeZone('UTC'));
        } catch (Throwable) {
            return null;
        }
    }

    private function formatStoredDate(?string $raw, DateTimeZone $utc, DateTimeZone $displayTz): ?string
    {
        $parsed = $this->parseUtcDateTime($raw);

        if ($parsed === null) {
            return $raw;
        }

        return $parsed->setTimezone($displayTz)->format(DateTimeImmutable::ATOM);
    }

    private function truncateError(string $message): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $message) ?? $message);

        return mb_substr($clean, 0, 250, 'UTF-8');
    }

    private function escapeHtml(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
