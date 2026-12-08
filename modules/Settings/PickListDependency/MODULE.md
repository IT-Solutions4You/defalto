# Picklist Dependency

- The Settings views/actions own dependency configuration. `AddDependency` gets available fields from `Settings_PickListDependency_Module_Model`; `Record_Model` resolves source/target values and delegates mapping reads/writes to `Vtiger_DependencyPicklist`.
- The dependency identity is source module plus source/target field names, not an ordinary entity record ID. `SaveAjax` accepts the mapping and validates write access; `DeleteAjax` removes the selected dependency.
- Runtime field-choice filtering is shared Vtiger behavior. Dependency mappings do not replace role-based picklist permissions or create new values. Translated display labels must remain separate from stored value identifiers.
- Validation: check the editor, saved mapping reload, dependent record-form options and delete behavior together, including values excluded by the current role. Do not claim that a mapping rewrites existing record values.
