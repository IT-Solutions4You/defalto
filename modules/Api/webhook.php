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
 * Webhook of the payment gateway for card payments from the customer portal, for example
 * https://crm.example.com/modules/Api/webhook.php?gateway=stripe. See Api_PaymentWebhook_Model.
 */
chdir(__DIR__ . '/../../');

include_once 'config.php';
require_once 'vendorCheck.php';
require_once 'vendor/autoload.php';
include_once 'include/Webservices/Relation.php';
include_once 'vtlib/Vtiger/Module.php';
include_once 'includes/main/WebUI.php';

set_exception_handler(static function (Throwable $exception): void {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Error';
    error_log('Api webhook: ' . $exception->getMessage());
});

if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '') || !vtlib_isModuleActive('Api')) {
    http_response_code(404);
    exit;
}

[$status, $message] = (new Api_PaymentWebhook_Model())->process(
    (string)($_GET['gateway'] ?? ''),
    (string)file_get_contents('php://input'),
    (string)($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '')
);
$_REQUEST = $_GET = $_POST = $_FILES = [];

http_response_code($status);
header('Content-Type: text/plain; charset=utf-8');
echo $message;
