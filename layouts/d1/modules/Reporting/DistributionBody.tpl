<h3>{$RECORD->getName()|escape}</h3>
<table border="1" cellpadding="6" cellspacing="0">
    {foreach $EMAIL_TABLE as $row}<tr>
        {foreach $row as $cell}<td>{$cell|escape}</td>{/foreach}
    </tr>{/foreach}
</table>
