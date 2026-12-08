# My Tags

- `Settings_Tags_ListView_Model::getBasicListQuery()` restricts the settings list to `owner = current user`. `List_View` disables row selection and rejects the legacy vlayout layout.
- `Settings_Tags_Record_Model` supplies row edit/delete actions; deletion routes to `Vtiger_TagCloud_Action` mode `remove`. `EditAjax` prepares editing; tag persistence and record associations remain owned by `Vtiger_Tag_Model` and `Vtiger_TagCloud_Action`.
- Personal settings access and tag ownership are distinct from administrator settings. Never broaden My Tags into an all-owner query or treat tag visibility as permission to view a CRM record.
- Validation: use two authorized users to check owner-scoped lists, edit/delete and record associations. Deleting a tag must not delete its linked CRM records.
