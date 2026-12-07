<?php

namespace Espo\Custom\Tools\SmartReminder;

use DateTimeZone;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\Utils\Config;
use Espo\Entities\Preferences;
use Espo\Entities\User;
use Espo\ORM\EntityManager;
use Throwable;

/**
 * Manages user-scoped Smart Reminder preferences persisted in EspoCRM's Preferences store.
 */
class SmartReminderPreferencesService
{
    public const bool DEFAULT_ENABLED = true;
    public const int DEFAULT_INACTIVITY_DAYS = 3;
    public const int MIN_INACTIVITY_DAYS = 1;
    public const int MAX_INACTIVITY_DAYS = 365;
    public const string DEFAULT_PREFERRED_TIME = '10:00';
    public const bool DEFAULT_EMAIL_NOTIFICATIONS = true;
    public const bool DEFAULT_IN_APP_NOTIFICATIONS = true;
    public const bool DEFAULT_AI_ENABLED = true;
    public const bool DEFAULT_USE_LEAD_HISTORY = true;

    /** @var string[] */
    private const array ALLOWED_UPDATE_KEYS = [
        'enabled',
        'inactivityDays',
        'preferredTime',
        'emailNotifications',
        'inAppNotifications',
        'aiEnabled',
        'useLeadHistory',
    ];

    public function __construct(
        private EntityManager $entityManager,
        private User $user,
        private SmartReminderConfig $globalConfig,
        private Config $config,
    ) {}

    /**
     * Retrieve the authenticated user's own Smart Reminder preferences.
     *
     * @return array<string, mixed>
     * @throws Forbidden
     * @throws NotFound
     */
    public function getMyPreferences(?string $requestedUserId = null): array
    {
        $userId = $this->assertAuthorizedOwnUser($requestedUserId);

        return $this->getForUserId($userId);
    }

    /**
     * Validate and persist the authenticated user's own Smart Reminder preferences.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     * @throws BadRequest
     * @throws Forbidden
     * @throws NotFound
     */
    public function updateMyPreferences(array $input): array
    {
        $requestedUserId = null;

        if (array_key_exists('userId', $input)) {
            $requestedUserId = is_string($input['userId']) ? $input['userId'] : '';
        } elseif (array_key_exists('id', $input)) {
            $requestedUserId = is_string($input['id']) ? $input['id'] : '';
        }

        $userId = $this->assertAuthorizedOwnUser($requestedUserId);

        $unknownKeys = array_diff(
            array_keys($input),
            array_merge(self::ALLOWED_UPDATE_KEYS, ['userId', 'id', 'timeZone'])
        );

        if ($unknownKeys !== []) {
            throw new BadRequest(
                sprintf('Unsupported preference field(s): %s.', implode(', ', $unknownKeys))
            );
        }

        $current = $this->getForUserId($userId);
        $validated = $this->validateUpdatePayload($input, $current);

        $prefs = $this->entityManager->getEntityById(Preferences::ENTITY_TYPE, $userId);

        if (!$prefs instanceof Preferences) {
            throw new NotFound('User preferences record was not found.');
        }

        $prefs->set([
            'smartRemindersEnabled' => $validated['enabled'],
            'smartReminderInactivityDays' => $validated['inactivityDays'],
            'smartReminderPreferredTime' => $validated['preferredTime'],
            'smartReminderEmailNotifications' => $validated['emailNotifications'],
            'smartReminderInAppNotifications' => $validated['inAppNotifications'],
            'smartReminderAiEnabled' => $validated['aiEnabled'],
            'smartReminderUseLeadHistory' => $validated['useLeadHistory'],
        ]);

        $this->entityManager->saveEntity($prefs);

        return $this->getForUserId($userId);
    }

    /**
     * Reset the authenticated user's Smart Reminder preferences back to defaults.
     *
     * @return array<string, mixed>
     * @throws Forbidden
     * @throws NotFound
     */
    public function resetMyPreferences(?string $requestedUserId = null): array
    {
        $userId = $this->assertAuthorizedOwnUser($requestedUserId);

        $prefs = $this->entityManager->getEntityById(Preferences::ENTITY_TYPE, $userId);

        if (!$prefs instanceof Preferences) {
            throw new NotFound('User preferences record was not found.');
        }

        $defaults = $this->getDefaults();

        $prefs->set([
            'smartRemindersEnabled' => $defaults['enabled'],
            'smartReminderInactivityDays' => $defaults['inactivityDays'],
            'smartReminderPreferredTime' => $defaults['preferredTime'],
            'smartReminderEmailNotifications' => $defaults['emailNotifications'],
            'smartReminderInAppNotifications' => $defaults['inAppNotifications'],
            'smartReminderAiEnabled' => $defaults['aiEnabled'],
            'smartReminderUseLeadHistory' => $defaults['useLeadHistory'],
        ]);

        $this->entityManager->saveEntity($prefs);

        return $this->getForUserId($userId);
    }

