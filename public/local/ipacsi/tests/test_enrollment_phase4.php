<?php
/**
 * Fase 4 — painel administrativo de aprovação de inscrições.
 * Executar: php public/local/ipacsi/tests/test_enrollment_phase4.php
 */
define('CLI_SCRIPT', true);
require __DIR__ . '/../../../../config.php';
require_once($CFG->libdir . '/upgradelib.php');
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/local/ipacsi/lib.php');

const IPACSI_TEST_PASSWORD = 'Test@Password123!';

use local_ipacsi\enrollment\application_history_repository;
use local_ipacsi\enrollment\application_repository;
use local_ipacsi\enrollment\application_submitter;
use local_ipacsi\enrollment\approval_service;
use local_ipacsi\enrollment\constants;
use local_ipacsi\enrollment\course_form_repository;
use local_ipacsi\enrollment\data_helper;

require_once($CFG->dirroot . '/user/lib.php');

function p4_ok(string $msg): void {
    echo "[OK] {$msg}\n";
}

function p4_fail(string $msg): void {
    echo "[FAIL] {$msg}\n";
    exit(1);
}

function p4_assert(bool $cond, string $msg): void {
    if (!$cond) {
        p4_fail($msg);
    }
    p4_ok($msg);
}

function p4_expect_exception(callable $fn, string $errorcode, string $msg): void {
    try {
        $fn();
        p4_fail($msg . ' (exceção esperada não lançada)');
    } catch (\moodle_exception $e) {
        p4_assert($e->errorcode === $errorcode, $msg);
    }
}

echo "=== Fase 4 — testes painel de aprovação ===\n\n";

$current = (int) get_config('local_ipacsi', 'version');
require_once($CFG->dirroot . '/local/ipacsi/db/upgrade.php');
xmldb_local_ipacsi_upgrade($current);

$componentcache = $CFG->dataroot . '/cache/core_component.php';
if (file_exists($componentcache)) {
    unlink($componentcache);
}

$admin = get_admin();
\core\session\manager::set_user($admin);

$configrepo = new course_form_repository();
$apprepo = new application_repository();
$histrepo = new application_history_repository();
$submitter = new application_submitter();
$approval = new approval_service();

$createdcourseids = [];
$createduserids = [];
$createdapplicationids = [];

$validcpf = '39053344705';

function p4_setup_course(
    course_form_repository $configrepo,
    int $categoryid,
    array &$createdcourseids,
    bool $removemanualenrol = false
): array {
    $suffix = random_string(6);
    $course = create_course((object) [
        'fullname' => 'Teste Fase4 ' . $suffix,
        'shortname' => 'tf4' . $suffix,
        'category' => $categoryid,
    ]);
    $createdcourseids[] = (int) $course->id;

    if ($removemanualenrol) {
        global $DB;
        $DB->delete_records('enrol', ['courseid' => $course->id, 'enrol' => 'manual']);
    }

    $token = local_ipacsi_generate_public_token();
    $config = $configrepo->upsert_config((object) [
        'courseid' => (int) $course->id,
        'enabled' => 1,
        'formtype' => constants::FORM_STANDARD,
        'requiresapproval' => 1,
        'requiresdocuments' => 0,
        'autoenrol' => 0,
        'publictoken' => $token,
    ]);

    return [$course, $config];
}

function p4_create_applicant(string $email): \stdClass {
    global $CFG;

    $user = (object) [
        'auth' => 'manual',
        'confirmed' => 1,
        'policyagreed' => 0,
        'deleted' => 0,
        'suspended' => 0,
        'mnethostid' => $CFG->mnet_localhost_id,
        'username' => core_text::strtolower('f4' . random_string(8)),
        'password' => IPACSI_TEST_PASSWORD,
        'firstname' => 'Aluno',
        'lastname' => 'Fase4',
        'email' => $email,
        'city' => 'Curitiba',
        'country' => 'BR',
    ];
    $user->id = (int) user_create_user($user, true, false);
    \core\session\manager::set_user($user);
    return $user;
}

