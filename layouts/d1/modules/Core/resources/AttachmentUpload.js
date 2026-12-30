/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
jQuery.Class('Vtiger_AttachmentUpload_Js', {
    instance: null,
    getInstance: function () {
        if (!this.instance) {
            this.instance = new Vtiger_AttachmentUpload_Js();
        }

        return this.instance;
    },
}, {
    /**
     * The field widget registry calls this once per page; attachment fields need no document-level events.
     */
    registerEvents: function () {
    },
    initEdit: function (container) {
        if (typeof DataTransfer === 'undefined') {
            return;
        }

        container.find('.js-attachment-upload').each((index, element) => this.registerField($(element)));
    },
    registerField: function (block) {
        if (block.data('attachmentUploadReady')) {
            return;
        }

        block.data('attachmentUploadReady', true);
        const input = block.find('input[type="file"]'),
            list = block.find('.js-attachment-upload-list'),
            files = Array.from(input[0].files),
            maxBytes = Number(block.data('maxBytes')),
            sync = () => this.updateAttachments(input[0], list, files, block.data('removeLabel')),
            addFiles = (selectedFiles) => {
                this.addAttachments(files, selectedFiles, maxBytes, block.data('tooBig'));
                sync();
            };

        input.on('change.attachmentUpload', function () {
            addFiles(this.files);
        });
        block.find('.js-attachment-upload-drop')
            .on('dragover.attachmentUpload dragenter.attachmentUpload', function (event) {
                event.preventDefault();
                $(this).addClass('dragdrop-solid');
            })
            .on('dragleave.attachmentUpload drop.attachmentUpload', function (event) {
                event.preventDefault();
                $(this).removeClass('dragdrop-solid');

                if (event.type === 'drop') {
                    addFiles(event.originalEvent.dataTransfer.files);
                }
            });
        list.on('click.attachmentUpload', '[data-remove-attachment]', function () {
            files.splice(Number(this.dataset.removeAttachment), 1);
            sync();
        });
    },
    addAttachments: function (files, selectedFiles, maxBytes, sizeMessage) {
        Array.from(selectedFiles).forEach(function (file) {
            if (file.size > maxBytes) {
                app.helper.showAlertNotification({message: $('<div>').text(file.name + ': ' + sizeMessage).html()});
                return;
            }

            const alreadySelected = files.some(function (selected) {
                return selected.name === file.name && selected.size === file.size && selected.lastModified === file.lastModified;
            });

            if (!alreadySelected) {
                files.push(file);
            }
        });
    },
    updateAttachments: function (input, list, files, removeLabel) {
        const transfer = new DataTransfer(),
            numberFormat = new Intl.NumberFormat(undefined, {maximumFractionDigits: 1}),
            self = this;
        list.empty();
        files.forEach(function (file, index) {
            transfer.items.add(file);
            const item = $('<li>', {class: 'd-flex align-items-center gap-2 my-1'}),
                remove = $('<button>', {
                    type: 'button',
                    class: 'btn btn-sm btn-outline-secondary',
                    'data-remove-attachment': index,
                    'aria-label': removeLabel + ' ' + file.name,
                    title: removeLabel,
                });
            item.append($('<i>', {class: 'fa fa-paperclip', 'aria-hidden': 'true'}))
                .append($('<span>', {class: 'text-break', text: file.name}))
                .append($('<small>', {class: 'text-muted text-nowrap', text: self.getAttachmentSizeLabel(file.size, numberFormat)}))
                .append(remove.append($('<i>', {class: 'fa fa-times', 'aria-hidden': 'true'})))
                .appendTo(list);
        });
        input.files = transfer.files;
    },
    getAttachmentSizeLabel: function (bytes, numberFormat) {
        if (bytes < 1024) {
            return numberFormat.format(bytes) + ' B';
        }

        return bytes < 1024 * 1024 ? numberFormat.format(bytes / 1024) + ' KB' :
            numberFormat.format(bytes / (1024 * 1024)) + ' MB';
    },
});

vtUtils.registerFieldWidget(Vtiger_AttachmentUpload_Js);
