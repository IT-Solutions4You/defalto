/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 * (c) IT-Solutions4You s.r.o. Licensed under the GNU AGPL v3 License.
 */
Vtiger_Index_Js('Project_Gantt_Js', {}, {
    registerEvents() {
        this._super();
        this.destroyChart();
        this.container = jQuery('.project-gantt');
        this.listMenu = jQuery('.project-gantt-lists');
        this.selection = this.getSelection();
        this.registerListMenuEvents();
        this.registerToolbarEvents();
        this.initializeChart();
    },

    registerListMenuEvents() {
        this.listMenu.off('.projectGantt')
            .on('click.projectGantt', '[data-gantt-list]', event => {
                if (this.loading) {
                    return;
                }

                this.container.find('[name="viewname"]').val(event.currentTarget.dataset.ganttList);
                this.retrievePage(1);
            })
            .on('input.projectGantt', '[data-gantt-list-search]', event => {
                const search = event.currentTarget.value.toLocaleLowerCase().trim();
                this.listMenu.find('[data-gantt-list]').each((index, button) => {
                    button.hidden = !button.dataset.ganttListLabel.toLocaleLowerCase().includes(search);
                });
            });
    },

    registerToolbarEvents() {
        this.container.off('.projectGantt')
            .on('submit.projectGantt', '.project-gantt-form', event => event.preventDefault())
            .on('change.projectGantt', '[name="viewname"]', () => this.retrievePage(1))
            .on('change.projectGantt', '#projectGanttScale', () => this.setScale())
            .on('click.projectGantt', '.project-gantt-grid-toggle', () => this.toggleGrid())
            .on('click.projectGantt', '#PreviousPageButton', () => this.retrievePage(this.pageData.page - 1))
            .on('click.projectGantt', '#NextPageButton', () => this.retrievePage(this.pageData.page + 1))
            .on('click.projectGantt', '#PageJump', () => this.container.find('#pageToJump').val(this.pageData.page))
            .on('click.projectGantt', '#pageToJumpSubmit', () => this.retrieveSelectedPage())
            .on('keydown.projectGantt', '#pageToJump', event => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    this.retrieveSelectedPage();
                }
            })
            .on('click.projectGantt', '#PageNumbers', () => {
                this.container.find('.totalNumberOfRecords').text(' ' + app.vtranslate('of') + ' ' + this.pageData.total_count);
            });
    },

    getSelection() {
        return {viewname: this.container.find('[name="viewname"]').val()};
    },

    showListView() {
        window.location.href = 'index.php?module=Project&view=List&viewname=' + encodeURIComponent(this.selection.viewname);
    },

    updateListSelection() {
        this.listMenu.find('[data-gantt-list]').each((index, button) => {
            const selected = button.dataset.ganttList === String(this.selection.viewname);
            jQuery(button).toggleClass('text-primary bg-body-secondary fw-bold', selected).attr('aria-current', String(selected));

            if (selected) {
                this.listMenu.find('.current-filter-name').text(button.dataset.ganttListLabel);
                this.listMenu.find('[data-bs-toggle="dropdown"]').attr('title', button.dataset.ganttListLabel);
            }
        });
    },

    retrieveSelectedPage() {
        const value = this.container.find('#pageToJump').val().trim(),
            page = Number(value);

        if (!/^\d+$/.test(value) || !Number.isSafeInteger(page) || page < 1 || page > this.pageData.page_count) {
            app.helper.showErrorNotification({message: app.vtranslate('JS_PAGE_NOT_EXIST')});
            return;
        }

        if (page === this.pageData.page) {
            app.helper.showAlertNotification({message: app.vtranslate('JS_YOU_ARE_IN_PAGE_NUMBER') + ' ' + page});
            return;
        }

        bootstrap.Dropdown.getInstance(this.container.find('#PageJump')[0])?.hide();
        this.retrievePage(page);
    },

    retrievePage(page) {
        if (this.loading) {
            return;
        }

        const selection = this.getSelection(),
            scale = this.container.find('#projectGanttScale').val(),
            results = this.container.find('.project-gantt-results'),
            paginationButtons = this.container.find('.pagination-container button'),
            disabledStates = paginationButtons.map((index, button) => button.disabled).get();
        this.loading = true;
        this.container.find('select').add(paginationButtons).prop('disabled', true);
        results.attr('aria-busy', 'true');
        app.helper.showProgress();
        app.request.post({data: {module: 'Project', view: 'Gantt', mode: 'contents', page, ...selection}}).then((error, html) => {
            const replacement = !error && typeof html === 'string' ? jQuery('<div>').html(html).find('.project-gantt-page') : jQuery();
            app.helper.hideProgress();
            this.loading = false;
            this.container.find('select').prop('disabled', false);
            results.removeAttr('aria-busy');

            if (replacement.length !== 1 || !replacement.find('.project-gantt-data').length) {
                this.container.find('[name="viewname"]').val(this.selection.viewname);
                paginationButtons.each((index, button) => {
                    button.disabled = disabledStates[index];
                });
                app.helper.showErrorNotification({message: error?.message || app.vtranslate('JS_ERROR')});
                return;
            }

            this.destroyChart();
            this.container.find('[data-bs-toggle="tooltip"]').each((index, element) => {
                bootstrap.Tooltip.getInstance(element)?.dispose();
            });
            results.empty().append(replacement);
            this.container.find('#projectGanttScale').val(scale);
            vtUtils.enableTooltips('.project-gantt [data-bs-toggle="tooltip"]');
            this.selection = selection;
            this.updateListSelection();
            this.initializeChart();
        });
    },

    escape(value) {
        return jQuery('<span>').text(value == null ? '' : String(value)).html().replace(/"/g, '&quot;');
    },

    getDate(value) {
        const parts = value.split('-').map(Number);
        // CRM dates are calendar values; never parse them as UTC timestamps.
        return new Date(parts[0], parts[1] - 1, parts[2]);
    },

    initializeChart() {
        const page = this.container.find('.project-gantt-page')[0],
            canvas = page.querySelector('.project-gantt-canvas'),
            data = JSON.parse(page.querySelector('.project-gantt-data').value);
        this.pageData = data;
        this.container.find('.project-gantt-grid-toggle').attr('aria-expanded', String(this.showGrid !== false)).prop('disabled', !canvas);

        if (!canvas) {
            return;
        }

        const chart = this.chart = window.Gantt.getGanttInstance(),
            locale = page.dataset.locale.slice(0, 2),
            formats = {'yyyy-mm-dd': '%Y-%m-%d', 'dd-mm-yyyy': '%d-%m-%Y', 'mm-dd-yyyy': '%m-%d-%Y'},
            formatDate = chart.date.date_to_str(formats[page.dataset.dateFormat] || '%Y-%m-%d'),
            formatEnd = task => formatDate(task.type === 'milestone' ? task.start_date : chart.date.add(task.end_date, -1, 'day'));
        this.formatDate = formatDate;
        chart.i18n.setLocale(({cz: 'cs', gb: 'en'})[locale] || locale);
        chart.plugins({tooltip: true});
        chart.config.readonly = true;
        chart.config.details_on_dblclick = false;
        chart.config.auto_types = false;
        chart.config.start_on_monday = page.dataset.startMonday === 'true';
        chart.config.row_height = 38;
        chart.config.grid_width = 500;
        chart.config.show_grid = this.showGrid !== false;
        chart.config.min_column_width = 45;
        chart.config.columns = [
            {name: 'text', label: page.dataset.nameLabel, tree: true, width: '*', min_width: 150, template: task => this.getRecordLink(task)},
            {name: 'start', label: page.dataset.startLabel, width: 110, template: task => this.escape(formatDate(task.start_date))},
            {name: 'end', label: page.dataset.endLabel, width: 110, template: task => this.escape(formatEnd(task))}
        ];
        chart.templates.task_text = (start, end, task) => this.getDateWarningIcon(task) + this.escape(task.text)
            + (task.is_unscheduled ? ' · ' + this.escape(page.dataset.unscheduledLabel) : '');
        chart.templates.tooltip_text = (start, end, task) => this.escape(task.text) + '<br>' + this.escape(formatDate(start) + ' – ' + formatEnd(task))
            + (task.date_warning ? '<br>' + this.escape(task.date_warning) : '')
            + (task.is_unscheduled ? '<br>' + this.escape(page.dataset.unscheduledLabel) : '');
        chart.templates.task_class = (start, end, task) => [task.is_project_range ? 'project-chart-range' : '',
            task.is_unscheduled ? 'project-gantt-unscheduled' : '',
            task.has_invalid_dates ? 'project-gantt-invalid-dates' : ''].join(' ');
        chart.attachEvent('onTaskClick', (id, event) => {
            if (!this.isRecordPreviewClick(event)) {
                return true;
            }

            event?.preventDefault();
            const task = chart.getTask(id);
            this.showQuickPreviewForId(task.recordid, task.module, app.getAppName());
            return false;
        });
        chart.attachEvent('onGanttRender', () => this.showTodayMarker());

        let rangeStart = this.getDate(data.today),
            rangeEnd = chart.date.add(rangeStart, 1, 'day');

        for (const task of data.data) {
            task.start_date = this.getDate(task.start_date);
            task.end_date = task.type === 'milestone' ? task.start_date : chart.date.add(this.getDate(task.end_date), 1, 'day');

            if (task.start_date < rangeStart) {
                rangeStart = task.start_date;
            }

            if (task.end_date > rangeEnd) {
                rangeEnd = task.end_date;
            }
        }

        chart.config.start_date = chart.date.add(rangeStart, -1, 'day');
        chart.config.end_date = chart.date.add(rangeEnd, 1, 'day');
        this.setScale(false);
        chart.init(canvas);
        chart.parse({data: data.data, links: data.links});
        chart.showDate(this.getDate(data.today));
        this.showTodayMarker();
    },

    showTodayMarker() {
        const host = this.chart?.$task_data;

        if (!host) {
            return;
        }

        const today = this.getDate(this.pageData.today);

        if (!this.todayMarker) {
            this.todayMarker = document.createElement('div');
            this.todayMarker.className = 'project-chart-today-marker';
            this.todayMarker.title = this.container.find('.project-gantt-page')[0].dataset.todayLabel + ' · ' + this.formatDate(today);
            this.todayMarker.setAttribute('role', 'img');
            this.todayMarker.setAttribute('aria-label', this.todayMarker.title);
        }

        const position = this.chart.posFromDate(today);
        this.todayMarker.hidden = position === null;
        this.todayMarker.style.left = position + 'px';
        host.appendChild(this.todayMarker);
    },

    getRecordUrl(task) {
        const url = 'index.php?module=' + encodeURIComponent(task.module) + '&view=Detail&record=' + encodeURIComponent(task.recordid);
        return task.module === 'Project' ? url + '&mode=showChart' : url;
    },

    getRecordLink(task) {
        return this.getDateWarningIcon(task) + '<a href="' + this.escape(this.getRecordUrl(task)) + '">' + this.escape(task.text) + '</a>';
    },

    isRecordPreviewClick(event) {
        if (!event) {
            return true;
        }

        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button > 0) {
            return false;
        }

        return !event.target?.closest?.('.gantt_tree_icon, .project-gantt-date-warning');
    },

    onQuickPreviewRecordDeleted() {
        this.retrievePage(this.pageData.page);
    },

    getDateWarningIcon(task) {
        const warning = this.escape(task.date_warning || '').replaceAll('"', '&quot;'),
            color = task.has_invalid_dates ? 'text-danger' : 'text-warning';
        return warning ? '<span class="project-gantt-date-warning ' + color + ' me-1" role="img" tabindex="0" title="' + warning + '" aria-label="' + warning
            + '"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>' : '';
    },

    toggleGrid() {
        if (!this.chart) {
            return;
        }

        this.showGrid = !this.chart.config.show_grid;
        this.chart.config.show_grid = this.showGrid;
        this.container.find('.project-gantt-grid-toggle').attr('aria-expanded', String(this.showGrid));
        this.chart.render();
    },

    setScale(render = true) {
        if (!this.chart) {
            return;
        }

        const unit = this.container.find('#projectGanttScale').val(),
            scales = {
                day: [{unit: 'month', step: 1, format: '%F %Y'}, {unit: 'day', step: 1, format: '%d'}],
                week: [{unit: 'month', step: 1, format: '%F %Y'}, {unit: 'week', step: 1, format: '%d %M'}],
                month: [{unit: 'year', step: 1, format: '%Y'}, {unit: 'month', step: 1, format: '%M'}]
            };
        this.chart.config.scales = scales[unit] || scales.week;
        this.chart.config.scale_height = 52;

        if (render) {
            this.chart.render();
        }
    },

    destroyChart() {
        this.todayMarker?.remove();
        this.todayMarker = null;

        if (this.chart) {
            this.chart.destructor();
            this.chart = null;
        }
    }
});
