# Week 6 Day 2 – Smart Reminders: Frontend UI + User Preference Settings

## 1. Task Overview
Built a complete, interactive **Smart Reminders Dashboard** and **User Preference Settings** experience inside EspoCRM `10.1.5` on branch `feat/w6d2-3m-iranna`, seamlessly extending the W6D1 Smart Reminders automation and W5D5 Groq AI integration without modifying core EspoCRM files.

---

## 2. Features Implemented

### A. Smart Reminders Dashboard (`#SmartReminders`)
- **Summary Overview Cards** (with interactive click-to-filter):
  - **Total Reminders**
  - **Pending Reminders**
  - **Completed Reminders**
  - **Overdue Reminders**
- **Interactive Reminder Table**:
  - Displays Lead Name (linked to `#Lead/view/{id}`), Company Name, Lead Email, Last Contacted Date, Days Inactive (with user threshold), AI Suggested Follow-up Time + Recommended Action, and Status Badges (`Pending`, `Completed`, `Overdue`, `Snoozed`).
  - Actions per Lead:
    - **View Lead** (`#Lead/view/{id}`)
    - **Complete** (marks Lead reminder completed and records `smartReminderCompletedAt`)
    - **Snooze 24h** (snoozes Lead reminder until `now + 24h`)
    - **Refresh** (re-evaluates status and refreshes Groq AI follow-up suggestion)
  - Includes status filter tabs, search input, loading spinner, empty state, inline error banner, and responsive layout.

