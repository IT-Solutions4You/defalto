{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
	<div class="table-actions text-secondary">
		<div class="more dropdown action">
			<div class="btn text-secondary" href="javascript:;" data-bs-toggle="dropdown">
				<i title="{vtranslate("LBL_MORE_OPTIONS",$MODULE)}" class="fa fa-ellipsis-v icon"></i>
			</div>
			<ul class="dropdown-menu">
				{include file="DropdownLinks.tpl"|vtemplate_path:'Core' LINKS=$LISTVIEW_RECORD_ACTION_LINKS[$LISTVIEW_ENTRY->getId()]}
			</ul>
		</div>
	</div>
{/strip}
