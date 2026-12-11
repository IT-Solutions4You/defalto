<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

Api_Token_Model::getInstance()->deleteExpiredTokens();
Api_LoginAttempt_Model::getInstance()->deleteOldAttempts();
Api_Log_Model::getInstance()->deleteOldEntries();
Api_PasswordReset_Model::getInstance()->deleteExpiredCodes();
Api_PaymentSession_Model::getInstance()->deleteOldSessions();
Api_PaymentSubscription_Model::getInstance()->deleteOldSubscriptions();
