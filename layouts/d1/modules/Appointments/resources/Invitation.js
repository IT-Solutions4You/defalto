/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
Vtiger_Index_Js('Appointments_Invitation_Js', {
    init: function () {
        const documentElement = jQuery(document);

        if (documentElement.data('appointmentInvitationInitialized')) {
            return;
        }

        documentElement.data('appointmentInvitationInitialized', true);
        this.registerEvents(documentElement);
    },
    registerEvents: function (documentElement) {
        documentElement.on('click.appointmentInvitation', '.js-invitation-proposal', function (event) {
            event.preventDefault();
            event.stopPropagation();
            jQuery(this).closest('.js-invitation-status').find('.js-invitation-proposal-form').toggleClass('hide');
        });
        documentElement.on('click.appointmentInvitation', '.js-invitation-answer', function (event) {
            event.preventDefault();
            event.stopPropagation();
            const button = jQuery(this),
                container = button.closest('.js-invitation-status'),
                answer = button.data('answer'),
                proposal = (container.find('.js-invitation-proposal-text').val() || '').trim(),
                params = {module: 'Appointments', action: 'InvitationResponse', record: container.data('record'), answer: answer, proposal: proposal};

            if ('Proposal' === answer && (!proposal || Array.from(proposal).length > 1000)) {
                app.helper.showErrorNotification({message: app.vtranslate('JS_INVITATION_PROPOSAL_INVALID')});

                return;
            }

            container.find('button').prop('disabled', true);
            app.request.post({data: params}).then(function (error, data) {
                container.find('button').prop('disabled', false);

                if (!error) {
                    jQuery('.js-invitation-status').filter(function () {
                        return String(jQuery(this).data('record')) === String(params.record);
                    }).replaceWith(data.html);

                    if ('Proposal' === answer) {
                        Appointments_Invitation_Js.refreshComments(params.record);
                    }

                    app.helper.showSuccessNotification({message: data.message});
                }
            });
        });
    },
    refreshComments: function (recordId) {
        const detail = Vtiger_Detail_Js.detailInstance;

        if (!detail || typeof detail.getRecordId !== 'function' || String(detail.getRecordId()) !== String(recordId)) {
            return;
        }

        const comments = detail.getContentHolder().find('[data-name="ModComments"]');

        // Preserve an unrelated comment draft while refreshing the visible summary widget.
        if (comments.length && !comments.find('.commentcontent').filter(function () { return this.value.trim(); }).length) {
            detail.loadWidget(comments).then(function () {
                app.event.trigger('post.summarywidget.load', comments);
            });
        }
    }
}, {});
