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
    'Approvals' => 'Jóváhagyás',
    'LBL_APPROVALS' => 'Jóváhagyás',
    'LBL_APPROVALS_DESCRIPTION' => 'Árajánlatok, megrendelések és számlák jóváhagyása küldés előtt',
    'LBL_APPROVALS_INTRO' => 'Állítsa be modulonként, mely bizonylatok igényelnek jóváhagyást, ki hagyja jóvá őket, és mi nem érhető el a jóváhagyásig.',
    'LBL_MODULE' => 'Modul',
    'LBL_STATUS' => 'Állapot',
    'LBL_ACTIVE' => 'Aktív',
    'LBL_INACTIVE' => 'Inaktív',
    'LBL_EDIT' => 'Szerkesztés',
    'LBL_SAVE' => 'Mentés',
    'LBL_CANCEL' => 'Mégse',
    'LBL_HOW_IT_WORKS' => 'Hogyan működik',
    'LBL_HOW_IT_WORKS_1' => 'A felhasználó előkészíti a bizonylatot; amíg nincs jóváhagyva, a „Nincs jóváhagyva” fázishoz kiválasztott műveletek (például PDF, e-mail, megrendelés létrehozása) nem érhetők el.',
    'LBL_HOW_IT_WORKS_2' => 'Amikor a bizonylat olyan állapotba kerül, amely elindítja a jóváhagyást, lefut az ellenőrzés. Ha megfelel a szabálynak, a bizonylat automatikusan jóváhagyásra kerül.',
    'LBL_HOW_IT_WORKS_3' => 'Ellenkező esetben jóváhagyási kérelem jön létre, és a jóváhagyók e-mailt kapnak. A bizonylat részleteiben található gombbal hagyják jóvá vagy utasítják el.',
    'LBL_HOW_IT_WORKS_4' => 'A tételek, árak, pénznem vagy partner módosítása a jóváhagyás után érvényteleníti azt, és a bizonylat újra ellenőrzésre kerül.',
    'LBL_SECTION_BASIC' => 'Alapbeállítások',
    'LBL_RULE_ACTIVE' => 'A jóváhagyás aktív ennél a modulnál',
    'LBL_VALID_FROM' => 'Érvényes az ekkortól létrehozott rekordokra',
    'LBL_VALID_FROM_INFO' => 'A régebbi rekordok nincsenek ellenőrizve, így a már elküldött bizonylatok a megszokott módon működnek.',
    'LBL_APPROVERS' => 'Jóváhagyók',
    'LBL_APPROVERS_INFO' => 'A kiválasztott felhasználók bármelyike jóváhagyhat. Az adminisztrátorok csak akkor hagynak jóvá, ha ki vannak választva.',
    'LBL_NOTIFY' => 'E-mailek küldése a kérelmekről és döntésekről',
    'LBL_SECTION_STATUS' => 'Állapotértékek',
    'LBL_SECTION_STATUS_INFO' => 'A jóváhagyás a rekord állapotát követi. A jóváhagyást igénylő állapotban lévő, érvényes jóváhagyás nélküli rekord mentéskor ellenőrzésre kerül.',
    'LBL_STATUS_FIELD' => 'Állapotmező',
    'LBL_TRIGGER_VALUES' => 'A jóváhagyást elindító állapot',
    'LBL_TRIGGER_VALUES_INFO' => 'Az ebben az állapotban automatikusan jóváhagyott rekord a jóváhagyás utáni állapotba kerül.',
    'LBL_REQUIRED_VALUES' => 'További jóváhagyást igénylő állapotok',
    'LBL_REQUIRED_VALUES_INFO' => 'Például „Elküldve”, „Elfogadva”. Lefedi a másolatokat, az importot és a közvetlen állapotváltoztatást. Az indító, a várakozási és a jóváhagyás utáni állapot automatikusan hozzáadódik.',
    'LBL_PENDING_VALUE' => 'Állapot várakozás közben',
    'LBL_PENDING_VALUE_INFO' => 'Kérelem létrehozásakor kerül beállításra.',
    'LBL_APPROVED_VALUE' => 'Állapot jóváhagyás után',
    'LBL_APPROVED_VALUE_INFO' => 'A kérelem jóváhagyásakor kerül beállításra.',
    'LBL_REJECTED_VALUE' => 'Állapot elutasítás után',
    'LBL_REJECTED_VALUE_INFO' => 'A kérelem elutasításakor vagy visszavonásakor kerül beállításra; a rekord visszakerül előkészítésbe. Kötelező.',
    'LBL_KEEP_STATUS' => 'Állapot megtartása',
    'LBL_SECTION_CHECK' => 'Mikor szükséges jóváhagyás',
    'LBL_CHECK' => 'Ellenőrzés',
    'LBL_CHECK_INFO' => 'Ha nincs szükség jóváhagyásra, a rekord automatikusan jóváhagyásra kerül.',
    'LBL_CHECK_ALWAYS' => 'Mindig',
    'LBL_CHECK_ITEM_DISCOUNT' => 'Limit feletti tételkedvezmény',
    'LBL_ITEM_DISCOUNT_INFO' => 'A tétel kedvezményét a termék árlistaárával hasonlítjuk össze; ebbe beleszámít a csökkentett egységár és a teljes kedvezmény is.',
    'LBL_ITEM_DISCOUNT_LIMITS_INFO' => 'A tétel limitje a kedvezménymátrix cellájának maximális kedvezménye (max. %); egy magasabb kedvezményű kivétel vagy akció megemeli. A maximum és kivétel nélküli tétel nincs ellenőrizve, az automatikus kedvezmények nélküli modulok bizonylatai pedig egyáltalán nincsenek ellenőrizve.',
    'LBL_DISCOUNT_MATRIX_LINK' => 'Limitek beállítása a kedvezménymátrixban',
    'LBL_ZERO_PRICE_INFO' => 'Az árlistaár nélküli termékek (ár kérésre) soha nincsenek ellenőrizve.',
    'LBL_SECTION_RESTRICTIONS' => 'Nem érhető el a jóváhagyási fázisokban',
    'LBL_SECTION_RESTRICTIONS_INFO' => 'A bejelölt műveletek az adott fázisban senki számára (az adminisztrátorokat is beleértve) nem érhetők el. A korlátozások a rekord részleteiben jelennek meg.',
    'LBL_ACTION' => 'Művelet',
    'LBL_ERROR_STATUS_FIELD' => 'Válassza ki az állapotmezőt.',
    'LBL_ERROR_REJECTED_VALUE' => 'Válassza ki az elutasítás utáni állapotot; ez nem igényelhet jóváhagyást.',
    'LBL_INITIAL_VALUE' => 'Új rekord és másolat állapota',
    'LBL_INITIAL_VALUE_INFO' => 'Az új rekord és a másolat ebben az állapotban kezdődik; létrehozáskor más állapot nem választható és nem menthető.',
    'LBL_ANY_STATUS' => 'Bármely állapot',
    'LBL_CONVERT_VALUES' => 'Másik bizonylat létrehozása csak ebben az állapotban',
    'LBL_CONVERT_VALUES_INFO' => 'Jóváhagyott rekord csak ezekben az állapotokban alakítható át másik bizonylattá (pl. rendeléssé). Üres = rögtön a jóváhagyás után.',
    'LBL_SYSTEM_VALUES_INFO' => 'A várakozási és a jóváhagyás utáni állapotot a jóváhagyási folyamat állítja be, a felhasználók nem választhatják ki. A jóváhagyást igénylő állapotok csak akkor állíthatók be, ha a bizonylatnak vannak termékei.',
    'LBL_ERROR_INITIAL_VALUE' => 'Az új rekord állapota nem igényelhet jóváhagyást.',
    'LBL_ERROR_APPROVERS' => 'Válasszon ki legalább egy jóváhagyót.',
];

$jsLanguageStrings = [];
