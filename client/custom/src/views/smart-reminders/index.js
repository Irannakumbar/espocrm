define('custom:views/smart-reminders/index', ['view'], function (Dep) {

    return Dep.extend({

        templateContent: `
            <div class="smart-reminders-page">
                <style>
                    .smart-reminders-page .sr-header {
                        display: flex;
                        flex-wrap: wrap;
                        align-items: center;
                        justify-content: space-between;
                        gap: 12px;
                        margin-bottom: 18px;
                    }
                    .smart-reminders-page .sr-summary-grid {
                        display: grid;
                        grid-template-columns: repeat(4, minmax(0, 1fr));
                        gap: 14px;
                        margin-bottom: 18px;
                    }
                    @media (max-width: 991px) {
                        .smart-reminders-page .sr-summary-grid {
                            grid-template-columns: repeat(2, minmax(0, 1fr));
                        }
                    }
                    @media (max-width: 575px) {
                        .smart-reminders-page .sr-summary-grid {
                            grid-template-columns: 1fr;
                        }
                    }
                    .smart-reminders-page .sr-stat-card {
                        cursor: pointer;
                        transition: border-color 0.15s ease, box-shadow 0.15s ease;
                        margin-bottom: 0;
                    }
                    .smart-reminders-page .sr-stat-card:hover,
                    .smart-reminders-page .sr-stat-card.is-active {
                        border-color: #337ab7;
                        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
                    }
                    .smart-reminders-page .sr-stat-value {
                        font-size: 28px;
                        font-weight: 700;
                        line-height: 1.2;
                        margin-top: 6px;
                    }
                    .smart-reminders-page .sr-toolbar {
                        display: flex;
                        flex-wrap: wrap;
                        align-items: center;
                        justify-content: space-between;
                        gap: 10px;
                        margin-bottom: 14px;
                    }
                    .smart-reminders-page .sr-actions-cell {
                        white-space: nowrap;
                    }
                    .smart-reminders-page .sr-actions-cell .btn {
                        margin-right: 4px;
                        margin-bottom: 4px;
                    }
                    .smart-reminders-page .sr-switch-row {
                        display: flex;
                        align-items: flex-start;
                        justify-content: space-between;
                        gap: 16px;
                        padding: 10px 0;
                        border-bottom: 1px solid #f0f0f0;
                    }
                    .smart-reminders-page .sr-switch-row:last-child {
                        border-bottom: none;
                    }
                    .smart-reminders-page .sr-toggle {
                        position: relative;
                        display: inline-block;
                        width: 44px;
                        height: 24px;
                        flex-shrink: 0;
                        margin-top: 2px;
                    }
                    .smart-reminders-page .sr-toggle input {
                        opacity: 0;
                        width: 0;
                        height: 0;
                    }
                    .smart-reminders-page .sr-toggle-slider {
                        position: absolute;
                        cursor: pointer;
                        top: 0;
                        left: 0;
                        right: 0;
                        bottom: 0;
                        background-color: #ccc;
                        transition: 0.2s;
                        border-radius: 24px;
                    }
                    .smart-reminders-page .sr-toggle-slider:before {
                        position: absolute;
                        content: "";
                        height: 18px;
                        width: 18px;
                        left: 3px;
                        bottom: 3px;
                        background-color: white;
                        transition: 0.2s;
                        border-radius: 50%;
                    }
                    .smart-reminders-page .sr-toggle input:checked + .sr-toggle-slider {
                        background-color: #337ab7;
                    }
                    .smart-reminders-page .sr-toggle input:checked + .sr-toggle-slider:before {
                        transform: translateX(20px);
                    }
                    .smart-reminders-page .sr-toggle input:disabled + .sr-toggle-slider {
                        opacity: 0.5;
                        cursor: not-allowed;
                    }
                    .smart-reminders-page .sr-settings-grid {
                        display: grid;
                        grid-template-columns: repeat(2, minmax(0, 1fr));
                        gap: 16px;
                    }
                    @media (max-width: 991px) {
                        .smart-reminders-page .sr-settings-grid {
                            grid-template-columns: 1fr;
                        }
                    }
                </style>

                <div class="page-header sr-header">
                    <div>
                        <h3 class="margin-0">
                            <span class="fas fa-bell text-primary"></span>
                            <span>Smart Reminders</span>
                        </h3>
                        <div class="text-muted small margin-top-xs">
                            Monitor Lead inactivity, AI-suggested follow-ups, and your personal reminder settings.
                        </div>
                    </div>
                    <div class="btn-group" role="group" aria-label="Smart Reminders Navigation">
                        <button
                            type="button"
                            class="btn btn-default"
                            data-action="switchTab"
                            data-tab="dashboard"
                            data-role="tab-btn-dashboard"
                        >
                            <span class="fas fa-chart-bar"></span> Dashboard
                        </button>
                        <button
                            type="button"
                            class="btn btn-default"
                            data-action="switchTab"
                            data-tab="settings"
                            data-role="tab-btn-settings"
                        >
                            <span class="fas fa-sliders-h"></span> Preferences
                        </button>
                        <button
                            type="button"
                            class="btn btn-primary"
                            data-action="reloadAll"
                            data-role="reload-btn"
                        >
                            <span class="fas fa-rotate"></span> Refresh
                        </button>
                    </div>
                </div>

                <div class="alert alert-danger hidden" data-role="page-error" role="alert"></div>

                <!-- DASHBOARD SECTION -->
                <div data-role="section-dashboard">
                    <div class="sr-summary-grid" data-role="summary-cards">
                        <div class="panel panel-default sr-stat-card" data-action="filterStatus" data-status="all">
                            <div class="panel-body">
                                <div class="text-muted small text-uppercase">Total Reminders</div>
                                <div class="sr-stat-value text-primary" data-role="stat-total">-</div>
                            </div>
                        </div>
                        <div class="panel panel-default sr-stat-card" data-action="filterStatus" data-status="Pending">
                            <div class="panel-body">
                                <div class="text-muted small text-uppercase">Pending Reminders</div>
                                <div class="sr-stat-value text-info" data-role="stat-pending">-</div>
                            </div>
                        </div>
                        <div class="panel panel-default sr-stat-card" data-action="filterStatus" data-status="Completed">
                            <div class="panel-body">
                                <div class="text-muted small text-uppercase">Completed Reminders</div>
                                <div class="sr-stat-value text-success" data-role="stat-completed">-</div>
                            </div>
                        </div>
                        <div class="panel panel-default sr-stat-card" data-action="filterStatus" data-status="Overdue">
                            <div class="panel-body">
                                <div class="text-muted small text-uppercase">Overdue Reminders</div>
                                <div class="sr-stat-value text-danger" data-role="stat-overdue">-</div>
                            </div>
                        </div>
                    </div>

                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <div class="sr-toolbar margin-bottom-0">
                                <div class="btn-group btn-group-sm" role="group" aria-label="Status Filter">
                                    <button type="button" class="btn btn-default active" data-action="filterStatus" data-status="all">All</button>
                                    <button type="button" class="btn btn-default" data-action="filterStatus" data-status="Pending">Pending</button>
                                    <button type="button" class="btn btn-default" data-action="filterStatus" data-status="Overdue">Overdue</button>
                                    <button type="button" class="btn btn-default" data-action="filterStatus" data-status="Snoozed">Snoozed</button>
                                    <button type="button" class="btn btn-default" data-action="filterStatus" data-status="Completed">Completed</button>
                                </div>
                                <div class="input-group input-group-sm" style="max-width: 280px;">
                                    <input
                                        type="text"
                                        class="form-control"
                                        placeholder="Search Lead name or email..."
                                        data-role="search-input"
                                    />
                                    <span class="input-group-btn">
                                        <button class="btn btn-default" type="button" data-action="applySearch">
                                            <span class="fas fa-search"></span>
                                        </button>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="panel-body">
                            <div class="text-center padding-lg hidden" data-role="dashboard-loading">
                                <span class="fas fa-spinner fa-spin fa-lg"></span>
                                <span class="margin-left-sm">Loading smart reminders...</span>
                            </div>

                            <div class="well text-center margin-bottom-0 hidden" data-role="dashboard-empty">
                                <p class="text-muted margin-bottom-xs">
                                    <span class="fas fa-inbox fa-2x"></span>
                                </p>
                                <strong>No matching reminders found.</strong>
                                <p class="text-muted small margin-top-xs margin-bottom-0">
                                    Try clearing filters or adding active Lead records in CRM.
                                </p>
                            </div>

                            <div class="table-responsive hidden" data-role="dashboard-table-wrap">
                                <table class="table table-hover margin-bottom-0">
                                    <thead>
                                        <tr>
                                            <th>Lead Name</th>
                                            <th>Lead Email</th>
                                            <th>Last Contacted</th>
                                            <th>Days Inactive</th>
                                            <th>AI Suggested Follow-up Time</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody data-role="reminders-tbody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- USER PREFERENCE SETTINGS SECTION -->
                <div class="hidden" data-role="section-settings">
                    <div class="alert alert-danger hidden" data-role="settings-error" role="alert"></div>
                    <div class="alert alert-success hidden" data-role="settings-success" role="alert"></div>

                    <div class="text-center padding-lg hidden" data-role="settings-loading">
                        <span class="fas fa-spinner fa-spin fa-lg"></span>
                        <span class="margin-left-sm">Loading your reminder preferences...</span>
                    </div>

                    <form data-role="settings-form">
                        <div class="sr-settings-grid">
                            <!-- General Settings -->
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <h4 class="panel-title">General Settings</h4>
                                </div>
                                <div class="panel-body">
                                    <div class="sr-switch-row">
                                        <div>
                                            <strong>Enable Smart Reminders</strong>
                                            <div class="text-muted small">
                                                Automatically evaluate your assigned Leads for inactivity reminders.
                                            </div>
                                        </div>
                                        <label class="sr-toggle" aria-label="Enable Smart Reminders">
                                            <input type="checkbox" data-pref="enabled" />
                                            <span class="sr-toggle-slider"></span>
                                        </label>
                                    </div>

                                    <div class="form-group margin-top-sm">
                                        <label class="control-label" for="sr-inactivity-days">
                                            Inactivity Threshold (Days)
                                        </label>
                                        <input
                                            id="sr-inactivity-days"
                                            type="number"
                                            min="1"
                                            max="365"
                                            step="1"
                                            class="form-control"
                                            data-pref="inactivityDays"
                                        />
                                        <p class="help-block small margin-bottom-0">
                                            Trigger reminders after this many days without logged contact (1–365, default: 3).
                                        </p>
                                    </div>

                                    <div class="form-group">
                                        <label class="control-label" for="sr-preferred-time">
                                            Preferred Reminder Time
                                        </label>
                                        <input
                                            id="sr-preferred-time"
                                            type="time"
                                            class="form-control"
                                            data-pref="preferredTime"
                                        />
                                        <p class="help-block small margin-bottom-0">
                                            Local time to begin delivering scheduled reminders (default: 10:00 AM).
                                        </p>
                                    </div>

                                    <div class="form-group margin-bottom-0">
                                        <label class="control-label" for="sr-timezone">
                                            Preferred Time Zone
                                        </label>
                                        <input
                                            id="sr-timezone"
                                            type="text"
                                            class="form-control"
                                            readonly="readonly"
                                            data-pref="timeZone"
                                        />
                                        <p class="help-block small margin-bottom-0">
                                            Uses your configured CRM timezone. Change it anytime in
                                            <a href="#Preferences">User Preferences</a>.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Notification & AI Settings -->
                            <div>
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h4 class="panel-title">Notification Preferences</h4>
                                    </div>
                                    <div class="panel-body">
                                        <div class="sr-switch-row">
                                            <div>
                                                <strong>Email Notifications</strong>
                                                <div class="text-muted small">
                                                    Send automated follow-up reminder emails when Leads exceed your threshold.
                                                </div>
                                            </div>
                                            <label class="sr-toggle" aria-label="Email Notifications">
                                                <input type="checkbox" data-pref="emailNotifications" />
                                                <span class="sr-toggle-slider"></span>
                                            </label>
                                        </div>
                                        <div class="sr-switch-row">
                                            <div>
                                                <strong>In-App Notifications</strong>
                                                <div class="text-muted small">
                                                    Show reminder alerts inside EspoCRM's top-right notification bell.
                                                </div>
                                            </div>
                                            <label class="sr-toggle" aria-label="In-App Notifications">
                                                <input type="checkbox" data-pref="inAppNotifications" />
                                                <span class="sr-toggle-slider"></span>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h4 class="panel-title">AI Settings</h4>
                                    </div>
                                    <div class="panel-body">
                                        <div class="sr-switch-row">
                                            <div>
                                                <strong>Enable AI-Suggested Follow-up Timing</strong>
                                                <div class="text-muted small">
                                                    Use Groq AI to recommend optimal follow-up dates and actions.
                                                </div>
                                            </div>
                                            <label class="sr-toggle" aria-label="Enable AI-Suggested Follow-up Timing">
                                                <input type="checkbox" data-pref="aiEnabled" />
                                                <span class="sr-toggle-slider"></span>
                                            </label>
                                        </div>
                                        <div class="sr-switch-row">
                                            <div>
                                                <strong>Use Lead History for Suggestions</strong>
                                                <div class="text-muted small">
                                                    Include past Calls, Meetings, Emails, Tasks, and Notes when computing AI timing.
                                                </div>
                                            </div>
                                            <label class="sr-toggle" aria-label="Use Lead History for Suggestions">
                                                <input type="checkbox" data-pref="useLeadHistory" />
                                                <span class="sr-toggle-slider"></span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="panel panel-default">
                            <div class="panel-body clearfix">
                                <button
                                    type="button"
                                    class="btn btn-default"
                                    data-action="resetPreferences"
                                    data-role="reset-prefs-btn"
                                >
                                    <span class="fas fa-undo"></span> Reset to Default
                                </button>
                                <button
                                    type="submit"
                                    class="btn btn-primary pull-right"
                                    data-role="save-prefs-btn"
                                >
                                    <span class="fas fa-save"></span> Save Preferences
                                </button>
                                <span class="pull-right text-muted small margin-right-md hidden" data-role="saving-indicator" style="line-height: 32px; margin-right: 12px;">
                                    <span class="fas fa-spinner fa-spin"></span> Saving preferences...
                                </span>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        `,

        events: {
            'click [data-action="switchTab"]': function (e) {
                const tab = e.currentTarget.dataset.tab || 'dashboard';
                this.switchTab(tab);
            },
            'click [data-action="reloadAll"]': function () {
                this.loadDashboard(true);
            },
            'click [data-action="filterStatus"]': function (e) {
                const status = e.currentTarget.dataset.status || 'all';
                this.currentFilter = status;
                this.updateFilterActiveUi();
                this.applyFilterOrFetch();
            },
            'click [data-action="applySearch"]': function () {
                this.currentSearch = this.$el.find('[data-role="search-input"]').val() || '';
                this.applyFilterOrFetch();
            },
            'keydown [data-role="search-input"]': function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    this.currentSearch = this.$el.find('[data-role="search-input"]').val() || '';
                    this.applyFilterOrFetch();
                }
            },
            'click [data-action="completeReminder"]': function (e) {
                const leadId = e.currentTarget.dataset.leadId;
                this.executeReminderAction(leadId, 'complete');
            },
            'click [data-action="snoozeReminder"]': function (e) {
                const leadId = e.currentTarget.dataset.leadId;
                const hours = parseInt(e.currentTarget.dataset.hours || '24', 10);
                this.executeReminderAction(leadId, 'snooze', hours);
            },
            'click [data-action="refreshReminder"]': function (e) {
                const leadId = e.currentTarget.dataset.leadId;
                this.executeReminderAction(leadId, 'refresh');
            },
            'change [data-pref="aiEnabled"]': function () {
                this.syncAiSubToggleState();
            },
            'submit [data-role="settings-form"]': function (e) {
                e.preventDefault();
                this.savePreferences();
            },
            'click [data-action="resetPreferences"]': function () {
                this.resetPreferences();
            },
        },

        setup: function () {
            this.activeTab = this.options.tab === 'settings' ? 'settings' : 'dashboard';
            this.currentFilter = 'all';
            this.currentSearch = '';
            this.isLoadingDashboard = false;
            this.isLoadingPreferences = false;
            this.isSavingPreferences = false;
            this.busyLeadMap = {};
            this.preferences = null;
            this.dashboardData = null;
            this.allDashboardData = null;
        },

        afterRender: function () {
            this.switchTab(this.activeTab, false);
            this.updateFilterActiveUi();

            if (this.activeTab === 'settings') {
                this.loadPreferences();
            } else {
                this.loadDashboard(true);
            }
        },

        switchTab: function (tab, updateHash = true) {
            this.activeTab = tab === 'settings' ? 'settings' : 'dashboard';

            const $dashSection = this.$el.find('[data-role="section-dashboard"]');
            const $settingsSection = this.$el.find('[data-role="section-settings"]');
            const $dashBtn = this.$el.find('[data-role="tab-btn-dashboard"]');
            const $settingsBtn = this.$el.find('[data-role="tab-btn-settings"]');

            if (this.activeTab === 'settings') {
                $dashSection.addClass('hidden');
                $settingsSection.removeClass('hidden');
                $dashBtn.removeClass('active');
                $settingsBtn.addClass('active');

                if (!this.preferences && !this.isLoadingPreferences) {
                    this.loadPreferences();
                }
            } else {
                $settingsSection.addClass('hidden');
                $dashSection.removeClass('hidden');
                $settingsBtn.removeClass('active');
                $dashBtn.addClass('active');

                if (!this.allDashboardData && !this.isLoadingDashboard) {
                    this.loadDashboard(true);
                }
            }

            if (updateHash && this.getRouter()) {
                const targetUrl = this.activeTab === 'settings' ? '#SmartReminders/settings' : '#SmartReminders';
                this.getRouter().navigate(targetUrl, {trigger: false});
            }
        },

        updateFilterActiveUi: function () {
            this.$el.find('.sr-stat-card').removeClass('is-active');
            this.$el.find('.sr-stat-card[data-status="' + this.currentFilter + '"]').addClass('is-active');

            this.$el.find('.sr-toolbar [data-action="filterStatus"]').removeClass('active');
            this.$el.find('.sr-toolbar [data-action="filterStatus"][data-status="' + this.currentFilter + '"]').addClass('active');
        },

        applyFilterOrFetch: function () {
            if (!this.allDashboardData || !Array.isArray(this.allDashboardData.reminders)) {
                this.loadDashboard(true);

                return;
            }

            const filter = this.currentFilter || 'all';
            const needle = (this.currentSearch || '').trim().toLowerCase();

            const filtered = this.allDashboardData.reminders.filter(item => {
                if (filter !== 'all' && item.dashboardStatus !== filter) {
                    return false;
                }

                if (needle !== '') {
                    const hay = [item.leadName, item.emailAddress, item.companyName]
                        .filter(Boolean)
                        .join(' ')
                        .toLowerCase();

                    return hay.includes(needle);
                }

                return true;
            });

            this.dashboardData = {
                ...this.allDashboardData,
                reminders: filtered,
                filter: filter,
            };

            this.renderDashboard(this.dashboardData);
        },

        loadDashboard: function (forceRefresh = false) {
            if (this.isLoadingDashboard) {
                return;
            }

            if (forceRefresh) {
                this.allDashboardData = null;
            }

            this.isLoadingDashboard = true;
            this.clearBanner('page-error');
            this.$el.find('[data-role="dashboard-loading"]').removeClass('hidden');
            this.$el.find('[data-role="dashboard-empty"]').addClass('hidden');
            this.$el.find('[data-role="dashboard-table-wrap"]').addClass('hidden');

            Espo.Ajax.getRequest('SmartReminder/dashboard', {
                status: 'all',
            }, {
                error: xhr => {
                    if (xhr && typeof xhr === 'object') {
                        xhr.errorIsHandled = true;
                    }
                },
            })
                .then(response => {
                    this.allDashboardData = response;

                    if (response && response.preferences) {
                        this.preferences = response.preferences;
                        this.populatePreferencesForm(response.preferences);
                    }

                    this.applyFilterOrFetch();
                })
                .catch(xhr => {
                    this.showBanner(
                        'page-error',
                        this.extractErrorMessage(xhr, 'Unable to load Smart Reminders dashboard.')
                    );
                })
                .finally(() => {
                    this.isLoadingDashboard = false;
                    this.$el.find('[data-role="dashboard-loading"]').addClass('hidden');
                });
        },

        renderDashboard: function (data) {
            const summary = (data && data.summary) || {};
            this.$el.find('[data-role="stat-total"]').text(String(summary.total ?? 0));
            this.$el.find('[data-role="stat-pending"]').text(String(summary.pending ?? 0));
            this.$el.find('[data-role="stat-completed"]').text(String(summary.completed ?? 0));
            this.$el.find('[data-role="stat-overdue"]').text(String(summary.overdue ?? 0));

            const reminders = (data && Array.isArray(data.reminders)) ? data.reminders : [];
            const $tbody = this.$el.find('[data-role="reminders-tbody"]');
            $tbody.empty();

            if (!reminders.length) {
                this.$el.find('[data-role="dashboard-empty"]').removeClass('hidden');
                this.$el.find('[data-role="dashboard-table-wrap"]').addClass('hidden');

                return;
            }

            const esc = value => this.getHelper().escapeString(String(value ?? ''));

            const rowsHtml = reminders.map(item => {
                const leadId = esc(item.leadId);
                const leadName = esc(item.leadName || 'Lead');
                const company = item.companyName
                    ? '<div class="text-muted small">' + esc(item.companyName) + '</div>'
                    : '';
                const email = item.emailAddress
                    ? '<span class="small">' + esc(item.emailAddress) + '</span>'
                    : '<span class="text-muted small">Not provided</span>';
                const lastContacted = item.lastContactedAt
                    ? esc(this.formatDateTime(item.lastContactedAt))
                    : '<span class="text-muted">Never contacted</span>';
                const inactiveText = esc(String(item.inactiveDays ?? 0)) + ' day(s)' +
                    '<div class="text-muted small">Threshold: ' + esc(String(item.thresholdDays ?? 3)) + 'd</div>';

                let aiHtml = '<span class="text-muted small">Not generated yet</span>';
                if (item.aiSuggestedFollowUp) {
                    aiHtml = '<div><strong>' + esc(this.formatDateTime(item.aiSuggestedFollowUp)) + '</strong></div>';
                    if (item.aiRecommendedAction) {
                        aiHtml += '<div class="text-muted small">' + esc(item.aiRecommendedAction) + '</div>';
                    }
                }

                const status = String(item.dashboardStatus || 'Pending');
                const badgeClass = this.getStatusBadgeClass(status);
                let statusExtra = '';
                if (status === 'Snoozed' && item.snoozedUntil) {
                    statusExtra = '<div class="text-muted small">Until ' + esc(this.formatDateTime(item.snoozedUntil)) + '</div>';
                } else if (status === 'Completed' && item.completedAt) {
                    statusExtra = '<div class="text-muted small">' + esc(this.formatDateTime(item.completedAt)) + '</div>';
                }

                const isBusy = Boolean(this.busyLeadMap[item.leadId]);
                const disableEditActions = isBusy || !item.canEdit;
                const completeDisabled = disableEditActions || status === 'Completed';

                return (
                    '<tr data-lead-row="' + leadId + '">' +
                        '<td>' +
                            '<a href="#Lead/view/' + leadId + '"><strong>' + leadName + '</strong></a>' +
                            company +
                        '</td>' +
                        '<td>' + email + '</td>' +
                        '<td>' + lastContacted + '</td>' +
                        '<td>' + inactiveText + '</td>' +
                        '<td>' + aiHtml + '</td>' +
                        '<td>' +
                            '<span class="label ' + badgeClass + '">' + esc(status) + '</span>' +
                            statusExtra +
                        '</td>' +
                        '<td class="sr-actions-cell">' +
                            '<a href="#Lead/view/' + leadId + '" class="btn btn-default btn-xs" title="View Lead">' +
                                '<span class="fas fa-eye"></span> View' +
                            '</a>' +
                            '<button type="button" class="btn btn-success btn-xs" data-action="completeReminder" data-lead-id="' + leadId + '"' + (completeDisabled ? ' disabled="disabled"' : '') + ' title="Mark as Completed">' +
                                '<span class="fas fa-check"></span> Complete' +
                            '</button>' +
                            '<button type="button" class="btn btn-warning btn-xs" data-action="snoozeReminder" data-lead-id="' + leadId + '" data-hours="24"' + (disableEditActions ? ' disabled="disabled"' : '') + ' title="Snooze for 24 hours">' +
                                '<span class="fas fa-clock"></span> Snooze 24h' +
                            '</button>' +
                            '<button type="button" class="btn btn-info btn-xs" data-action="refreshReminder" data-lead-id="' + leadId + '"' + (isBusy ? ' disabled="disabled"' : '') + ' title="Refresh Status & AI Timing">' +
                                '<span class="fas fa-rotate' + (isBusy ? ' fa-spin' : '') + '"></span> Refresh' +
                            '</button>' +
                        '</td>' +
                    '</tr>'
                );
            }).join('');

            $tbody.html(rowsHtml);
            this.$el.find('[data-role="dashboard-empty"]').addClass('hidden');
            this.$el.find('[data-role="dashboard-table-wrap"]').removeClass('hidden');
        },

        executeReminderAction: function (leadId, action, snoozeHours) {
            if (!leadId || this.busyLeadMap[leadId]) {
                return;
            }

            this.clearBanner('page-error');
            this.busyLeadMap[leadId] = true;
            if (this.dashboardData) {
                this.renderDashboard(this.dashboardData);
            }

            const payload = {
                leadId: leadId,
                action: action,
            };

            if (typeof snoozeHours === 'number' && !Number.isNaN(snoozeHours)) {
                payload.snoozeHours = snoozeHours;
            }

            Espo.Ajax.postRequest('SmartReminder/action', payload, {
                error: xhr => {
                    if (xhr && typeof xhr === 'object') {
                        xhr.errorIsHandled = true;
                    }
                },
            })
                .then(() => {
                    const labels = {
                        complete: 'Reminder marked as completed.',
                        snooze: 'Reminder snoozed for ' + (snoozeHours || 24) + ' hours.',
                        refresh: 'Reminder status & AI suggestion refreshed.',
                    };
                    Espo.Ui.success(labels[action] || 'Reminder updated.');
                    delete this.busyLeadMap[leadId];
                    this.loadDashboard(true);
                })
                .catch(xhr => {
                    delete this.busyLeadMap[leadId];
                    if (this.dashboardData) {
                        this.renderDashboard(this.dashboardData);
                    }
                    this.showBanner(
                        'page-error',
                        this.extractErrorMessage(xhr, 'Unable to update reminder.')
                    );
                });
        },

        loadPreferences: function () {
            if (this.isLoadingPreferences) {
                return;
            }

            this.isLoadingPreferences = true;
            this.clearBanner('settings-error');
            this.$el.find('[data-role="settings-loading"]').removeClass('hidden');

            Espo.Ajax.getRequest('SmartReminder/preferences', null, {
                error: xhr => {
                    if (xhr && typeof xhr === 'object') {
                        xhr.errorIsHandled = true;
                    }
                },
            })
                .then(response => {
                    this.preferences = response && response.preferences ? response.preferences : null;
                    if (this.preferences) {
                        this.populatePreferencesForm(this.preferences);
                    }
                })
                .catch(xhr => {
                    this.showBanner(
                        'settings-error',
                        this.extractErrorMessage(xhr, 'Unable to load Smart Reminder preferences.')
                    );
                })
                .finally(() => {
                    this.isLoadingPreferences = false;
                    this.$el.find('[data-role="settings-loading"]').addClass('hidden');
                });
        },

        populatePreferencesForm: function (prefs) {
            this.$el.find('[data-pref="enabled"]').prop('checked', Boolean(prefs.enabled));
            this.$el.find('[data-pref="inactivityDays"]').val(prefs.inactivityDays ?? 3);
            this.$el.find('[data-pref="preferredTime"]').val(prefs.preferredTime || '10:00');
            this.$el.find('[data-pref="timeZone"]').val(prefs.timeZone || 'UTC');
            this.$el.find('[data-pref="emailNotifications"]').prop('checked', Boolean(prefs.emailNotifications));
            this.$el.find('[data-pref="inAppNotifications"]').prop('checked', Boolean(prefs.inAppNotifications));
            this.$el.find('[data-pref="aiEnabled"]').prop('checked', Boolean(prefs.aiEnabled));
            this.$el.find('[data-pref="useLeadHistory"]').prop('checked', Boolean(prefs.useLeadHistory));
            this.syncAiSubToggleState();
        },

        syncAiSubToggleState: function () {
            const aiOn = this.$el.find('[data-pref="aiEnabled"]').is(':checked');
            this.$el.find('[data-pref="useLeadHistory"]').prop('disabled', !aiOn);
        },

        collectAndValidatePreferencesForm: function () {
            const rawDays = String(this.$el.find('[data-pref="inactivityDays"]').val() || '').trim();
            if (!/^\d+$/.test(rawDays)) {
                return {error: 'Inactivity threshold must be a whole number between 1 and 365.'};
            }

            const inactivityDays = parseInt(rawDays, 10);
            if (inactivityDays < 1 || inactivityDays > 365) {
                return {error: 'Inactivity threshold must be between 1 and 365 days.'};
            }

            const preferredTime = String(this.$el.find('[data-pref="preferredTime"]').val() || '').trim();
            if (!/^([01]\d|2[0-3]):[0-5]\d$/.test(preferredTime)) {
                return {error: 'Preferred reminder time must be a valid 24-hour time (HH:MM).'};
            }

            return {
                payload: {
                    enabled: this.$el.find('[data-pref="enabled"]').is(':checked'),
                    inactivityDays: inactivityDays,
                    preferredTime: preferredTime,
                    emailNotifications: this.$el.find('[data-pref="emailNotifications"]').is(':checked'),
                    inAppNotifications: this.$el.find('[data-pref="inAppNotifications"]').is(':checked'),
                    aiEnabled: this.$el.find('[data-pref="aiEnabled"]').is(':checked'),
                    useLeadHistory: this.$el.find('[data-pref="useLeadHistory"]').is(':checked'),
                },
            };
        },

        savePreferences: function () {
            if (this.isSavingPreferences) {
                return;
            }

            this.clearBanner('settings-error');
            this.clearBanner('settings-success');

            const validated = this.collectAndValidatePreferencesForm();
            if (validated.error) {
                this.showBanner('settings-error', validated.error);

                return;
            }

            this.setSavingState(true);

            Espo.Ajax.request('SmartReminder/preferences', 'PUT', validated.payload, {
                error: xhr => {
                    if (xhr && typeof xhr === 'object') {
                        xhr.errorIsHandled = true;
                    }
                },
            })
                .then(response => {
                    this.preferences = response && response.preferences ? response.preferences : null;
                    if (this.preferences) {
                        this.populatePreferencesForm(this.preferences);
                    }
                    this.showBanner('settings-success', 'Your Smart Reminder preferences have been saved.');
                    Espo.Ui.success('Smart Reminder preferences saved.');
                    this.allDashboardData = null;
                })
                .catch(xhr => {
                    this.showBanner(
                        'settings-error',
                        this.extractErrorMessage(xhr, 'Failed to save Smart Reminder preferences.')
                    );
                })
                .finally(() => {
                    this.setSavingState(false);
                });
        },

        resetPreferences: function () {
            if (this.isSavingPreferences) {
                return;
            }

            this.clearBanner('settings-error');
            this.clearBanner('settings-success');
            this.setSavingState(true);

            Espo.Ajax.postRequest('SmartReminder/preferences/reset', {}, {
                error: xhr => {
                    if (xhr && typeof xhr === 'object') {
                        xhr.errorIsHandled = true;
                    }
                },
            })
                .then(response => {
                    this.preferences = response && response.preferences ? response.preferences : null;
                    if (this.preferences) {
                        this.populatePreferencesForm(this.preferences);
                    }
                    this.showBanner('settings-success', 'Smart Reminder preferences have been reset to defaults.');
                    Espo.Ui.success('Preferences reset to defaults.');
                    this.allDashboardData = null;
                })
                .catch(xhr => {
                    this.showBanner(
                        'settings-error',
                        this.extractErrorMessage(xhr, 'Failed to reset Smart Reminder preferences.')
                    );
                })
                .finally(() => {
                    this.setSavingState(false);
                });
        },

        setSavingState: function (saving) {
            this.isSavingPreferences = saving;
            this.$el.find('[data-role="save-prefs-btn"]').prop('disabled', saving);
            this.$el.find('[data-role="reset-prefs-btn"]').prop('disabled', saving);

            const $indicator = this.$el.find('[data-role="saving-indicator"]');
            if (saving) {
                $indicator.removeClass('hidden');
            } else {
                $indicator.addClass('hidden');
            }
        },

        getStatusBadgeClass: function (status) {
            if (status === 'Completed') {
                return 'label-success';
            }
            if (status === 'Overdue') {
                return 'label-danger';
            }
            if (status === 'Snoozed') {
                return 'label-info';
            }

            return 'label-warning';
        },

        formatDateTime: function (isoString) {
            try {
                const parsed = new Date(isoString);
                if (Number.isNaN(parsed.getTime())) {
                    return String(isoString);
                }

                return parsed.toLocaleString();
            } catch (e) {
                return String(isoString);
            }
        },

        showBanner: function (role, message) {
            const $banner = this.$el.find('[data-role="' + role + '"]');
            $banner.text(message || 'An unexpected error occurred.');
            $banner.removeClass('hidden');
        },

        clearBanner: function (role) {
            this.$el.find('[data-role="' + role + '"]').addClass('hidden').text('');
        },

        extractErrorMessage: function (xhr, fallback) {
            if (xhr && xhr.responseText) {
                try {
                    const parsed = JSON.parse(xhr.responseText);
                    if (parsed && parsed.error && parsed.error.message) {
                        return parsed.error.message;
                    }
                    if (parsed && parsed.message) {
                        return parsed.message;
                    }
                } catch (e) {
                    // Fall through.
                }
            }

            if (xhr && typeof xhr.getResponseHeader === 'function') {
                const reason = xhr.getResponseHeader('X-Status-Reason');
                if (reason) {
                    return reason;
                }
            }

            return fallback;
        },
    });
});