function p4_submit_pending(
    application_submitter $submitter,
    $config,
    string $cpf,
    array &$createdapplicationids,
    array &$createduserids
): \stdClass {
    $email = strtolower('fase4-' . random_string(8) . '@example.invalid');
    $applicant = p4_create_applicant($email);
    $createduserids[] = (int) $applicant->id;

    $formdata = (object) [
        'fullname' => 'Aluno Fase4 ' . random_string(4),
        'cpf' => $cpf,
        'email' => $email,
        'phone' => '(41) 98888-7777',
        'city' => 'Curitiba',
        'uf' => 'PR',
    ];
    $application = $submitter->submit_standard($config, $formdata);
    $createdapplicationids[] = (int) $application->id;
    return $application;
}

function p4_cleanup(array $createdapplicationids, array $createdcourseids, array $createduserids): void {
    global $DB;

    foreach ($createdapplicationids as $appid) {
        $DB->delete_records('local_ipacsi_application_history', ['applicationid' => $appid]);
        $DB->delete_records('local_ipacsi_applications', ['id' => $appid]);
    }
    foreach ($createdcourseids as $courseid) {
        $DB->delete_records('local_ipacsi_course_forms', ['courseid' => $courseid]);
        delete_course($courseid, false);
    }
    foreach ($createduserids as $userid) {
        if ($userid > 2) {
            $user = $DB->get_record('user', ['id' => $userid]);
            if ($user) {
                delete_user($user);
            }
        }
    }
}

function p4_user_is_student(int $courseid, int $userid): bool {
    global $DB;
    $context = context_course::instance($courseid);
    if (!is_enrolled($context, $userid, '', true)) {
        return false;
    }
    $studentroleid = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
    $roles = get_user_roles($context, $userid, true);
    foreach ($roles as $role) {
        if ((int) $role->roleid === $studentroleid) {
            return true;
        }
    }
    return false;
}

$lintfiles = [
    $CFG->dirroot . '/local/ipacsi/applications.php',
    $CFG->dirroot . '/local/ipacsi/application_view.php',
    $CFG->dirroot . '/local/ipacsi/application_action.php',
    $CFG->dirroot . '/local/ipacsi/classes/enrollment/approval_service.php',
    $CFG->dirroot . '/local/ipacsi/classes/enrollment/application_repository.php',
    $CFG->dirroot . '/local/ipacsi/classes/enrollment/application_history_repository.php',
];

foreach ($lintfiles as $file) {
    $output = [];
    $code = 0;
    exec('php -l ' . escapeshellarg($file) . ' 2>&1', $output, $code);
    p4_assert($code === 0, 'php -l ' . basename($file));
}

