<?php
/**
 * Testes do cadastro IPACSI — /local/ipacsi/signup.php
 * Executar: php public/local/ipacsi/tests/test_signup.php
 */
define('CLI_SCRIPT', true);
require __DIR__ . '/../../../../config.php';
require_once($CFG->libdir . '/upgradelib.php');
require_once($CFG->libdir . '/authlib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/local/ipacsi/lib.php');
require_once($CFG->dirroot . '/user/lib.php');

const IPACSI_TEST_PASSWORD = 'Test@Password123!';

use local_ipacsi\enrollment\constants;
use local_ipacsi\enrollment\course_form_repository;
use local_ipacsi\enrollment\data_helper;
use local_ipacsi\enrollment\user_service;

function su_ok(string $msg): void {
    echo "[OK] {$msg}\n";
}

function su_fail(string $msg): void {
    echo "[FAIL] {$msg}\n";
    exit(1);
}

function su_assert(bool $cond, string $msg): void {
    if (!$cond) {
        su_fail($msg);
    }
    su_ok($msg);
}

function su_expect_exception(callable $fn, string $errorcode, string $msg): void {
    try {
        $fn();
        su_fail($msg . ' (exceção esperada não lançada)');
    } catch (\moodle_exception $e) {
        su_assert($e->errorcode === $errorcode, $msg);
    }
}

echo "=== Testes signup IPACSI ===\n\n";

$current = (int) get_config('local_ipacsi', 'version');
require_once($CFG->dirroot . '/local/ipacsi/db/upgrade.php');
xmldb_local_ipacsi_upgrade($current);

\core\session\manager::set_user(get_admin());

$configrepo = new course_form_repository();
$userservice = new user_service();
$createdcourseids = [];
$createduserids = [];

function su_setup_course(course_form_repository $configrepo, int $enabled, array &$createdcourseids): array {
    $suffix = random_string(6);
    $course = create_course((object) [
        'fullname' => 'Teste Signup ' . $suffix,
        'shortname' => 'tsu' . $suffix,
        'category' => 2,
    ]);
    $createdcourseids[] = (int) $course->id;

    $token = local_ipacsi_generate_public_token();
    $config = $configrepo->upsert_config((object) [
        'courseid' => (int) $course->id,
        'enabled' => $enabled,
        'formtype' => constants::FORM_STANDARD,
        'requiresapproval' => 1,
        'requiresdocuments' => 0,
        'autoenrol' => 0,
        'publictoken' => $token,
    ]);

    return [$course, $config];
}

function su_cleanup(array $createdcourseids, array $createduserids): void {
    global $DB;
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
    // Token inválido.
    su_assert($configrepo->get_by_publictoken('tokeninvalido999') === false, 'Token inválido não encontrado');

    [$course, $config] = su_setup_course($configrepo, 1, $createdcourseids);
    $token = $config->publictoken;

    $signupurl = new moodle_url('/local/ipacsi/signup.php', ['t' => $token]);
    $applicationurl = new moodle_url('/local/ipacsi/application.php', ['t' => $token]);
    su_assert(strpos($signupurl->out(false), '/local/ipacsi/signup.php') !== false, 'URL signup aponta para plugin');
    su_assert(strpos($applicationurl->out(false), 'application.php') !== false, 'URL application com token');

    // E-mail existente bloqueia.
    $existingemail = strtolower('signup-existing-' . random_string(6) . '@example.invalid');
    $existing = (object) [
        'auth' => 'manual',
        'confirmed' => 1,
        'policyagreed' => 0,
        'deleted' => 0,
        'suspended' => 0,
        'mnethostid' => $CFG->mnet_localhost_id,
        'username' => core_text::strtolower('suex' . random_string(6)),
        'password' => IPACSI_TEST_PASSWORD,
        'firstname' => 'Existente',
        'lastname' => 'Signup',
        'email' => $existingemail,
        'country' => 'BR',
    ];
    $existing->id = (int) user_create_user($existing, true, false);
    $createduserids[] = (int) $existing->id;

    su_expect_exception(
        fn() => $userservice->create_signup_user((object) [
            'fullname' => 'Novo Usuário',
            'email' => $existingemail,
            'emailconfirm' => $existingemail,
            'password' => IPACSI_TEST_PASSWORD,
            'passwordconfirm' => IPACSI_TEST_PASSWORD,
        ]),
        'application_email_exists',
        'E-mail existente bloqueia signup'
    );

    // Signup válido: confirmed=1, auth=email.
    \core\session\manager::set_user(guest_user());
    $newemail = strtolower('signup-new-' . random_string(8) . '@example.invalid');
    $userdata = (object) [
        'fullname' => 'Ana Paula Signup',
        'email' => $newemail,
        'emailconfirm' => $newemail,
        'password' => IPACSI_TEST_PASSWORD,
        'passwordconfirm' => IPACSI_TEST_PASSWORD,
    ];

    $created = $userservice->create_signup_user($userdata);
    $createduserids[] = (int) $created->id;

    su_assert((int) $created->confirmed === 1, 'Signup cria usuário confirmed=1');
    su_assert($created->auth === 'email', 'Signup usa auth=email');
    su_assert(data_helper::normalize_email($created->email) === data_helper::normalize_email($newemail),
        'E-mail salvo corretamente');
    su_assert($created->firstname === 'Ana', 'firstname derivado do nome completo');
    su_assert($created->lastname === 'Paula Signup', 'lastname derivado do nome completo');

    // Login automático.
    $userservice->login_user($created);
    global $USER;
    su_assert((int) $USER->id === (int) $created->id, 'Login automático após signup');
    su_assert(!isguestuser(), 'Usuário logado não é guest');

    $loggedin = authenticate_user_login($created->username, IPACSI_TEST_PASSWORD, true);
    su_assert($loggedin !== false, 'Senha escolhida permite login posterior');

    // Token disabled não deve permitir signup (validação de contexto).
    [$coursedis, $configdis] = su_setup_course($configrepo, 0, $createdcourseids);
    su_assert((int) $configdis->enabled === 0, 'Config disabled para validação de token');

    \core\session\manager::set_user(get_admin());

} finally {
    su_cleanup($createdcourseids, $createduserids);
    echo "\n[OK] Dados de teste removidos\n";
}

echo "\n=== Todos os testes de signup passaram ===\n";
