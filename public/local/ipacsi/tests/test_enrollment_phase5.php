<?php
/**
 * Fase 5 — formulário público CEPACH completo + upload de documentos.
 * Executar: php public/local/ipacsi/tests/test_enrollment_phase5.php
 */
define('CLI_SCRIPT', true);
require __DIR__ . '/../../../../config.php';
require_once($CFG->libdir . '/upgradelib.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/local/ipacsi/lib.php');
require_once($CFG->dirroot . '/local/ipacsi/pluginfile.php');

const IPACSI_TEST_PASSWORD = 'Test@Password123!';

use local_ipacsi\enrollment\application_history_repository;
use local_ipacsi\enrollment\application_repository;
use local_ipacsi\enrollment\application_submitter;
use local_ipacsi\enrollment\approval_service;
use local_ipacsi\enrollment\constants;
use local_ipacsi\enrollment\course_form_repository;
use local_ipacsi\enrollment\data_helper;
use local_ipacsi\enrollment\document_service;

require_once($CFG->dirroot . '/user/lib.php');

function p5_ok(string $msg): void {
    echo "[OK] {$msg}\n";
}

function p5_fail(string $msg): void {
    echo "[FAIL] {$msg}\n";
    exit(1);
}

function p5_assert(bool $cond, string $msg): void {
    if (!$cond) {
        p5_fail($msg);
    }
    p5_ok($msg);
}

function p5_expect_exception(callable $fn, string $errorcode, string $msg): void {
    try {
        $fn();
        p5_fail($msg . ' (exceção esperada não lançada)');
    } catch (\moodle_exception $e) {
        p5_assert($e->errorcode === $errorcode, $msg);
    }
}

function p5_create_draft_files(int $count = 1, int $size = 100, string $ext = 'pdf'): int {
    global $USER;

    $draftitemid = file_get_unused_draft_itemid();
    $fs = get_file_storage();
    $usercontext = context_user::instance($USER->id);

    for ($i = 0; $i < $count; $i++) {
        $fs->create_file_from_string([
            'contextid' => $usercontext->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'doc' . $i . '.' . $ext,
        ], str_repeat('x', max(1, $size)));
    }

    return $draftitemid;
}

function p5_create_applicant(string $email): \stdClass {
    global $CFG;

    $user = (object) [
        'auth' => 'manual',
        'confirmed' => 1,
        'policyagreed' => 0,
        'deleted' => 0,
        'suspended' => 0,
        'mnethostid' => $CFG->mnet_localhost_id,
        'username' => core_text::strtolower('f5' . random_string(8)),
        'password' => IPACSI_TEST_PASSWORD,
        'firstname' => 'Candidato',
        'lastname' => 'CEPACH',
        'email' => $email,
        'city' => 'Curitiba',
        'country' => 'BR',
    ];
    $user->id = (int) user_create_user($user, true, false);
    \core\session\manager::set_user($user);
    return $user;
}

function p5_valid_cepach_formdata(string $cpf, string $email, int $draftitemid): \stdClass {
    return (object) [
        'fullname' => 'Candidato CEPACH Teste',
        'birthdate' => strtotime('1990-05-15'),
        'cpf' => $cpf,
        'rg' => '12.345.678-9',
        'email' => $email,
        'phone' => '(41) 98888-7777',
        'address_street' => 'Rua Teste',
        'address_number' => '100',
        'address_complement' => 'Sala 1',
        'address_district' => 'Centro',
        'city' => 'Curitiba',
        'uf' => 'PR',
        'cep' => '80010-000',
        'professional_activity' => 'Psicólogo',
        'course_modality' => constants::MODALITY_HYBRID_CURITIBA,
        'payment_option' => constants::PAYMENT_CAUDEM_CASH_5,
        'invoice_responsible' => constants::INVOICE_SELF,
        'financial_responsible_info' => '',
        'has_degree' => constants::DEGREE_DIPLOMA_AVAILABLE,
        'degree_area' => 'Psicologia',
        'applicationdocuments' => $draftitemid,
    ];
}

echo "=== Fase 5 — testes formulário CEPACH ===\n\n";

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

function p5_setup_cepach_course(
    course_form_repository $configrepo,
    int $requiresdocuments,
    array &$createdcourseids
): array {
    $suffix = random_string(6);
    $course = create_course((object) [
        'fullname' => 'Teste Fase5 CEPACH ' . $suffix,
        'shortname' => 'tf5' . $suffix,
        'category' => 1,
    ]);
    $createdcourseids[] = (int) $course->id;

    $token = local_ipacsi_generate_public_token();
    $config = $configrepo->upsert_config((object) [
        'courseid' => (int) $course->id,
        'enabled' => 1,
        'formtype' => constants::FORM_CEPACH_FULL,
        'requiresapproval' => 1,
        'requiresdocuments' => $requiresdocuments,
        'autoenrol' => 0,
        'publictoken' => $token,
    ]);

    return [$course, $config];
}

