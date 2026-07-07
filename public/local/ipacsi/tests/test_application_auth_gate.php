<?php
/**
 * Testes do gate de autenticação unificado em application.php.
 * Executar: php public/local/ipacsi/tests/test_application_auth_gate.php
 */
define('CLI_SCRIPT', true);
require __DIR__ . '/../../../../config.php';
require_once($CFG->libdir . '/upgradelib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/local/ipacsi/lib.php');
require_once($CFG->dirroot . '/local/ipacsi/classes/form/application_standard_form.php');
require_once($CFG->dirroot . '/local/ipacsi/classes/form/application_cepach_form.php');
require_once($CFG->dirroot . '/user/lib.php');

use local_ipacsi\enrollment\application_submitter;
use local_ipacsi\enrollment\constants;
use local_ipacsi\enrollment\course_form_repository;
use local_ipacsi\enrollment\user_service;
use local_ipacsi\form\application_cepach_form;
use local_ipacsi\form\application_standard_form;

const IPACSI_TEST_PASSWORD = 'Test@Password123!';

function ag_ok(string $msg): void {
    echo "[OK] {$msg}\n";
}

function ag_fail(string $msg): void {
    echo "[FAIL] {$msg}\n";
    exit(1);
}

function ag_assert(bool $cond, string $msg): void {
    if (!$cond) {
        ag_fail($msg);
    }
    ag_ok($msg);
}

function ag_form_has_element(\moodleform $mform, string $name): bool {
    $reflection = new ReflectionClass($mform);
    $prop = $reflection->getProperty('_form');
    $prop->setAccessible(true);
    $quickform = $prop->getValue($mform);
    return $quickform->elementExists($name);
}

function ag_loggedin_user(): ?\stdClass {
    global $USER;
    return (isloggedin() && !isguestuser()) ? $USER : null;
}

function ag_create_applicant(string $email): \stdClass {
    global $CFG;

    $user = (object) [
        'auth' => 'manual',
        'confirmed' => 1,
        'policyagreed' => 0,
        'deleted' => 0,
        'suspended' => 0,
        'mnethostid' => $CFG->mnet_localhost_id,
        'username' => core_text::strtolower('ag' . random_string(8)),
        'password' => IPACSI_TEST_PASSWORD,
        'firstname' => 'Candidato',
        'lastname' => 'AuthGate',
        'email' => $email,
        'city' => 'Curitiba',
        'country' => 'BR',
    ];
    $user->id = (int) user_create_user($user, true, false);
    return $user;
}

echo "=== Testes gate autenticação — application.php ===\n\n";

$current = (int) get_config('local_ipacsi', 'version');
require_once($CFG->dirroot . '/local/ipacsi/db/upgrade.php');
xmldb_local_ipacsi_upgrade($current);

$configrepo = new course_form_repository();
$createdcourseids = [];
$createduserids = [];

function ag_setup_course(course_form_repository $configrepo, string $formtype, array &$createdcourseids): array {
    $suffix = random_string(6);
    $course = create_course((object) [
        'fullname' => 'Teste Auth Gate ' . $suffix,
        'shortname' => 'tag' . $suffix,
        'category' => 2,
    ]);
    $createdcourseids[] = (int) $course->id;

    $token = local_ipacsi_generate_public_token();
    $config = $configrepo->upsert_config((object) [
        'courseid' => (int) $course->id,
        'enabled' => 1,
        'formtype' => $formtype,
        'requiresapproval' => 1,
        'requiresdocuments' => $formtype === constants::FORM_CEPACH_FULL ? 1 : 0,
        'autoenrol' => 0,
        'publictoken' => $token,
    ]);

    return [$course, $config];
}

