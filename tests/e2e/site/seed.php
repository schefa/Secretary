<?php
/**
 * The records every test starts from. It replaces all of Secretary's records;
 * support/db.js then keeps a copy and puts it back before each test.
 *
 * Two businesses. Alpha Ltd (1) is the active one. Beta Ltd (2) is not, and
 * none of its records may show up or be changed while Alpha is active: they
 * have the ids from 100, and most of them belong to staff, so that owning a
 * record is no way in either.
 *
 * Users, with the password of the environment:
 *   admin    Super User, made by Joomla's installer
 *   staff    group Staff: create, edit own, upload; Create denied on products
 *   editor   group Editors: also edit, edit state, delete, show other; Edit
 *            denied on document 1 and on task 1
 *   carol    a customer with the contact 1: show, as a customer portal grants it
 *   regina   a registered user without a contact
 * Guests may see the events and projects that grant Show other to Public.
 *
 * Prints what the tests cannot know beforehand, as JSON.
 */

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Asset;
use Joomla\CMS\Table\Usergroup;
use Joomla\CMS\User\UserHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\Dispatcher;

define('_JEXEC', 1);
define('JPATH_BASE', '/var/www/html');
require JPATH_BASE . '/includes/defines.php';
require JPATH_BASE . '/includes/framework.php';

$db = Factory::getContainer()->get(DatabaseInterface::class);
$dispatcher = new Dispatcher();

// Many columns have no default; the component fills them in its forms.
$db->setQuery("SET SESSION sql_mode = ''")->execute();

$stop = function (string $message): never {
    fwrite(STDERR, $message . "\n");
    exit(1);
};

// ---------------------------------------------------------------------------
// Users and groups
// ---------------------------------------------------------------------------
const PUBLIC_GROUP = 1;
const REGISTERED = 2;

$group = [];

foreach (['Staff', 'Editors'] as $title) {
    $table = new Usergroup($db, $dispatcher);

    if (!$table->load(['title' => $title])) {
        $table->bind(['title' => $title, 'parent_id' => REGISTERED]);
        $table->store() || $stop($table->getError());
    }

    $group[$title] = (int) $table->id;
}

(new Usergroup($db, $dispatcher))->rebuild();

$user = ['admin' => (int) $db->setQuery("SELECT id FROM #__users WHERE username = 'admin'")->loadResult()];

foreach (['staff' => $group['Staff'], 'editor' => $group['Editors'], 'carol' => REGISTERED, 'regina' => REGISTERED] as $name => $groupId) {
    $id = (int) $db->setQuery('SELECT id FROM #__users WHERE username = ' . $db->quote($name))->loadResult();

    if (!$id) {
        $account = (object) ['name' => ucfirst($name), 'username' => $name, 'email' => "$name@example.invalid", 'registerDate' => date('Y-m-d H:i:s'),
            'password' => UserHelper::hashPassword(getenv('E2E_PASSWORD')), 'params' => '{}'];
        $db->insertObject('#__users', $account);
        $id = (int) $db->insertid();
        $db->setQuery("INSERT INTO #__user_usergroup_map (user_id, group_id) VALUES ($id, $groupId)")->execute();
    }

    $user[$name] = $id;
}

// ---------------------------------------------------------------------------
// Records
// ---------------------------------------------------------------------------
foreach (['activities', 'businesses', 'connections', 'documents', 'locations', 'messages', 'newsletter', 'products', 'repetition',
    'subjects', 'tasks', 'templates', 'times', 'uploads'] as $table) {
    $db->setQuery("TRUNCATE #__secretary_$table")->execute();
}

$db->setQuery('DELETE FROM #__secretary_folders WHERE id > 1')->execute();

// $insert(table, defaults, id => row, ...)
$insert = function (string $table, array $defaults, array $rows) use ($db): void {
    foreach ($rows as $id => $row) {
        $record = (object) (['id' => $id] + $row + $defaults);
        $db->insertObject('#__secretary_' . $table, $record);
    }
};

const ALPHA = 1;
const BETA = 2;

// States of the component's own list (#__secretary_status)
const PUBLISHED = ['business' => 17, 'folder' => 24, 'contact' => 13, 'document' => 5, 'time' => 21, 'template' => 19, 'product' => 15, 'location' => 2];

