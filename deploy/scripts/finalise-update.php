#!/usr/bin/env php
<?php

/**
 * Finishes a Joomla core update whose files were delivered by this image.
 *
 * The image owns the CMS files, so a release bump swaps the code underneath a
 * database that still belongs to the previous release. Joomla's own updater
 * follows its file copy with UpdateModel::finaliseUpgrade(): it runs the
 * release's SQL in full, then com_admin's update script (removed extensions,
 * the manifest cache of every core extension, assets, cache) and records the
 * new version. This runs that finalise step, and nothing else, against the
 * files already in place - the same path `core:update` takes once it has
 * copied the package.
 *
 * Run it before `maintenance:database --fix`. That fixer only replays
 * statements that alter table structure, skips every UPDATE/INSERT, and then
 * stamps the new release onto the database - after which there is nothing
 * left for this to apply, and the skipped data changes are lost for good.
 *
 * Exit codes: 0 when the update was finalised, when the database already
 * records the image's release, or when the site is not installed yet; 1 when
 * finalising failed or the database is newer than the files (a rollback of
 * the image alone - restore the database backup instead).
 */

const _JEXEC = 1;

\define('JPATH_BASE', '/var/www/html');

require_once JPATH_BASE . '/includes/defines.php';

// Same check as cli/joomla.php; a site whose configuration.php is not rendered yet has nothing to finalise.
if (!is_file(JPATH_CONFIGURATION . '/configuration.php') || filesize(JPATH_CONFIGURATION . '/configuration.php') < 10) {
    echo 'Joomla is not installed - nothing to finalise.' . PHP_EOL;
    exit(0);
}

require_once JPATH_BASE . '/includes/framework.php';

use Joomla\CMS\Extension\ExtensionHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Version;
use Joomla\Console\Command\AbstractCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class FinaliseUpdateCommand extends AbstractCommand
{
    protected static $defaultName = 'core:finalise-update';

    protected function configure(): void
    {
        $this->setDescription('Finish a Joomla core update whose files are already in place');
    }

    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $io    = new SymfonyStyle($input, $output);
        $files = (new Version())->getShortVersion();

        $manifest = json_decode(ExtensionHelper::getExtensionRecord('joomla', 'file')?->manifest_cache ?? '', true);
        $database = $manifest['version'] ?? '';

        if ($database === $files) {
            $io->writeln("Database already records Joomla $files - nothing to finalise.");

            return 0;
        }

        if (version_compare($database, $files, '>')) {
            $io->error("Database records Joomla $database, newer than these files ($files). Restore the database backup that matches this image instead.");

            return 1;
        }

        $io->writeln("Finalising the update of the database from Joomla $database to $files ...");

        $app = $this->getApplication();
        $app->getLanguage()->load('com_joomlaupdate', JPATH_ADMINISTRATOR);

        $model = $app->bootComponent('com_joomlaupdate')->getMVCFactory($app)
            ->createModel('Update', 'Administrator', ['ignore_request' => true]);

        // Mirrors UpdateCoreCommand::updateJoomlaCore() after the package copy.
        if (!$model->finaliseUpgrade()) {
            $io->error('Finalising the update failed - see logs/joomla_update.php.');

            return 1;
        }

        $model->resetUpdateSource();

        $autoloadFile = JPATH_CACHE . '/autoload_psr4.php';

        if (is_file($autoloadFile)) {
            unlink($autoloadFile);
        }

        // Drops the cached core update offer, which still names this release.
        $model->purge();

        if ($model->getErrors()) {
            foreach ($model->getErrors() as $error) {
                $io->error($error instanceof \Throwable ? $error->getMessage() : (string) $error);
            }

            return 1;
        }

        $io->success("Database finalised for Joomla $files.");

        return 0;
    }
}

// The command is the whole point of this script, so run it whatever the
// arguments - the console application reads $_SERVER['argv'] when it is built.
$_SERVER['argv'] = [$_SERVER['argv'][0] ?? __FILE__, 'core:finalise-update'];

$container = Factory::getContainer();

// Same session aliases as cli/joomla.php.
$container->alias('session', 'session.cli')
    ->alias('JSession', 'session.cli')
    ->alias(\Joomla\CMS\Session\Session::class, 'session.cli')
    ->alias(\Joomla\Session\Session::class, 'session.cli')
    ->alias(\Joomla\Session\SessionInterface::class, 'session.cli');

$app                  = $container->get(\Joomla\Console\Application::class);
Factory::$application = $app;
$app->addCommand(new FinaliseUpdateCommand());
$app->execute();
