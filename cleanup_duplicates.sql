-- Run this in Supabase SQL Editor if repeated Save clicks created duplicate
-- departments/positions. It previews first, then removes only safe duplicates.

-- 1) PREVIEW: see which names are duplicated and which rows are used by employees.
SELECT d.id, d.name,
       COUNT(*) OVER (PARTITION BY LOWER(TRIM(d.name))) AS copies,
       (SELECT COUNT(*) FROM employees e WHERE e.dept_id = d.id) AS used_by_employees
FROM departments d
ORDER BY LOWER(TRIM(d.name)), d.id;

SELECT p.id, p.name,
       COUNT(*) OVER (PARTITION BY LOWER(TRIM(p.name))) AS copies,
       (SELECT COUNT(*) FROM employees e WHERE e.pos_id = p.id) AS used_by_employees
FROM positions p
ORDER BY LOWER(TRIM(p.name)), p.id;

-- 2) CLEANUP: keep the lowest id for each name, delete only copies that are
--    NOT assigned to any employee. Rows used by employees are never deleted.
DELETE FROM departments d
USING (
    SELECT id, ROW_NUMBER() OVER (PARTITION BY LOWER(TRIM(name)) ORDER BY id) AS rn
    FROM departments
) dup
WHERE d.id = dup.id
  AND dup.rn > 1
  AND NOT EXISTS (SELECT 1 FROM employees e WHERE e.dept_id = d.id);

DELETE FROM positions p
USING (
    SELECT id, ROW_NUMBER() OVER (PARTITION BY LOWER(TRIM(name)) ORDER BY id) AS rn
    FROM positions
) dup
WHERE p.id = dup.id
  AND dup.rn > 1
  AND NOT EXISTS (SELECT 1 FROM employees e WHERE e.pos_id = p.id);

-- 3) Prevent future duplicates at the database level.
CREATE UNIQUE INDEX IF NOT EXISTS uq_departments_name_lower ON departments (LOWER(TRIM(name)));
CREATE UNIQUE INDEX IF NOT EXISTS uq_positions_name_lower  ON positions  (LOWER(TRIM(name)));

-- 4) VERIFY: should return 0 rows.
SELECT LOWER(TRIM(name)) AS name, COUNT(*) FROM departments GROUP BY 1 HAVING COUNT(*) > 1;
SELECT LOWER(TRIM(name)) AS name, COUNT(*) FROM positions  GROUP BY 1 HAVING COUNT(*) > 1;
