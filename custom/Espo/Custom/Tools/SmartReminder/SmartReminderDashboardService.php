<?php

namespace Espo\Custom\Tools\SmartReminder;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Espo\Core\Acl;
use Espo\Core\Acl\Table;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\Select\SelectBuilderFactory;
use Espo\Entities\User;
use Espo\Modules\Crm\Entities\Lead;
use Espo\ORM\EntityManager;

/**
 * Provides Smart Reminder dashboard data (summary metrics & Lead list) and interactive
 * reminder actions (complete, snooze, refresh) with strict ACL and preference awareness.
 */
class SmartReminderDashboardService
{
    public const int MAX_DASHBOARD_LEADS = 100;
    public const int DEFAULT_SNOOZE_HOURS = 24;
    public const int MIN_SNOOZE_HOURS = 1;
    public const int MAX_SNOOZE_HOURS = 720;

    /** @var string[] */
    private const array INELIGIBLE_LEAD_STATUSES = [
        Lead::STATUS_CONVERTED,
        Lead::STATUS_RECYCLED,
        Lead::STATUS_DEAD,
    ];

    /** @var string[] */
    private const array ALLOWED_STATUS_FILTERS = [
        'all',
        'Pending',
        'Completed',
        'Overdue',
        'Snoozed',
    ];

    public function __construct(
        private Acl $acl,
        private EntityManager $entityManager,
        private SelectBuilderFactory $selectBuilderFactory,
        private User $user,
        private SmartReminderPreferencesService $preferencesService,
        private SmartReminderService $smartReminderService,
        private FollowUpRecommendationService $recommendationService,
        private LeadHistoryReader $historyReader,
    ) {}

    /**
     * Build dashboard summary counts and Lead reminder items for the current authenticated user.
     *
     * @return array<string, mixed>
     * @throws BadRequest
     * @throws Forbidden
     * @throws NotFound
     */
    public function getDashboard(?string $statusFilter = null, ?string $search = null, ?DateTimeImmutable $now = null): array
    {
        $this->assertAuthorized();

        $normalizedFilter = $statusFilter !== null && trim($statusFilter) !== '' ? trim($statusFilter) : 'all';
        if (!in_array($normalizedFilter, self::ALLOWED_STATUS_FILTERS, true)) {
            throw new BadRequest('Invalid `status` filter value.');
        }

        $normalizedSearch = $search !== null ? mb_strtolower(trim($search), 'UTF-8') : '';
        $prefs = $this->preferencesService->getMyPreferences();

        $utc = new DateTimeZone('UTC');
        $nowUtc = ($now ?? new DateTimeImmutable('now', $utc))->setTimezone($utc);

        $query = $this->selectBuilderFactory
            ->create()
            ->from(Lead::ENTITY_TYPE)
            ->withStrictAccessControl()
            ->buildQueryBuilder()
            ->where([
                'deleted' => false,
                'status!=' => self::INELIGIBLE_LEAD_STATUSES,
            ])
            ->order('createdAt', 'DESC')
            ->limit(0, self::MAX_DASHBOARD_LEADS)
            ->build();

        $leads = $this->entityManager
            ->getRDBRepository(Lead::ENTITY_TYPE)
            ->clone($query)
            ->find();

        $accessibleLeads = [];
        $leadIds = [];
        $assignedUserIds = [];

        foreach ($leads as $lead) {
            if (!$lead instanceof Lead) {
                continue;
            }

            if (!$this->acl->checkEntityRead($lead)) {
                continue;
            }

            $accessibleLeads[] = $lead;
            $leadIds[] = (string) $lead->getId();

            $assignedUserId = $lead->get('assignedUserId');
            if (is_string($assignedUserId) && trim($assignedUserId) !== '') {
                $assignedUserIds[trim($assignedUserId)] = true;
            }
        }

        $lastContactedByLead = $leadIds !== [] ? $this->historyReader->readLastContactedBatch($leadIds) : [];
        $usersById = $this->loadUsersById(array_keys($assignedUserIds));

        $counts = [
            'total' => 0,
            'pending' => 0,
            'completed' => 0,
            'overdue' => 0,
            'snoozed' => 0,
        ];

        $items = [];

        foreach ($accessibleLeads as $lead) {
            $leadId = (string) $lead->getId();
            $assignedUserId = $lead->get('assignedUserId');
            $preloadedUser = (is_string($assignedUserId) && isset($usersById[trim($assignedUserId)]))
                ? $usersById[trim($assignedUserId)]
                : null;

            $preloadedHistory = null;
            if (array_key_exists($leadId, $lastContactedByLead)) {
                $lastContactedAt = $lastContactedByLead[$leadId];
                $createdAtRaw = $lead->get('createdAt');
                try {
                    $createdAt = is_string($createdAtRaw) && trim($createdAtRaw) !== ''
                        ? new DateTimeImmutable(trim($createdAtRaw), $utc)
                        : $nowUtc;
                } catch (\Throwable) {
                    $createdAt = $nowUtc;
                }

                $preloadedHistory = [
                    'lastContactedAt' => $lastContactedAt,
                    'referenceAt' => $lastContactedAt ?? $createdAt,
                    'hasContactHistory' => $lastContactedAt !== null,
                ];
            }

            $item = $this->buildDashboardRow($lead, $prefs, $nowUtc, $preloadedHistory, $preloadedUser);
            $dashboardStatus = $item['dashboardStatus'];

            $counts['total']++;
            if ($dashboardStatus === 'Completed') {
                $counts['completed']++;
            } elseif ($dashboardStatus === 'Snoozed') {
                $counts['snoozed']++;
            } elseif ($dashboardStatus === 'Overdue') {
                $counts['overdue']++;
            } else {
                $counts['pending']++;
            }

            if ($normalizedFilter !== 'all' && $dashboardStatus !== $normalizedFilter) {
                continue;
            }

            if ($normalizedSearch !== '') {
                $haystack = mb_strtolower(
                    ($item['leadName'] ?? '') . ' ' . ($item['emailAddress'] ?? '') . ' ' . ($item['companyName'] ?? ''),
                    'UTF-8'
                );

                if (!str_contains($haystack, $normalizedSearch)) {
                    continue;
                }
            }

            $items[] = $item;
        }

        return [
            'success' => true,
            'summary' => $counts,
            'preferences' => $prefs,
            'reminders' => $items,
            'filter' => $normalizedFilter,
        ];
    }