### B. User Preference Settings (`#SmartReminders/settings`)
- **General Settings**:
  - Enable Smart Reminders (toggle)
  - Inactivity Threshold (1–365 days, default `3`)
  - Preferred Reminder Time (`HH:MM` 24-hour format, default `10:00`)
  - Preferred Time Zone (reads user's configured CRM timezone from EspoCRM Preferences)
- **Notification Preferences**:
  - Email Notifications (toggle)
  - In-App Notifications (toggle — emits native EspoCRM Notification Bell alerts)
- **AI Settings**:
  - Enable AI-Suggested Follow-up Timing (toggle)
  - Use Lead History for Suggestions (toggle)
- **Controls**:
  - **Save Preferences** (with saving spinner, client & server validation, and persistence)
  - **Reset to Default**

---

## 3. Frontend Architecture
Implemented using EspoCRM's native AMD module loader (`define('custom:...', ...)`), Bullbone/View lifecycle, and Bootstrap 3 CRM styles (no external frameworks):
- [scopes/SmartReminders.json](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Resources/metadata/scopes/SmartReminders.json) & [clientDefs/SmartReminders.json](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Resources/metadata/clientDefs/SmartReminders.json) — registers the non-entity `SmartReminders` scope and custom controller.
- [clientNavbar.json](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Resources/metadata/app/clientNavbar.json) & [Global.json](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Resources/i18n/en_US/Global.json) — adds **Smart Reminders** (`#SmartReminders`) to EspoCRM's user navigation menu.
- [smart-reminders.js (controller)](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/client/custom/src/controllers/smart-reminders.js) — enforces non-portal + `Lead` read ACL and routes `#SmartReminders` and `#SmartReminders/settings`.
- [index.js (view)](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/client/custom/src/views/smart-reminders/index.js) — renders Dashboard + Preferences UI, escapes all output with `escapeString()`, prevents duplicate submissions, and suppresses duplicate global AJAX error toasts (`xhr.errorIsHandled = true`).
- [smart-reminder.js (Lead panel)](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/client/custom/src/views/lead/record/panels/smart-reminder.js) — adds direct link to `#SmartReminders` and badge styling for `Completed`, `Overdue`, and `Snoozed`.

---

## 4. Backend Integration
- [SmartReminderPreferencesService.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Tools/SmartReminder/SmartReminderPreferencesService.php)
  - Strictly enforces own-user access (`$this->user->getId()`, rejecting attempts to read or update another user's settings with `403 Forbidden`), validates bounds/formats, and persists preferences to EspoCRM's `Preferences` entity.
- [SmartReminderDashboardService.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Tools/SmartReminder/SmartReminderDashboardService.php)
  - Queries ACL-accessible active Leads via `SelectBuilderFactory::create()->from('Lead')->withStrictAccessControl()`, applies user threshold/timezone, computes summary counts, and executes `complete`, `snooze`, and `refresh` actions.
- [SmartReminderService.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Tools/SmartReminder/SmartReminderService.php) (W6D1 integration)
  - Evaluates Leads using the assigned salesperson's saved threshold, timezone, `enabled` toggle, `preferredTime` window, and notification channels (Email via `EspoReminderEmailDispatcher` and In-App via `Espo\Entities\Notification`).
- [FollowUpRecommendationService.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Tools/SmartReminder/FollowUpRecommendationService.php) (W6D1 + W5D5 Groq integration)
  - Respects `aiEnabled` (skips Groq call when disabled) and `useLeadHistory` (omits activity history when disabled), persists cached AI suggestion metadata onto the Lead, and retains deterministic fallback.

---

## 5. API Endpoints Used
All endpoints are registered in [routes.json](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Resources/routes.json) and require authenticated EspoCRM users (`noAuth` is `false`):
- `GET /api/v1/SmartReminder/dashboard?status=all&search=` → [GetSmartReminderDashboard.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Api/GetSmartReminderDashboard.php)
- `POST /api/v1/SmartReminder/action` (`{ leadId, action, snoozeHours? }`) → [PostSmartReminderAction.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Api/PostSmartReminderAction.php)
- `GET /api/v1/SmartReminder/preferences` → [GetSmartReminderPreferences.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Api/GetSmartReminderPreferences.php)
- `PUT /api/v1/SmartReminder/preferences` → [PutSmartReminderPreferences.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Api/PutSmartReminderPreferences.php)
- `POST /api/v1/SmartReminder/preferences/reset` → [PostResetSmartReminderPreferences.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Api/PostResetSmartReminderPreferences.php)
- Existing W6D1 endpoints preserved: `GET /api/v1/SmartReminder/status` and `POST /api/v1/SmartReminder/suggestTiming`.

---

## 6. Database & Preference Storage Approach
- **User Preferences**: Stored in EspoCRM's built-in `preferences` table (`data` JSON column keyed by `userId`) via [entityDefs/Preferences.json](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Resources/metadata/entityDefs/Preferences.json) (`smartRemindersEnabled`, `smartReminderInactivityDays`, `smartReminderPreferredTime`, `smartReminderEmailNotifications`, `smartReminderInAppNotifications`, `smartReminderAiEnabled`, `smartReminderUseLeadHistory`). Settings persist across logout, login, and browser refreshes without adding extra custom SQL tables.
- **Lead Reminder State**: Extended [entityDefs/Lead.json](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Resources/metadata/entityDefs/Lead.json) with `Completed`, `Overdue`, and `Snoozed` status options plus `smartReminderSnoozedUntil`, `smartReminderCompletedAt`, `smartReminderAiSuggestedAt`, `smartReminderAiAction`, and `smartReminderAiReason`.

---

## 7. Testing Performed
```powershell
php command.php clear-cache
php command.php rebuild
php vendor/bin/phpunit tests/unit/Espo/Custom
php vendor/bin/phpstan analyse custom/Espo/Custom/Api custom/Espo/Custom/Jobs custom/Espo/Custom/Tools/SmartReminder custom/Espo/Custom/Tools/AiSummarizer
```
Automated unit tests cover:
- User preference defaults, updates, persistence across reloads, reset to defaults, input validation (`BadRequest`), unauthenticated rejection (`Forbidden`), and cross-user isolation (`Forbidden`).
- Dashboard summary counts (`total`, `pending`, `completed`, `overdue`, `snoozed`), filtering, `complete` / `snooze` / `refresh` actions, edit ACL enforcement, and invalid snooze validation.
- W6D1 backward compatibility, user preference integration (`enabled = false`, `inAppNotifications`), and AI toggle (`aiEnabled = false`).

---

## 8. Screenshots
Save genuine browser screenshots into `week6/day2/screenshots/`:
- `week6/day2/screenshots/reminder-dashboard.png` – Smart Reminders Dashboard (`#SmartReminders`) showing summary cards, Lead table, status badges, and actions.
- `week6/day2/screenshots/reminder-settings.png` – Smart Reminder Preferences (`#SmartReminders/settings`) showing General, Notification, and AI settings.
- `week6/day2/screenshots/reminder-preferences-saved.png` – Confirmation alert after saving preferences and verifying persistence on reload.

---

## 9. Challenges and Solutions
1. **Per-user Preferences Isolation**: EspoCRM's built-in `PreferencesService` allows admins to view/edit other users' preferences if passed an arbitrary `userId`. To strictly guarantee users only manage their own Smart Reminder settings, `SmartReminderPreferencesService` always resolves `$this->user->getId()` and rejects mismatched `userId` parameters with `403 Forbidden`.
2. **InjectableFactory Nullable Parameter Behavior**: Inspection of `Espo\Core\InjectableFactory` showed nullable constructor parameters default to `null` rather than being auto-instantiated. Keeping `SmartReminderPreferencesService` non-nullable in `SmartReminderService` and `FollowUpRecommendationService` ensures EspoCRM's DI container injects it reliably in production while unit tests pass explicit mocks.
3. **Notification Bell Integration**: Reused EspoCRM's built-in `Notification::TYPE_MESSAGE` entity with `LinkParent::create('Lead', $leadId)` so In-App Notifications render natively with clickable Lead links without custom notification templates.
