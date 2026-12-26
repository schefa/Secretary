#!/usr/bin/env php
<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 *
 * Finishes a Secretary update whose files were put in place without Joomla's
 * installer, by a deployment that copies or mounts them. From the site's root:
 *
 *     php administrator/components/com_secretary/application/install/finalise.php
 *
 * Such an update only swaps the files, and the database stays at the release
 * installed last. This runs what the installer's update would have run,
 * against the files in place. Sites updated through Joomla do not need it.
 *
 * 1. The update scripts newer than the schema version in #__schemas, through
 *    Joomla's Installer::parseSchemaUpdates() (CAN FAIL honoured, the newest
 *    recorded). A site without that record was never updated by the
 *    installer, so which scripts it has is unknown: it first gets what
 *    Joomla's database fixer does, every structural statement of the scripts
 *    that is not in place is applied, and the record starts at the release
 *    the database records. The scripts then meet statements already in place,
 *    which is why each of them must be able to run again.
 * 2. Secretary\Assets::repair(), as script.php's postflight runs it.
 * 3. The files' versions in the manifest cache of the component and of its
 *    dashboard module.
 * 4. The update feeds their manifests name, in the two update sites. The
 *    installer takes them from there on every update; without that, a site
 *    keeps asking the address of the release installed first.
 *
 * Every step can run again; a current site is only checked. If Joomla itself
 * was updated too, finish that first. Run this before `cli/joomla.php
 * maintenance:database --fix`: the fixer skips every statement that is not
 * structural and then records the newest script, after which this would not
 * run them any more.
 *
 * Exit codes: 0 when finalised or already current, or when Joomla or
 * Secretary is not installed; 1 when a step failed, when there is no Joomla
 * around this file, or when the database records a newer Secretary than the
 * files (an older release put over a newer one: restore the database backup
 * instead).
 */

if (PHP_SAPI !== 'cli')
{
    exit(1);
}

const _JEXEC = 1;

// The site this file belongs to. The path it was called by comes first, as
// __DIR__ resolves symlinks and the component's folder may be one.
foreach (array(\dirname($_SERVER['SCRIPT_FILENAME'], 6), \dirname(__DIR__, 5)) as $root)
{
    if (is_file($root . '/includes/defines.php'))
    {
        \define('JPATH_BASE', realpath($root));

        break;
    }
}

if (!\defined('JPATH_BASE'))
{
    fwrite(STDERR, 'No Joomla found around ' . __FILE__ . '. Call it by its path inside the site.' . PHP_EOL);
    exit(1);
}

require_once JPATH_BASE . '/includes/defines.php';

// Same check as cli/joomla.php: a site without its configuration.php has nothing to finalise.
if (!is_file(JPATH_CONFIGURATION . '/configuration.php') || filesize(JPATH_CONFIGURATION . '/configuration.php') < 10)
{
    echo 'Joomla is not installed - nothing to finalise.' . PHP_EOL;
    exit(0);
}

require_once JPATH_BASE . '/includes/framework.php';