try {
    // 1–3. Curso, config standard, application pending.
    [$course, $config] = p4_setup_course($configrepo, 2, $createdcourseids);
    p4_assert((int) $config->enabled === 1 && $config->formtype === constants::FORM_STANDARD,
        'Config standard enabled');

    $application = p4_submit_pending($submitter, $config, $validcpf, $createdapplicationids, $createduserids);
    p4_assert($application->status === constants::STATUS_PENDING, 'Application pending criada');
    $userrecord = $DB->get_record('user', ['id' => (int) $application->userid], '*', MUST_EXIST);
    p4_assert((int) $userrecord->confirmed === 1, 'Usuário criado com confirmed=1');

    // 4–5. Aprovar inscrição.
    $approval->approve((int) $application->id, (int) $admin->id, 'Aprovado em teste');
    $approved = $apprepo->get_by_id((int) $application->id);
    p4_assert($approved->status === constants::STATUS_APPROVED, 'Status approved após aprovação');
    p4_assert(!empty($approved->approvedby), 'approvedby preenchido');
    p4_assert(!empty($approved->approvedat), 'approvedat preenchido');

    $histapproved = $DB->get_records('local_ipacsi_application_history', [
        'applicationid' => $application->id,
        'status' => constants::STATUS_APPROVED,
    ]);
    p4_assert(count($histapproved) >= 1, 'Histórico approved criado');
    p4_assert(p4_user_is_student((int) $course->id, (int) $application->userid),
        'Usuário matriculado como student');

    // 6. Aprovar novamente bloqueado.
    p4_expect_exception(
        fn() => $approval->approve((int) $application->id, (int) $admin->id),
        'application_not_pending',
        'Segunda aprovação bloqueada'
    );

    // 7. Rejeitar inscrição pending.
    [$course2, $config2] = p4_setup_course($configrepo, 2, $createdcourseids);
    $pendingreject = p4_submit_pending($submitter, $config2, '52998224725', $createdapplicationids, $createduserids);
    $approval->reject((int) $pendingreject->id, (int) $admin->id, 'Rejeitado em teste');
    $rejected = $apprepo->get_by_id((int) $pendingreject->id);
    p4_assert($rejected->status === constants::STATUS_REJECTED, 'Status rejected');
    p4_assert(!empty($rejected->rejectedby) && !empty($rejected->rejectedat), 'rejectedby/rejectedat preenchidos');

    // 8. Rejeitar approved bloqueado.
    p4_expect_exception(
        fn() => $approval->reject((int) $application->id, (int) $admin->id),
        'application_not_pending',
        'Rejeitar approved bloqueado'
    );

    // 9. Cancelar pending.
    [$course3, $config3] = p4_setup_course($configrepo, 2, $createdcourseids);
    $pendingcancel = p4_submit_pending($submitter, $config3, '11144477735', $createdapplicationids, $createduserids);
    p4_assert(data_helper::is_valid_cpf('11144477735'), 'CPF cancelamento válido');
    $approval->cancel((int) $pendingcancel->id, (int) $admin->id, 'Cancelado em teste');
    $cancelled = $apprepo->get_by_id((int) $pendingcancel->id);
    p4_assert($cancelled->status === constants::STATUS_CANCELLED, 'Status cancelled');

    // 10. Curso sem enrol_manual — cria instância automaticamente.
    [$coursenomanual, $confignomanual] = p4_setup_course($configrepo, 2, $createdcourseids, true);
    $hadmanual = $DB->record_exists('enrol', ['courseid' => $coursenomanual->id, 'enrol' => 'manual']);
    p4_assert(!$hadmanual, 'Curso sem instância manual antes da aprovação');

    $appnomanual = p4_submit_pending($submitter, $confignomanual, '12345678909', $createdapplicationids, $createduserids);
    p4_assert(data_helper::is_valid_cpf('12345678909'), 'CPF enrol manual válido');
    $approval->approve((int) $appnomanual->id, (int) $admin->id);
    $hasmanual = $DB->record_exists('enrol', [
        'courseid' => $coursenomanual->id,
        'enrol' => 'manual',
        'status' => ENROL_INSTANCE_ENABLED,
    ]);
    p4_assert($hasmanual, 'Instância enrol_manual criada automaticamente');
    p4_assert(p4_user_is_student((int) $coursenomanual->id, (int) $appnomanual->userid),
        'Matrícula após criação automática de enrol_manual');

    // Repository search.
    $results = $apprepo->search(['courseid' => (int) $course->id, 'status' => constants::STATUS_APPROVED]);
    p4_assert(!empty($results), 'search() retorna inscrições aprovadas do curso');

    $detail = $apprepo->get_with_course_and_user((int) $application->id);
    p4_assert($detail && !empty($detail->coursename), 'get_with_course_and_user() retorna curso');

    // 12. Formulário público Fase 3 continua funcionando.
    [$coursep3, $configp3] = p4_setup_course($configrepo, 2, $createdcourseids);
    $appp3 = p4_submit_pending($submitter, $configp3, '15350946056', $createdapplicationids, $createduserids);
    p4_assert(data_helper::is_valid_cpf('15350946056'), 'CPF fase3 válido');
    p4_assert($appp3->status === constants::STATUS_PENDING, 'Fase 3 submit_standard continua funcionando');

} finally {
    p4_cleanup($createdapplicationids, $createdcourseids, $createduserids);
    echo "\n[OK] Dados de teste removidos\n";
}

echo "\n=== Todos os testes da Fase 4 passaram ===\n";
