<?php

$root = sys_get_temp_dir() . '/atomx-online-' . bin2hex(random_bytes(8));
define('ROOT', $root);
define('DB_ALL', 'all');
mkdir(ROOT . '/sys/logs/counter_online', 0755, true);

class Register implements ArrayAccess
{
    private static $instance;
    private $values = array();

    public static function getInstance()
    {
        return self::$instance ?: (self::$instance = new self);
    }

    public function offsetExists($offset): bool { return isset($this->values[$offset]); }
    public function offsetGet($offset): mixed { return $this->values[$offset]; }
    public function offsetSet($offset, $value): void { $this->values[$offset] = $value; }
    public function offsetUnset($offset): void { unset($this->values[$offset]); }
}

class BirthdayUsersDB
{
    public $calls = 0;

    public function select($table, $mode, $params)
    {
        $this->calls++;
        return array(array('name' => 'Birthday user'));
    }
}

require dirname(__DIR__) . '/sys/inc/helpers.lib.php';

function online_counter_check($condition, $message)
{
    if (!$condition) throw new RuntimeException($message);
}

$counterFile = ROOT . '/sys/logs/counter_online/online.dat';
$overalFile = ROOT . '/sys/logs/overal_stats.dat';
$birthdaysFile = ROOT . '/sys/logs/today_born.dat';
try {
    file_put_contents($counterFile, serialize(array('users' => array(1, 2), 'guests' => array('guest'))));
    online_counter_check(atm_read_serialized_array_file($counterFile) === array('users' => array(1, 2), 'guests' => array('guest')), 'Serialized service file was not read.');
    online_counter_check(getWhoOnline() === array('users' => 2, 'guests' => 1, 'all' => 3), 'Online totals were calculated incorrectly.');
    online_counter_check(getOnlineUsers() === array(1, 2), 'Online users were not returned.');

    online_counter_check(atm_write_serialized_array_file($counterFile, array('users' => array(3), 'guests' => array())), 'Serialized service file was not written.');
    online_counter_check(atm_read_serialized_array_file($counterFile) === array('users' => array(3), 'guests' => array()), 'Written serialized service file was not read back.');

    file_put_contents($counterFile, 'truncated');
    online_counter_check(atm_read_serialized_array_file($counterFile) === false, 'Corrupt serialized service file was accepted.');
    online_counter_check(getWhoOnline() === array('users' => 0, 'guests' => 0, 'all' => 0), 'Corrupt online counter was not handled safely.');
    online_counter_check(getOnlineUsers() === array(), 'Corrupt online counter returned users.');

    file_put_contents($overalFile, serialize(array('max_users_online' => 7)));
    online_counter_check(getOveralStat('max_users_online') === 7, 'Overall statistics value was not read.');
    online_counter_check(getOveralStat() === array('max_users_online' => 7), 'Overall statistics array was not read.');

    file_put_contents($overalFile, 'truncated');
    online_counter_check(getOveralStat() === false, 'Corrupt overall statistics were not handled safely.');

    $birthdayDb = new BirthdayUsersDB;
    Register::getInstance()['DB'] = $birthdayDb;
    file_put_contents($birthdaysFile, 'truncated');
    online_counter_check(getBornTodayUsers() === array(array('name' => 'Birthday user')), 'Corrupt birthdays cache was not rebuilt.');
    online_counter_check($birthdayDb->calls === 1, 'Birthdays cache rebuild did not query users once.');
} finally {
    if (is_file($counterFile)) unlink($counterFile);
    if (is_file($overalFile)) unlink($overalFile);
    if (is_file($birthdaysFile)) unlink($birthdaysFile);
    rmdir(ROOT . '/sys/logs/counter_online');
    rmdir(ROOT . '/sys/logs');
    rmdir(ROOT . '/sys');
    rmdir(ROOT);
}

echo "Online counter helper checks passed (13 assertions).\n";
