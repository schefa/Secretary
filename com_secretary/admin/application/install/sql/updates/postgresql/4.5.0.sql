-- Secretary 4.5.0
--
-- An upload's file name, with the record's id in front: 50 characters
-- refused most of them. Can run again: the column already has this type then.
ALTER TABLE "#__secretary_uploads" ALTER COLUMN "title" TYPE VARCHAR(255);
