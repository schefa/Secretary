<?php
/**
 * Puts the new packages' files in place of the installed ones, as a deployment
 * that copies or mounts them does: Joomla's installer, script.php and the
 * update SQL do not run. The folders follow the two manifests.
 */

$root = '/var/www/html';
$work = sys_get_temp_dir() . '/replace-files';

$run = function (string ...$arguments): void {
    passthru(implode(' ', array_map('escapeshellarg', $arguments)), $code);

    if ($code !== 0) {
        exit($code);
    }
};

$run('rm', '-rf', $work);

foreach (['com_secretary', 'mod_secretary_dashboard'] as $package) {
    mkdir("$work/$package", 0755, true);
    $run('unzip', '-q', "/packages/new/$package.zip", '-d', "$work/$package");
}

$admin = "$root/administrator/components/com_secretary";

// The site's own files stay: uploads/ and media/secretary/css/custom.css.
foreach (['application', 'controllers', 'models', 'views'] as $folder) {
    $run('rm', '-rf', "$admin/$folder");
}

$run('cp', '-R', "$work/com_secretary/admin/.", $admin);
$run('cp', "$work/com_secretary/secretary.xml", "$work/com_secretary/script.php", $admin);
$run('rm', '-rf', "$root/components/com_secretary");
$run('cp', '-R', "$work/com_secretary/site", "$root/components/com_secretary");
$run('cp', '-R', "$work/com_secretary/media/.", "$root/media/secretary");
$run('cp', '-R', "$work/mod_secretary_dashboard/.", "$root/administrator/modules/mod_secretary_dashboard");
