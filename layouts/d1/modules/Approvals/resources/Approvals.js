/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * Approval button in the detail view (loaded on every page, acts only when the button is present):
 * confirms decisions, requires a comment for a rejection and reloads the record after its status was edited inline,
 * because the approval process may change the status and the restrictions.
 * In the item window of a document it shows whether the discount of the item is over the limit of the approval rule.
 * In the forms of a document with an active rule a new record or a copy offers only the initial status, and the status
 * values the approval process sets itself are not offered (the server refuses them anyway).
 */
jQuery.Class('Approvals_Approvals_Js', {
    _instance: null,

    /** jQuery.Class calls the static init once the class is defined; the events are registered when the page is ready. */
    init() {
        jQuery(function () {
            Approvals_Approvals_Js.getInstance().registerEvents();
        });
    },

    getInstance() {
        if (!this._instance) {
            this._instance = new Approvals_Approvals_Js();
        }

        return this._instance;
    },
}, {
    isRegistered: false,

    registerEvents() {
        if (this.isRegistered) {
            return;
        }

        this.isRegistered = true;
        this.registerDecision();
        this.registerStatusReload();
        this.registerItemCheck();
        this.registerStatusRule();
    },

    /** Loads the status values of the approval rule once on the edit and detail views of a supported module. */
    registerStatusRule() {
        const self = this;
        const moduleName = app.getModuleName();

        if (-1 === ['Quotes', 'SalesOrder', 'Invoice', 'PurchaseOrder'].indexOf(moduleName) || -1 === ['Edit', 'Detail'].indexOf(app.getViewName())) {
            return;
        }

        app.request.post({data: {module: 'Approvals', action: 'StatusRule', source_module: moduleName}}).then(function (error, rule) {
            if (error || !rule || !rule.active) {
                return;
            }

            self.limitNewRecordStatus(rule);
            self.registerRequestNote(rule);

            jQuery(document).on('select2:opening', 'select[name="' + rule.status_field + '"]', function () {
                self.hideSystemStatuses(jQuery(this), rule);
            });
        });
    },

    /**
     * Before a document goes to approval (its status changed to a trigger value in the form or inline in the detail),
     * asks for an optional note for the approver. The note is kept on the server and stored with the request.
     */
    registerRequestNote(rule) {
        const self = this;
        const triggers = rule.trigger_values || [];

        if (!triggers.length) {
            return;
        }

        const form = document.getElementById('EditView');

        if (form) {
            const select = jQuery(form).find('select[name="' + rule.status_field + '"]');
            const initial = select.val();

            form.addEventListener('submit', function (event) {
                const recordId = jQuery(form).find('input[name="record"]').val();
                const value = select.val();

                if (form.dataset.approvalsNoteDone || !recordId || -1 === triggers.indexOf(value) || value === initial) {
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();

                self.askRequestNote(recordId).then(function (send) {
                    if (send) {
                        form.dataset.approvalsNoteDone = '1';
                        jQuery(form).find('[type="submit"]').first().trigger('click');
                    }
                });
            }, true);
        }

        document.addEventListener('click', function (event) {
            const button = event.target.closest ? event.target.closest('.inlineAjaxSave') : null;

            if (!button || button.dataset.approvalsNoteDone) {
                return;
            }

            const wrapper = jQuery(button).closest('td, .fieldValue, .ajaxEdited');
            const basicData = wrapper.find('.fieldBasicData');
            const value = wrapper.find('[name="' + rule.status_field + '"]').val();

            if (basicData.data('name') !== rule.status_field || -1 === triggers.indexOf(value) || value === basicData.data('value')) {
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();

            self.askRequestNote(app.getRecordId()).then(function (send) {
                if (send) {
                    button.dataset.approvalsNoteDone = '1';
                    jQuery(button).trigger('click');
                    delete button.dataset.approvalsNoteDone;
                }
            });
        }, true);
    },

    /**
     * Shows the note window when the saved document would need an approval.
     * Resolves true to continue saving, false when the user cancelled.
     */
    askRequestNote(recordId) {
        return new Promise(function (resolve) {
            app.request.post({data: {module: 'Approvals', action: 'RequestNote', mode: 'check', record: recordId}}).then(function (error, result) {
                if (error || !result || !result.required) {
                    resolve(true);

                    return;
                }

                let decided = false;
                const content = jQuery('<div class="modal-dialog"><div class="modal-content">'
                    + '<div class="modal-header"><h5 class="modal-title"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>'
                    + '<div class="modal-body"><p class="text-secondary mb-2 approvalsNoteInfo"></p><textarea class="form-control" rows="4" maxlength="2000"></textarea></div>'
                    + '<div class="modal-footer"><button type="button" class="btn btn-outline-secondary approvalsNoteCancel" data-bs-dismiss="modal"></button><button type="button" class="btn btn-primary approvalsNoteSend"></button></div>'
                    + '</div></div>');
                content.find('.modal-title').text(result.title);
                content.find('.approvalsNoteInfo').text(result.info);
                content.find('textarea').attr('placeholder', result.placeholder);
                content.find('.approvalsNoteCancel').text(result.cancel);
                content.find('.approvalsNoteSend').text(result.send);

                app.helper.showModal(content, {
                    cb: function (modal) {
                        modal.find('textarea').trigger('focus');
                        modal.one('hidden.bs.modal', function () {
                            if (!decided) {
                                resolve(false);
                            }
                        });
                        modal.find('.approvalsNoteSend').on('click', function () {
                            decided = true;
                            const note = modal.find('textarea').val();

                            app.request.post({data: {module: 'Approvals', action: 'RequestNote', mode: 'save', record: recordId, note: note}}).then(function () {
                                app.helper.hideModal();
                                resolve(true);
                            });
                        });
                    },
                });
            });
        });
    },

    /** A new record or a copy (edit form without a record id) offers only the initial status. */
    limitNewRecordStatus(rule) {
        const form = jQuery('#EditView');
        const select = form.find('select[name="' + rule.status_field + '"]');

        if (!rule.initial_value || !select.length || form.find('input[name="record"]').val()) {
            return;
        }

        select.find('option').filter(function () {
            return this.value !== rule.initial_value;
        }).remove();
        select.data('approvalsLimited', true).val(rule.initial_value).trigger('change');
    },

    /**
     * Removes the status values the approval process sets itself from a status field, except the saved value,
     * and the status values the rule does not allow after the saved value.
     */
    hideSystemStatuses(select, rule) {
        if (select.hasClass('listSearchContributor') || select.data('approvalsLimited')) {
            return;
        }

        if (undefined === select.data('approvalsCurrent')) {
            select.data('approvalsCurrent', select.val());
        }

        const current = select.data('approvalsCurrent');

        const allowed = rule.transitions && Array.isArray(rule.transitions[current]) ? rule.transitions[current] : null;

        select.find('option').filter(function () {
            if (this.value === current || '' === this.value) {
                return false;
            }

            return -1 !== rule.system_values.indexOf(this.value) || (null !== allowed && -1 === allowed.indexOf(this.value));
        }).remove();
    },

    registerDecision() {
        jQuery(document).on('click', '.approvalsDecision', function () {
            const button = jQuery(this);
            const form = button.closest('form');
            const mode = button.data('mode');
            const comment = form.find('[name="comment"]');

            if ('reject' === mode && comment.length && !comment.val().trim()) {
                app.helper.showErrorNotification({'message': form.data('commentRequired')});
                comment.trigger('focus');

                return;
            }

            app.helper.showConfirmationBox({'message': form.data(mode + 'Confirm')}).then(function () {
                form.find('[name="mode"]').val(mode);
                form.trigger('submit');
            });
        });
    },

    /** The item window announces itself with post.InventoryItemPopup.show; the item is checked after every change. */
    registerItemCheck() {
        const self = this;

        app.event.on('post.InventoryItemPopup.show', function (event, form) {
            const itemForm = jQuery(form);
            const container = itemForm.closest('.modal').length ? itemForm.closest('.modal') : itemForm;
            let timer = null;
            const scheduleCheck = function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    self.checkItem(itemForm, container);
                }, 400);
            };

            container.on('change keyup', 'input, select', scheduleCheck);
            scheduleCheck();
        });
    },

    checkItem(itemForm, container) {
        const data = {module: 'Approvals', action: 'CheckItem'};
        const fields = ['source_record', 'productid', 'quantity', 'price', 'discount_type', 'discount', 'discount_amount', 'overall_discount', 'pricebookid'];

        fields.forEach(function (name) {
            const element = container.find('[name="' + name + '"]').first();

            if (element.length) {
                data[name] = element.val();
            }
        });

        let notice = itemForm.find('.approvalsItemNotice');

        if (!data.source_record || !parseInt(data.productid, 10)) {
            notice.remove();

            return;
        }

        app.request.post({data: data}).then(function (error, result) {
            if (error || !result || !result.checked) {
                notice.remove();

                return;
            }

            if (!notice.length) {
                notice = jQuery('<div class="approvalsItemNotice alert py-2 px-3 mt-3 mb-0 small" role="status"></div>').appendTo(itemForm);
            }

            notice.toggleClass('alert-warning', result.over).toggleClass('alert-success', !result.over).text(result.message);
        });
    },

    registerStatusReload() {
        app.event.on('PostAjaxSaveEvent', function (event, fieldBasicData) {
            const info = jQuery('.approvalsDetailInfo');

            if (!info.length || !fieldBasicData) {
                return;
            }

            const fieldName = jQuery(fieldBasicData).data('name') || jQuery(fieldBasicData).attr('name');

            if (fieldName && fieldName === info.data('statusField')) {
                window.location.reload();
            }
        });
    },
});
