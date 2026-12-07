<?php

namespace tests\unit\Espo\Custom\Api;

use Espo\Core\Api\Request;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Custom\Api\GetSmartReminderPreferences;
use Espo\Custom\Api\PostResetSmartReminderPreferences;
use Espo\Custom\Api\PutSmartReminderPreferences;
use Espo\Custom\Tools\SmartReminder\SmartReminderPreferencesService;
use PHPUnit\Framework\TestCase;

class SmartReminderPreferencesApiTest extends TestCase
{
    public function testGetPreferencesReturnsCurrentUserPreferences(): void
    {
        $service = $this->createMock(SmartReminderPreferencesService::class);
        $service->expects($this->once())
            ->method('getMyPreferences')
            ->with(null)
            ->willReturn([
                'enabled' => true,
                'inactivityDays' => 3,
                'preferredTime' => '10:00',
                'timeZone' => 'Asia/Kolkata',
            ]);

        $request = $this->createMock(Request::class);
        $request->method('getQueryParam')->with('userId')->willReturn(null);

        $action = new GetSmartReminderPreferences($service);
        $response = $action->process($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue($body['success']);
        $this->assertSame('Asia/Kolkata', $body['preferences']['timeZone']);
    }

    public function testPutPreferencesUpdatesAndReturnsSavedState(): void
    {
        $service = $this->createMock(SmartReminderPreferencesService::class);
        $service->expects($this->once())
            ->method('updateMyPreferences')
            ->with([
                'enabled' => true,
                'inactivityDays' => 5,
                'preferredTime' => '09:30',
            ])
            ->willReturn([
                'enabled' => true,
                'inactivityDays' => 5,
                'preferredTime' => '09:30',
            ]);

        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{"enabled":true,"inactivityDays":5,"preferredTime":"09:30"}');

        $action = new PutSmartReminderPreferences($service);
        $response = $action->process($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(5, $body['preferences']['inactivityDays']);
    }

    public function testPutPreferencesRejectsInvalidJson(): void
    {
        $service = $this->createMock(SmartReminderPreferencesService::class);
        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{invalid');

        $action = new PutSmartReminderPreferences($service);

        $this->expectException(BadRequest::class);
        $action->process($request);
    }

    public function testPutPreferencesPropagatesForbiddenWhenTargetingAnotherUser(): void
    {
        $service = $this->createMock(SmartReminderPreferencesService::class);
        $service->method('updateMyPreferences')->willThrowException(new Forbidden('Cannot edit another user.'));

        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{"userId":"other-user","inactivityDays":5}');

        $action = new PutSmartReminderPreferences($service);

        $this->expectException(Forbidden::class);
        $action->process($request);
    }

    public function testPostResetPreferencesResetsToDefaults(): void
    {
        $service = $this->createMock(SmartReminderPreferencesService::class);
        $service->expects($this->once())
            ->method('resetMyPreferences')
            ->with(null)
            ->willReturn([
                'enabled' => true,
                'inactivityDays' => 3,
                'preferredTime' => '10:00',
            ]);

        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{}');

        $action = new PostResetSmartReminderPreferences($service);
        $response = $action->process($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(3, $body['preferences']['inactivityDays']);
    }
}
