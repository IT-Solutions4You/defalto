/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
jQuery.Class('Vtiger_AssigneeGroup_Js', {
    instance: null,
    getInstance() {
        if (!this.instance) {
            this.instance = new Vtiger_AssigneeGroup_Js();
        }

        return this.instance;
    }
}, {
    initEdit() {
        this.registerEvents();
    },

    registerEvents() {
        const self = this,
            root = jQuery(document);

        if (root.data('assigneeGroupEvents')) {
            return;
        }

        root.data('assigneeGroupEvents', true);
        root.on('click.assigneeGroup', '.js-create-assignee-group', function (event) {
            event.preventDefault();
            event.stopPropagation();
            self.show(jQuery(this));
        });
    },

    show(button) {
        const self = this,
            sourceForm = button.closest('form'),
            context = {
                module: sourceForm.find('[name="module"]').val() || app.getModuleName(),
                record: sourceForm.find('[name="record"]').val() || '',
                field: button.data('field')
            };

        if (button.prop('disabled')) {
            return;
        }

        button.prop('disabled', true);
        app.request.get({data: jQuery.extend({}, context, {view: 'AssigneeGroup'})}).then(function (error, html) {
            button.prop('disabled', false);

            if (error) {
                app.helper.showErrorNotification({message: error.message});
                return;
            }

            app.helper.showModal(html, {modalName: 'assigneeGroupModal', cb(modal) {
                const form = modal.find('.js-assignee-group-form');

                form.vtValidate({submitHandler() {
                    self.save(form, button, context);
                    return false;
                }});
            }});
        });
    },

    save(form, button, context) {
        const self = this,
            submit = form.find('[type="submit"]'),
            members = (form.find('select[name="members[]"]').val() || []).concat(
                form.find('input[name="members[]"]').map(function () { return this.value; }).get()
            ),
            data = jQuery.extend({}, context, {
                action: 'AssigneeGroup',
                groupname: form.find('[name="groupname"]').val(),
                description: form.find('[name="description"]').val(),
                members
            });

        if (submit.prop('disabled')) {
            return;
        }

        submit.prop('disabled', true);
        app.request.post({data}).then(function (error, group) {
            submit.prop('disabled', false);

            if (error) {
                app.helper.showErrorNotification({message: error.message});
                return;
            }

            self.addGroup(button, group);
            app.helper.hideModal({modalName: 'assigneeGroupModal'});
            app.helper.showSuccessNotification({message: group.message});
        });
    },

    addGroup(button, group) {
        let select = button.closest('.js-assignee-group-field').find('select').first(),
            optgroup = select.find('optgroup').last();

        if (!optgroup.length) {
            optgroup = jQuery('<optgroup>').attr('label', app.vtranslate('JS_GROUPS')).appendTo(select);
        }

        jQuery('<option>').val(group.id).text(group.name).attr('data-recordaccess', 'true').appendTo(optgroup);
        select.val(String(group.id)).trigger('change');
    }
});
