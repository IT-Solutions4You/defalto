# Login History

- `Settings_LoginHistory_List_View` prepares the user selector; `ListView_Model` reads `vtiger_loginhistory` joined to `vtiger_users` by login name, ordered by `login_time DESC`. The optional user filter is passed through `ListAjax`.
- The settings module exposes user name, IP, login/logout times and status. `Record_Model::getDisplayValue()` delegates timestamps to `Vtiger_Datetime_UIType` and renders `---` for absent times or logout while status is Signed in.
- Authentication history writes belong to Users, not this read-only settings screen. Do not infer live-session presence from a historical row or rewrite history as part of documentation/settings changes.
- Validation: review List/ListAjax filtering and paging together. Runtime verification requires an authorized administrator and existing authentication history; read-only documentation checks must not generate login events for another account.
