/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

Vtiger_Detail_Js("Contacts_Detail_Js", {
    /**
     * Opens the window of the portal invitation (More menu of the detail), where the language of the e-mail is chosen.
     *
     * @param {string} recordId Contact id
     */
    sendPortalInvitation: function (recordId) {
        app.helper.showProgress();
        app.request.get({data: {module: 'Contacts', view: 'PortalInvitation', record: recordId}}).then(function (error, data) {
            app.helper.hideProgress();

            if (error) {
                app.helper.showErrorNotification({message: error.message});

                return;
            }

            app.helper.showModal(data, {
                cb: function (modal) {
                    modal.find('.portalInvitationForm').on('submit', function (e) {
                        e.preventDefault();
                        Contacts_Detail_Js.postPortalInvitation(recordId, modal.find('[name="language"]').val());
                    });
                }
            });
        });
    },

    /**
     * Sends the invitation in the chosen language. The action turns on portal access when it is off; the open tab is
     * then reloaded to show the saved Portal User value.
     *
     * @param {string} recordId Contact id
     * @param {string} language CRM language code of the e-mail
     */
    postPortalInvitation: function (recordId, language) {
        app.helper.hideModal();
        app.helper.showProgress();
        app.request.post({data: {module: 'Contacts', action: 'PortalInvitation', record: recordId, language: language}}).then(function (error, data) {
            app.helper.hideProgress();

            if (error) {
                app.helper.showErrorNotification({message: error.message});

                return;
            }

            app.helper.showSuccessNotification({message: data.message});

            if (data.portal_enabled) {
                const detailInstance = Vtiger_Detail_Js.getInstance();

                detailInstance.loadSelectedTabContents(detailInstance.getSelectedTab());
            }
        });
    }
}, {
    registerAjaxPreSaveEvents: function (container) {
        var thisInstance = this;
        app.event.on(Vtiger_Detail_Js.PreAjaxSaveEvent, function (e) {
            if (!thisInstance.checkForPortalUser(container)) {
                e.preventDefault();
            }
        });
    },
    /**
     * Function to check for Portal User
     */
    checkForPortalUser: function (form) {
        var element = jQuery('[name="portal"]', form);
        var response = element.is(':checked');

        if (response) {
            var primaryEmailField = jQuery('[data-name="email"]');

            if (primaryEmailField.length == 0) {
                app.helper.showErrorNotification({message: app.vtranslate('JS_PRIMARY_EMAIL_FIELD_DOES_NOT_EXISTS')});
                return false;
            }

            const primaryEmailValue = primaryEmailField.data("value");

            if (primaryEmailValue == "") {
                app.helper.showErrorNotification({message: app.vtranslate('JS_PLEASE_ENTER_PRIMARY_EMAIL_VALUE_TO_ENABLE_PORTAL_USER')});
                return false;
            }
        }
        return true;
    },
    /**
     * Function which will register all the events
     */
    registerEvents: function () {
        var form = this.getForm();
        this._super();
        this.registerAjaxPreSaveEvents(form);
    }
})