$now = date('Y-m-d H:i:s');
$today = date('Y-m-d');
// A weekly event that began three weeks ago, so its repetitions are due.
$start = new DateTimeImmutable('monday this week -3 weeks 09:00');
$soon = new DateTimeImmutable('+30 days 18:00');
$sql = fn (DateTimeImmutable $date): string => $date->format('Y-m-d H:i:s');

$insert('businesses', ['state' => PUBLISHED['business'], 'home' => 0, 'access' => 1, 'defaultNote' => '', 'currency' => 'EUR', 'taxvalue' => 19,
    'taxPrepo' => 0, 'guv1' => '', 'guv2' => '', 'selectedFolders' => '', 'created_by' => $user['admin']], [
    ALPHA => ['title' => 'Alpha Ltd', 'home' => 1, 'address' => '<p>Alpha Street 1</p>'],
    BETA  => ['title' => 'Beta Ltd'],
]);

$insert('folders', ['parent_id' => 1, 'level' => 1, 'description' => '', 'state' => PUBLISHED['folder'], 'created_by' => $user['admin'], 'number' => ''], [
    // Its fields as the category form stores them: [field, label, value, key]
    2   => ['business' => ALPHA, 'extension' => 'documents', 'title' => 'Invoices', 'alias' => 'invoices', 'number' => 'R-{CNT}',
        'fields' => json_encode([[2, 'COM_SECRETARY_TEMPLATE', '1', 'template'], [1, 'COM_SECRETARY_PRODUCT_USAGE', '1', 'pUsage']])],
    3   => ['business' => ALPHA, 'extension' => 'times', 'title' => 'Alpha dates', 'alias' => 'alpha-dates'],
    100 => ['business' => BETA, 'extension' => 'documents', 'title' => 'Beta invoices', 'alias' => 'beta-invoices', 'created_by' => $user['staff']],
    101 => ['business' => BETA, 'extension' => 'times', 'title' => 'Beta dates', 'alias' => 'beta-dates'],
]);

$insert('subjects', ['business' => ALPHA, 'state' => PUBLISHED['contact'], 'gender' => 0, 'street' => '', 'zip' => '', 'location' => '', 'created' => $today, 'fields' => '[]'], [
    1   => ['firstname' => 'Carol', 'lastname' => 'Customer', 'zip' => '11111', 'location' => 'Caroltown', 'email' => 'carol@example.invalid', 'created_by' => $user['carol']],
    2   => ['firstname' => 'Stan', 'lastname' => 'Staff', 'zip' => '22222', 'location' => 'Staffville', 'email' => 'staff@example.invalid', 'created_by' => $user['staff']],
    3   => ['firstname' => 'Secret', 'lastname' => 'Contact', 'zip' => '99999', 'location' => 'Secretburg', 'email' => 'secret@example.invalid', 'created_by' => $user['admin']],
    4   => ['firstname' => 'Edith', 'lastname' => 'Editor', 'zip' => '44444', 'location' => 'Editfield', 'email' => 'editor@example.invalid', 'created_by' => $user['editor']],
    5   => ['firstname' => 'Full', 'lastname' => 'Attendee', 'email' => 'attendee@example.invalid', 'created_by' => 0],
    100 => ['business' => BETA, 'firstname' => 'Beta', 'lastname' => 'Contact', 'zip' => '10000', 'location' => 'Betacity', 'email' => 'beta@example.invalid', 'created_by' => $user['staff']],
]);

$line = fn (string $title, int $quantity, int $price): string => json_encode([['title' => $title, 'description' => '', 'quantity' => $quantity,
    'price' => $price, 'total' => $quantity * $price, 'taxRate' => 19, 'pno' => '', 'entity' => '']]);
$contact = fn (int $id, string $name, string $email): string => json_encode([$id, $name, '', '', '', '', $email]);
$message = fn (string $subject): string => json_encode(['message' => ['subject' => $subject, 'text' => 'Hello']]);

