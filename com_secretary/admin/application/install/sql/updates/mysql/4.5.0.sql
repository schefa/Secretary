-- Secretary 4.5.0
--
-- Brings three columns in line with install.mysql.sql that no update script
-- changed or added so far, so sites first installed with an early release may
-- lack them, and widens the file names of uploads. Every statement can run
-- again: MODIFY to the definition a column already has changes nothing, and
-- adding a column that exists may fail.

-- A bigint holds no number format such as "RE-{CNT}", only 0, which means none.
ALTER TABLE `#__secretary_folders` MODIFY `number` varchar(32) NOT NULL DEFAULT '';

-- A product's suppliers, and a contact's connections (dropped by the update
-- from 2.0.4 or older, see _update_2_0_5() in helper.php).
ALTER TABLE `#__secretary_products` ADD COLUMN `contacts` text COMMENT 'Lieferanten' /** CAN FAIL **/;
ALTER TABLE `#__secretary_subjects` ADD COLUMN `connections` text /** CAN FAIL **/;

-- An upload's file name, with the record's id in front: 50 characters
-- refused most of them.
ALTER TABLE `#__secretary_uploads` MODIFY `title` varchar(255) NOT NULL;
