{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
<!doctype html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{$LABELS.title|escape}</title>
    <link rel="stylesheet" href="{vresource_url('vendor/twbs/bootstrap/dist/css/bootstrap.min.css')}">
    <link rel="stylesheet" href="{vresource_url('layouts/d1/skins/base/style.css')}">
</head>
<body class="bg-body-tertiary"><main class="container py-4 py-sm-5"><div class="row justify-content-center"><div class="col-12 col-sm-10 col-md-8 col-lg-6"><section class="card shadow-sm"><div class="card-body p-3 p-sm-4">
    <h1 class="h4 mb-3">{$LABELS.title|escape}</h1>
    {if !$IS_VALID}
        <p class="alert alert-warning mb-0" role="alert">{$LABELS.invalid|escape}</p>
    {elseif $IS_ORGANIZER}
        <p class="alert alert-info mb-0">{$LABELS.organizer|escape}</p>
    {elseif $IS_SAVED}
        <p class="alert alert-success mb-0" role="status">{$LABELS.thanks|escape}</p>
    {else}
        <form method="post" action="shorturl.php">
            <input type="hidden" name="id" value="{$URL_ID|escape}">
            <input type="hidden" name="token" value="{$TOKEN|escape}">
            <input type="hidden" name="answer" value="{$ANSWER|escape}">
            {if $IS_PROPOSAL}
                <label class="form-label" for="proposal">{$LABELS.proposal|escape}</label>
                <textarea class="form-control mb-3" id="proposal" name="proposal" maxlength="1000" required rows="5">{$PROPOSAL|escape}</textarea>
                {if $PROPOSAL_INVALID}<p class="alert alert-danger" role="alert">{$LABELS.proposalInvalid|escape}</p>{/if}
                <p class="mb-0"><button class="btn btn-primary" type="submit">{$LABELS.confirm|escape}</button></p>
            {else}
                <p class="mb-0"><button class="btn btn-primary" type="submit">{$LABELS.confirm|escape}: {$LABELS[$ANSWER]|escape}</button></p>
            {/if}
        </form>
    {/if}
</div></section></div></div></main></body></html>