function p5_cleanup(array $createdapplicationids, array $createdcourseids, array $createduserids): void {
    global $DB;

    foreach ($createdapplicationids as $appid) {
        $fs = get_file_storage();
        $context = context_system::instance();
        $fs->delete_area_files($context->id, document_service::COMPONENT, document_service::FILEAREA, $appid);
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

$lintfiles = [
    $CFG->dirroot . '/local/ipacsi/application.php',
    $CFG->dirroot . '/local/ipacsi/pluginfile.php',
    $CFG->dirroot . '/local/ipacsi/classes/form/application_cepach_form.php',
    $CFG->dirroot . '/local/ipacsi/classes/enrollment/application_submitter.php',
    $CFG->dirroot . '/local/ipacsi/classes/enrollment/document_service.php',
    $CFG->dirroot . '/local/ipacsi/classes/enrollment/data_helper.php',
    $CFG->dirroot . '/local/ipacsi/application_view.php',
];

foreach ($lintfiles as $file) {
    $output = [];
    $code = 0;
    exec('php -l ' . escapeshellarg($file) . ' 2>&1', $output, $code);
    p5_assert($code === 0, 'php -l ' . basename($file));
}

try {
    // 1. Token cepach_full enabled.
    [$course, $config] = p5_setup_cepach_course($configrepo, 1, $createdcourseids);
    p5_assert($config->formtype === constants::FORM_CEPACH_FULL && (int) $config->enabled === 1,
        'Token cepach_full enabled configurado');

    $cpf1 = '39053344705';
    $email1 = strtolower('fase5-' . random_string(8) . '@example.invalid');
    $applicant = p5_create_applicant($email1);
    $createduserids[] = (int) $applicant->id;

    // File picker: context_user evita require_login($course) para candidatos não matriculados.
    $userctx = context_user::instance((int) $applicant->id);
    [, $repocourse] = get_context_info_array($userctx->id);
    p5_assert($repocourse === null, 'context_user não carrega curso para repository_ajax');

    $draft1 = p5_create_draft_files(1);
    $formdata = p5_valid_cepach_formdata($cpf1, $email1, $draft1);

    // 2–4. Envio válido.
    $application = $submitter->submit_cepach($config, $formdata);
    $createdapplicationids[] = (int) $application->id;
    $createduserids[] = (int) $application->userid;

    p5_assert($application->status === constants::STATUS_PENDING, 'Application pending');
    p5_assert($application->formtype === constants::FORM_CEPACH_FULL, 'formtype cepach_full');
    p5_assert($application->course_modality === constants::MODALITY_HYBRID_CURITIBA, 'course_modality salva');
    p5_assert($application->payment_option === constants::PAYMENT_CAUDEM_CASH_5, 'payment_option salva');
    p5_assert($application->has_degree === constants::DEGREE_DIPLOMA_AVAILABLE, 'has_degree salvo como string');
    p5_assert((int) $application->userid === (int) $applicant->id, 'Submit usa usuário autenticado');
    $userrecord = $DB->get_record('user', ['id' => (int) $application->userid], '*', MUST_EXIST);
    p5_assert((int) $userrecord->confirmed === 1, 'Usuário confirmed=1');

    $history = $DB->get_records('local_ipacsi_application_history', ['applicationid' => $application->id]);
    p5_assert(count($history) === 1, 'Histórico pending criado');
    $hist = reset($history);
    p5_assert($hist->status === constants::STATUS_PENDING && !empty($hist->observation),
        'Histórico CEPACH pending com observação');

    // 5. Sem matrícula.
    p5_assert(!is_enrolled(context_course::instance($course->id), (int) $application->userid),
        'Nenhuma matrícula criada');

    // 6. Upload salvo em applicationdocs (context_system).
    $savedfiles = document_service::get_files((int) $application->id);
    p5_assert(count($savedfiles) === 1, 'Upload salvo em applicationdocs');
    $savedfile = reset($savedfiles);
    p5_assert(
        (int) $savedfile->get_contextid() === (int) context_system::instance()->id,
        'Documento salvo em context_system'
    );
    p5_assert($savedfile->get_component() === document_service::COMPONENT, 'Documento no component local_ipacsi');
    p5_assert($savedfile->get_filearea() === document_service::FILEAREA, 'Documento em applicationdocs');

    // 7. Mais de 10 arquivos bloqueado.
    $draft11 = p5_create_draft_files(11);
    $err11 = document_service::validate_draft($draft11, true);
    p5_assert($err11 !== null, 'Mais de 10 arquivos bloqueado');

    // 8. Arquivo acima de 10 MB bloqueado.
    $draftbig = p5_create_draft_files(1, 10485761);
    $errbig = document_service::validate_draft($draftbig, true);
    p5_assert($errbig !== null, 'Arquivo acima de 10 MB bloqueado');

    // 9. Tipo inválido bloqueado.
    $draftexe = p5_create_draft_files(1, 100, 'exe');
    $errex = document_service::validate_draft($draftexe, true);
    p5_assert($errex !== null, 'Tipo inválido bloqueado');

    // 10. invoice_responsible=other sem info bloqueado.
    [$course2, $config2] = p5_setup_cepach_course($configrepo, 1, $createdcourseids);
    $email2 = strtolower('f5b-' . random_string(6) . '@example.invalid');
    p5_create_applicant($email2);
    $createduserids[] = (int) $USER->id;
    $draft2 = p5_create_draft_files(1);
    $baddata = p5_valid_cepach_formdata('52998224725', $email2, $draft2);
    $baddata->invoice_responsible = constants::INVOICE_OTHER;
    $baddata->financial_responsible_info = '';
    p5_expect_exception(
        fn() => $submitter->submit_cepach($config2, $baddata),
        'application_error_financial_responsible',
        'invoice_responsible=other sem dados bloqueado'
    );

    // 11. has_degree com diploma sem degree_area bloqueado.
    [$course3, $config3] = p5_setup_cepach_course($configrepo, 1, $createdcourseids);
    $email3 = strtolower('f5c-' . random_string(6) . '@example.invalid');
    p5_create_applicant($email3);
    $createduserids[] = (int) $USER->id;
    $draft3 = p5_create_draft_files(1);
    $baddata2 = p5_valid_cepach_formdata('11144477735', $email3, $draft3);
    $baddata2->degree_area = '';
    p5_expect_exception(
        fn() => $submitter->submit_cepach($config3, $baddata2),
        'application_error_degree_area',
        'has_degree com diploma sem degree_area bloqueado'
    );

    // 12. requiresdocuments=1 sem arquivo bloqueado.
    [$course4, $config4] = p5_setup_cepach_course($configrepo, 1, $createdcourseids);
    $email4 = strtolower('f5d-' . random_string(6) . '@example.invalid');
    p5_create_applicant($email4);
    $createduserids[] = (int) $USER->id;
    $nodocs = p5_valid_cepach_formdata('12345678909', $email4, 0);
    p5_expect_exception(
        fn() => $submitter->submit_cepach($config4, $nodocs),
        'application_documents_invalid',
        'requiresdocuments=1 sem arquivo bloqueado'
    );

    // 13. Duplicidade no mesmo curso.
    \core\session\manager::set_user($applicant);
    p5_expect_exception(
        fn() => $submitter->submit_cepach($config, $formdata),
        'application_duplicate',
        'Duplicidade por CPF/e-mail no mesmo curso bloqueada'
    );

    // 14. application_view lista documentos (via document_service).
    $viewfiles = document_service::get_files((int) $application->id);
    p5_assert(count($viewfiles) >= 1, 'application_view pode listar documentos');

    // 15. pluginfile bloqueia sem capability.
    \core\session\manager::set_user(guest_user());
    $canmanage = has_capability('local/ipacsi:manage', context_system::instance());
    p5_assert(!$canmanage, 'pluginfile: guest sem capability local/ipacsi:manage');
    \core\session\manager::set_user($admin);

    // 16. Aprovar CEPACH matricula usuário.
    $approval->approve((int) $application->id, (int) $admin->id);
    $approved = $apprepo->get_by_id((int) $application->id);
    p5_assert($approved->status === constants::STATUS_APPROVED, 'Aprovação CEPACH funciona');
    p5_assert(is_enrolled(context_course::instance($course->id), (int) $application->userid),
        'Aprovação CEPACH matricula usuário');

    // 17. Standard continua funcionando com usuário autenticado.
    $suffix = random_string(6);
    $coursestd = create_course((object) [
        'fullname' => 'Teste Fase5 Standard ' . $suffix,
        'shortname' => 'tf5s' . $suffix,
        'category' => 2,
    ]);
    $createdcourseids[] = (int) $coursestd->id;
    $configstd = $configrepo->upsert_config((object) [
        'courseid' => (int) $coursestd->id,
        'enabled' => 1,
        'formtype' => constants::FORM_STANDARD,
        'requiresapproval' => 1,
        'requiresdocuments' => 0,
        'autoenrol' => 0,
        'publictoken' => local_ipacsi_generate_public_token(),
    ]);
    $emailstd = strtolower('f5std-' . random_string(6) . '@example.invalid');
    p5_create_applicant($emailstd);
    $createduserids[] = (int) $USER->id;
    $appstd = $submitter->submit_standard($configstd, (object) [
        'fullname' => 'Standard Fase5',
        'cpf' => '15350946056',
        'email' => $emailstd,
        'phone' => '41999998888',
        'city' => 'Curitiba',
        'uf' => 'PR',
    ]);
    $createdapplicationids[] = (int) $appstd->id;
    p5_assert($appstd->formtype === constants::FORM_STANDARD, 'Standard continua funcionando');

} finally {
    p5_cleanup($createdapplicationids, $createdcourseids, $createduserids);
    echo "\n[OK] Dados de teste removidos\n";
}

echo "\n=== Todos os testes da Fase 5 passaram ===\n";