use Joomla\CMS\Extension\ExtensionHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\Installer;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Log\LogEntry;
use Joomla\CMS\Schema\ChangeSet;
use Joomla\Console\Command\AbstractCommand;
use Joomla\Database\DatabaseInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class FinaliseSecretaryCommand extends AbstractCommand
{
    protected static $defaultName = 'secretary:finalise-update';

    /**
     * The oldest release whose database this brings up to date. Older ones
     * also need the PHP migrations of script.php's postflight.
     */
    private const OLDEST = '4.0.0';

    private const PATH = JPATH_ADMINISTRATOR . '/components/com_secretary';

    protected function configure(): void
    {
        $this->setDescription('Finish a Secretary update whose files are already in place');
    }

    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $io        = new SymfonyStyle($input, $output);
        $component = ExtensionHelper::getExtensionRecord('com_secretary', 'component');

        if ($component === null)
        {
            $io->writeln('Secretary is not installed - nothing to finalise.');

            return 0;
        }

        $manifest = simplexml_load_file(self::PATH . '/secretary.xml');

        if ($manifest === false)
        {
            $io->error('Cannot read ' . self::PATH . '/secretary.xml.');

            return 1;
        }

        $files    = (string) $manifest->version;
        $database = $this->recordedVersion($component);

        if (version_compare($database, $files, '>'))
        {
            $io->error("Database records Secretary $database, newer than these files ($files). Restore the database backup that matches them instead.");

            return 1;
        }

        if (version_compare($database, self::OLDEST, '<'))
        {
            $io->error("Database records Secretary $database. Update it to " . self::OLDEST . " or later through Joomla's installer first.");

            return 1;
        }

        $app = $this->getApplication();
        $app->getLanguage()->load('lib_joomla', JPATH_ADMINISTRATOR);

        // The installer logs each statement it runs and why one failed.
        Log::addLogger(
            array(
                'logger'   => 'callback',
                'callback' => function (LogEntry $entry) use ($io) {
                    $io->writeln('  ' . $entry->message);
                },
            ),
            Log::ALL,
            array('Update', 'jerror')
        );

        $io->writeln("Checking the database of Secretary $database against the files of $files ...");

        $db      = Factory::getContainer()->get(DatabaseInterface::class);
        $eid     = (int) $component->extension_id;
        $changed = false;

        // 1. The update scripts
        $query = $db->getQuery(true)
            ->select($db->quoteName('version_id'))
            ->from($db->quoteName('#__schemas'))
            ->where($db->quoteName('extension_id') . ' = ' . $eid);

        if ((string) $db->setQuery($query)->loadResult() === '')
        {
            $io->writeln('No schema version recorded: applying the structural statements of the update scripts that are not in place.');

            $changeSet = new ChangeSet($db, self::PATH . '/application/install/sql/updates');

            foreach ($changeSet->check() as $item)
            {
                $io->writeln('  ' . preg_replace('/\s+/', ' ', trim($item->updateQuery)));
            }

            try
            {
                $changeSet->fix();
            }
            catch (\RuntimeException $e)
            {
                $io->error('Applying them failed: ' . $e->getMessage());

                return 1;
            }

            $left = $changeSet->check();

            if (!empty($left))
            {
                $io->error('Still not in place: ' . implode(' ', array_map(fn ($item) => trim($item->updateQuery), $left)));

                return 1;
            }

            $schema = (object) array('extension_id' => $eid, 'version_id' => $database);
            $db->insertObject('#__schemas', $schema);
            $changed = true;
        }

        $installer = Installer::getInstance();
        $installer->setPath('extension_root', self::PATH);

        $ran = $installer->parseSchemaUpdates($manifest->update->schemas, $eid);

        if ($ran === false)
        {
            $io->error('Running the update scripts failed (see above).');

            return 1;
        }

        $changed = $changed || $ran > 0;

        // 2. The permission entries
        require_once self::PATH . '/application/Secretary.php';

        foreach (\Secretary\Assets::repair() as $line)
        {
            $io->writeln($line);
            $changed = true;
        }

        // 3. The versions
        $extensions = array(
            self::PATH . '/secretary.xml' => $component,
            JPATH_ADMINISTRATOR . '/modules/mod_secretary_dashboard/mod_secretary_dashboard.xml'
                => ExtensionHelper::getExtensionRecord('mod_secretary_dashboard', 'module', 1),
        );

        foreach (array_filter($extensions) as $path => $extension)
        {
            if (!$installer->refreshManifestCache((int) $extension->extension_id))
            {
                $io->error('Recording the version of ' . $extension->element . ' failed.');

                return 1;
            }

            $query = $db->getQuery(true)
                ->select($db->quoteName('manifest_cache'))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('extension_id') . ' = ' . (int) $extension->extension_id);

            $changed = $changed || $this->recordedVersion($extension) !== $this->recordedVersion((object) array('manifest_cache' => $db->setQuery($query)->loadResult()));

            // 4. The update feed
            $feed = trim((string) simplexml_load_file($path)->updateservers->server);

            if ($this->moveUpdateSite($db, (int) $extension->extension_id, $feed))
            {
                $io->writeln('Updates of ' . $extension->element . ' now come from ' . $feed);
                $changed = true;
            }
        }

        if ($changed)
        {
            $io->success("Database finalised for Secretary $files.");
        }
        else
        {
            $io->writeln("Database already records Secretary $files - nothing to finalise.");
        }

        return 0;
    }

    /**
     * Points the update site of an extension at a feed.
     *
     * @param   DatabaseInterface  $db    The site's database
     * @param   integer            $eid   The extension's id
     * @param   string             $feed  The address of the feed
     *
     * @return  boolean  True if it pointed elsewhere
     */
    private function moveUpdateSite(DatabaseInterface $db, $eid, $feed)
    {
        $sites = $db->getQuery(true)
            ->select($db->quoteName('update_site_id'))
            ->from($db->quoteName('#__update_sites_extensions'))
            ->where($db->quoteName('extension_id') . ' = ' . (int) $eid);

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__update_sites'))
            ->set($db->quoteName('location') . ' = ' . $db->quote($feed))
            ->where($db->quoteName('location') . ' <> ' . $db->quote($feed))
            ->where($db->quoteName('update_site_id') . ' IN (' . $sites . ')');

        $db->setQuery($query)->execute();

        return $db->getAffectedRows() > 0;
    }

    /**
     * The version an extension record's manifest cache names.
     *
     * @param   object  $extension  A row of #__extensions
     *
     * @return  string  Empty if it names none
     */
    private function recordedVersion($extension)
    {
        $cache = json_decode((string) ($extension->manifest_cache ?? ''), true);

        return (string) ($cache['version'] ?? '');
    }
}

// The command is the whole point of this script, so run it whatever the
// arguments: the console application reads $_SERVER['argv'] when it is built.
$_SERVER['argv'] = array($_SERVER['argv'][0] ?? __FILE__, 'secretary:finalise-update');

$container = Factory::getContainer();

// Same session aliases as cli/joomla.php.
$container->alias('session', 'session.cli')
    ->alias('JSession', 'session.cli')
    ->alias(\Joomla\CMS\Session\Session::class, 'session.cli')
    ->alias(\Joomla\Session\Session::class, 'session.cli')
    ->alias(\Joomla\Session\SessionInterface::class, 'session.cli');

$app                  = $container->get(\Joomla\Console\Application::class);
Factory::$application = $app;
$app->addCommand(new FinaliseSecretaryCommand());
$app->execute();
