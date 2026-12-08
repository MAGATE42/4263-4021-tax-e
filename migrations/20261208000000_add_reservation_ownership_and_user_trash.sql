ALTER TABLE user ADD COLUMN deleted_at TEXT;

ALTER TABLE reservation ADD COLUMN created_by INTEGER REFERENCES user(id) ON DELETE SET NULL;

UPDATE reservation
SET created_by = (SELECT id FROM user WHERE role = 'administrateur' ORDER BY id LIMIT 1)
WHERE created_by IS NULL;