$insert('documents', ['business' => ALPHA, 'catid' => 2, 'state' => PUBLISHED['document'], 'paid' => 0, 'text' => '', 'rabatt' => 0, 'currency' => 'EUR', 'created' => $today,
    // Tax type 2: the prices are net, the tax comes on top.
    'template' => 1, 'taxtype' => 2], [
    1   => ['nr' => 'R-1', 'title' => 'Secret invoice', 'subjectid' => 3, 'subject' => $contact(3, 'Secret Contact', 'secret@example.invalid'),
        'createdEntry' => 1765000000, 'created_by' => $user['admin'], 'total' => 119, 'subtotal' => 100, 'taxtotal' => '{"19":19}',
        'items' => $line('Secret item', 1, 100), 'fields' => $message('Your invoice')],
    2   => ['nr' => 'R-2', 'title' => 'Staff invoice', 'subjectid' => 2, 'subject' => $contact(2, 'Stan Staff', 'staff@example.invalid'),
        'createdEntry' => 1765000001, 'created_by' => $user['staff'], 'total' => 238, 'subtotal' => 200, 'taxtotal' => '{"19":38}',
        'items' => $line('Alpha item', 2, 100), 'fields' => '{"pUsage":1}'],
    3   => ['nr' => '7', 'title' => 'Invoice seven', 'subjectid' => 3, 'subject' => $contact(3, 'Secret Contact', 'secret@example.invalid'),
        'createdEntry' => 1765000002, 'created_by' => $user['admin'], 'total' => 59.5, 'subtotal' => 50, 'taxtotal' => '{"19":9.5}',
        'items' => $line('Seventh item', 1, 50), 'fields' => ''],
    100 => ['business' => BETA, 'catid' => 100, 'nr' => '7', 'title' => 'Beta invoice', 'subjectid' => 100, 'subject' => $contact(100, 'Beta Contact', 'beta@example.invalid'),
        'createdEntry' => 1765000100, 'created_by' => $user['staff'], 'total' => 357, 'subtotal' => 300, 'taxtotal' => '{"19":57}',
        'items' => $line('Beta item', 1, 300), 'fields' => '{"pUsage":1}'],
]);

$team = fn (int ...$ids): string => json_encode(array_map(fn ($id) => ['id' => (string) $id, 'note' => ''], $ids));

$insert('times', ['business' => ALPHA, 'state' => PUBLISHED['time'], 'catid' => 0, 'contacts' => '', 'created' => $now, 'text' => '', 'access' => 1, 'fields' => '', 'created_by' => $user['admin']], [
    1   => ['extension' => 'projects', 'ordering' => 1, 'title' => 'Admin project', 'startDate' => $sql($start), 'text' => 'Internal'],
    2   => ['extension' => 'events', 'ordering' => 1, 'title' => 'Weekly event', 'startDate' => $sql($start), 'endDate' => $sql($start->modify('+1 hour')), 'contacts' => $team(2), 'maxContacts' => 5],
    3   => ['extension' => 'projects', 'ordering' => 2, 'title' => 'Staff project', 'startDate' => $sql($start), 'created_by' => $user['staff']],
    // For the event sign-up
    10  => ['extension' => 'events', 'ordering' => 10, 'title' => 'Open evening', 'startDate' => $sql($soon), 'endDate' => $sql($soon->modify('+2 hours')), 'maxContacts' => 3],
    11  => ['extension' => 'events', 'ordering' => 11, 'title' => 'Full seminar', 'startDate' => $sql($soon), 'endDate' => $sql($soon->modify('+2 hours')), 'maxContacts' => 1, 'contacts' => $team(5)],
    12  => ['extension' => 'events', 'ordering' => 12, 'title' => 'Special access', 'startDate' => $sql($soon), 'endDate' => $sql($soon->modify('+2 hours')), 'maxContacts' => 3, 'access' => 3],
    13  => ['extension' => 'events', 'ordering' => 13, 'title' => 'Internal event', 'startDate' => $sql($soon), 'endDate' => $sql($soon->modify('+2 hours')), 'maxContacts' => 3],
    14  => ['extension' => 'events', 'ordering' => 14, 'title' => 'Event without places', 'startDate' => $sql($soon), 'endDate' => $sql($soon->modify('+2 hours')), 'maxContacts' => 0],
    15  => ['extension' => 'projects', 'ordering' => 15, 'title' => 'Public project', 'startDate' => $sql($soon)],
    100 => ['business' => BETA, 'extension' => 'projects', 'ordering' => 3, 'title' => 'Beta project', 'startDate' => $sql($start), 'created_by' => $user['staff']],
    101 => ['business' => BETA, 'extension' => 'events', 'ordering' => 4, 'title' => 'Beta event', 'startDate' => $sql($start), 'endDate' => $sql($start->modify('+1 hour')), 'contacts' => $team(2), 'maxContacts' => 5,
        'created_by' => $user['staff']],
]);