    /**
     * Read preferences for a given user ID (used internally by scheduled automation and own-user APIs).
     *
     * @return array{
     *   enabled: bool,
     *   inactivityDays: int,
     *   preferredTime: string,
     *   timeZone: string,
     *   emailNotifications: bool,
     *   inAppNotifications: bool,
     *   aiEnabled: bool,
     *   useLeadHistory: bool,
     *   defaults: array<string, mixed>
     * }
     */
    public function getForUserId(string $userId): array
    {
        $prefs = $this->entityManager->getEntityById(Preferences::ENTITY_TYPE, $userId);
        $defaults = $this->getDefaults();

        if (!$prefs instanceof Preferences) {
            return [
                ...$defaults,
                'defaults' => $defaults,
            ];
        }

        $enabled = $this->resolveBool($prefs->get('smartRemindersEnabled'), $defaults['enabled']);
        $days = $this->resolveDays($prefs->get('smartReminderInactivityDays'), $defaults['inactivityDays']);
        $preferredTime = $this->resolveTime($prefs->get('smartReminderPreferredTime'), $defaults['preferredTime']);
        $emailNotif = $this->resolveBool($prefs->get('smartReminderEmailNotifications'), $defaults['emailNotifications']);
        $inAppNotif = $this->resolveBool($prefs->get('smartReminderInAppNotifications'), $defaults['inAppNotifications']);
        $aiEnabled = $this->resolveBool($prefs->get('smartReminderAiEnabled'), $defaults['aiEnabled']);
        $useLeadHistory = $this->resolveBool($prefs->get('smartReminderUseLeadHistory'), $defaults['useLeadHistory']);
        $timeZone = $this->resolveUserTimeZone($prefs);

        return [
            'enabled' => $enabled,
            'inactivityDays' => $days,
            'preferredTime' => $preferredTime,
            'timeZone' => $timeZone,
            'emailNotifications' => $emailNotif,
            'inAppNotifications' => $inAppNotif,
            'aiEnabled' => $aiEnabled,
            'useLeadHistory' => $useLeadHistory,
            'defaults' => [
                ...$defaults,
                'timeZone' => $timeZone,
            ],
        ];
    }

    /**
     * @return array{
     *   enabled: bool,
     *   inactivityDays: int,
     *   preferredTime: string,
     *   timeZone: string,
     *   emailNotifications: bool,
     *   inAppNotifications: bool,
     *   aiEnabled: bool,
     *   useLeadHistory: bool
     * }
     */
    public function getDefaults(): array
    {
        return [
            'enabled' => self::DEFAULT_ENABLED,
            'inactivityDays' => $this->globalConfig->getInactivityDays(),
            'preferredTime' => self::DEFAULT_PREFERRED_TIME,
            'timeZone' => $this->globalConfig->getTimeZone()->getName(),
            'emailNotifications' => self::DEFAULT_EMAIL_NOTIFICATIONS,
            'inAppNotifications' => self::DEFAULT_IN_APP_NOTIFICATIONS,
            'aiEnabled' => self::DEFAULT_AI_ENABLED,
            'useLeadHistory' => self::DEFAULT_USE_LEAD_HISTORY,
        ];
    }

