{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{assign var=INVITATION_DATA value=$FIELD_MODEL->getUITypeModel()->getInvitationData($RECORD->getId())}
{include file=vtemplate_path('InvitationStatus.tpl', 'Appointments')}