$insert('tasks', ['business' => ALPHA, 'parentID' => 0, 'level' => 1, 'state' => PUBLISHED['time'], 'progress' => 0, 'contacts' => '', 'calctime' => 0, 'totaltime' => 0, 'text' => '', 'fields' => ''], [
    1   => ['projectID' => 1, 'ordering' => 1, 'title' => 'Secret task', 'progress' => 10, 'contacts' => $team(4), 'calctime' => 36000, 'totaltime' => 3600],
    2   => ['projectID' => 3, 'ordering' => 2, 'title' => 'Staff task', 'contacts' => $team(2)],
    15  => ['projectID' => 15, 'ordering' => 1, 'title' => 'Public task'],
    100 => ['business' => BETA, 'projectID' => 100, 'ordering' => 3, 'title' => 'Beta task', 'progress' => 20, 'contacts' => $team(2)],
]);

// The editor, in the team of task 1, started its timer an hour ago.
$insert('activities', ['business' => ALPHA], [
    1 => ['extension' => 'tasks', 'catid' => 1, 'itemID' => 1, 'action' => 'start', 'created' => date('Y-m-d H:i:s', time() - 3600), 'created_by' => $user['editor']],
]);

$weekly = ['startTime' => $start->getTimestamp(), 'nextTime' => $start->modify('+1 week')->getTimestamp(), 'endTime' => $start->modify('+12 weeks')->getTimestamp(),
    'intervall' => 7, 'int_in_words' => '+1 week'];
$insert('repetition', $weekly, [
    1 => ['extension' => 'times', 'time_id' => 2],
    2 => ['extension' => 'documents', 'time_id' => 100],
    3 => ['extension' => 'documents', 'time_id' => 2],
    4 => ['extension' => 'times', 'time_id' => 101],
]);

// Business 0 is what the template form stores: templates and locations are
// shared by the businesses.
$insert('templates', ['extension' => 'documents', 'state' => PUBLISHED['template'], 'catid' => 0, 'css' => '', 'header' => '', 'footer' => ''], [
    1   => ['business' => ALPHA, 'title' => 'Alpha template', 'text' => '<h1>{document-title} {nr}</h1><p>{address}</p><p>LOGO[{logo}]</p>{item_start}<p>{item_title} {item_total}</p>{item_end}<p>{total}</p>'],
    2   => ['business' => 0, 'extension' => 'products', 'title' => 'Product sheet', 'text' => '<p>Product sheet</p>'],
    5   => ['business' => 0, 'title' => 'Shared template', 'text' => '<p>Shared</p>'],
    100 => ['business' => BETA, 'title' => 'Beta template', 'text' => '<p>Beta</p>'],
]);

$insert('products', ['catid' => 0, 'state' => PUBLISHED['product'], 'description' => '', 'priceSale' => 10, 'priceCost' => 5, 'quantityBought' => 0, 'quantityMax' => 0, 'quantityMin' => 0,
    'quantity' => 0, 'totalBought' => 0, 'total' => 0, 'created_by' => $user['staff'], 'year' => (int) date('Y'), 'fields' => '', 'items' => '[]', 'history' => '[]'], [
    1   => ['business' => ALPHA, 'nr' => 'P-1', 'title' => 'Alpha product', 'template' => 2],
    100 => ['business' => BETA, 'nr' => 'P-100', 'title' => 'Beta product'],
]);

$insert('locations', ['extension' => 'documents', 'catid' => 0, 'state' => PUBLISHED['location'], 'created_by' => $user['staff'], 'fields' => ''], [
    1   => ['business' => ALPHA, 'title' => 'Alpha office', 'street' => 'Way 1', 'zip' => '11111', 'location' => 'Alphatown'],
    100 => ['business' => BETA, 'title' => 'Beta office', 'street' => 'Way 100', 'zip' => '10000', 'location' => 'Betacity'],
]);

$insert('messages', ['business' => ALPHA, 'catid' => 0, 'created' => $now, 'upload' => ''], [
    1 => ['state' => 9, 'created_by' => $user['admin'], 'contact_to' => $user['admin'], 'subject' => 'Private', 'message' => 'For admin only'],
]);

