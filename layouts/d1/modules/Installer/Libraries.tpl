{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
<section aria-labelledby="installerLibrariesHeading">
    <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
        <h4 id="installerLibrariesHeading">{vtranslate('LBL_LIBRARIES', $MODULE)}</h4>
        <a class="btn btn-outline-secondary" href="index.php?module=Installer&amp;view=Libraries">{vtranslate('LBL_CHECK_LIBRARIES', $MODULE)}</a>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead>
                <tr>
                    <th scope="col">{vtranslate('LBL_NAME', $MODULE)}</th>
                    <th scope="col">{vtranslate('LBL_LOCATION', 'Core')}</th>
                    <th scope="col">{vtranslate('LBL_STATUS', 'Core')}</th>
                </tr>
            </thead>
            <tbody>
                {foreach from=$LIBRARIES item=LIBRARY}
                    <tr>
                        <td{if $LIBRARY.installed} class="text-success"{/if}>{$LIBRARY.name|escape:'html'}</td>
                        <td><code{if $LIBRARY.installed} class="text-success"{/if}>{$LIBRARY.directory|escape:'html'}</code></td>
                        <td>
                            {if $LIBRARY.installed}
                                <span class="text-success"><i class="fa fa-check" aria-hidden="true"></i> {vtranslate('LBL_INSTALLED', $MODULE)}</span>
                            {else}
                                <span class="text-danger"><i class="fa fa-times" aria-hidden="true"></i> {vtranslate('LBL_NOT_INSTALLED', $MODULE)}</span>
                            {/if}
                        </td>
                    </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
</section>
