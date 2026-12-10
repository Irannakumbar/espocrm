<?php

namespace tests\unit\Espo\Custom\Tools\SmartReminder;

use ArrayObject;
use DateTimeImmutable;
use Espo\Core\Acl;
use Espo\Core\Acl\Table;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Select\SelectBuilder as CoreSelectBuilder;
use Espo\Core\Select\SelectBuilderFactory;
use Espo\Custom\Tools\SmartReminder\FollowUpRecommendationService;
use Espo\Custom\Tools\SmartReminder\LeadHistoryReader;
use Espo\Custom\Tools\SmartReminder\SmartReminderDashboardService;
use Espo\Custom\Tools\SmartReminder\SmartReminderPreferencesService;
use Espo\Custom\Tools\SmartReminder\SmartReminderService;
use Espo\Entities\User;
use Espo\Modules\Crm\Entities\Lead;
use Espo\ORM\EntityCollection;
use Espo\ORM\EntityManager;
use Espo\ORM\Query\Select;
use Espo\ORM\Query\SelectBuilder;
use Espo\ORM\Repository\RDBRepository;
use Espo\ORM\Repository\RDBSelectBuilder;
use PHPUnit\Framework\TestCase;

class SmartReminderDashboardServiceTest extends TestCase
{
    private Acl $acl;
    private EntityManager $entityManager;
    private SelectBuilderFactory $selectBuilderFactory;
    private User $user;
    private SmartReminderPreferencesService $preferencesService;
    private SmartReminderService $smartReminderService;
    private FollowUpRecommendationService $recommendationService;
    private LeadHistoryReader $historyReader;
    private SmartReminderDashboardService $dashboardService;

    protected function setUp(): void
    {
        $this->acl = $this->createMock(Acl::class);
        $this->entityManager = $this->createMock(EntityManager::class);
        $this->selectBuilderFactory = $this->createMock(SelectBuilderFactory::class);
        $this->user = $this->createMock(User::class);
        $this->preferencesService = $this->createMock(SmartReminderPreferencesService::class);
        $this->smartReminderService = $this->createMock(SmartReminderService::class);
        $this->recommendationService = $this->createMock(FollowUpRecommendationService::class);
        $this->historyReader = $this->createMock(LeadHistoryReader::class);

        $this->historyReader->method('readLastContactedBatch')->willReturn([]);

        $this->user->method('hasId')->willReturn(true);
        $this->user->method('getId')->willReturn('user-1');
        $this->user->method('isSystem')->willReturn(false);
        $this->user->method('isPortal')->willReturn(false);

        $this->preferencesService->method('getMyPreferences')->willReturn([
            'enabled' => true,
            'inactivityDays' => 3,
            'preferredTime' => '10:00',
            'timeZone' => 'UTC',
            'emailNotifications' => true,
            'inAppNotifications' => true,
            'aiEnabled' => true,
            'useLeadHistory' => true,
            'defaults' => [],
        ]);

        $this->dashboardService = new SmartReminderDashboardService(
            $this->acl,
            $this->entityManager,
            $this->selectBuilderFactory,
            $this->user,
            $this->preferencesService,
            $this->smartReminderService,
            $this->recommendationService,
            $this->historyReader,
        );
    }

    /**
     * @param array<string, mixed> $initial
     * @return array{lead: Lead, storage: ArrayObject<string, mixed>}
     */
    private function createLeadDouble(string $id, array $initial = []): array
    {
        $storage = new ArrayObject(array_merge([
            'id' => $id,
            'deleted' => false,
            'status' => Lead::STATUS_NEW,
            'smartReminderStatus' => 'Pending',
            'smartReminderSnoozedUntil' => null,
            'smartReminderCompletedAt' => null,
        ], $initial));

        $lead = $this->createMock(Lead::class);
        $lead->method('getId')->willReturn($id);
        $lead->method('get')->willReturnCallback(static fn (string $k): mixed => $storage[$k] ?? null);
        $lead->method('set')->willReturnCallback(static function (mixed $keyOrMap, mixed $val = null) use ($storage, $lead): Lead {
            if (is_array($keyOrMap)) {
                foreach ($keyOrMap as $k => $v) {
                    $storage[$k] = $v;
                }
            } elseif (is_string($keyOrMap)) {
                $storage[$keyOrMap] = $val;
            }

            return $lead;
        });

        return ['lead' => $lead, 'storage' => $storage];
    }

