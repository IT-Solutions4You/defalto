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
 * Refuses a discount whose default percentages are not valid, however it is saved (form, inline edit, import, API).
 */
class Discounts_DefaultDiscount_Handler extends VTEventHandler
{
    /**
     * @param string       $eventName  vtiger.entity.beforesave
     * @param VTEntityData $entityData
     *
     * @return void
     * @throws Exception with a translated message on invalid percentages
     */
    public function handleEvent($eventName, $entityData): void
    {
        if ('Discounts' !== $entityData->getModuleName()) {
            return;
        }

        Discounts_Definition_Model::checkDefaultPercentages(
            $entityData->get(Discounts_Definition_Model::DEFAULT_DISCOUNT_FIELD),
            $entityData->get(Discounts_Definition_Model::DEFAULT_MAX_DISCOUNT_FIELD)
        );
    }
}
