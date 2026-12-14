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
    'Approvals' => 'Schvaľovanie',
    'LBL_APPROVALS' => 'Schvaľovanie',
    'LBL_APPROVALS_DESCRIPTION' => 'Schvaľovanie ponúk, objednávok a faktúr pred odoslaním',
    'LBL_APPROVALS_INTRO' => 'Pre každý modul nastavte, ktoré doklady vyžadujú schválenie, kto ich schvaľuje a čo nie je dostupné do schválenia.',
    'LBL_MODULE' => 'Modul',
    'LBL_STATUS' => 'Stav',
    'LBL_ACTIVE' => 'Aktívne',
    'LBL_INACTIVE' => 'Neaktívne',
    'LBL_EDIT' => 'Upraviť',
    'LBL_SAVE' => 'Uložiť',
    'LBL_CANCEL' => 'Zrušiť',
    'LBL_HOW_IT_WORKS' => 'Ako to funguje',
    'LBL_HOW_IT_WORKS_1' => 'Používateľ pripravuje doklad; kým nie je schválený, akcie vybrané pre fázu „Neschválená“ (napr. PDF, e-mail, vytvorenie objednávky) nie sú dostupné.',
    'LBL_HOW_IT_WORKS_2' => 'Keď doklad prejde do stavu, ktorý spúšťa schvaľovanie, spustí sa kontrola. Ak spĺňa pravidlo, schváli sa automaticky.',
    'LBL_HOW_IT_WORKS_3' => 'Inak vznikne žiadosť o schválenie a schvaľovatelia dostanú e-mail. Schvália ju alebo zamietnu tlačidlom v detaile dokladu.',
    'LBL_HOW_IT_WORKS_4' => 'Zmena položiek, cien, meny alebo partnera po schválení schválenie zruší a doklad sa skontroluje znova.',
    'LBL_SECTION_BASIC' => 'Základné nastavenie',
    'LBL_RULE_ACTIVE' => 'Schvaľovanie je pre tento modul zapnuté',
    'LBL_VALID_FROM' => 'Platí pre záznamy vytvorené od',
    'LBL_VALID_FROM_INFO' => 'Staršie záznamy sa nekontrolujú, takže už odoslané doklady fungujú ako doteraz.',
    'LBL_APPROVERS' => 'Schvaľovatelia',
    'LBL_APPROVERS_INFO' => 'Schváliť môže ktorýkoľvek z vybraných používateľov. Administrátor schvaľuje, len ak je medzi vybranými.',
    'LBL_NOTIFY' => 'Posielať e-maily o žiadostiach a rozhodnutiach',
    'LBL_SECTION_STATUS' => 'Stavy',
    'LBL_SECTION_STATUS_INFO' => 'Schvaľovanie sa riadi stavom záznamu. Záznam v stave, ktorý vyžaduje schválenie, a bez platného schválenia sa pri uložení skontroluje.',
    'LBL_STATUS_FIELD' => 'Pole stavu',
    'LBL_TRIGGER_VALUES' => 'Stav, ktorý spúšťa schvaľovanie',
    'LBL_TRIGGER_VALUES_INFO' => 'Záznam schválený automaticky v tomto stave prejde do stavu po schválení.',
    'LBL_REQUIRED_VALUES' => 'Ďalšie stavy, ktoré vyžadujú schválenie',
    'LBL_REQUIRED_VALUES_INFO' => 'Napr. „Odoslaná“, „Prijatá“. Pokryje kópie, import a priamu zmenu stavu. Spúšťací stav, stav pri čakaní a po schválení sa pridajú automaticky.',
    'LBL_PENDING_VALUE' => 'Stav pri čakaní',
    'LBL_PENDING_VALUE_INFO' => 'Nastaví sa pri vytvorení žiadosti.',
    'LBL_APPROVED_VALUE' => 'Stav po schválení',
    'LBL_APPROVED_VALUE_INFO' => 'Nastaví sa po schválení žiadosti.',
    'LBL_REJECTED_VALUE' => 'Stav po zamietnutí',
    'LBL_REJECTED_VALUE_INFO' => 'Nastaví sa po zamietnutí alebo stiahnutí žiadosti; záznam sa vráti do prípravy. Povinné.',
    'LBL_KEEP_STATUS' => 'Ponechať stav',
    'LBL_SECTION_CHECK' => 'Kedy treba schválenie',
    'LBL_CHECK' => 'Kontrola',
    'LBL_CHECK_INFO' => 'Ak schválenie nie je potrebné, záznam sa schváli automaticky.',
    'LBL_CHECK_ALWAYS' => 'Vždy',
    'LBL_CHECK_ITEM_DISCOUNT' => 'Zľava položky nad limit',
    'LBL_ITEM_DISCOUNT_INFO' => 'Zľava položky sa porovnáva s cenníkovou cenou produktu; zahŕňa zníženú jednotkovú cenu aj celkovú zľavu.',
    'LBL_ITEM_DISCOUNT_LIMITS_INFO' => 'Limit položky je maximálna zľava (max. %) jej bunky v matici zliav; výnimka alebo akcia s vyššou zľavou ho zvyšuje. Položka bez maxima a bez výnimky sa nekontroluje a doklady modulov bez automatických zliav sa nekontrolujú vôbec.',
    'LBL_DISCOUNT_MATRIX_LINK' => 'Nastaviť limity v matici zliav',
    'LBL_ZERO_PRICE_INFO' => 'Produkty bez cenníkovej ceny (cena na dopyt) sa nekontrolujú nikdy.',
    'LBL_SECTION_RESTRICTIONS' => 'Nedostupné vo fázach schvaľovania',
    'LBL_SECTION_RESTRICTIONS_INFO' => 'Označené akcie nie sú vo fáze dostupné nikomu (ani administrátorovi). Obmedzenia sa zobrazujú v detaile záznamu.',
    'LBL_ACTION' => 'Akcia',
    'LBL_ERROR_STATUS_FIELD' => 'Vyberte pole stavu.',
    'LBL_ERROR_REJECTED_VALUE' => 'Vyberte stav po zamietnutí; nesmie vyžadovať schválenie.',
    'LBL_INITIAL_VALUE' => 'Stav nového záznamu a kópie',
    'LBL_INITIAL_VALUE_INFO' => 'Nový záznam aj kópia začne v tomto stave; iný stav sa pri vytvorení neponúkne ani neuloží.',
    'LBL_ANY_STATUS' => 'Ľubovoľný stav',
    'LBL_CONVERT_VALUES' => 'Vytvorenie ďalšieho dokladu až v stave',
    'LBL_CONVERT_VALUES_INFO' => 'Schválený záznam sa dá previesť na iný doklad (napr. objednávku) len v týchto stavoch. Prázdne = hneď po schválení.',
    'LBL_SYSTEM_VALUES_INFO' => 'Stav pri čakaní a stav po schválení nastavuje schvaľovanie, používatelia ich ručne vybrať nemôžu. Stavy vyžadujúce schválenie sa dajú nastaviť, až keď má doklad produkty.',
    'LBL_ERROR_INITIAL_VALUE' => 'Stav nového záznamu nesmie vyžadovať schválenie.',
    'LBL_ERROR_APPROVERS' => 'Vyberte aspoň jedného schvaľovateľa.',
];

$jsLanguageStrings = [];