    /**
     * Execute an interactive reminder action (`complete`, `snooze`, `refresh`) on a Lead.
     *
     * @return array<string, mixed>
     * @throws BadRequest
     * @throws Forbidden
     * @throws NotFound
     */
    public function performAction(
        string $leadId,
        string $action,
        ?int $snoozeHours = null,
        ?DateTimeImmutable $now = null,
    ): array {
        $this->assertAuthorized();

        $trimmedLeadId = trim($leadId);
        if ($trimmedLeadId === '' || strlen($trimmedLeadId) > 64 || !preg_match('/^[A-Za-z0-9_-]+$/', $trimmedLeadId)) {
            throw new BadRequest('Field `leadId` is required and must be a valid CRM ID.');
        }

        $normalizedAction = strtolower(trim($action));
        if (!in_array($normalizedAction, ['complete', 'snooze', 'refresh'], true)) {
            throw new BadRequest('Field `action` must be one of: complete, snooze, refresh.');
        }

        $lead = $this->entityManager->getEntityById(Lead::ENTITY_TYPE, $trimmedLeadId);
        if (!$lead instanceof Lead || $lead->get('deleted')) {
            throw new NotFound('Lead record was not found.');
        }

        if (!$this->acl->checkEntityRead($lead)) {
            throw new Forbidden('Access denied for the requested Lead record.');
        }

        if (in_array($normalizedAction, ['complete', 'snooze'], true) && !$this->acl->check($lead, Table::ACTION_EDIT)) {
            throw new Forbidden('Edit access is required to update reminder status on this Lead.');
        }

        $prefs = $this->preferencesService->getMyPreferences();
        $utc = new DateTimeZone('UTC');
        $nowUtc = ($now ?? new DateTimeImmutable('now', $utc))->setTimezone($utc);

        $evaluation = $this->smartReminderService->evaluateLead($lead, $nowUtc, $prefs);
        $aiResult = null;

        if ($normalizedAction === 'complete') {
            $lead->set([
                'smartReminderStatus' => 'Completed',
                'smartReminderCompletedAt' => $nowUtc->format('Y-m-d H:i:s'),
                'smartReminderLastContactReference' => $evaluation['referenceKey'],
                'smartReminderSnoozedUntil' => null,
                'smartReminderLastError' => null,
            ]);
            $this->entityManager->saveEntity($lead, ['silent' => true]);
        } elseif ($normalizedAction === 'snooze') {
            $hours = $snoozeHours ?? self::DEFAULT_SNOOZE_HOURS;
            if ($hours < self::MIN_SNOOZE_HOURS || $hours > self::MAX_SNOOZE_HOURS) {
                throw new BadRequest(
                    sprintf('Field `snoozeHours` must be between %d and %d.', self::MIN_SNOOZE_HOURS, self::MAX_SNOOZE_HOURS)
                );
            }

            $snoozeUntil = $nowUtc->add(new DateInterval('PT' . $hours . 'H'));
            $lead->set([
                'smartReminderStatus' => 'Snoozed',
                'smartReminderSnoozedUntil' => $snoozeUntil->format('Y-m-d H:i:s'),
                'smartReminderLastError' => null,
            ]);
            $this->entityManager->saveEntity($lead, ['silent' => true]);
        } elseif ($normalizedAction === 'refresh') {
            if ($this->acl->check($lead, Table::ACTION_EDIT)) {
                $snoozedUntilRaw = $lead->get('smartReminderSnoozedUntil');
                if (is_string($snoozedUntilRaw) && $snoozedUntilRaw !== '') {
                    try {
                        $snoozedDt = new DateTimeImmutable($snoozedUntilRaw, $utc);
                        if ($snoozedDt <= $nowUtc) {
                            $lead->set('smartReminderSnoozedUntil', null);
                            $lead->set('smartReminderStatus', 'Pending');
                            $this->entityManager->saveEntity($lead, ['silent' => true]);
                        }
                    } catch (\Throwable) {
                        // Ignore unparseable timestamp.
                    }
                }
            }

            $aiResult = $this->recommendationService->suggestTiming($trimmedLeadId, $nowUtc);
        }

        $refreshedLead = $this->entityManager->getEntityById(Lead::ENTITY_TYPE, $trimmedLeadId);
        $targetLead = $refreshedLead instanceof Lead ? $refreshedLead : $lead;
        $updatedItem = $this->buildDashboardRow($targetLead, $prefs, $nowUtc);

        return [
            'success' => true,
            'action' => $normalizedAction,
            'reminder' => $updatedItem,
            'aiRecommendation' => $aiResult,
        ];
    }

