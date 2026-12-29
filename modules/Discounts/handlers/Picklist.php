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
 * Keeps the definitions of the discounts in step with the category picklists of products and services.
 */
class Discounts_Picklist_Handler extends VTEventHandler
{
    /**
     * @param string $eventName  vtiger.picklist.afterrename or vtiger.picklist.afterdelete
     * @param array  $entityData fieldname, module and oldvalue + newvalue, or valuetodelete (list)
     *
     * @return void
     * @throws Exception
     */
    public function handleEvent($eventName, $entityData): void
    {
        $itemModule = array_search($entityData['fieldname'] ?? '', Discounts_Definition_Model::CATEGORY_FIELDS, true);

        if (false === $itemModule) {
            return;
        }

        $definition = Discounts_Definition_Model::getInstance();

        if ('vtiger.picklist.afterrename' === $eventName) {
            $definition->updateCategory($itemModule, decode_html((string)$entityData['oldvalue']), decode_html((string)$entityData['newvalue']));
        } elseif ('vtiger.picklist.afterdelete' === $eventName) {
            $definition->deleteCategories($itemModule, array_map(static fn($value) => decode_html((string)$value), (array)$entityData['valuetodelete']));
        }
    }
}
