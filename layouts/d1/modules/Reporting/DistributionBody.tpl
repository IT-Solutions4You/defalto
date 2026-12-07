{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}

<h3>{$RECORD->getName()|escape}</h3>
<table border="1" cellpadding="6" cellspacing="0">
    {foreach $EMAIL_TABLE as $row}<tr>
        {foreach $row as $cell}<td>{$cell|escape}</td>{/foreach}
    </tr>{/foreach}
</table>
