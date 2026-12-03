<?php
// Invoked by the existing Core cron runner, with the normal application bootstrap.
Reporting_Distribution_Model::getInstance()->processPending();
