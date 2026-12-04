/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
Vtiger_Index_Js('Project_Schedule_Js', {
    createPlugin(controller) {
        return FullCalendar.createPlugin({views: {
            organizationMonth: {duration: controller.projectFilter ? null : {months: 1}, dateAlignment: controller.projectFilter ? 'day' : 'month', content: props => controller.getTimelineContent(props)}
        }});
    }
}, {
    registerEvents() {
        this._super();
        this.initialize(document.querySelector('.project-schedule'));
    },

    initialize(element) {
        if (!element || element.dataset.initialized) {
            return;
        }

        this.root = element;
        this.root.dataset.initialized = '1';
        this.destroyed = false;
        this.data = JSON.parse(this.root.dataset.schedule);
        this.labels = this.data.labels;
        this.events = this.data.events;
        this.employeeFilter = [];
        this.statusFilter = '';
        this.projectFilter = String(this.data.projectid || '');
        this.listProjects = this.data.projects;
        this.selectedProject = '';
        this.listId = this.data.listid;
        this.page = this.data.page;
        this.requestSequence = 0;
        this.registerToolbar();
        this.registerListControls();
        this.tooltip = new bootstrap.Tooltip(this.root.querySelector('.schedule-calendar'), {
            selector: '[data-bs-toggle="tooltip"]', html: false, customClass: 'schedule-tooltip', container: 'body'
        });
        this.calendar = new FullCalendar.Calendar(this.root.querySelector('.schedule-calendar'), {
            plugins: [Project_Schedule_Js.createPlugin(this)],
            initialView: 'organizationMonth',
            initialDate: this.projectFilter ? this.data.range.start : this.data.today,
            visibleRange: this.projectFilter ? this.data.range : null,
            // Task boundaries are calendar dates. UTC is an arithmetic frame, not a zone conversion.
            timeZone: 'UTC', headerToolbar: false, height: 'auto',
            events: (info, success, failure) => this.retrieveEvents(info, success, failure),
            datesSet: info => this.synchronizeToolbar(info),
            loading: loading => { this.root.querySelector('.schedule-calendar').setAttribute('aria-busy', String(loading)); }
        });
        this.calendar.render();
        this.synchronizeStatusOptions();
    },

    destroy() {
        this.destroyed = true;
        this.requestSequence++;
        this.disposeTooltips();
        this.tooltip?.dispose();
        this.statusTooltip?.dispose();
        this.monthDropdown?.dispose();

        if (this.projectInput) {
            jQuery(this.projectInput).off('.projectSchedule').select2('destroy');
        }

        if (this.calendar) {
            this.calendar.destroy();
            this.calendar = null;
        }

        if (this.root) {
            const toggle = this.root.querySelector('.core-assignee-toggle');
            bootstrap.Dropdown.getInstance(toggle)?.dispose();

            delete this.root.dataset.initialized;
        }

        if (this.listMenu) {
            this.listMenu.removeEventListener('click', this.listClickHandler);
            this.listMenu.removeEventListener('input', this.listSearchHandler);
        }
    },

    node(tag, className = '', text = '') {
        const element = document.createElement(tag);
        element.className = className;
        element.textContent = text;
        return element;
    },

    label(key) {
        return this.labels[key] || key;
    },

    button(key, handler) {
        const button = this.node('button', 'btn btn-outline-secondary', this.label(key));
        button.type = 'button';
        button.addEventListener('click', handler);
        return button;
    },

    getIconButton(key, iconClass, handler) {
        const button = this.button(key, handler),
            icon = this.node('i', iconClass);
        button.textContent = '';
        button.title = this.label(key);
        button.setAttribute('aria-label', this.label(key));
        icon.setAttribute('aria-hidden', 'true');
        button.append(icon);
        return button;
    },

    select(options, selected = '') {
        const select = this.node('select', 'form-select');
        select.add(new Option(this.label('LBL_ALL'), ''));
        options.forEach(option => select.add(new Option(option.label, String(option.id))));
        select.value = String(selected);
        return select;
    },

    getMonthPicker() {
        const picker = this.node('div', 'btn-group'),
            input = this.node('input', 'form-control'),
            toggle = this.getIconButton('LBL_MONTH', 'fa-solid fa-calendar-days', () => { input.value = this.currentMonth; }),
            menu = this.node('form', 'dropdown-menu p-2'),
            apply = this.node('button', 'btn btn-primary', this.label('LBL_APPLY')),
            today = this.button('LBL_TODAY', () => {
                this.showMonth(this.data.today);
                this.monthDropdown.hide();
            }),
            actions = this.node('div', 'd-flex justify-content-between gap-2 mt-2');
        toggle.setAttribute('data-bs-toggle', 'dropdown');
        toggle.setAttribute('data-bs-auto-close', 'outside');
        toggle.setAttribute('aria-expanded', 'false');
        input.type = 'month';
        input.setAttribute('aria-label', this.label('LBL_MONTH'));
        input.required = true;
        apply.type = 'submit';
        menu.addEventListener('submit', event => {
            event.preventDefault();

            if (input.value && input.checkValidity()) {
                this.showMonth(input.value + '-01');
                this.monthDropdown.hide();
            }
        });
        actions.append(today, apply);
        menu.append(input, actions);
        picker.append(toggle, menu);
        this.monthDropdown = new bootstrap.Dropdown(toggle);
        return picker;
    },

    registerToolbar() {
        const toolbar = this.root.querySelector('.schedule-toolbar'),
            assignee = toolbar.querySelector('.core-assignee-select'),
            statusField = toolbar.querySelector('.schedule-status-filter');
        if (!this.data.embedded) {
            const monthControls = this.node('div', 'schedule-month-controls d-flex flex-wrap gap-2 align-items-end'),
                navigation = this.node('div', 'btn-group');
            this.currentMonth = this.data.today.slice(0, 7);
            navigation.append(this.getIconButton('LBL_PREVIOUS', 'fa-solid fa-chevron-left', () => this.moveMonth(-1)), this.getMonthPicker(),
                this.getIconButton('LBL_NEXT', 'fa-solid fa-chevron-right', () => this.moveMonth(1)));
            monthControls.append(navigation);
            toolbar.append(monthControls);
        }

        Vtiger_AssigneeSelect_Js.register(this.root);
        this.assigneeController = assignee.assigneeController;
        this.employeeInput = assignee.querySelector('.core-assignee-value');
        this.employeeInput.addEventListener('change', () => {
            this.employeeFilter = Array.from(this.employeeInput.selectedOptions, option => option.value);
            this.calendar.render();
        });
        this.statusInput = statusField.querySelector('select');
        const statusIcon = statusField.querySelector('.input-group-text');
        statusIcon.tabIndex = 0;
        statusIcon.setAttribute('aria-label', this.label('LBL_TASK'));
        this.statusTooltip = new bootstrap.Tooltip(statusIcon, {
            container: 'body', html: false,
            title: () => this.label('LBL_TASK') + ': ' + this.statusInput.selectedOptions[0].textContent
        });
        this.statusInput.addEventListener('change', () => {
            this.statusFilter = this.statusInput.value;
            this.statusTooltip.hide();
            this.calendar.render();
        });
        toolbar.append(assignee, statusField);

        if (!this.projectFilter) {
            this.projectInput = this.select(this.listProjects.map(project => ({id: project.id, label: project.projectname})), this.projectFilter);
            this.projectInput.classList.add('w-auto');
            this.projectInput.setAttribute('aria-label', this.label('LBL_PROJECT'));
            const projectField = this.node('div', 'schedule-project-filter input-group'),
                projectIcon = this.node('span', 'input-group-text'),
                icon = this.node('i', 'vicon-project');
            icon.setAttribute('aria-hidden', 'true');
            projectIcon.append(icon);
            projectIcon.title = this.label('LBL_PROJECT');
            projectField.append(projectIcon, this.projectInput);
            toolbar.insertBefore(projectField, statusField);
            vtUtils.showSelect2ElementView(jQuery(this.projectInput), {width: '100%', dropdownParent: jQuery(projectField)});
            jQuery(this.projectInput).on('change.projectSchedule', () => this.showProject(this.projectInput.value));
            const paging = this.node('div', 'btn-group pagination-arrows ms-auto');
            this.previousPage = this.button('LBL_PREVIOUS', () => this.showPage(this.page - 1));
            this.nextPage = this.button('LBL_NEXT', () => this.showPage(this.page + 1));
            this.pageLabel = this.node('span', 'btn border disabled');
            paging.append(this.previousPage, this.pageLabel, this.nextPage);
            toolbar.append(paging);
            this.synchronizePaging();
        }

        const refresh = this.button('LBL_REFRESH', () => this.calendar.refetchEvents()),
            icon = this.node('i', 'fa-solid fa-arrows-rotate');
        refresh.textContent = '';
        refresh.title = this.label('LBL_REFRESH');
        refresh.setAttribute('aria-label', this.label('LBL_REFRESH'));
        icon.setAttribute('aria-hidden', 'true');
        refresh.append(icon);
        toolbar.insertBefore(refresh, toolbar.querySelector('.pagination-arrows'));
    },

    registerListControls() {
        if (this.projectFilter) {
            return;
        }

        this.listMenu = document.querySelector('.project-gantt-lists');

        if (!this.listMenu) {
            return;
        }

        this.listClickHandler = event => {
            const button = event.target.closest('[data-gantt-list]');

            if (button) {
                this.listId = Number(button.dataset.ganttList);
                this.page = 1;
                this.selectedProject = '';
                this.calendar.refetchEvents();
            }
        };
        this.listSearchHandler = event => {
            if (event.target.matches('[data-gantt-list-search]')) {
                const search = event.target.value.toLocaleLowerCase().trim();
                this.listMenu.querySelectorAll('[data-gantt-list]').forEach(button => {
                    button.hidden = !button.dataset.ganttListLabel.toLocaleLowerCase().includes(search);
                });
            }
        };
        this.listMenu.addEventListener('click', this.listClickHandler);
        this.listMenu.addEventListener('input', this.listSearchHandler);
        this.synchronizeListSelection();
    },

    synchronizeListSelection() {
        if (this.listMenu) {
            this.listMenu.querySelectorAll('[data-gantt-list]').forEach(button => {
                const selected = Number(button.dataset.ganttList) === this.listId;
                button.classList.toggle('text-primary', selected);
                button.classList.toggle('bg-body-secondary', selected);
                button.classList.toggle('fw-bold', selected);
                button.setAttribute('aria-current', String(selected));

                if (selected) {
                    this.listMenu.querySelector('.current-filter-name').textContent = button.dataset.ganttListLabel;
                    this.listMenu.querySelector('[data-bs-toggle="dropdown"]').title = button.dataset.ganttListLabel;
                }
            });
        }
    },

    showPage(page) {
        if (page < 1 || page > this.data.page_count) {
            return;
        }

        this.page = page;
        this.calendar.refetchEvents();
    },

    getCurrentCvId() {
        return this.data.listid;
    },

    showProject(projectId) {
        this.selectedProject = String(projectId);
        this.calendar.render();
    },

    showListView() {
        window.location.href = 'index.php?module=Project&view=List&viewname=' + encodeURIComponent(this.listId)
            + '&app=' + encodeURIComponent(app.getAppName());
    },

    synchronizePaging() {
        if (this.pageLabel) {
            this.pageLabel.textContent = this.page + ' / ' + this.data.page_count;
            this.previousPage.disabled = this.page <= 1;
            this.nextPage.disabled = this.page >= this.data.page_count;
        }
    },

    showMonth(date) {
        if (this.projectFilter) {
            const scroll = this.root.querySelector('.schedule-scroll'),
                first = new Date(this.data.range.start + 'T00:00:00Z'),
                target = new Date(date + 'T00:00:00Z'),
                cell = this.root.querySelector('.schedule-axis-cell');
            scroll.scrollLeft = Math.max(0, (target - first) / 86400000 * cell.getBoundingClientRect().width);
            this.currentMonth = date.slice(0, 7);
        } else {
            this.calendar.gotoDate(date);
        }
    },

    moveMonth(offset) {
        const date = new Date(this.currentMonth + '-01T00:00:00Z');
        date.setUTCMonth(date.getUTCMonth() + offset);
        this.showMonth(date.toISOString().slice(0, 10));
    },

    showTaskPreview(event, task) {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button > 0) {
            return;
        }

        event.preventDefault();
        bootstrap.Tooltip.getInstance(event.currentTarget)?.hide();
        this.showQuickPreviewForId(task.id, 'ProjectTask', app.getAppName());
    },

    getEmployeeAvatar(employee) {
        const option = new Option(employee.label, employee.id);
        option.dataset.image = employee.image || '';
        return this.assigneeController.getAvatar(option);
    },

    onQuickPreviewRecordDeleted() {
        if (!this.destroyed && this.calendar) {
            this.calendar.refetchEvents();
        }
    },

    synchronizeToolbar(info) {
        this.currentMonth = this.calendar.getDate().toISOString().slice(0, 7);
    },

    synchronizeStatusOptions() {
        const selectedLabel = this.statusInput.selectedOptions[0]?.textContent,
            statuses = new Map(this.events.filter(event => event.status_value).map(event => [event.status_value, event.status]));

        if (this.statusFilter && selectedLabel && !statuses.has(this.statusFilter)) {
            statuses.set(this.statusFilter, selectedLabel);
        }

        this.statusInput.length = 1;

        for (const [value, label] of statuses) {
            this.statusInput.add(new Option(label, value));
        }

        this.statusInput.value = this.statusFilter;
    },

    retrieveEvents(info, success, failure) {
        const sequence = ++this.requestSequence,
            feedback = this.root.querySelector('.schedule-feedback');
        feedback.textContent = '';
        app.request.post({data: {module: 'Project', action: 'Schedule', operation: 'data',
            start: info.startStr.slice(0, 10), end: info.endStr.slice(0, 10), projectid: this.projectFilter,
            viewname: this.listId, page: this.page}}).then((error, result) => {
            if (this.destroyed || sequence !== this.requestSequence) {
                return;
            }

            if (error) {
                this.listId = this.data.listid;
                this.page = this.data.page;
                this.synchronizePaging();
                const message = error.message || this.label('LBL_ERROR');
                feedback.textContent = message;
                failure(new Error(message));
                return;
            }

            this.events = result.events;
            this.data.employees = result.employees;
            this.data.projects = result.projects;

            if (!this.projectFilter) {
                this.page = result.page;
                this.data.page = result.page;
                this.data.page_count = result.page_count;
                this.listId = result.listid;
                this.data.listid = result.listid;
                this.listProjects = result.projects;

                if (this.projectInput) {
                    this.projectInput.length = 1;
                    this.listProjects.forEach(project => this.projectInput.add(new Option(project.projectname, String(project.id))));
                    if (!this.listProjects.some(project => String(project.id) === this.selectedProject)) {
                        this.selectedProject = '';
                    }

                    this.projectInput.value = this.selectedProject;
                    jQuery(this.projectInput).trigger('change.select2');
                }
            }

            this.synchronizeListSelection();
            this.synchronizePaging();
            this.synchronizeStatusOptions();
            success(this.events);

            if (this.projectFilter && JSON.stringify(this.data.range) !== JSON.stringify(result.range)) {
                this.data.range = result.range;
                this.calendar.setOption('visibleRange', result.range);
            }
        });
    },

    getTimelineContent(props) {
        this.disposeTooltips();
        const range = props.dateProfile.currentRange,
            rangeStart = range.start,
            rangeEnd = range.end,
            daySize = 86400000,
            columns = Math.round((rangeEnd - rangeStart) / daySize),
            wrapper = this.node('div', 'schedule-scroll'),
            table = this.node('div', 'schedule-grid'),
            header = this.node('div', 'schedule-grid-header'),
            headings = this.node('div', 'schedule-headings'),
            months = this.node('div', 'schedule-axis schedule-months'),
            weeks = this.node('div', 'schedule-axis schedule-weeks'),
            axis = this.node('div', 'schedule-axis'),
            weekFormatter = new Intl.DateTimeFormat(this.data.locale, {timeZone: 'UTC', day: 'numeric', month: 'numeric'}),
            dateFormatter = new Intl.DateTimeFormat(this.data.locale, {timeZone: 'UTC', weekday: 'short', day: 'numeric', month: 'numeric'}),
            dayFormatter = new Intl.DateTimeFormat(this.data.locale, {timeZone: 'UTC', weekday: 'short', day: 'numeric'}),
            titleFormatter = new Intl.DateTimeFormat(this.data.locale, {timeZone: 'UTC', month: 'long', year: 'numeric'});
        table.style.setProperty('--schedule-columns', String(columns));
        table.style.minWidth = (220 + columns * 48) + 'px';
        wrapper.append(table);
        headings.append(months, weeks, axis);
        header.append(this.node('div', 'schedule-worker schedule-corner', this.label('LBL_WORKERS')), headings);
        table.append(header);

        for (let index = 0; index < columns;) {
            const day = new Date(rangeStart.getTime() + index * daySize),
                next = new Date(Date.UTC(day.getUTCFullYear(), day.getUTCMonth() + 1, 1)),
                length = Math.min(Math.round((next - day) / daySize), columns - index),
                month = this.node('div', 'schedule-week', titleFormatter.format(day));
            month.style.gridColumn = (index + 1) + ' / span ' + length;
            months.append(month);
            index += length;
        }

        for (let index = 0; index < columns;) {
            const day = new Date(rangeStart.getTime() + index * daySize),
                offset = (day.getUTCDay() + 6) % 7,
                monday = new Date(day.getTime() - offset * daySize),
                length = Math.min(7 - offset, columns - index),
                week = this.node('div', 'schedule-week', weekFormatter.format(monday));
            week.style.gridColumn = (index + 1) + ' / span ' + length;
            weeks.append(week);
            index += length;
        }

        for (let index = 0; index < columns; index++) {
            const day = new Date(rangeStart.getTime() + index * daySize),
                heading = this.node('div', 'schedule-axis-cell', dayFormatter.format(day));

            if (day.toISOString().slice(0, 10) === this.data.today) {
                heading.classList.add('schedule-today-header');
                heading.setAttribute('aria-current', 'date');
            }

            if ([0, 6].includes(day.getUTCDay())) {
                heading.classList.add('schedule-weekend');
            }

            this.setProjectBoundary(heading, day);
            axis.append(heading);
        }

        const startDate = rangeStart.toISOString().slice(0, 10),
            endDate = rangeEnd.toISOString().slice(0, 10),
            events = this.events.filter(event => (!this.selectedProject || String(event.projectid) === this.selectedProject)
                && (!this.statusFilter || event.status_value === this.statusFilter)
                && event.start < endDate && event.end > startDate),
            employees = this.data.employees.filter(employee => (!this.employeeFilter.length || this.employeeFilter.includes(employee.id))
                && events.some(event => event.employee === employee.id));

        employees.forEach(employee => {
            const row = this.node('div', 'schedule-row'),
                name = this.node('div', 'schedule-worker'),
                avatar = this.getEmployeeAvatar(employee),
                lane = this.node('div', 'schedule-lane'),
                segments = events.filter(event => event.employee === employee.id).map(event => ({event,
                    start: Math.max(0, (new Date(event.start + 'T00:00:00Z') - rangeStart) / daySize),
                    end: Math.min(columns, (new Date(event.end + 'T00:00:00Z') - rangeStart) / daySize)
                })).filter(segment => segment.end > segment.start).sort((left, right) => left.start - right.start || left.end - right.end),
                levels = [],
                projectMarkers = new Map();
            name.append(avatar, this.node('span', 'schedule-worker-name', employee.label));
            row.append(name, lane);

            for (let index = 0; index < columns; index++) {
                const day = new Date(rangeStart.getTime() + index * daySize),
                    cell = this.node('div', 'schedule-slot');

                if ([0, 6].includes(day.getUTCDay())) {
                    cell.classList.add('schedule-weekend');
                }

                if (day.toISOString().slice(0, 10) === this.data.today) {
                    cell.classList.add('schedule-today');
                }

                this.setProjectBoundary(cell, day);
                lane.append(cell);
            }

            segments.forEach(segment => {
                let level = levels.findIndex(end => end <= segment.start);

                if (level < 0) {
                    level = levels.length;
                }

                levels[level] = segment.end;
                this.addProjectMarkers(lane, projectMarkers, segment.event, level, rangeStart, columns, dateFormatter);
                const block = this.node('a', 'schedule-block'),
                    endDate = new Date(new Date(segment.event.end + 'T00:00:00Z').getTime() - daySize);
                block.href = segment.event.url;
                block.addEventListener('click', event => this.showTaskPreview(event, segment.event));
                block.style.left = (segment.start / columns * 100) + '%';
                block.style.width = ((segment.end - segment.start) / columns * 100) + '%';
                block.style.top = (level * 58 + 6) + 'px';
                block.style.borderLeftColor = segment.event.status_color || '#3974ba';
                this.setOverflowStyle(block, segment, rangeStart, daySize);
                block.title = [this.projectFilter ? '' : segment.event.project, segment.event.title, segment.event.status,
                    dateFormatter.format(new Date(segment.event.start + 'T00:00:00Z')) + ' – ' + dateFormatter.format(endDate),
                    this.getProjectBoundaryTitle(segment.event, dateFormatter),
                    block.classList.contains('schedule-overflow') ? this.label('LBL_LEGEND_OVERFLOW') : ''].filter(Boolean).join('\n');
                block.append(this.node('strong', '', this.projectFilter ? segment.event.title : segment.event.project),
                    this.node('span', '', [this.projectFilter ? '' : segment.event.title, segment.event.status].filter(Boolean).join(' · ')));
                lane.append(block);
            });
            lane.style.minHeight = Math.max(76, levels.length * 58 + 12) + 'px';
            table.append(row);
        });

        if (!employees.length) {
            table.append(this.node('p', 'p-4', this.label('LBL_EMPTY')));
        }

        wrapper.querySelectorAll('[title]').forEach(element => element.setAttribute('data-bs-toggle', 'tooltip'));
        return {domNodes: [wrapper]};
    },

    disposeTooltips() {
        this.root.querySelectorAll('.schedule-scroll [data-bs-toggle="tooltip"]').forEach(element => {
            bootstrap.Tooltip.getInstance(element)?.dispose();
        });
    },

    getProjectBoundaryTitle(task, formatter) {
        const labels = [];

        if (task.project_start) {
            labels.push(this.label('LBL_PROJECT_START') + ': ' + formatter.format(new Date(task.project_start + 'T00:00:00Z')));
        }

        if (task.project_end) {
            labels.push(this.label('LBL_PROJECT_END') + ': '
                + formatter.format(new Date(new Date(task.project_end + 'T00:00:00Z').getTime() - 86400000)));
        }

        return labels.join('\n');
    },

    addProjectMarkers(lane, markers, task, level, rangeStart, columns, formatter) {
        if (this.projectFilter) {
            return;
        }

        for (const boundary of ['start', 'end']) {
            const date = task['project_' + boundary];

            if (!date) {
                continue;
            }

            const offset = (new Date(date + 'T00:00:00Z') - rangeStart) / 86400000,
                inRange = boundary === 'start' ? offset >= 0 && offset < columns : offset > 0 && offset <= columns;

            if (!inRange) {
                continue;
            }

            const key = boundary + ':' + offset + ':' + level,
                title = task.project + '\n' + this.getProjectBoundaryTitle(task, formatter);
            let marker = markers.get(key);

            if (marker) {
                if (!marker.title.includes(title)) {
                    marker.title += '\n\n' + title;
                }
            } else {
                marker = this.node('span', 'schedule-project-marker schedule-project-' + boundary);
                marker.style.left = (offset / columns * 100) + '%';
                marker.style.top = (level * 58 + 6) + 'px';
                marker.title = title;
                marker.setAttribute('role', 'img');
                marker.setAttribute('tabindex', '0');
                markers.set(key, marker);
                lane.append(marker);
            }

            marker.setAttribute('aria-label', marker.title);
        }
    },

    setProjectBoundary(element, day) {
        if (!this.projectFilter || !this.data.projects.length) {
            return;
        }

        const bounds = this.data.projects[0].schedule_boundaries,
            date = day.toISOString().slice(0, 10),
            nextDay = new Date(day.getTime() + 86400000).toISOString().slice(0, 10);

        if (date === bounds.start) {
            element.classList.add('schedule-project-start');
            element.title = this.label('LBL_PROJECT_START') + ': ' + date;
        }

        if (nextDay === bounds.end) {
            element.classList.add('schedule-project-end');
            element.title = [element.title, this.label('LBL_PROJECT_END') + ': ' + date].filter(Boolean).join('\n');
        }
    },

    setOverflowStyle(block, segment, rangeStart, daySize) {
        const task = segment.event,
            length = segment.end - segment.start,
            start = task.project_start ? (new Date(task.project_start + 'T00:00:00Z') - rangeStart) / daySize : segment.start,
            end = task.project_end ? (new Date(task.project_end + 'T00:00:00Z') - rangeStart) / daySize : segment.end,
            before = Math.max(0, Math.min(100, (start - segment.start) / length * 100)),
            after = Math.max(0, Math.min(100, (end - segment.start) / length * 100));

        if (before > 0 || after < 100) {
            block.classList.add('schedule-overflow');
            block.style.background = 'linear-gradient(to right, #fee2e2 0%, #fee2e2 ' + before + '%, #e9f2ff ' + before
                + '%, #e9f2ff ' + after + '%, #fee2e2 ' + after + '%, #fee2e2 100%)';
        }
    }
});
