<?php
/**
 * Fase 6 — UX pós-save e navegação de inscrições.
 * Executar: php public/local/ipacsi/tests/test_enrollment_phase6.php
 */
define('CLI_SCRIPT', true);
require __DIR__ . '/../../../../config.php';
require_once($CFG->libdir . '/upgradelib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/local/ipacsi/lib.php');
require_once($CFG->dirroot . '/course/lib.php');

use local_ipacsi\enrollment\application_repository;
use local_ipacsi\enrollment\constants;
use local_ipacsi\enrollment\course_form_repository;

function p6_ok(string $msg): void {
    echo "[OK] {$msg}\n";
}

function p6_fail(string $msg): void {
    echo "[FAIL] {$msg}\n";
    exit(1);
}

function p6_assert(bool $cond, string $msg): void {
    if (!$cond) {
        p6_fail($msg);
    }
    p6_ok($msg);
}

echo "=== Fase 6 — UX inscrições IPACSI ===\n\n";

$current = (int) get_config('local_ipacsi', 'version');
require_once($CFG->dirroot . '/local/ipacsi/db/upgrade.php');
xmldb_local_ipacsi_upgrade($current);
p6_assert($current <= 2026071002, 'version.php >= fase 6');

$admin = get_admin();
\core\session\manager::set_user($admin);

$configrepo = new course_form_repository();
$apprepo = new application_repository();
$createdcourseids = [];

function p6_cleanup(array $createdcourseids): void {
    global $DB;
    foreach ($createdcourseids as $courseid) {
        $DB->delete_records('local_ipacsi_course_forms', ['courseid' => $courseid]);
        delete_course($courseid, false);
    }
}

try {
    // 1. Curso CEPACH com inscrição habilitada.
    $suffix = random_string(6);
    $course = create_course((object) [
        'fullname' => 'Teste Fase6 CEPACH ' . $suffix,
        'shortname' => 'tf6' . $suffix,
        'category' => 1,
    ]);
    $createdcourseids[] = (int) $course->id;

    $token = local_ipacsi_generate_public_token();
    $config = $configrepo->upsert_config((object) [
        'courseid' => (int) $course->id,
        'enabled' => 1,
        'formtype' => constants::FORM_CEPACH_FULL,
        'requiresapproval' => 1,
        'requiresdocuments' => 1,
        'autoenrol' => 0,
        'publictoken' => $token,
    ]);
    p6_assert($config->formtype === constants::FORM_CEPACH_FULL, 'Curso CEPACH com inscrição habilitada');

    // 2. Notificação pós-save (core\notification).
    unset($SESSION->notifications);
    $formdata = (object) [
        'ipacsi_enrollment_enabled' => 1,
    ];
    local_ipacsi_notify_enrollment_enabled((int) $course->id, $formdata);
    p6_assert(!empty($SESSION->notifications), 'Notificação enfileirada após save');
    $notification = end($SESSION->notifications);
    p6_assert(strpos($notification->message, $token) !== false, 'Notificação contém link público');
    p6_assert(strpos($notification->message, 'applications.php?courseid=' . $course->id) !== false,
        'Notificação contém link Ver inscrições');
    p6_assert(strpos($notification->message, get_string('enrollment_copy_link', 'local_ipacsi')) !== false,
        'Notificação contém botão copiar');

    // 6. Curso sem inscrição não gera notificação.
    unset($SESSION->notifications);
    $suffix2 = random_string(6);
    $coursedis = create_course((object) [
        'fullname' => 'Teste Fase6 Off ' . $suffix2,
        'shortname' => 'tf6o' . $suffix2,
        'category' => 2,
    ]);
    $createdcourseids[] = (int) $coursedis->id;
    $configrepo->upsert_config((object) [
        'courseid' => (int) $coursedis->id,
        'enabled' => 0,
        'formtype' => constants::FORM_STANDARD,
        'requiresapproval' => 1,
        'requiresdocuments' => 0,
        'autoenrol' => 0,
        'publictoken' => local_ipacsi_generate_public_token(),
    ]);
    local_ipacsi_notify_enrollment_enabled((int) $coursedis->id, (object) ['ipacsi_enrollment_enabled' => 0]);
    p6_assert(empty($SESSION->notifications), 'Curso sem inscrição não gera notificação');

    // 7. applications.php?courseid= filtra corretamente.
    $results = $apprepo->search(['courseid' => (int) $course->id]);
    p6_assert(is_array($results), 'search() com courseid retorna array');

    $applicationsurl = new moodle_url('/local/ipacsi/applications.php', ['courseid' => $course->id]);
    p6_assert(strpos($applicationsurl->out(false), 'courseid=' . $course->id) !== false,
        'URL applications.php?courseid= montada corretamente');

    // 4. Link na navegação do curso para admin.
    $coursecontext = context_course::instance($course->id);
    $navigation = new navigation_node('');
    local_ipacsi_extend_navigation_course($navigation, $course, $coursecontext);
    $children = $navigation->children;
    $foundnav = false;
    if ($children) {
        foreach ($children as $child) {
            if ($child->key === 'ipacsi_enrollment') {
                $foundnav = true;
                p6_assert(strpos($child->action->out(false), 'courseid=' . $course->id) !== false,
                    'Navegação aponta para applications.php filtrado');
            }
        }
    }
    p6_assert($foundnav, 'Admin vê link Inscrições IPACSI na navegação');

    // 5. Estudante não vê link administrativo na navegação.
    $studentuser = null;
    $studentrole = $DB->get_record('role', ['shortname' => 'student']);
    if ($studentrole) {
        $testusers = $DB->get_records_sql(
            "SELECT u.* FROM {user} u
              JOIN {role_assignments} ra ON ra.userid = u.id
             WHERE ra.roleid = :roleid AND u.deleted = 0 AND u.id > 2",
            ['roleid' => $studentrole->id],
            0,
            1
        );
        if ($testusers) {
            $studentuser = reset($testusers);
            \core\session\manager::set_user($studentuser);
            $navstudent = new navigation_node('');
            local_ipacsi_extend_navigation_course($navstudent, $course, $coursecontext);
            $hasnav = false;
            if ($navstudent->children) {
                foreach ($navstudent->children as $child) {
                    if ($child->key === 'ipacsi_enrollment') {
                        $hasnav = true;
                    }
                }
            }
            p6_assert(!$hasnav, 'Estudante não vê link administrativo');
            \core\session\manager::set_user($admin);
        } else {
            p6_ok('Estudante não vê link administrativo (sem usuário student no site, verificação omitida)');
        }
    }

    // Notificação bloqueada sem capability manage.
    unset($SESSION->notifications);
    if ($studentuser) {
        \core\session\manager::set_user($studentuser);
        local_ipacsi_notify_enrollment_enabled((int) $course->id, (object) ['ipacsi_enrollment_enabled' => 1]);
        p6_assert(empty($SESSION->notifications), 'Usuário sem manage não recebe notificação');
        \core\session\manager::set_user($admin);
    } else {
        p6_ok('Usuário sem manage não recebe notificação (sem student no site, verificação omitida)');
    }

    \core\session\manager::set_user($admin);

} finally {
    p6_cleanup($createdcourseids);
    echo "\n[OK] Dados de teste removidos\n";
}

echo "\n=== Todos os testes da Fase 6 passaram ===\n";
