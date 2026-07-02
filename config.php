<?php  // Moodle configuration file

unset($CFG);
global $CFG;
$CFG = new stdClass();

$CFG->dbtype    = 'mysqli';
$CFG->dblibrary = 'native';
$CFG->dbhost    = 'localhost';
$CFG->dbname    = 'ipacsi_moodle';
$CFG->dbuser    = 'ipacsi_moodle';
$CFG->dbpass    = 'ktyUd(Fg_y/h:-(1';
$CFG->prefix    = 'mdl_';
$CFG->dboptions = array (
  'dbpersist' => 0,
  'dbport' => 3306,
  'dbsocket' => '',
  'dbcollation' => 'utf8mb4_bin',
);

$CFG->wwwroot   = 'https://moodle.ipacsi.com.br';
$CFG->dataroot  = '/home/ipacsi/web/moodle.ipacsi.com.br/private/moodledata';
$CFG->admin     = 'admin';

$CFG->directorypermissions = 02777;
$CFG->debug = 0;
$CFG->debugdisplay = 0;
$CFG->themedesignermode = false;
$CFG->cachejs = true;
$CFG->langstringcache = true;
$CFG->alternative_file_system_class = '\tool_objectfs\s3_file_system';

require_once(__DIR__ . '/lib/setup.php');


// There is no php closing tag in this file,
// it is intentional because it prevents trailing whitespace problems!
