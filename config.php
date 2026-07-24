<?php  // Moodle configuration file

unset($CFG);
global $CFG;
$CFG = new stdClass();

$CFG->dbtype    = 'mysqli';
$CFG->dblibrary = 'native';
$CFG->dbhost    = 'localhost';
$CFG->dbname    = 'ipacsi_moodle';
$CFG->dbuser    = 'root';
$CFG->dbpass    = '';
$CFG->prefix    = 'mdl_';
$CFG->dboptions = array (
  'dbpersist' => 0,
  'dbport' => 3306,
  'dbsocket' => '',
  'dbcollation' => 'utf8mb4_bin',
);

$CFG->wwwroot   = 'http://localhost/ipacsi/moodle';
$CFG->dataroot  = 'C:\\wamp64\\www\\ipacsi\\moodledata';
$CFG->admin     = 'admin';

$CFG->directorypermissions = 02777;
$CFG->debug = E_ALL | E_STRICT;
$CFG->debugdisplay = 1;
$CFG->themedesignermode = false;
$CFG->cachejs = true;
$CFG->langstringcache = true;
$CFG->alternative_file_system_class = '\tool_objectfs\s3_file_system';

require_once(__DIR__ . '/lib/setup.php');


// There is no php closing tag in this file,
// it is intentional because it prevents trailing whitespace problems!