function ag_cleanup(array $createdcourseids, array $createduserids): void {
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
    [$coursecep, $configcep] = ag_setup_course($configrepo, constants::FORM_CEPACH_FULL, $createdcourseids);
    [$coursestd, $configstd] = ag_setup_course($configrepo, constants::FORM_STANDARD, $createdcourseids);

    $applicationurl = new moodle_url('/local/ipacsi/application.php', ['t' => $configcep->publictoken]);
    $wantsurl = $applicationurl->out_as_local_url(false);

    // 1. Visitante: gate ativo para standard e CEPACH.
    \core\session\manager::set_user(guest_user());
    ag_assert(ag_loggedin_user() === null, 'Sessão guest detectada');
    ag_assert(
        get_string('application_auth_title', 'local_ipacsi') === 'Inscrição no curso',
        'String application_auth_title carregada'
    );
    ag_assert(
        strpos(get_string('application_auth_intro', 'local_ipacsi'), 'conta no Moodle do IPACSI') !== false,
        'String application_auth_intro carregada'
    );

    $loginurl = new moodle_url('/login/index.php', ['wantsurl' => $wantsurl]);
    $signupurl = new moodle_url('/local/ipacsi/signup.php', ['t' => $configcep->publictoken]);
    ag_assert(strpos($loginurl->out(false), 'wantsurl=') !== false, 'Login URL inclui wantsurl');
    ag_assert(strpos($signupurl->out(false), '/local/ipacsi/signup.php') !== false, 'Signup URL aponta para signup.php do plugin');
    ag_assert(strpos($signupurl->out(false), 't=') !== false, 'Signup URL inclui token');
    ag_assert(strpos($wantsurl, 'application.php') !== false, 'wantsurl aponta para application.php');

    $authrequired = false;
    try {
        (new user_service())->resolve_logged_user();
    } catch (\moodle_exception $e) {
        $authrequired = ($e->errorcode === 'application_auth_required');
    }
    ag_assert($authrequired, 'Guest não pode submeter (application_auth_required)');

    // 2. Usuário autenticado + CEPACH: formulário com upload, sem senha.
    $emailcep = strtolower('ag-cepach-' . random_string(6) . '@example.invalid');
    $applicantcep = ag_create_applicant($emailcep);
    $createduserids[] = (int) $applicantcep->id;
    \core\session\manager::set_user($applicantcep);

    $mformcep = new application_cepach_form(null, [
        'token' => $configcep->publictoken,
        'loggedinuser' => $applicantcep,
        'requiresdocuments' => 1,
    ]);
    ag_assert(ag_form_has_element($mformcep, 'applicationdocuments'), 'CEPACH logado: filemanager presente');
    ag_assert(!ag_form_has_element($mformcep, 'password'), 'CEPACH logado: sem campo senha');

    // 3. Usuário autenticado + standard: sem senha, e-mail readonly.
    $emailstd = strtolower('ag-std-' . random_string(6) . '@example.invalid');
    $applicantstd = ag_create_applicant($emailstd);
    $createduserids[] = (int) $applicantstd->id;
    \core\session\manager::set_user($applicantstd);

    $mformstd = new application_standard_form(null, [
        'token' => $configstd->publictoken,
        'loggedinuser' => $applicantstd,
    ]);
    ag_assert(!ag_form_has_element($mformstd, 'password'), 'Standard logado: sem campo senha');
    ag_assert(ag_form_has_element($mformstd, 'emaildisplay'), 'Standard logado: e-mail readonly');

    // 4. Submit standard como usuário autenticado.
    $submitter = new application_submitter();
    $app = $submitter->submit_standard($configstd, (object) [
        'fullname' => fullname($applicantstd),
        'cpf' => '39053344705',
        'email' => $emailstd,
        'phone' => '41999998888',
        'city' => 'Curitiba',
        'uf' => 'PR',
    ]);
    ag_assert((int) $app->userid === (int) $applicantstd->id, 'Submit usa userid autenticado');
    $DB->delete_records('local_ipacsi_application_history', ['applicationid' => $app->id]);
    $DB->delete_records('local_ipacsi_applications', ['id' => $app->id]);

    \core\session\manager::set_user(get_admin());

} finally {
    ag_cleanup($createdcourseids, $createduserids);
    echo "\n[OK] Dados de teste removidos\n";
}

echo "\n=== Todos os testes do gate de autenticação passaram ===\n";
