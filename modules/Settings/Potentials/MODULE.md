# Opportunity to Project Mapping

- `Settings_Potentials_Mapping_Model` extends `Settings_Leads_Mapping_Model` and owns `vtiger_convertpotentialmapping` (`potential_field`, `project_field`, `editable`). `MappingDetail`/`MappingEdit` render configuration; `MappingSave`/`MappingDelete` orchestrate model writes.
- Updates and deletion constrain `editable = 1`; protected field names come from mappings with `editable = 0`. Keep inherited field-type and discovery contracts when changing the editor.
- Runtime conversion belongs to Potentials (`ConvertPotential` and its record model); default mappings are registered by `Potentials_Install_Model::updateMapping()`. Configuration is a copy-at-conversion contract, not ongoing synchronization or a content migration.
- Validation: reload mappings after save, preserve protected mappings and check a subsequent authorized conversion. Never create or rewrite customer projects merely to validate documentation.