    /**
     * @throws Forbidden
     */
    private function assertAuthorizedOwnUser(?string $requestedUserId): string
    {
        if (!$this->user->hasId() || $this->user->isSystem() || $this->user->isPortal()) {
            throw new Forbidden('Authentication as a CRM user is required to manage reminder preferences.');
        }

        $currentUserId = $this->user->getId();

        if ($requestedUserId !== null && trim($requestedUserId) !== '' && trim($requestedUserId) !== $currentUserId) {
            throw new Forbidden('You are not authorized to access or update another user\'s reminder preferences.');
        }

        return $currentUserId;
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $current
     * @return array{
     *   enabled: bool,
     *   inactivityDays: int,
     *   preferredTime: string,
     *   emailNotifications: bool,
     *   inAppNotifications: bool,
     *   aiEnabled: bool,
     *   useLeadHistory: bool
     * }
     * @throws BadRequest
     */
    private function validateUpdatePayload(array $input, array $current): array
    {
        return [
            'enabled' => $this->validateBooleanField($input, 'enabled', (bool) $current['enabled']),
            'inactivityDays' => $this->validateInactivityDays($input, (int) $current['inactivityDays']),
            'preferredTime' => $this->validatePreferredTime($input, (string) $current['preferredTime']),
            'emailNotifications' => $this->validateBooleanField($input, 'emailNotifications', (bool) $current['emailNotifications']),
            'inAppNotifications' => $this->validateBooleanField($input, 'inAppNotifications', (bool) $current['inAppNotifications']),
            'aiEnabled' => $this->validateBooleanField($input, 'aiEnabled', (bool) $current['aiEnabled']),
            'useLeadHistory' => $this->validateBooleanField($input, 'useLeadHistory', (bool) $current['useLeadHistory']),
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @throws BadRequest
     */
    private function validateBooleanField(array $input, string $key, bool $fallback): bool
    {
        if (!array_key_exists($key, $input)) {
            return $fallback;
        }

        $value = $input[$key];

        if (!is_bool($value)) {
            throw new BadRequest(sprintf('Preference `%s` must be a boolean.', $key));
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $input
     * @throws BadRequest
     */
    private function validateInactivityDays(array $input, int $fallback): int
    {
        if (!array_key_exists('inactivityDays', $input)) {
            return $fallback;
        }

        $raw = $input['inactivityDays'];

        if (is_int($raw)) {
            $days = $raw;
        } elseif (is_string($raw) && ctype_digit(trim($raw))) {
            $days = (int) trim($raw);
        } else {
            throw new BadRequest('Preference `inactivityDays` must be an integer.');
        }

        if ($days < self::MIN_INACTIVITY_DAYS || $days > self::MAX_INACTIVITY_DAYS) {
            throw new BadRequest(
                sprintf(
                    'Preference `inactivityDays` must be between %d and %d.',
                    self::MIN_INACTIVITY_DAYS,
                    self::MAX_INACTIVITY_DAYS
                )
            );
        }

        return $days;
    }

    /**
     * @param array<string, mixed> $input
     * @throws BadRequest
     */
    private function validatePreferredTime(array $input, string $fallback): string
    {
        if (!array_key_exists('preferredTime', $input)) {
            return $fallback;
        }

        $raw = $input['preferredTime'];

        if (!is_string($raw)) {
            throw new BadRequest('Preference `preferredTime` must be a string in HH:MM 24-hour format.');
        }

        $trimmed = trim($raw);

        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $trimmed) !== 1) {
            throw new BadRequest('Preference `preferredTime` must be a valid 24-hour time (HH:MM).');
        }

        return $trimmed;
    }

    private function resolveUserTimeZone(Preferences $prefs): string
    {
        $tzName = $prefs->getTimeZone();

        if (!is_string($tzName) || trim($tzName) === '') {
            $tzName = $this->config->get('timeZone');
        }

        if (is_string($tzName) && trim($tzName) !== '') {
            try {
                return (new DateTimeZone(trim($tzName)))->getName();
            } catch (Throwable) {
                // Fall back safely to global configured timezone.
            }
        }

        return $this->globalConfig->getTimeZone()->getName();
    }

    private function resolveBool(mixed $value, bool $default): bool
    {
        return is_bool($value) ? $value : $default;
    }

    private function resolveDays(mixed $value, int $default): int
    {
        if (is_int($value) && $value >= self::MIN_INACTIVITY_DAYS && $value <= self::MAX_INACTIVITY_DAYS) {
            return $value;
        }

        if (is_string($value) && ctype_digit(trim($value))) {
            $parsed = (int) trim($value);
            if ($parsed >= self::MIN_INACTIVITY_DAYS && $parsed <= self::MAX_INACTIVITY_DAYS) {
                return $parsed;
            }
        }

        return $default;
    }

    private function resolveTime(mixed $value, string $default): string
    {
        if (is_string($value) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', trim($value)) === 1) {
            return trim($value);
        }

        return $default;
    }
}
