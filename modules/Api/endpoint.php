<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * Entry point of the Defalto API (customer portal and other clients). See modules/Api/MODULE.md.
 * It loads the configuration and the autoloader but not the web UI, CSRF protection or the CRM session.
 */
chdir(__DIR__ . '/../../');

include_once 'config.php';
require_once 'vendorCheck.php';
require_once 'vendor/autoload.php';
include_once 'include/Webservices/Relation.php';
include_once 'vtlib/Vtiger/Module.php';
include_once 'includes/main/WebUI.php';

$apiServer = new Api_Server_Model();
set_exception_handler([$apiServer, 'handleException']);

if (!vtlib_isModuleActive('Api')) {
    throw new Exception('The API is disabled', Core_OperationError_Helper::ACCESS_DENIED);
}

$apiRequest = Api_Request_Model::getInstance(
    new Vtiger_Request($_REQUEST, $_REQUEST),
    $_SERVER,
    function_exists('getallheaders') ? (array)getallheaders() : [],
    (string)file_get_contents('php://input'),
    $_FILES
);

// Operations get the client data only through Api_Request_Model. Legacy CRM code that runs during a save or
// a PDF export (CRMEntity::saveentity with createmode/return_module/return_id, module save handlers storing
// $_FILES, PDFMaker setdebug) reads the request superglobals directly, so a client must never reach it.
$_REQUEST = $_GET = $_POST = $_FILES = [];

$apiServer->process($apiRequest)->send();
$apiServer->runAfterResponseTasks();
