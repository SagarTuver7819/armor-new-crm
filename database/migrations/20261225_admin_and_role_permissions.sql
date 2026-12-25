-- One Admin account: rename the old 'superadmin' type.
UPDATE users SET user_type = 'admin' WHERE user_type = 'superadmin';

-- Remove duplicate rows (keep the latest), then allow one row per role + module.
DELETE old_row FROM role_permissions AS old_row
INNER JOIN role_permissions AS new_row
    ON new_row.role_id = old_row.role_id
   AND new_row.module_id = old_row.module_id
   AND new_row.id > old_row.id;

ALTER TABLE role_permissions
    ADD UNIQUE KEY uq_role_module (role_id, module_id);
