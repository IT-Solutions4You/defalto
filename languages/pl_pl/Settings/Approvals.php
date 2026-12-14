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
    'Approvals' => 'Akceptacje',
    'LBL_APPROVALS' => 'Akceptacje',
    'LBL_APPROVALS_DESCRIPTION' => 'Akceptacja ofert, zamówień i faktur przed wysłaniem',
    'LBL_APPROVALS_INTRO' => 'Ustaw dla każdego modułu, które dokumenty wymagają akceptacji, kto je akceptuje i co jest niedostępne do czasu akceptacji.',
    'LBL_MODULE' => 'Moduł',
    'LBL_STATUS' => 'Status',
    'LBL_ACTIVE' => 'Aktywne',
    'LBL_INACTIVE' => 'Nieaktywne',
    'LBL_EDIT' => 'Edytuj',
    'LBL_SAVE' => 'Zapisz',
    'LBL_CANCEL' => 'Anuluj',
    'LBL_HOW_IT_WORKS' => 'Jak to działa',
    'LBL_HOW_IT_WORKS_1' => 'Użytkownik przygotowuje dokument; dopóki nie zostanie zaakceptowany, akcje wybrane dla fazy „Niezaakceptowane” (np. PDF, e-mail, utworzenie zamówienia) są niedostępne.',
    'LBL_HOW_IT_WORKS_2' => 'Gdy dokument przejdzie do statusu rozpoczynającego akceptację, uruchamiana jest kontrola. Jeśli mieści się w regule, dokument zostaje zaakceptowany automatycznie.',
    'LBL_HOW_IT_WORKS_3' => 'W przeciwnym razie tworzony jest wniosek o akceptację, a akceptujący otrzymują e-mail. Akceptują go lub odrzucają przyciskiem w szczegółach dokumentu.',
    'LBL_HOW_IT_WORKS_4' => 'Zmiana pozycji, cen, waluty lub kontrahenta po akceptacji anuluje ją, a dokument jest sprawdzany ponownie.',
    'LBL_SECTION_BASIC' => 'Ustawienia podstawowe',
    'LBL_RULE_ACTIVE' => 'Akceptacja jest włączona dla tego modułu',
    'LBL_VALID_FROM' => 'Dotyczy rekordów utworzonych od',
    'LBL_VALID_FROM_INFO' => 'Starsze rekordy nie są sprawdzane, więc już wysłane dokumenty działają jak dotąd.',
    'LBL_APPROVERS' => 'Akceptujący',
    'LBL_APPROVERS_INFO' => 'Zaakceptować może dowolny z wybranych użytkowników. Administratorzy akceptują tylko wtedy, gdy zostali wybrani.',
    'LBL_NOTIFY' => 'Wysyłaj e-maile o wnioskach i decyzjach',
    'LBL_SECTION_STATUS' => 'Statusy',
    'LBL_SECTION_STATUS_INFO' => 'Akceptacja zależy od statusu rekordu. Rekord w statusie wymagającym akceptacji i bez ważnej akceptacji jest sprawdzany przy zapisie.',
    'LBL_STATUS_FIELD' => 'Pole statusu',
    'LBL_TRIGGER_VALUES' => 'Status rozpoczynający akceptację',
    'LBL_TRIGGER_VALUES_INFO' => 'Rekord zaakceptowany automatycznie w tym statusie przechodzi do statusu po akceptacji.',
    'LBL_REQUIRED_VALUES' => 'Inne statusy wymagające akceptacji',
    'LBL_REQUIRED_VALUES_INFO' => 'Np. „Wysłana”, „Przyjęta”. Obejmuje kopie, importy i bezpośrednie zmiany statusu. Status rozpoczynający, status oczekiwania i status po akceptacji są dodawane automatycznie.',
    'LBL_PENDING_VALUE' => 'Status podczas oczekiwania',
    'LBL_PENDING_VALUE_INFO' => 'Ustawiany przy utworzeniu wniosku.',
    'LBL_APPROVED_VALUE' => 'Status po akceptacji',
    'LBL_APPROVED_VALUE_INFO' => 'Ustawiany po zaakceptowaniu wniosku.',
    'LBL_REJECTED_VALUE' => 'Status po odrzuceniu',
    'LBL_REJECTED_VALUE_INFO' => 'Ustawiany po odrzuceniu lub wycofaniu wniosku; rekord wraca do przygotowania. Wymagane.',
    'LBL_KEEP_STATUS' => 'Zachowaj status',
    'LBL_SECTION_CHECK' => 'Kiedy potrzebna jest akceptacja',
    'LBL_CHECK' => 'Kontrola',
    'LBL_CHECK_INFO' => 'Jeśli akceptacja nie jest potrzebna, rekord zostaje zaakceptowany automatycznie.',
    'LBL_CHECK_ALWAYS' => 'Zawsze',
    'LBL_CHECK_ITEM_DISCOUNT' => 'Rabat pozycji powyżej limitu',
    'LBL_ITEM_DISCOUNT_INFO' => 'Rabat pozycji jest porównywany z ceną cennikową produktu; obejmuje obniżoną cenę jednostkową i rabat całkowity.',
    'LBL_ITEM_DISCOUNT_LIMITS_INFO' => 'Limit pozycji to maksymalny rabat (maks. %) jej komórki w macierzy rabatów; wyjątek lub promocja z wyższym rabatem go podnosi. Pozycja bez maksimum i bez wyjątku nie jest sprawdzana, a dokumenty modułów bez rabatów automatycznych nie są sprawdzane wcale.',
    'LBL_DISCOUNT_MATRIX_LINK' => 'Ustaw limity w macierzy rabatów',
    'LBL_ZERO_PRICE_INFO' => 'Produkty bez ceny cennikowej (cena na zapytanie) nigdy nie są sprawdzane.',
    'LBL_SECTION_RESTRICTIONS' => 'Niedostępne w fazach akceptacji',
    'LBL_SECTION_RESTRICTIONS_INFO' => 'Zaznaczone akcje są w danej fazie niedostępne dla wszystkich (także dla administratorów). Ograniczenia są wyświetlane w szczegółach rekordu.',
    'LBL_ACTION' => 'Akcja',
    'LBL_ERROR_STATUS_FIELD' => 'Wybierz pole statusu.',
    'LBL_ERROR_REJECTED_VALUE' => 'Wybierz status po odrzuceniu; nie może wymagać akceptacji.',
    'LBL_INITIAL_VALUE' => 'Status nowego rekordu i kopii',
    'LBL_INITIAL_VALUE_INFO' => 'Nowy rekord i kopia zaczynają w tym statusie; przy tworzeniu inny status nie jest oferowany ani zapisywany.',
    'LBL_ANY_STATUS' => 'Dowolny status',
    'LBL_CONVERT_VALUES' => 'Tworzenie kolejnego dokumentu dopiero w statusie',
    'LBL_CONVERT_VALUES_INFO' => 'Zaakceptowany rekord można przekształcić w inny dokument (np. zamówienie) tylko w tych statusach. Puste = od razu po akceptacji.',
    'LBL_SYSTEM_VALUES_INFO' => 'Status oczekiwania i status po akceptacji ustawia proces akceptacji; użytkownicy nie mogą ich wybrać. Statusy wymagające akceptacji można ustawić dopiero, gdy dokument ma produkty.',
    'LBL_ERROR_INITIAL_VALUE' => 'Status nowego rekordu nie może wymagać akceptacji.',
    'LBL_ERROR_APPROVERS' => 'Wybierz co najmniej jedną osobę akceptującą.',
];

$jsLanguageStrings = [];
