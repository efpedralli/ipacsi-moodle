<?php
/**
 * Fase 1 — teste temporário de upgrade + repositories.
 * Executar: php public/local/ipacsi/tests/test_enrollment_phase1.php
 */
define('CLI_SCRIPT', true);
require __DIR__ . '/../../../../config.php';

use local_ipacsi\enrollment\application_history_repository;
use local_ipacsi\enrollment\application_repository;
use local_ipacsi\enrollment\constants;
use local_ipacsi\enrollment\course_form_repository;

function phase1_ok(string $msg): void {
    echo "[OK] {$msg}\n";
}

function phase1_fail(string $msg): void {
    echo "[FAIL] {$msg}\n";
    exit(1);
}

echo "=== Fase 1 — teste enrollment ===\n\n";

// 1. Versão do plugin.
$plugin = new stdClass();
require $CFG->dirroot . '/local/ipacsi/version.php';
if ($plugin->version < 2026070600) {
    phase1_fail('version.php deve ser >= 2026070600, encontrado: ' . $plugin->version);
}
phase1_ok('version.php = ' . $plugin->version);

// 2. Upgrade do plugin local_ipacsi.
$current = (int) get_config('local_ipacsi', 'version');
echo "Versão instalada antes: {$current}\n";

require_once $CFG->libdir . '/upgradelib.php';
require_once $CFG->dirroot . '/local/ipacsi/db/upgrade.php';
xmldb_local_ipacsi_upgrade($current);

$newversion = (int) get_config('local_ipacsi', 'version');
if ($newversion < 2026070600) {
    phase1_fail('Upgrade não aplicou versão 2026070600, versão atual: ' . $newversion);
}
phase1_ok('Upgrade aplicado, versão DB = ' . $newversion);

// 3. Tabelas existem.
$tables = [
    'local_ipacsi_course_forms',
    'local_ipacsi_applications',
    'local_ipacsi_application_history',
];
foreach ($tables as $table) {
    if (!$DB->get_manager()->table_exists(new xmldb_table($table))) {
        phase1_fail("Tabela ausente: {$table}");
    }
    phase1_ok("Tabela existe: {$table}");
}

// 4. Índices (via XMLDB manager).
$indexchecks = [
    'local_ipacsi_course_forms' => [
        ['courseid_unique', XMLDB_INDEX_UNIQUE, ['courseid']],
    ],
    'local_ipacsi_applications' => [
        ['cpf', XMLDB_INDEX_NOTUNIQUE, ['cpf']],
        ['email', XMLDB_INDEX_NOTUNIQUE, ['email']],
        ['courseid_status', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'status']],
    ],
    'local_ipacsi_application_history' => [
        ['applicationid', XMLDB_INDEX_NOTUNIQUE, ['applicationid']],
    ],
];
$dbman = $DB->get_manager();
foreach ($indexchecks as $table => $indexes) {
    $xmldbtable = new xmldb_table($table);
    foreach ($indexes as [$name, $type, $fields]) {
        $index = new xmldb_index($name, $type, $fields);
        if (!$dbman->index_exists($xmldbtable, $index)) {
            phase1_fail("Índice {$name} não encontrado em {$table}");
        }
        phase1_ok("Índice {$name} em {$table}");
    }
}

// 5. Teste repositories com curso real (course 7 = workshop).
$testcourseid = 7;
if (!$DB->record_exists('course', ['id' => $testcourseid])) {
    $testcourseid = (int) $DB->get_field_sql('SELECT MIN(id) FROM {course} WHERE id > 1');
}
echo "\nCurso de teste: {$testcourseid}\n";

$formrepo = new course_form_repository();
$apprepo = new application_repository();
$histrepo = new application_history_repository();

$config = $formrepo->create_default_for_course($testcourseid, constants::FORM_STANDARD);
if (!$config || (int) $config->courseid !== $testcourseid) {
    phase1_fail('create_default_for_course falhou');
}
phase1_ok('create_default_for_course id=' . $config->id);

$fetched = $formrepo->get_by_courseid($testcourseid);
if (!$fetched || (int) $fetched->id !== (int) $config->id) {
    phase1_fail('get_by_courseid falhou');
}
phase1_ok('get_by_courseid confirmado');

$application = $apprepo->create((object) [
    'courseid' => $testcourseid,
    'formtype' => constants::FORM_STANDARD,
    'fullname' => 'Teste Fase 1 IPACSI',
    'email' => 'fase1-test-' . time() . '@example.invalid',
    'cpf' => '00000000000',
]);
if ($application->status !== constants::STATUS_PENDING) {
    phase1_fail('create application status incorreto');
}
phase1_ok('application criada id=' . $application->id . ' status=pending');

$histrepo->add($application->id, constants::STATUS_PENDING, null, 'Inscrição recebida (teste)');
phase1_ok('histórico pending criado');

$apprepo->update_status($application->id, constants::STATUS_REJECTED, 2);
$updated = $apprepo->get_by_id($application->id);
if ($updated->status !== constants::STATUS_REJECTED) {
    phase1_fail('update_status para rejected falhou, status=' . $updated->status);
}
phase1_ok('status atualizado para rejected');

$histrepo->add($application->id, constants::STATUS_REJECTED, 2, 'Rejeitado em teste');
phase1_ok('histórico rejected criado');

// 6. Observers ainda registrados.
$observers = \core\event\manager::get_all_observers();
$ipacsievents = 0;
foreach ($observers as $list) {
    foreach ($list as $obs) {
        $callable = is_array($obs) ? ($obs['callable'] ?? '') : ($obs->callable ?? '');
        if (strpos($callable, 'local_ipacsi') !== false) {
            $ipacsievents++;
        }
    }
}
if ($ipacsievents < 3) {
    phase1_fail('Observers IPACSI esperados >= 3, encontrados: ' . $ipacsievents);
}
phase1_ok('Observers IPACSI registrados: ' . $ipacsievents);

// 7. Limpeza dos registros de teste.
$appid = (int) $application->id;
$configid = (int) $config->id;
$DB->delete_records('local_ipacsi_application_history', ['applicationid' => $appid]);
$DB->delete_records('local_ipacsi_applications', ['id' => $appid]);
$DB->delete_records('local_ipacsi_course_forms', ['id' => $configid]);
phase1_ok("Registros de teste removidos (application {$appid}, config {$configid})");

echo "\n=== Todos os testes da Fase 1 passaram ===\n";