// The PDF library, as the settings offer it: the image has mPDF.
$settings = json_decode($db->setQuery('SELECT params FROM #__secretary_settings WHERE id = 1')->loadResult(), true);
$settings['pdf'] = 'mpdf';
$db->setQuery('UPDATE #__secretary_settings SET params = ' . $db->quote(json_encode($settings)) . ' WHERE id = 1')->execute();

// ---------------------------------------------------------------------------
// Permissions: the component's and the sections' rules, and an asset under its
// section for every record, as saving it in its form makes one.
// ---------------------------------------------------------------------------
$asset = function (string $name, ?int $parentId = null) use ($db, $dispatcher, $stop): Asset {
    $table = new Asset($db, $dispatcher);

    if (!$table->loadByName($name)) {
        $parentId ?: $stop("There is no asset $name");
        $table->reset();
        $table->id = null;
        $table->name = $name;
        $table->title = $name;
        $table->setLocation($parentId, 'last-child');
    }

    return $table;
};
$setRules = function (Asset $table, array $rules) use ($stop): int {
    $table->rules = json_encode((object) $rules);
    $table->store() || $stop($table->getError());

    return (int) $table->id;
};
$staff = [$group['Staff'] => 1, $group['Editors'] => 1];
$editors = [$group['Editors'] => 1];

$root = $asset('root.1');
$rules = json_decode($root->rules, true);
$rules['core.login.admin'] = ($rules['core.login.admin'] ?? []) + $staff;
$setRules($root, $rules);

$component = $setRules($asset('com_secretary'), [
    'core.manage'     => $staff,
    'core.show'       => [REGISTERED => 1],
    'core.create'     => $staff,
    'core.edit.own'   => $staff,
    'core.upload'     => $staff,
    'core.edit'       => $editors,
    'core.edit.state' => $editors,
    'core.delete'     => $editors,
    'core.show.other' => $editors,
]);

// Records of earlier runs, deepest first
foreach ($db->setQuery("SELECT id FROM #__assets WHERE name REGEXP '^com_secretary[.][a-z]+[.][0-9]+$' ORDER BY lft DESC")->loadColumn() as $id) {
    (new Asset($db, $dispatcher))->delete((int) $id);
}

$section = [];

foreach (['business', 'document', 'folder', 'product', 'reports', 'location', 'subject', 'time', 'template'] as $name) {
    $section[$name] = $setRules($asset("com_secretary.$name", $component), match ($name) {
        'product' => ['core.create' => [$group['Staff'] => 0]],
        'time'    => ['core.show' => [PUBLIC_GROUP => 1]],
        default   => [],
    });
}

$itemRules = [
    'document.1' => ['core.edit' => [$group['Editors'] => 0]],
    'task.1'     => ['core.edit' => [$group['Editors'] => 0]],
] + array_fill_keys(['time.10', 'time.11', 'time.12', 'time.14', 'time.15', 'task.15', 'time.101'], ['core.show.other' => [PUBLIC_GROUP => 1]]);

foreach (['businesses' => 'business', 'documents' => 'document', 'subjects' => 'subject', 'times' => 'time', 'tasks' => 'task', 'templates' => 'template',
    'products' => 'product', 'locations' => 'location', 'folders' => 'folder'] as $table => $name) {
    foreach ($db->setQuery("SELECT id FROM #__secretary_$table" . ($table === 'folders' ? ' WHERE id > 1' : ''))->loadColumn() as $id) {
        $assetId = $setRules($asset("com_secretary.$name.$id", $section[$name === 'task' ? 'time' : $name]), $itemRules["$name.$id"] ?? []);
        $db->setQuery("UPDATE #__secretary_$table SET asset_id = $assetId WHERE id = " . (int) $id)->execute();
    }
}

// The dashboard module on the control panel, with every list on
$db->setQuery("UPDATE #__modules SET published = 1, position = 'cpanel', access = 1, params = "
    . $db->quote(json_encode(['showDocuments' => '1', 'showSubjects' => '1', 'showProducts' => '1', 'showTimes' => '1']))
    . " WHERE module = 'mod_secretary_dashboard'")->execute();
$db->setQuery("INSERT IGNORE INTO #__modules_menu (moduleid, menuid) SELECT id, 0 FROM #__modules WHERE module = 'mod_secretary_dashboard'")->execute();

echo json_encode(['user' => $user, 'group' => $group, 'week' => (int) $start->format('W'), 'year' => (int) $start->format('o'), 'start' => $start->format('Y-m-d')]);
