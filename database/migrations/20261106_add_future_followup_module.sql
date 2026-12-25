INSERT INTO module (
    parent_id, name, slug, icon, route, order_by, status,
    created_by, updated_by, created_at, updated_at
)
SELECT
    hr.id, 'Future Follow-up', 'future-followup', 'calendar-clock',
    'future-followup', 3, 1, 0, 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM module AS hr
WHERE hr.slug = 'hr'
  AND hr.parent_id = 0
  AND NOT EXISTS (
      SELECT 1
      FROM module
      WHERE route = 'future-followup'
  )
LIMIT 1;
