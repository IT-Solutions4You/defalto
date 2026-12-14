# Groups settings

- `Settings_Groups_DeleteAjax_View` prepares the group and available ownership-transfer targets for `layouts/d1/modules/Settings/Groups/DeleteTransferForm.tpl`. The Settings Vtiger list controller opens this dialog.
- Keep the shared `ModalHeader.tpl` inside `.modal-content` alongside the transfer form so the header receives the standard modal background, layout and border.
- Group deletion transfers workflow owners through `vtws_transferOwnershipForWorkflowTasks()`, which delegates to `Settings_Workflows_TaskRecord_Model::updateTaskOwners()` and the registered task loader.
- `Settings_Groups_DeleteAjax_Action` must reject a missing source group before resolving the replacement owner or emitting success, including repeated deletion requests. Retain the inherited administrator permission check and write-access/CSRF validation.
- Validate by opening group deletion from Settings > User Management > Groups, checking the title and close button, and cancelling. Header-only verification must not submit the deletion form.
