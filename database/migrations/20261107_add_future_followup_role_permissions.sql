INSERT INTO role_permissions (
    role_id, module_id, views, adds, updates, deletes, print, excel,
    created_by, updated_by, created_at, updated_at
)
SELECT
    today_permissions.role_id,
    future_module.id,
    today_permissions.views,
    today_permissions.adds,
    today_permissions.updates,
    today_permissions.deletes,
    today_permissions.print,
    today_permissions.excel,
    today_permissions.created_by,
    today_permissions.updated_by,
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
FROM role_permissions AS today_permissions
INNER JOIN module AS today_module
    ON today_module.id = today_permissions.module_id
INNER JOIN module AS future_module
    ON future_module.route = 'future-followup'
WHERE today_module.route = 'todays-followup'
  AND NOT EXISTS (
      SELECT 1
      FROM role_permissions AS existing_permissions
      WHERE existing_permissions.role_id = today_permissions.role_id
        AND existing_permissions.module_id = future_module.id
  );
