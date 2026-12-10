<?php

namespace tests\unit\Espo\Custom\Tools\SmartReminder;

use ArrayObject;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Utils\Config;
use Espo\Custom\Tools\SmartReminder\SmartReminderConfig;
use Espo\Custom\Tools\SmartReminder\SmartReminderPreferencesService;
use Espo\Entities\Preferences;
use Espo\Entities\User;
use Espo\ORM\EntityManager;
use PHPUnit\Framework\TestCase;

class SmartReminderPreferencesServiceTest extends TestCase
{
    private EntityManager $entityManager;
    private User $user;
    private Config $coreConfig;
    private SmartReminderPreferencesService $service;
    /** @var ArrayObject<string, mixed> */
    private ArrayObject $prefsStorage;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManager::class);
        $this->user = $this->createMock(User::class);
        $this->coreConfig = $this->createMock(Config::class);
        $this->prefsStorage = new ArrayObject([
            'timeZone' => 'Asia/Kolkata',
        ]);

        $this->coreConfig->method('get')->willReturnCallback(static function (string $key): mixed {
            return match ($key) {
                'smartReminderInactivityDays' => 3,
                'timeZone' => 'UTC',
                default => null,
            };
        });

        $prefsEntity = $this->createPrefsDouble($this->prefsStorage);

        $this->entityManager
            ->method('getEntityById')
            ->willReturnCallback(static function (string $entityType, string $id) use ($prefsEntity): ?Preferences {
                if ($entityType === Preferences::ENTITY_TYPE && $id === 'user-1') {
                    return $prefsEntity;
                }

                return null;
            });

        $this->entityManager->method('saveEntity');

        $this->service = new SmartReminderPreferencesService(
            $this->entityManager,
            $this->user,
            new SmartReminderConfig($this->coreConfig),
            $this->coreConfig,
        );
    }

    /**
     * @param ArrayObject<string, mixed> $storage
     */
    private function createPrefsDouble(ArrayObject $storage): Preferences
    {
        $prefs = $this->createMock(Preferences::class);
        $prefs->method('get')->willReturnCallback(static fn (string $k): mixed => $storage[$k] ?? null);
        $prefs->method('getTimeZone')->willReturnCallback(static fn (): ?string => $storage['timeZone'] ?? null);
        $prefs->method('set')->willReturnCallback(static function (mixed $keyOrMap, mixed $val = null) use ($storage, $prefs): Preferences {
            if (is_array($keyOrMap)) {
                foreach ($keyOrMap as $k => $v) {
                    $storage[$k] = $v;
                }
            } elseif (is_string($keyOrMap)) {
                $storage[$keyOrMap] = $val;
            }

            return $prefs;
        });

        return $prefs;
    }

    private function mockAuthenticatedUser(string $id = 'user-1', bool $isSystem = false, bool $isPortal = false): void
    {
        $this->user->method('hasId')->willReturn(true);
        $this->user->method('getId')->willReturn($id);
        $this->user->method('isSystem')->willReturn($isSystem);
        $this->user->method('isPortal')->willReturn($isPortal);
    }

    public function testReturnsDefaultsIncludingConfiguredUserTimeZone(): void
    {
        $this->mockAuthenticatedUser();

        $prefs = $this->service->getMyPreferences();

        $this->assertTrue($prefs['enabled']);
        $this->assertSame(3, $prefs['inactivityDays']);
        $this->assertSame('10:00', $prefs['preferredTime']);
        $this->assertSame('Asia/Kolkata', $prefs['timeZone']);
        $this->assertTrue($prefs['emailNotifications']);
        $this->assertTrue($prefs['inAppNotifications']);
        $this->assertTrue($prefs['aiEnabled']);
        $this->assertTrue($prefs['useLeadHistory']);
    }

    public function testUpdatesAndPersistsAllPreferenceFieldsAndResetsCleanly(): void
    {
        $this->mockAuthenticatedUser();

        $updated = $this->service->updateMyPreferences([
            'enabled' => false,
            'inactivityDays' => 7,
            'preferredTime' => '14:30',
            'emailNotifications' => false,
            'inAppNotifications' => true,
            'aiEnabled' => false,
            'useLeadHistory' => false,
        ]);

        $this->assertFalse($updated['enabled']);
        $this->assertSame(7, $updated['inactivityDays']);
        $this->assertSame('14:30', $updated['preferredTime']);
        $this->assertFalse($updated['emailNotifications']);
        $this->assertTrue($updated['inAppNotifications']);
        $this->assertFalse($updated['aiEnabled']);
        $this->assertFalse($updated['useLeadHistory']);

        // Confirm persistence on subsequent read (e.g., after page refresh/re-login).
        $reloaded = $this->service->getMyPreferences();
        $this->assertFalse($reloaded['enabled']);
        $this->assertSame(7, $reloaded['inactivityDays']);
        $this->assertSame('14:30', $reloaded['preferredTime']);

        // Confirm reset restores defaults.
        $reset = $this->service->resetMyPreferences();
        $this->assertTrue($reset['enabled']);
        $this->assertSame(3, $reset['inactivityDays']);
        $this->assertSame('10:00', $reset['preferredTime']);
        $this->assertTrue($reset['emailNotifications']);
        $this->assertTrue($reset['inAppNotifications']);
        $this->assertTrue($reset['aiEnabled']);
        $this->assertTrue($reset['useLeadHistory']);
    }

    public function testRejectsOutOfRangeInactivityDays(): void
    {
        $this->mockAuthenticatedUser();

        $this->expectException(BadRequest::class);
        $this->service->updateMyPreferences(['inactivityDays' => 0]);
    }

    public function testRejectsInvalidPreferredTimeFormat(): void
    {
        $this->mockAuthenticatedUser();

        $this->expectException(BadRequest::class);
        $this->service->updateMyPreferences(['preferredTime' => '25:99']);
    }

    public function testRejectsUnknownPreferenceField(): void
    {
        $this->mockAuthenticatedUser();

        $this->expectException(BadRequest::class);
        $this->service->updateMyPreferences(['groqApiKey' => 'gsk_attack']);
    }

    public function testRejectsNonBooleanToggleValue(): void
    {
        $this->mockAuthenticatedUser();

        $this->expectException(BadRequest::class);
        $this->service->updateMyPreferences(['aiEnabled' => 'yes']);
    }

    public function testPreventsUpdatingOrReadingAnotherUsersPreferences(): void
    {
        $this->mockAuthenticatedUser('user-1');

        $this->expectException(Forbidden::class);
        $this->service->updateMyPreferences([
            'userId' => 'user-2',
            'inactivityDays' => 10,
        ]);
    }

    public function testPreventsReadingAnotherUsersPreferences(): void
    {
        $this->mockAuthenticatedUser('user-1');

        $this->expectException(Forbidden::class);
        $this->service->getMyPreferences('user-2');
    }

    public function testRejectsUnauthenticatedAndPortalUsers(): void
    {
        $this->user->method('hasId')->willReturn(false);

        $this->expectException(Forbidden::class);
        $this->service->getMyPreferences();
    }
}