    public function testComputesSummaryCountsAndFiltersDashboardReminders(): void
    {
        $this->acl->method('checkScope')->with(Lead::ENTITY_TYPE, Table::ACTION_READ)->willReturn(true);
        $this->acl->method('checkEntityRead')->willReturn(true);
        $this->acl->method('check')->willReturn(true);

        $coreSelect = $this->createMock(CoreSelectBuilder::class);
        $coreSelect->method('from')->willReturnSelf();
        $coreSelect->method('withStrictAccessControl')->willReturnSelf();
        $qb = $this->createMock(SelectBuilder::class);
        $qb->method('where')->willReturnSelf();
        $qb->method('order')->willReturnSelf();
        $qb->method('limit')->willReturnSelf();
        $qb->method('build')->willReturn($this->createMock(Select::class));
        $coreSelect->method('buildQueryBuilder')->willReturn($qb);
        $this->selectBuilderFactory->method('create')->willReturn($coreSelect);

        ['lead' => $leadPending] = $this->createLeadDouble('l-pending');
        ['lead' => $leadOverdue] = $this->createLeadDouble('l-overdue');
        ['lead' => $leadCompleted] = $this->createLeadDouble('l-done');
        ['lead' => $leadSnoozed] = $this->createLeadDouble('l-snooze');

        $collection = new EntityCollection([
            $leadPending,
            $leadOverdue,
            $leadCompleted,
            $leadSnoozed,
        ]);

        $rdbSelectBuilder = $this->createMock(RDBSelectBuilder::class);
        $rdbSelectBuilder->method('find')->willReturn($collection);

        $repo = $this->createMock(RDBRepository::class);
        $repo->method('clone')->willReturn($rdbSelectBuilder);
        $this->entityManager->method('getRDBRepository')->with(Lead::ENTITY_TYPE)->willReturn($repo);

        $this->smartReminderService
            ->method('evaluateLead')
            ->willReturnCallback(static function (Lead $lead): array {
                $id = (string) $lead->getId();
                return match ($id) {
                    'l-pending' => [
                        'leadId' => 'l-pending', 'leadName' => 'Alice Pending', 'companyName' => 'Alpha Co',
                        'emailAddress' => 'alice@alpha.example', 'status' => 'New', 'assignedUserId' => 'user-1',
                        'assignedUserName' => 'Admin', 'lastContactedAt' => null, 'referenceAt' => '2026-12-06T10:00:00+00:00',
                        'hasContactHistory' => false, 'inactiveDays' => 1, 'thresholdDays' => 3,
                        'aiSuggestedFollowUp' => null, 'aiRecommendedAction' => null, 'aiReason' => null,
                        'reminderStatus' => 'Pending', 'lastReminderSentAt' => null, 'snoozedUntil' => null,
                        'completedAt' => null, 'suggestedNextAction' => 'Send intro email', 'timeZone' => 'UTC',
                    ],
                    'l-overdue' => [
                        'leadId' => 'l-overdue', 'leadName' => 'Bob Overdue', 'companyName' => 'Beta Co',
                        'emailAddress' => 'bob@beta.example', 'status' => 'Assigned', 'assignedUserId' => 'user-1',
                        'assignedUserName' => 'Admin', 'lastContactedAt' => '2026-12-01T10:00:00+00:00',
                        'referenceAt' => '2026-12-01T10:00:00+00:00', 'hasContactHistory' => true,
                        'inactiveDays' => 6, 'thresholdDays' => 3, 'aiSuggestedFollowUp' => '2026-12-08T10:00:00+00:00',
                        'aiRecommendedAction' => 'Follow up', 'aiReason' => 'Overdue', 'reminderStatus' => 'Reminded',
                        'lastReminderSentAt' => '2026-12-07T10:00:00+00:00', 'snoozedUntil' => null,
                        'completedAt' => null, 'suggestedNextAction' => 'Send follow-up', 'timeZone' => 'UTC',
                    ],
                    'l-done' => [
                        'leadId' => 'l-done', 'leadName' => 'Cara Done', 'companyName' => null,
                        'emailAddress' => 'cara@done.example', 'status' => 'Assigned', 'assignedUserId' => 'user-1',
                        'assignedUserName' => 'Admin', 'lastContactedAt' => null, 'referenceAt' => '2026-12-02T10:00:00+00:00',
                        'hasContactHistory' => false, 'inactiveDays' => 5, 'thresholdDays' => 3,
                        'aiSuggestedFollowUp' => null, 'aiRecommendedAction' => null, 'aiReason' => null,
                        'reminderStatus' => 'Completed', 'lastReminderSentAt' => null, 'snoozedUntil' => null,
                        'completedAt' => '2026-12-07T09:00:00+00:00', 'suggestedNextAction' => 'Done', 'timeZone' => 'UTC',
                    ],
                    default => [
                        'leadId' => 'l-snooze', 'leadName' => 'Dan Snoozed', 'companyName' => null,
                        'emailAddress' => 'dan@snooze.example', 'status' => 'Assigned', 'assignedUserId' => 'user-1',
                        'assignedUserName' => 'Admin', 'lastContactedAt' => null, 'referenceAt' => '2026-12-02T10:00:00+00:00',
                        'hasContactHistory' => false, 'inactiveDays' => 5, 'thresholdDays' => 3,
                        'aiSuggestedFollowUp' => null, 'aiRecommendedAction' => null, 'aiReason' => null,
                        'reminderStatus' => 'Snoozed', 'lastReminderSentAt' => null, 'snoozedUntil' => '2026-12-08T09:00:00+00:00',
                        'completedAt' => null, 'suggestedNextAction' => 'Wait', 'timeZone' => 'UTC',
                    ],
                };
            });

        $all = $this->dashboardService->getDashboard('all');
        $this->assertSame(4, $all['summary']['total']);
        $this->assertSame(1, $all['summary']['pending']);
        $this->assertSame(1, $all['summary']['overdue']);
        $this->assertSame(1, $all['summary']['completed']);
        $this->assertSame(1, $all['summary']['snoozed']);
        $this->assertCount(4, $all['reminders']);

        $overdueOnly = $this->dashboardService->getDashboard('Overdue');
        $this->assertCount(1, $overdueOnly['reminders']);
        $this->assertSame('Bob Overdue', $overdueOnly['reminders'][0]['leadName']);
    }

