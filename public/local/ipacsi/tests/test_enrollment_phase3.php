<?php
/**
 * Fase 3 — testes do formulário público de inscrição.
 * Executar: php public/local/ipacsi/tests/test_enrollment_phase3.php
 */
define('CLI_SCRIPT', true);
require __DIR__ . '/../../../../config.php';
require_once($CFG->libdir . '/upgradelib.php');
require_once($CFG->libdir . '/authlib.php');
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
use local_ipacsi\enrollment\user_service;

function p3_create_applicant(string $email): \stdClass {
    global $CFG;

    require_once($CFG->dirroot . '/user/lib.php');

    $user = (object) [
        'auth' => 'manual',
        'confirmed' => 1,
        'policyagreed' => 0,
        'deleted' => 0,
        'suspended' => 0,
        'mnethostid' => $CFG->mnet_localhost_id,
        'username' => core_text::strtolower('f3' . random_string(8)),
        'password' => IPACSI_TEST_PASSWORD,
        'firstname' => 'Maria',
        'lastname' => 'Teste Fase3',
        'email' => $email,
        'city' => 'Curitiba',
        'country' => 'BR',
    ];
    $user->id = (int) user_create_user($user, true, false);
    return $user;
}

function p3_ok(string $msg): void {
    echo "[OK] {$msg}\n";
}

function p3_fail(string $msg): void {
    echo "[FAIL] {$msg}\n";
    exit(1);
}

function p3_assert(bool $cond, string $msg): void {
    if (!$cond) {
        p3_fail($msg);
    }
    p3_ok($msg);
}

echo "=== Fase 3 — testes formulário público ===\n\n";

$current = (int) get_config('local_ipacsi', 'version');
require_once($CFG->dirroot . '/local/ipacsi/db/upgrade.php');
xmldb_local_ipacsi_upgrade($current);

$componentcache = $CFG->dataroot . '/cache/core_component.php';
if (file_exists($componentcache)) {
    unlink($componentcache);
}

\core\session\manager::set_user(get_admin());

// Valid test CPF (algorithm-checked).
$validcpf = '39053344705';
p3_assert(data_helper::is_valid_cpf($validcpf), 'CPF de teste válido');

$configrepo = new course_form_repository();
$apprepo = new application_repository();
$histrepo = new application_history_repository();
$submitter = new application_submitter();

$createdcourseids = [];
$createduserids = [];
$createdapplicationids = [];

function p3_setup_course(
    course_form_repository $configrepo,
    int $categoryid,
    string $formtype,
    int $enabled,
    array &$createdcourseids
): array {
    global $DB;

    $suffix = random_string(6);
    $course = create_course((object) [
        'fullname' => 'Teste Fase3 ' . $suffix,
        'shortname' => 'tf3' . $suffix,
        'category' => $categoryid,
    ]);
    $createdcourseids[] = (int) $course->id;

    $token = local_ipacsi_generate_public_token();
    $config = $configrepo->upsert_config((object) [
        'courseid' => (int) $course->id,
        'enabled' => $enabled,
        'formtype' => $formtype,
        'requiresapproval' => 1,
        'requiresdocuments' => $formtype === constants::FORM_CEPACH_FULL ? 1 : 0,
        'autoenrol' => 0,
        'publictoken' => $token,
    ]);

    return [$course, $config];
}

