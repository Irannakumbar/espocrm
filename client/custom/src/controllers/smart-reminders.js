define('custom:controllers/smart-reminders', ['controller'], function (Dep) {

    return Dep.extend({

        checkAccess: function () {
            if (this.getUser().isPortal()) {
                return false;
            }

            return this.getAcl().checkScope('Lead', 'read');
        },

        actionIndex: function (options) {
            this.handleCheckAccess('');

            this.main('custom:views/smart-reminders/index', {
                tab: (options && options.tab) || 'dashboard',
            });
        },

        actionSettings: function () {
            this.handleCheckAccess('');

            this.main('custom:views/smart-reminders/index', {
                tab: 'settings',
            });
        },
    });
});