    public function testCompleteAndSnoozeActionsPersistState(): void
    {
        $this->acl->method('checkScope')->with(Lead::ENTITY_TYPE, Table::ACTION_READ)->willReturn(true);
        $this->acl->method('checkEntityRead')->willReturn(true);
        $this->acl->method('check')->willReturn(true);

        ['lead' => $lead, 'storage' => $storage] = $this->createLeadDouble('lead-1');
        $this->entityManager->method('getEntityById')->with(Lead::ENTITY_TYPE, 'lead-1')->willReturn($lead);
        $this->entityManager->expects($this->exactly(2))->method('saveEntity')->with($lead, ['silent' => true]);

        $this->smartReminderService->method('evaluateLead')->willReturn([
            'leadId' => 'lead-1', 'leadName' => 'Rahul Sharma', 'companyName' => null,
            'emailAddress' => 'rahul@example.com', 'status' => 'New', 'assignedUserId' => 'user-1',
            'assignedUserName' => 'Admin', 'lastContactedAt' => null, 'referenceAt' => '2026-12-02T10:00:00+00:00',
            'referenceKey' => 'created:2026-12-02 10:00:00', 'hasContactHistory' => false,
            'inactiveDays' => 5, 'thresholdDays' => 3, 'aiSuggestedFollowUp' => null,
            'aiRecommendedAction' => null, 'aiReason' => null, 'reminderStatus' => 'Pending',
            'lastReminderSentAt' => null, 'snoozedUntil' => null, 'completedAt' => null,
            'suggestedNextAction' => 'Email', 'timeZone' => 'UTC',
        ]);

        $now = new DateTimeImmutable('2026-12-07T12:00:00Z');
        $snoozed = $this->dashboardService->performAction('lead-1', 'snooze', 48, $now);
        $this->assertSame('snooze', $snoozed['action']);
        $this->assertSame('Snoozed', $storage['smartReminderStatus']);
        $this->assertSame('2026-12-09 12:00:00', $storage['smartReminderSnoozedUntil']);

        $completed = $this->dashboardService->performAction('lead-1', 'complete', null, $now);
        $this->assertSame('complete', $completed['action']);
        $this->assertSame('Completed', $storage['smartReminderStatus']);
        $this->assertSame('2026-12-07 12:00:00', $storage['smartReminderCompletedAt']);
        $this->assertNull($storage['smartReminderSnoozedUntil']);
    }

    public function testRejectsCompleteActionWhenEditAclDenied(): void
    {
        $this->acl->method('checkScope')->with(Lead::ENTITY_TYPE, Table::ACTION_READ)->willReturn(true);
        $this->acl->method('checkEntityRead')->willReturn(true);
        $this->acl->method('check')->willReturn(false);

        ['lead' => $lead] = $this->createLeadDouble('lead-ro');
        $this->entityManager->method('getEntityById')->with(Lead::ENTITY_TYPE, 'lead-ro')->willReturn($lead);

        $this->expectException(Forbidden::class);
        $this->dashboardService->performAction('lead-ro', 'complete');
    }

    public function testRejectsInvalidSnoozeDuration(): void
    {
        $this->acl->method('checkScope')->with(Lead::ENTITY_TYPE, Table::ACTION_READ)->willReturn(true);
        $this->acl->method('checkEntityRead')->willReturn(true);
        $this->acl->method('check')->willReturn(true);

        ['lead' => $lead] = $this->createLeadDouble('lead-1');
        $this->entityManager->method('getEntityById')->with(Lead::ENTITY_TYPE, 'lead-1')->willReturn($lead);
        $this->smartReminderService->method('evaluateLead')->willReturn([
            'leadId' => 'lead-1', 'leadName' => 'Lead', 'companyName' => null,
            'emailAddress' => null, 'status' => 'New', 'assignedUserId' => 'user-1',
            'assignedUserName' => 'Admin', 'lastContactedAt' => null, 'referenceAt' => '2026-12-02T10:00:00+00:00',
            'referenceKey' => 'created:2026-12-02 10:00:00', 'hasContactHistory' => false,
            'inactiveDays' => 5, 'thresholdDays' => 3, 'aiSuggestedFollowUp' => null,
            'aiRecommendedAction' => null, 'aiReason' => null, 'reminderStatus' => 'Pending',
            'lastReminderSentAt' => null, 'snoozedUntil' => null, 'completedAt' => null,
            'suggestedNextAction' => 'Call', 'timeZone' => 'UTC',
        ]);

        $this->expectException(BadRequest::class);
        $this->dashboardService->performAction('lead-1', 'snooze', 9999);
    }
}