    /**
     * @param array<string, mixed> $prefs
     * @param ?array{lastContactedAt: ?DateTimeImmutable, referenceAt: DateTimeImmutable, hasContactHistory: bool} $preloadedHistory
     * @return array<string, mixed>
     */
    private function buildDashboardRow(
        Lead $lead,
        array $prefs,
        DateTimeImmutable $nowUtc,
        ?array $preloadedHistory = null,
        ?User $preloadedUser = null,
    ): array {
        $eval = $this->smartReminderService->evaluateLead($lead, $nowUtc, $prefs, $preloadedHistory, $preloadedUser);
        $rawStatus = (string) $eval['reminderStatus'];
        $inactiveDays = (int) $eval['inactiveDays'];
        $threshold = (int) $eval['thresholdDays'];

        if ($rawStatus === 'Completed') {
            $dashboardStatus = 'Completed';
        } elseif ($rawStatus === 'Snoozed') {
            $dashboardStatus = 'Snoozed';
        } elseif ($rawStatus === 'Reminded' || $inactiveDays > $threshold) {
            $dashboardStatus = 'Overdue';
        } else {
            $dashboardStatus = 'Pending';
        }

        return [
            'leadId' => $eval['leadId'],
            'leadName' => $eval['leadName'],
            'companyName' => $eval['companyName'],
            'emailAddress' => $eval['emailAddress'],
            'leadStatus' => $eval['status'],
            'assignedUserId' => $eval['assignedUserId'],
            'assignedUserName' => $eval['assignedUserName'],
            'lastContactedAt' => $eval['lastContactedAt'],
            'referenceAt' => $eval['referenceAt'],
            'hasContactHistory' => $eval['hasContactHistory'],
            'inactiveDays' => $inactiveDays,
            'thresholdDays' => $threshold,
            'aiSuggestedFollowUp' => $eval['aiSuggestedFollowUp'],
            'aiRecommendedAction' => $eval['aiRecommendedAction'],
            'aiReason' => $eval['aiReason'],
            'reminderStatus' => $rawStatus,
            'dashboardStatus' => $dashboardStatus,
            'lastReminderSentAt' => $eval['lastReminderSentAt'],
            'snoozedUntil' => $eval['snoozedUntil'],
            'completedAt' => $eval['completedAt'],
            'suggestedNextAction' => $eval['suggestedNextAction'],
            'timeZone' => $eval['timeZone'],
            'recordUrl' => '#Lead/view/' . rawurlencode((string) $eval['leadId']),
            'canEdit' => $this->acl->check($lead, Table::ACTION_EDIT),
        ];
    }

    /**
     * @throws Forbidden
     */
    private function assertAuthorized(): void
    {
        if (!$this->user->hasId() || $this->user->isSystem() || $this->user->isPortal()) {
            throw new Forbidden('Authentication as a CRM user is required to access Smart Reminders.');
        }

        if (!$this->acl->checkScope(Lead::ENTITY_TYPE, Table::ACTION_READ)) {
            throw new Forbidden('Access denied for Lead records.');
        }
    }

    /**
     * @param string[] $userIds
     * @return array<string, User>
     */
    private function loadUsersById(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        try {
            $users = $this->entityManager
                ->getRDBRepository(User::ENTITY_TYPE)
                ->where(['id' => $userIds])
                ->find();

            $map = [];
            foreach ($users as $user) {
                if ($user instanceof User && $user->hasId()) {
                    $map[$user->getId()] = $user;
                }
            }

            return $map;
        } catch (\Throwable) {
            return [];
        }
    }
}
