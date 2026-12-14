<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

$languageStrings = [
    'Approvals' => 'Approvazioni',
    'LBL_APPROVALS' => 'Approvazioni',
    'LBL_APPROVALS_DESCRIPTION' => 'Approvazione di preventivi, ordini e fatture prima dell\'invio',
    'LBL_APPROVALS_INTRO' => 'Imposta per ogni modulo quali documenti richiedono un\'approvazione, chi li approva e cosa non è disponibile fino all\'approvazione.',
    'LBL_MODULE' => 'Modulo',
    'LBL_STATUS' => 'Stato',
    'LBL_ACTIVE' => 'Attivo',
    'LBL_INACTIVE' => 'Inattivo',
    'LBL_EDIT' => 'Modifica',
    'LBL_SAVE' => 'Salva',
    'LBL_CANCEL' => 'Annulla',
    'LBL_HOW_IT_WORKS' => 'Come funziona',
    'LBL_HOW_IT_WORKS_1' => 'L\'utente prepara il documento; finché non è approvato, le azioni selezionate per «Non approvato» (ad esempio PDF, e-mail, creazione di un ordine) non sono disponibili.',
    'LBL_HOW_IT_WORKS_2' => 'Quando il documento passa a uno stato che avvia l\'approvazione, viene eseguito il controllo. Se rispetta la regola, il documento viene approvato automaticamente.',
    'LBL_HOW_IT_WORKS_3' => 'Altrimenti viene creata una richiesta di approvazione e gli approvatori ricevono un\'e-mail. La approvano o la rifiutano con il pulsante nel dettaglio del documento.',
    'LBL_HOW_IT_WORKS_4' => 'Una modifica di articoli, prezzi, valuta o partner dopo l\'approvazione la annulla e il documento viene controllato di nuovo.',
    'LBL_SECTION_BASIC' => 'Impostazioni di base',
    'LBL_RULE_ACTIVE' => 'Le approvazioni sono attive per questo modulo',
    'LBL_VALID_FROM' => 'Si applica ai record creati dal',
    'LBL_VALID_FROM_INFO' => 'I record precedenti non vengono controllati, così i documenti già inviati continuano a funzionare.',
    'LBL_APPROVERS' => 'Approvatori',
    'LBL_APPROVERS_INFO' => 'Può approvare uno qualsiasi degli utenti selezionati. Gli amministratori approvano solo se sono selezionati.',
    'LBL_NOTIFY' => 'Invia e-mail su richieste e decisioni',
    'LBL_SECTION_STATUS' => 'Valori di stato',
    'LBL_SECTION_STATUS_INFO' => 'L\'approvazione segue lo stato del record. Un record in uno stato che richiede approvazione e senza un\'approvazione valida viene controllato al salvataggio.',
    'LBL_STATUS_FIELD' => 'Campo stato',
    'LBL_TRIGGER_VALUES' => 'Stato che avvia l\'approvazione',
    'LBL_TRIGGER_VALUES_INFO' => 'Un record approvato automaticamente in questo stato passa allo stato dopo l\'approvazione.',
    'LBL_REQUIRED_VALUES' => 'Altri stati che richiedono approvazione',
    'LBL_REQUIRED_VALUES_INFO' => 'Ad esempio «Inviato», «Accettato». Copre copie, importazioni e cambi di stato diretti. Gli stati di avvio, di attesa e dopo l\'approvazione vengono aggiunti automaticamente.',
    'LBL_PENDING_VALUE' => 'Stato durante l\'attesa',
    'LBL_PENDING_VALUE_INFO' => 'Impostato alla creazione di una richiesta.',
    'LBL_APPROVED_VALUE' => 'Stato dopo l\'approvazione',
    'LBL_APPROVED_VALUE_INFO' => 'Impostato quando la richiesta viene approvata.',
    'LBL_REJECTED_VALUE' => 'Stato dopo il rifiuto',
    'LBL_REJECTED_VALUE_INFO' => 'Impostato quando la richiesta viene rifiutata o ritirata; il record torna in preparazione. Obbligatorio.',
    'LBL_KEEP_STATUS' => 'Mantieni lo stato',
    'LBL_SECTION_CHECK' => 'Quando serve un\'approvazione',
    'LBL_CHECK' => 'Controllo',
    'LBL_CHECK_INFO' => 'Se non serve un\'approvazione, il record viene approvato automaticamente.',
    'LBL_CHECK_ALWAYS' => 'Sempre',
    'LBL_CHECK_ITEM_DISCOUNT' => 'Sconto articolo oltre il limite',
    'LBL_ITEM_DISCOUNT_INFO' => 'Lo sconto di un articolo viene confrontato con il prezzo di listino del prodotto; include un prezzo unitario ridotto e lo sconto complessivo.',
    'LBL_ITEM_DISCOUNT_LIMITS_INFO' => 'Il limite di un articolo è lo sconto massimo (% max.) della sua cella nella matrice degli sconti; un\'eccezione o una promozione con uno sconto più alto lo aumenta. Un articolo senza massimo e senza eccezione non viene controllato e i documenti dei moduli senza sconti automatici non vengono controllati affatto.',
    'LBL_DISCOUNT_MATRIX_LINK' => 'Imposta i limiti nella matrice degli sconti',
    'LBL_ZERO_PRICE_INFO' => 'I prodotti senza prezzo di listino (prezzo su richiesta) non vengono mai controllati.',
    'LBL_SECTION_RESTRICTIONS' => 'Non disponibile nelle fasi di approvazione',
    'LBL_SECTION_RESTRICTIONS_INFO' => 'Le azioni selezionate non sono disponibili per nessuno (amministratori compresi) nella fase. Le restrizioni sono mostrate nel dettaglio del record.',
    'LBL_ACTION' => 'Azione',
    'LBL_ERROR_STATUS_FIELD' => 'Seleziona il campo stato.',
    'LBL_ERROR_REJECTED_VALUE' => 'Seleziona lo stato dopo il rifiuto; non deve richiedere approvazione.',
    'LBL_INITIAL_VALUE' => 'Stato dei nuovi record e delle copie',
    'LBL_INITIAL_VALUE_INFO' => 'Un nuovo record e una copia iniziano in questo stato; alla creazione non viene offerto né salvato un altro stato.',
    'LBL_ANY_STATUS' => 'Qualsiasi stato',
    'LBL_CONVERT_VALUES' => 'Creare un altro documento solo nello stato',
    'LBL_CONVERT_VALUES_INFO' => 'Un record approvato può essere convertito in un altro documento (es. un ordine) solo in questi stati. Vuoto = subito dopo l\'approvazione.',
    'LBL_SYSTEM_VALUES_INFO' => 'Lo stato in attesa e lo stato dopo l\'approvazione sono impostati dal processo di approvazione; gli utenti non possono sceglierli. Gli stati che richiedono un\'approvazione possono essere impostati solo quando il documento ha prodotti.',
    'LBL_ERROR_INITIAL_VALUE' => 'Lo stato dei nuovi record non deve richiedere un\'approvazione.',
    'LBL_ERROR_APPROVERS' => 'Seleziona almeno un approvatore.',
];

$jsLanguageStrings = [];
