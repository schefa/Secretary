-- Secretary 4.5.0
--
-- Brings columns in line with install.mysql.sql that no update script changed
-- or added so far, so sites first installed with an early release still have
-- them as they were, and widens the file names of uploads. Every statement can
-- run again: MODIFY to the definition a column already has changes nothing,
-- and adding a column that exists may fail.

-- A bigint holds no number format such as "RE-{CNT}", only 0, which means none.
ALTER TABLE `#__secretary_folders` MODIFY `number` varchar(32) NOT NULL DEFAULT '';

-- A product's suppliers. And a column contacts no longer use (connections are
-- in #__secretary_connections), but the install and the sample data still
-- have: earlier releases dropped it when updating from 2.0.4 or older.
ALTER TABLE `#__secretary_products` ADD COLUMN `contacts` text COMMENT 'Lieferanten' /** CAN FAIL **/;
ALTER TABLE `#__secretary_subjects` ADD COLUMN `connections` text /** CAN FAIL **/;

-- Dates that are not set. Without a default, a new contact, product, location
-- or template could not be saved (strict SQL mode, Joomla 4+), and an event,
-- project or task not without its dates.
ALTER TABLE `#__secretary_businesses` MODIFY `checked_out_time` datetime NULL DEFAULT NULL;
ALTER TABLE `#__secretary_documents` MODIFY `checked_out_time` datetime NULL DEFAULT NULL;
ALTER TABLE `#__secretary_folders` MODIFY `checked_out_time` datetime NULL DEFAULT NULL;
ALTER TABLE `#__secretary_folders` MODIFY `created_time` datetime NULL DEFAULT NULL;
ALTER TABLE `#__secretary_locations` MODIFY `checked_out_time` datetime NULL DEFAULT NULL;
ALTER TABLE `#__secretary_products` MODIFY `checked_out_time` datetime NULL DEFAULT NULL;
ALTER TABLE `#__secretary_subjects` MODIFY `checked_out_time` datetime NULL DEFAULT NULL;
ALTER TABLE `#__secretary_templates` MODIFY `checked_out_time` datetime NULL DEFAULT NULL;
ALTER TABLE `#__secretary_tasks` MODIFY `startDate` datetime NULL DEFAULT NULL;
ALTER TABLE `#__secretary_tasks` MODIFY `endDate` datetime NULL DEFAULT NULL;
ALTER TABLE `#__secretary_times` MODIFY `checked_out_time` datetime NULL DEFAULT NULL;
ALTER TABLE `#__secretary_times` MODIFY `startDate` datetime NULL DEFAULT NULL;
ALTER TABLE `#__secretary_times` MODIFY `endDate` datetime NULL DEFAULT NULL;

-- An upload's file name, with the record's id in front: 50 characters
-- refused most of them.
ALTER TABLE `#__secretary_uploads` MODIFY `title` varchar(255) NOT NULL;

-- The dashboard module's update feed moved here; the old address is gone, so
-- no installed module would ever hear of an update.
UPDATE `#__update_sites` SET `location` = 'https://raw.githubusercontent.com/schefa/Secretary/refs/heads/master/mod_secretary_dashboard.xml' WHERE `location` = 'https://raw.githubusercontent.com/schefa/updateservers/master/secretary/mod_secretary_dashboard.xml';
