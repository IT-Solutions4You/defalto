{**
 * This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.
 * Copyright (c) IT-Solutions4You s.r.o.
 * Licensed under the GNU AGPL v3 License. See LICENSE-AGPLv3.txt.
 *}
<div class="input-group w-auto">
    <span class="input-group-text text-secondary"><i class="fa-regular fa-calendar" aria-hidden="true"></i></span>
    <select class="form-select project-chart-scale" aria-label="{vtranslate('LBL_CHART_PERIOD', 'Project')|escape:'html'}">
        <option value="day">{vtranslate('LBL_DAY_SCALE', 'Project')}</option>
        <option value="week" selected>{vtranslate('LBL_WEEK_SCALE', 'Project')}</option>
        <option value="month">{vtranslate('LBL_MONTH_SCALE', 'Project')}</option>
    </select>
</div>
