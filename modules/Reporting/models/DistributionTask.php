<?php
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
