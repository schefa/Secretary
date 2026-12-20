<?php
/**
 * Runs one of the commands below in this container and returns its exit code
 * and output as JSON: what the tests need done on the server, such as the
 * finaliser a deployment runs. For the throwaway sites of `make e2e` only,
 * which no one outside their own network can reach (see compose.yml).
 */

$commands = [
    // The records the tests work with
    'seed' => ['/opt/e2e/seed.php'],
    // The files of the new package in place of the installed ones, without Joomla's installer
    'replace-files' => ['/opt/e2e/replace-files.php'],
    // Secretary's own finaliser, as a deployment calls it
    'finalise' => ['administrator/components/com_secretary/application/install/finalise.php'],
    // Joomla's check of the tables against the update scripts
    'database' => ['cli/joomla.php', 'maintenance:database', '-n'],
];

header('Content-Type: application/json');
$command = $commands[$_POST['command'] ?? ''] ?? null;

if ($command === null) {
    http_response_code(400);
    exit(json_encode(['code' => 1, 'output' => 'unknown command']));
}

exec('php ' . implode(' ', array_map('escapeshellarg', $command)) . ' 2>&1', $output, $code);

// A deployment that replaces a running site's files also restarts it. Without
// that, Apache keeps running the old files it has cached, mixed with the new
// ones, until PHP next checks their dates (opcache.revalidate_freq, 2 s). Only
// Apache's own PHP can empty that cache, not the command line above.
if ($_POST['command'] === 'replace-files') {
    opcache_reset();
}

echo json_encode(['code' => $code, 'output' => implode("\n", $output)]);
