<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Settings_InventoryItem_FieldsSave_Action extends Settings_Vtiger_Index_Action
{
    public function process(Vtiger_Request $request): void
    {
        // The simplified product block has fixed columns, the fields cannot be changed while it is on
        if (InventoryItem_Module_Model::isSimplifiedBlock()) {
            header('Location: index.php?module=InventoryItem&parent=Settings&view=Index');

            return;
        }

        $db = PearDatabase::getInstance();
        $selectedFields = array_values(array_filter((array)$request->get('columnslist'), static function ($fieldName) {
            return !in_array($fieldName, InventoryItem_Field_Model::preventDisplay, true);
        }));
        $db->pquery('REPLACE INTO df_inventoryitemcolumns (tabid, columnslist) VALUES (?,?)', [$request->get('selectedModule'), implode(',', $selectedFields)]);
        $link = 'index.php?module=InventoryItem&parent=Settings&view=Index';

        if ($request->get('selectedModule')) {
            $link .= '&selectedModule=' . $request->get('selectedModule');
        }

        header('Location: ' . $link);
    }
}