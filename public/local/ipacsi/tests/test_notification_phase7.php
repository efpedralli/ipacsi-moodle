<?php
/**
 * Fase 7 — notificações por e-mail do módulo de inscrições.
 * Executar: php public/local/ipacsi/tests/test_notification_phase7.php
 */
define('CLI_SCRIPT', true);
require __DIR__ . '/../../../../config.php';
require_once($CFG->libdir . '/upgradelib.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/local/ipacsi/lib.php');
require_once($CFG->dirroot . '/user/lib.php');

const IPACSI_TEST_PASSWORD = 'Test@Password123!';

use local_ipacsi\enrollment\application_repository;
use local_ipacsi\enrollment\application_submitter;
use local_ipacsi\enrollment\approval_service;
use local_ipacsi\enrollment\constants;
use local_ipacsi\enrollment\course_form_repository;
use local_ipacsi\enrollment\notification_service;

/**
 * Records outbound notifications without calling email_to_user().
 */
class notification_service_recorder extends notification_service {
    /** @var array<int, array<string, mixed>> */
    public static array $sent = [];

    public static function reset(): void {
        self::$sent = [];
    }

    protected function send_mail(
        string $type,
        \stdClass $to,
        string $subject,
        string $templatename,
        array $context,
        ?int $applicationid,
        ?int $userid
    ): bool {
        self::$sent[] = [
            'type' => $type,
            'to' => $to->email ?? '',
            'subject' => $subject,
            'template' => $templatename,
            'applicationid' => $applicationid,
            'userid' => $userid,
        ];
        return true;
    }
}

/**
 * Always reports send failure without throwing.
 */
class notification_service_failing extends notification_service {
    protected function send_mail(
        string $type,
        \stdClass $to,
        string $subject,
        string $templatename,
        array $context,
        ?int $applicationid,
        ?int $userid
    ): bool {
        return false;
    }
}

function p7_ok(string $msg): void {
    echo "[OK] {$msg}\n";
}

function p7_fail(string $msg): void {
    echo "[FAIL] {$msg}\n";
    exit(1);
}

function p7_assert(bool $cond, string $msg): void {
    if (!$cond) {
        p7_fail($msg);
    }
    p7_ok($msg);
}

function p7_count_sent(string $type, ?string $recipient = null): int {
    $count = 0;
    foreach (notification_service_recorder::$sent as $mail) {
        if ($mail['type'] !== $type) {
            continue;
        }
        if ($recipient !== null && $mail['to'] !== $recipient) {
            continue;
        }
        $count++;
    }
    return $count;
}

function p7_create_applicant(string $email): \stdClass {
    global $CFG;

    $user = (object) [
        'auth' => 'manual',
        'confirmed' => 1,
        'policyagreed' => 0,
        'deleted' => 0,
        'suspended' => 0,
        'mnethostid' => $CFG->mnet_localhost_id,
        'username' => core_text::strtolower('f7' . random_string(8)),
        'password' => IPACSI_TEST_PASSWORD,
        'firstname' => 'Candidato',
        'lastname' => 'Fase7',
        'email' => $email,
        'city' => 'Curitiba',
        'country' => 'BR',
    ];
    $user->id = (int) user_create_user($user, true, false);
    \core\session\manager::set_user($user);
    return $user;
}

function p7_create_draft_files(int $count = 1): int {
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
            'filename' => 'doc' . $i . '.pdf',
        ], str_repeat('x', 100));
    }

    return $draftitemid;
}

function p7_setup_standard_course(course_form_repository $configrepo, array &$createdcourseids): \stdClass {
    $suffix = random_string(6);
    $course = create_course((object) [
        'fullname' => 'Teste Fase7 Standard ' . $suffix,
        'shortname' => 'tf7s' . $suffix,
        'category' => 1,
    ]);
    $createdcourseids[] = (int) $course->id;

    return $configrepo->upsert_config((object) [
        'courseid' => (int) $course->id,
        'enabled' => 1,
        'formtype' => constants::FORM_STANDARD,
        'requiresapproval' => 1,
        'requiresdocuments' => 0,
        'autoenrol' => 0,
        'publictoken' => local_ipacsi_generate_public_token(),
    ]);
}