function p3_cleanup(
    array $createdapplicationids,
    array $createdcourseids,
    array $createduserids
): void {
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

try {
    // 1. Token inválido.
    p3_assert($configrepo->get_by_publictoken('tokeninexistente123') === false, 'Token inválido não encontrado');

    // 2. Token disabled.
    [$coursedis, $configdis] = p3_setup_course($configrepo, 2, constants::FORM_STANDARD, 0, $createdcourseids);
    p3_assert((int) $configdis->enabled === 0, 'Config disabled para teste');

    // 3. Token standard enabled.
    [$coursestd, $configstd] = p3_setup_course($configrepo, 2, constants::FORM_STANDARD, 1, $createdcourseids);
    p3_assert($configstd->formtype === constants::FORM_STANDARD && (int) $configstd->enabled === 1,
        'Token standard enabled configurado');

    $email1 = strtolower('fase3-' . random_string(8) . '@example.invalid');
    $applicant = p3_create_applicant($email1);
    $createduserids[] = (int) $applicant->id;
    \core\session\manager::set_user($applicant);

    $formdata = (object) [
        'fullname' => 'Maria Teste Fase3',
        'cpf' => $validcpf,
        'email' => $email1,
        'phone' => '(41) 99999-8888',
        'city' => 'Curitiba',
        'uf' => 'PR',
    ];

    // 4–6. Envio válido (usuário já autenticado).
    $application = $submitter->submit_standard($configstd, $formdata);
    $createdapplicationids[] = (int) $application->id;
    $userid = (int) $application->userid;

    p3_assert($userid === (int) $applicant->id, 'Submit usa usuário autenticado');
    p3_assert($application->status === constants::STATUS_PENDING, 'Application status pending');
    p3_assert($application->formtype === constants::FORM_STANDARD, 'Application formtype standard');

    $userrecord = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);
    p3_assert((int) $userrecord->confirmed === 1, 'Usuário confirmed=1');
    $loggedin = authenticate_user_login($userrecord->username, IPACSI_TEST_PASSWORD, true);
    p3_assert($loggedin !== false, 'Senha do usuário permite login');

    $history = $DB->get_records('local_ipacsi_application_history', ['applicationid' => $application->id]);
    p3_assert(count($history) === 1, 'Histórico pending criado');
    $hist = reset($history);
    p3_assert($hist->status === constants::STATUS_PENDING, 'Histórico status pending');

    // 10. Sem matrícula.
    p3_assert(!is_enrolled(context_course::instance($coursestd->id), $userid),
        'Usuário não matriculado no curso');

    // 7. Duplicata mesmo curso.
    $duplicateblocked = false;
    try {
        $submitter->submit_standard($configstd, $formdata);
    } catch (\moodle_exception $e) {
        $duplicateblocked = ($e->errorcode === 'application_duplicate');
    }
    p3_assert($duplicateblocked, 'Duplicata no mesmo curso bloqueada');

    // 8. Mesmo usuário em outro curso — permitido.
    [$courseother, $configother] = p3_setup_course($configrepo, 2, constants::FORM_STANDARD, 1, $createdcourseids);
    $appother = $submitter->submit_standard($configother, (object) [
        'fullname' => 'Maria Teste Fase3',
        'cpf' => '52998224725',
        'email' => $email1,
        'phone' => '(41) 99999-8888',
        'city' => 'Curitiba',
        'uf' => 'PR',
    ]);
    $createdapplicationids[] = (int) $appother->id;
    p3_assert((int) $appother->userid === $userid, 'Mesmo usuário pode inscrever em outro curso');

    // 9. Guest não pode submeter.
    \core\session\manager::set_user(guest_user());
    $guestblocked = false;
    try {
        (new user_service())->resolve_logged_user();
    } catch (\moodle_exception $e) {
        $guestblocked = ($e->errorcode === 'application_auth_required');
    }
    p3_assert($guestblocked, 'Guest bloqueado no submit');
    \core\session\manager::set_user($applicant);

    // --- Usuário logado (continuação) ---
    [$courselogged, $configlogged] = p3_setup_course($configrepo, 2, constants::FORM_STANDARD, 1, $createdcourseids);
    $formlogged = (object) [
        'fullname' => fullname($userrecord),
        'cpf' => '11144477735',
        'email' => $email1,
        'phone' => '(41) 98888-7777',
        'city' => 'Curitiba',
        'uf' => 'PR',
    ];
    p3_assert(data_helper::is_valid_cpf($formlogged->cpf), 'CPF segundo curso válido');
    $applogged = $submitter->submit_standard($configlogged, $formlogged);
    $createdapplicationids[] = (int) $applogged->id;
    p3_assert((int) $applogged->userid === $userid, 'Usuário logado usa mesmo userid');
    p3_assert(!is_enrolled(context_course::instance($courselogged->id), $userid),
        'Usuário logado não matriculado antes da aprovação');

    $mismatchblocked = false;
    try {
        $formbad = (object) [
            'fullname' => fullname($userrecord),
            'cpf' => '12345678909',
            'email' => strtolower('outro-' . random_string(6) . '@example.invalid'),
            'phone' => '(41) 98888-7777',
            'city' => 'Curitiba',
            'uf' => 'PR',
        ];
        p3_assert(data_helper::is_valid_cpf($formbad->cpf), 'CPF mismatch teste válido');
        [$coursemismatch, $configmismatch] = p3_setup_course($configrepo, 2, constants::FORM_STANDARD, 1, $createdcourseids);
        $submitter->submit_standard($configmismatch, $formbad);
    } catch (\moodle_exception $e) {
        $mismatchblocked = ($e->errorcode === 'application_email_mismatch');
    }
    p3_assert($mismatchblocked, 'Usuário logado não pode alterar e-mail');

    $duplogged = false;
    try {
        $submitter->submit_standard($configlogged, $formlogged);
    } catch (\moodle_exception $e) {
        $duplogged = ($e->errorcode === 'application_duplicate');
    }
    p3_assert($duplogged, 'Duplicidade no mesmo curso bloqueada (logado)');

    $admin = get_admin();
    \core\session\manager::set_user($admin);
    (new approval_service())->approve((int) $applogged->id, (int) $admin->id);
    \core\session\manager::set_user($userrecord);
    p3_assert(is_enrolled(context_course::instance($courselogged->id), $userid),
        'Aprovação matricula usuário logado');

    \core\session\manager::set_user(get_admin());

    // exists_active helper.
    p3_assert($apprepo->exists_active_for_course_by_cpf_or_email((int) $coursestd->id, $validcpf, $email1),
        'exists_active_for_course_by_cpf_or_email positivo');
    p3_assert(!$apprepo->exists_active_for_course_by_cpf_or_email((int) $coursestd->id, '00000000000', 'nao@existe.invalid'),
        'exists_active_for_course_by_cpf_or_email negativo');

    // CEPACH config — formtype check.
    [$coursecep, $configcep] = p3_setup_course($configrepo, 1, constants::FORM_CEPACH_FULL, 1, $createdcourseids);
    p3_assert($configcep->formtype === constants::FORM_CEPACH_FULL, 'Config CEPACH disponível');

} finally {
    p3_cleanup($createdapplicationids, $createdcourseids, $createduserids);
    echo "\n[OK] Dados de teste removidos\n";
}

echo "\n=== Todos os testes da Fase 3 passaram ===\n";
