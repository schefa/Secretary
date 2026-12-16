-- Secretary 4.5.0
--
-- An upload's file name, with the record's id in front: 50 characters
-- refused most of them. Can run again: the column already has this type then.
ALTER TABLE "#__secretary_uploads" ALTER COLUMN "title" TYPE VARCHAR(255);

-- The dashboard module's update feed moved here; the old address is gone, so
-- no installed module would ever hear of an update.
UPDATE "#__update_sites" SET "location" = 'https://raw.githubusercontent.com/schefa/Secretary/refs/heads/master/mod_secretary_dashboard.xml' WHERE "location" = 'https://raw.githubusercontent.com/schefa/updateservers/master/secretary/mod_secretary_dashboard.xml';