function p7_setup_cepach_course(course_form_repository $configrepo, array &$createdcourseids): \stdClass {
    $suffix = random_string(6);
    $course = create_course((object) [
        'fullname' => 'Teste Fase7 CEPACH ' . $suffix,
        'shortname' => 'tf7c' . $suffix,
        'category' => 1,
    ]);
    $createdcourseids[] = (int) $course->id;

    return $configrepo->upsert_config((object) [
        'courseid' => (int) $course->id,
        'enabled' => 1,
        'formtype' => constants::FORM_CEPACH_FULL,
        'requiresapproval' => 1,
        'requiresdocuments' => 1,
        'autoenrol' => 0,
        'publictoken' => local_ipacsi_generate_public_token(),
    ]);
}

function p7_cleanup(array $createdapplicationids, array $createdcourseids, array $createduserids): void {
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

echo "=== Fase 7 — notificações por e-mail IPACSI ===\n\n";

$current = (int) get_config('local_ipacsi', 'version');
require_once($CFG->dirroot . '/local/ipacsi/db/upgrade.php');
xmldb_local_ipacsi_upgrade($current);
p7_assert($current <= 2026071100, 'version.php >= fase 7');

$componentcache = $CFG->dataroot . '/cache/core_component.php';
if (file_exists($componentcache)) {
    unlink($componentcache);
}
get_string_manager()->reset_caches();

$admin = get_admin();
\core\session\manager::set_user($admin);

$configrepo = new course_form_repository();
$apprepo = new application_repository();
$submitter = new application_submitter();
$approval = new approval_service();

$createdcourseids = [];
$createduserids = [];
$createdapplicationids = [];

$originalnotifications = get_config('local_ipacsi', 'enable_notifications');
$originaladminemails = get_config('local_ipacsi', 'approval_notification_emails');

set_config('enable_notifications', 1, 'local_ipacsi');
set_config('approval_notification_emails', 'coord1@example.invalid,coord2@example.invalid', 'local_ipacsi');

notification_service::set_testing_instance(new notification_service_recorder());

try {
    // 1. Inscrição standard envia e-mail ao candidato.
    notification_service_recorder::reset();
    $standardconfig = p7_setup_standard_course($configrepo, $createdcourseids);
    $email = strtolower('f7std-' . random_string(8) . '@example.invalid');
    $applicant = p7_create_applicant($email);
    $createduserids[] = (int) $applicant->id;

    $application = $submitter->submit_standard($standardconfig, (object) [
        'fullname' => 'Aluno Standard Fase7',
        'cpf' => '39053344705',
        'email' => $email,
        'phone' => '(41) 98888-7777',
        'city' => 'Curitiba',
        'uf' => 'PR',
    ]);
    $createdapplicationids[] = (int) $application->id;

    p7_assert(p7_count_sent('application_received', $email) === 1, 'Inscrição standard envia e-mail ao candidato');
    p7_assert(p7_count_sent('application_received_admin') === 2, 'Inscrição standard envia e-mail aos responsáveis configurados');

    // 2. Inscrição CEPACH envia e-mail ao candidato.
    notification_service_recorder::reset();
    $cepachconfig = p7_setup_cepach_course($configrepo, $createdcourseids);
    $emailcepach = strtolower('f7cep-' . random_string(8) . '@example.invalid');
    $applicantcepach = p7_create_applicant($emailcepach);
    $createduserids[] = (int) $applicantcepach->id;
    $draftitemid = p7_create_draft_files(1);

    $applicationcepach = $submitter->submit_cepach($cepachconfig, (object) [
        'fullname' => 'Candidato CEPACH Fase7',
        'birthdate' => strtotime('1990-05-15'),
        'cpf' => '11144477735',
        'rg' => '12.345.678-9',
        'email' => $emailcepach,
        'phone' => '(41) 97777-6666',
        'address_street' => 'Rua Teste',
        'address_number' => '100',
        'address_complement' => '',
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
    ]);
    $createdapplicationids[] = (int) $applicationcepach->id;

    p7_assert(p7_count_sent('application_received', $emailcepach) === 1, 'Inscrição CEPACH envia e-mail ao candidato');

    // 3. approval_notification_emails vazio não envia aviso interno.
    notification_service_recorder::reset();
    set_config('approval_notification_emails', '', 'local_ipacsi');
    $emailnoadmin = strtolower('f7noadm-' . random_string(8) . '@example.invalid');
    $applicantnoadmin = p7_create_applicant($emailnoadmin);
    $createduserids[] = (int) $applicantnoadmin->id;

    $applicationnoadmin = $submitter->submit_standard($standardconfig, (object) [
        'fullname' => 'Aluno Sem Admin',
        'cpf' => '12345678909',
        'email' => $emailnoadmin,
        'phone' => '(41) 96666-5555',
        'city' => 'Curitiba',
        'uf' => 'PR',
    ]);
    $createdapplicationids[] = (int) $applicationnoadmin->id;

    p7_assert(p7_count_sent('application_received', $emailnoadmin) === 1,
        'Candidato ainda recebe e-mail com lista interna vazia');
    p7_assert(p7_count_sent('application_received_admin') === 0,
        'approval_notification_emails vazio não envia aviso interno');

    // 4. Múltiplos responsáveis separados por vírgula.
    set_config('approval_notification_emails', 'coord1@example.invalid, coord2@example.invalid ,coord3@example.invalid', 'local_ipacsi');
    notification_service_recorder::reset();
    $emailmulti = strtolower('f7multi-' . random_string(8) . '@example.invalid');
    $applicantmulti = p7_create_applicant($emailmulti);
    $createduserids[] = (int) $applicantmulti->id;

    $applicationmulti = $submitter->submit_standard($standardconfig, (object) [
        'fullname' => 'Aluno Multi Admin',
        'cpf' => '15350946056',
        'email' => $emailmulti,
        'phone' => '(41) 95555-4444',
        'city' => 'Curitiba',
        'uf' => 'PR',
    ]);
    $createdapplicationids[] = (int) $applicationmulti->id;

    p7_assert(p7_count_sent('application_received_admin') === 3,
        'Múltiplos responsáveis separados por vírgula funcionam');

    // 5. Aprovação envia e-mail ao candidato.
    notification_service_recorder::reset();
    \core\session\manager::set_user($admin);
    $approval->approve((int) $application->id, (int) $admin->id);
    p7_assert(p7_count_sent('application_received') === 0, 'Aprovação não reenvia e-mail de recebimento');
    p7_assert(p7_count_sent('application_approved', $email) === 1, 'Aprovação envia e-mail ao candidato');

    // 6. Rejeição envia e-mail ao candidato.
    notification_service_recorder::reset();
    $emailreject = strtolower('f7rej-' . random_string(8) . '@example.invalid');
    $applicantreject = p7_create_applicant($emailreject);
    $createduserids[] = (int) $applicantreject->id;

    $applicationreject = $submitter->submit_standard($standardconfig, (object) [
        'fullname' => 'Aluno Rejeição',
        'cpf' => '52998224725',
        'email' => $emailreject,
        'phone' => '(41) 94444-3333',
        'city' => 'Curitiba',
        'uf' => 'PR',
    ]);
    $createdapplicationids[] = (int) $applicationreject->id;

    \core\session\manager::set_user($admin);
    $approval->reject((int) $applicationreject->id, (int) $admin->id);
    p7_assert(p7_count_sent('application_rejected', $emailreject) === 1, 'Rejeição envia e-mail ao candidato');

    // 7. Cancelamento não envia.
    notification_service_recorder::reset();
    $emailcancel = strtolower('f7can-' . random_string(8) . '@example.invalid');
    $applicantcancel = p7_create_applicant($emailcancel);
    $createduserids[] = (int) $applicantcancel->id;

    $applicationcancel = $submitter->submit_standard($standardconfig, (object) [
        'fullname' => 'Aluno Cancelamento',
        'cpf' => '71428793860',
        'email' => $emailcancel,
        'phone' => '(41) 93333-2222',
        'city' => 'Curitiba',
        'uf' => 'PR',
    ]);
    $createdapplicationids[] = (int) $applicationcancel->id;

    notification_service_recorder::reset();
    \core\session\manager::set_user($admin);
    $approval->cancel((int) $applicationcancel->id, (int) $admin->id);
    p7_assert(count(notification_service_recorder::$sent) === 0, 'Cancelamento não envia e-mail');

    // 8. notifications=false não envia nenhum e-mail.
    set_config('enable_notifications', 0, 'local_ipacsi');
    notification_service_recorder::reset();
    $emailoff = strtolower('f7off-' . random_string(8) . '@example.invalid');
    $applicantoff = p7_create_applicant($emailoff);
    $createduserids[] = (int) $applicantoff->id;

    $applicationoff = $submitter->submit_standard($standardconfig, (object) [
        'fullname' => 'Aluno Notif Off',
        'cpf' => '87748240000',
        'email' => $emailoff,
        'phone' => '(41) 92222-1111',
        'city' => 'Curitiba',
        'uf' => 'PR',
    ]);
    $createdapplicationids[] = (int) $applicationoff->id;

    p7_assert(count(notification_service_recorder::$sent) === 0, 'notifications=false não envia nenhum e-mail');

    // 9. email_to_user() retornando false não interrompe a inscrição.
    set_config('enable_notifications', 1, 'local_ipacsi');
    notification_service::set_testing_instance(new notification_service_failing());
    $emailfail = strtolower('f7fail-' . random_string(8) . '@example.invalid');
    $applicantfail = p7_create_applicant($emailfail);
    $createduserids[] = (int) $applicantfail->id;

    $applicationfail = $submitter->submit_standard($standardconfig, (object) [
        'fullname' => 'Aluno Falha Email',
        'cpf' => '06075108000',
        'email' => $emailfail,
        'phone' => '(41) 91111-0000',
        'city' => 'Curitiba',
        'uf' => 'PR',
    ]);
    $createdapplicationids[] = (int) $applicationfail->id;
    $saved = $apprepo->get_by_id((int) $applicationfail->id);
    p7_assert($saved && $saved->status === constants::STATUS_PENDING,
        'email_to_user() retornando false não interrompe a inscrição');

    // 10. php -l nos arquivos da fase.
    $lintfiles = [
        $CFG->dirroot . '/local/ipacsi/classes/enrollment/notification_service.php',
        $CFG->dirroot . '/local/ipacsi/classes/enrollment/application_submitter.php',
        $CFG->dirroot . '/local/ipacsi/classes/enrollment/approval_service.php',
        $CFG->dirroot . '/local/ipacsi/settings.php',
        __FILE__,
    ];
    foreach ($lintfiles as $file) {
        $output = [];
        $exitcode = 0;
        exec('php -l ' . escapeshellarg($file) . ' 2>&1', $output, $exitcode);
        p7_assert($exitcode === 0, 'php -l: ' . basename($file));
    }

    // Exemplo renderizado dos quatro e-mails.
    echo "\n--- Exemplos de e-mail (HTML renderizado) ---\n";
    notification_service::set_testing_instance(null);
    force_current_language('pt_br');

    $sampleapplication = (object) [
        'id' => 1,
        'courseid' => (int) $standardconfig->courseid,
        'userid' => (int) $applicant->id,
        'fullname' => 'Aluno Exemplo',
        'email' => $email,
        'cpf' => '39053344705',
        'phone' => '(41) 98888-7777',
        'formtype' => constants::FORM_STANDARD,
        'status' => constants::STATUS_PENDING,
    ];

    $capture = new class extends notification_service {
        public array $html = [];

        protected function send_mail(
            string $type,
            \stdClass $to,
            string $subject,
            string $templatename,
            array $context,
            ?int $applicationid,
            ?int $userid
        ): bool {
            global $OUTPUT;
            $this->html[$type] = $OUTPUT->render_from_template($templatename, $context);
            return true;
        }
    };

    $capture->notify_application_received($sampleapplication);
    $capture->notify_application_received_admin($sampleapplication);
    $sampleapplication->status = constants::STATUS_APPROVED;
    $capture->notify_application_approved($sampleapplication);
    $sampleapplication->status = constants::STATUS_REJECTED;
    $capture->notify_application_rejected($sampleapplication);

    foreach ($capture->html as $type => $html) {
        echo "\n[$type]\n";
        echo html_to_text($html) . "\n";
    }

} finally {
    notification_service::set_testing_instance(null);
    set_config('enable_notifications', $originalnotifications, 'local_ipacsi');
    set_config('approval_notification_emails', $originaladminemails, 'local_ipacsi');
    p7_cleanup($createdapplicationids, $createdcourseids, $createduserids);
}

echo "\n=== Todos os testes da Fase 7 passaram ===\n";
