<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** Inert compatibility adapter for previously serialized workflow tasks. */
class Reporting_DistributionTask_Model extends VTTask
{
    public $executeImmediately = true;
    public $reportId = '';

    public function getFieldNames()
    {
        return ['reportId'];
    }

    public function doTask($entity)
    {
        // Workflow distribution is retired; calendar plans remain owned by the Reporting cron.
    }
}
