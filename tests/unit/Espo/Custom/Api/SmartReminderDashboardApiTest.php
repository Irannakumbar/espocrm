<?php

namespace tests\unit\Espo\Custom\Api;

use Espo\Core\Api\Request;
use Espo\Core\Exceptions\BadRequest;
use Espo\Custom\Api\GetSmartReminderDashboard;
use Espo\Custom\Api\PostSmartReminderAction;
use Espo\Custom\Tools\SmartReminder\SmartReminderDashboardService;
use PHPUnit\Framework\TestCase;

class SmartReminderDashboardApiTest extends TestCase
{
    public function testGetDashboardReturnsSummaryAndReminders(): void
    {
        $service = $this->createMock(SmartReminderDashboardService::class);
        $service->expects($this->once())
            ->method('getDashboard')
            ->with('Pending', 'rahul')
            ->willReturn([
                'success' => true,
                'summary' => ['total' => 2, 'pending' => 1, 'completed' => 0, 'overdue' => 1, 'snoozed' => 0],
                'reminders' => [['leadId' => 'lead-1', 'leadName' => 'Rahul Sharma']],
            ]);

        $request = $this->createMock(Request::class);
        $request->method('getQueryParam')->willReturnMap([
            ['status', 'Pending'],
            ['search', 'rahul'],
        ]);

        $action = new GetSmartReminderDashboard($service);
        $response = $action->process($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(2, $body['summary']['total']);
        $this->assertSame('Rahul Sharma', $body['reminders'][0]['leadName']);
    }

    public function testPostActionDelegatesCompleteAndSnooze(): void
    {
        $service = $this->createMock(SmartReminderDashboardService::class);
        $service->expects($this->once())
            ->method('performAction')
            ->with('lead-1', 'snooze', 24)
            ->willReturn([
                'success' => true,
                'action' => 'snooze',
                'reminder' => ['leadId' => 'lead-1', 'dashboardStatus' => 'Snoozed'],
            ]);

        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{"leadId":"lead-1","action":"snooze","snoozeHours":24}');

        $action = new PostSmartReminderAction($service);
        $response = $action->process($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Snoozed', $body['reminder']['dashboardStatus']);
    }

    public function testPostActionRejectsMissingAction(): void
    {
        $service = $this->createMock(SmartReminderDashboardService::class);
        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{"leadId":"lead-1"}');

        $action = new PostSmartReminderAction($service);

        $this->expectException(BadRequest::class);
        $action->process($request);
    }

    public function testPostActionRejectsNonIntegerSnoozeHours(): void
    {
        $service = $this->createMock(SmartReminderDashboardService::class);
        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{"leadId":"lead-1","action":"snooze","snoozeHours":"abc"}');

        $action = new PostSmartReminderAction($service);

        $this->expectException(BadRequest::class);
        $action->process($request);
    }
}
