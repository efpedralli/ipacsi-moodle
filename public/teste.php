<?php
echo "DOCROOT: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "__DIR__: " . __DIR__ . "<br>";
$path = '/home/ipacsi/moodledata';
echo "exists: " . (is_dir($path) ? 'yes' : 'no') . "<br>";
echo "readable: " . (is_readable($path) ? 'yes' : 'no') . "<br>";
echo "writable: " . (is_writable($path) ? 'yes' : 'no') . "<br>";
