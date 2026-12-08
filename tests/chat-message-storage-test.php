<?php

$source = file_get_contents(__DIR__ . '/../modules/chat/index.php');
$assertions = 0;

function chat_storage_check($condition, $message)
{
    global $assertions;
    $assertions++;
    if (!$condition) throw new RuntimeException($message);
}

chat_storage_check(substr_count($source, '$this->readMessages(') === 1, 'Chat view no longer uses the shared safe message loader.');
chat_storage_check(strpos($source, '$this->appendMessage(ROOT . \'/sys/tmp/chat/messages.dat\', $messageData)') !== false, 'Chat posting does not use the locked message appender.');
chat_storage_check(strpos($source, "return is_array(\$data) ? \$data : array();") !== false, 'Chat message loader does not reject invalid storage data.');
chat_storage_check(strpos($source, "@unserialize(file_get_contents(\$path), array('allowed_classes' => false))") !== false, 'Chat message loader does not preserve safe unserialization.');
chat_storage_check(strpos($source, "@fopen(\$path, 'c+')") !== false, 'Chat message appending does not open the history without pre-emptive truncation.');
chat_storage_check(strpos($source, 'flock($file, LOCK_EX)') !== false, 'Chat message appending does not hold an exclusive lock.');
chat_storage_check(strpos($source, 'while (count($data) >= 50)') !== false, 'Chat message history can exceed its configured limit.');
chat_storage_check(strpos($source, 'if (!is_array($record))') !== false, 'Chat rendering does not skip invalid history entries.');
chat_storage_check(strpos($source, "\$message = isset(\$record['message']) ? (string) \$record['message'] : '';") !== false, 'Chat rendering does not provide a safe message default.');

echo "Chat message storage checks passed ({$assertions} assertions).\n";
