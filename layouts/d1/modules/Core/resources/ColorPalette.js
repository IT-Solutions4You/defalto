/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
Vtiger_Index_Js('Vtiger_ColorPalette_Js', {}, {
    registerEvents() {
        this.root = document.querySelector('#core-color-palette');

        if (!this.root || this.root.dataset.initialized) {
            return;
        }

        this.root.dataset.initialized = '1';
        this.colors = Array.from(this.root.querySelectorAll('.js-palette-color'));
        this.originals = new Map();

        for (const card of this.colors) {
            const variable = card.dataset.variable,
                style = document.documentElement.style;
            this.originals.set(variable, {value: style.getPropertyValue(variable), priority: style.getPropertyPriority(variable)});

            if (card.dataset.rgbVariable) {
                const rgbVariable = card.dataset.rgbVariable;
                this.originals.set(rgbVariable, {value: style.getPropertyValue(rgbVariable), priority: style.getPropertyPriority(rgbVariable)});
            }

            card.querySelector('.js-palette-original').textContent = this.getColor(card);
        }

        this.root.addEventListener('input', event => {
            if (event.target.matches('.js-palette-picker, .js-palette-value')) {
                this.updateColor(event.target);
            }
        });
        this.root.addEventListener('click', event => {
            if (event.target.closest('.js-palette-reset-all')) {
                for (const card of this.colors) {
                    this.resetColor(card);
                }

                this.showColors();
            } else if (event.target.closest('.js-palette-reset')) {
                this.resetColor(event.target.closest('.js-palette-color'));
                this.showColors();
            }
        });
        this.registerStyleGuideEvents();
        this.showColors();
    },

    registerStyleGuideEvents() {
        const guide = document.querySelector('#defalto-style-guide');

        if (!guide) {
            return;
        }

        this.registerRecordPreviewEvents(guide);
        guide.addEventListener('click', event => {
            const control = event.target.closest('[data-style-guide-size]');

            if (!control) {
                return;
            }

            for (const button of guide.querySelectorAll('.core-style-buttons .btn')) {
                button.classList.toggle('btn-sm', control.dataset.styleGuideSize === 'sm');
                button.classList.toggle('btn-lg', control.dataset.styleGuideSize === 'lg');
            }

            for (const option of guide.querySelectorAll('[data-style-guide-size]')) {
                const active = option === control;
                option.classList.toggle('active', active);
                option.setAttribute('aria-pressed', active ? 'true' : 'false');
            }
        });
    },

    registerRecordPreviewEvents(guide) {
        const search = guide.querySelector('.js-guide-search'),
            selectAll = guide.querySelector('.js-guide-select-all');

        if (!search || !selectAll) {
            return;
        }

        search.addEventListener('input', () => {
            const value = search.value.trim().toLocaleLowerCase();

            for (const row of guide.querySelectorAll('.js-guide-record')) {
                row.classList.toggle('d-none', !row.textContent.toLocaleLowerCase().includes(value));
            }

            this.showRecordSelection(guide);
        });
        selectAll.addEventListener('change', () => {
            for (const input of guide.querySelectorAll('.js-guide-record:not(.d-none) .js-guide-select')) {
                input.checked = selectAll.checked;
            }

            this.showRecordSelection(guide);
        });
        guide.addEventListener('change', event => {
            if (event.target.matches('.js-guide-select')) {
                this.showRecordSelection(guide);
            }
        });
    },

    showRecordSelection(guide) {
        const visible = Array.from(guide.querySelectorAll('.js-guide-record:not(.d-none) .js-guide-select')),
            checked = visible.filter(input => input.checked).length,
            selectAll = guide.querySelector('.js-guide-select-all');
        selectAll.checked = visible.length > 0 && checked === visible.length;
        selectAll.indeterminate = checked > 0 && checked < visible.length;
        guide.querySelector('.js-guide-selected-count').textContent = guide.querySelectorAll('.js-guide-select:checked').length;
        guide.querySelector('.js-guide-empty').classList.toggle('d-none', visible.length > 0);
    },

    getColor(card) {
        const value = getComputedStyle(document.documentElement).getPropertyValue(card.dataset.variable).trim();

        if (/^#[0-9a-f]{6}([0-9a-f]{2})?$/i.test(value)) {
            return value.toUpperCase();
        }

        if (/^#[0-9a-f]{3,4}$/i.test(value)) {
            return '#' + Array.from(value.slice(1), digit => digit + digit).join('').toUpperCase();
        }

        if (value === 'white' || value === 'black') {
            return value === 'white' ? '#FFFFFF' : '#000000';
        }

        if (value === 'transparent') {
            return '#00000000';
        }

        const channels = value.match(/[\d.]+/g);

        if (channels && channels.length >= 3 && /^rgba?\(/.test(value)) {
            const alpha = channels.length === 4 && Number(channels[3]) < 1
                ? Math.round(Number(channels[3]) * 255).toString(16).padStart(2, '0') : '';

            return ('#' + channels.slice(0, 3).map(channel => Math.round(Number(channel)).toString(16).padStart(2, '0')).join('') + alpha).toUpperCase();
        }

        return '';
    },

    updateColor(input) {
        const card = input.closest('.js-palette-color'),
            field = card.querySelector('.js-palette-value'),
            current = this.getColor(card),
            value = input.value.trim() + (input.matches('.js-palette-picker') && current.length === 9 ? current.slice(7) : ''),
            valid = (card.dataset.rgbVariable ? /^#[0-9a-f]{6}$/i : /^#[0-9a-f]{6}([0-9a-f]{2})?$/i).test(value);
        field.setCustomValidity(valid ? '' : this.root.dataset.invalid);
        field.classList.toggle('is-invalid', !valid);
        card.querySelector('.js-palette-error').classList.toggle('d-block', !valid);

        if (!valid) {
            return;
        }

        const rgb = [1, 3, 5].map(offset => parseInt(value.slice(offset, offset + 2), 16)).join(', '),
            style = document.documentElement.style;
        style.setProperty(card.dataset.variable, value);

        if (card.dataset.rgbVariable) {
            style.setProperty(card.dataset.rgbVariable, rgb);
        }

        this.showColors(input);
    },

    resetColor(card) {
        this.resetVariable(card.dataset.variable);

        if (card.dataset.rgbVariable) {
            this.resetVariable(card.dataset.rgbVariable);
        }

        const field = card.querySelector('.js-palette-value');
        field.setCustomValidity('');
        field.classList.remove('is-invalid');
        card.querySelector('.js-palette-error').classList.remove('d-block');
    },

    resetVariable(variable) {
        const original = this.originals.get(variable),
            style = document.documentElement.style;

        if (original.value) {
            style.setProperty(variable, original.value, original.priority);
        } else {
            style.removeProperty(variable);
        }
    },

    showColors(activeInput) {
        for (const card of this.colors) {
            const value = this.getColor(card),
                field = card.querySelector('.js-palette-value'),
                picker = card.querySelector('.js-palette-picker');
            picker.disabled = !value;
            field.disabled = !value;
            card.closest('.js-palette-column').classList.toggle('d-none', !value);

            if (value) {
                picker.value = value.slice(0, 7);
                card.querySelector('.js-palette-swatch').style.backgroundColor = value;

                if (field !== activeInput && !field.classList.contains('is-invalid')) {
                    field.value = value;
                }
            }
        }

        for (const group of this.root.querySelectorAll('.js-palette-group')) {
            group.classList.toggle('d-none', !group.querySelector('.js-palette-column:not(.d-none)'));
        }
    }
});
jQuery(() => new Vtiger_ColorPalette_Js().registerEvents());
