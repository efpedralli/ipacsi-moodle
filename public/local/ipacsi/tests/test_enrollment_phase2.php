<?php
/**
 * Fase 2 — testes do formulário de curso / hooks de inscrição.
 * Executar: php public/local/ipacsi/tests/test_enrollment_phase2.php
 */
define('CLI_SCRIPT', true);
require __DIR__ . '/../../../../config.php';
require_once($CFG->libdir . '/upgradelib.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/local/ipacsi/lib.php');

use local_ipacsi\enrollment\constants;
use local_ipacsi\enrollment\course_form_repository;

function p2_ok(string $msg): void {
    echo "[OK] {$msg}\n";
}

function p2_fail(string $msg): void {
    echo "[FAIL] {$msg}\n";
    exit(1);
}

function p2_assert(bool $cond, string $msg): void {
    if (!$cond) {
        p2_fail($msg);
    }
    p2_ok($msg);
}

echo "=== Fase 2 — testes enrollment / course form ===\n\n";

// Upgrade plugin + purge hook discovery cache.
$current = (int) get_config('local_ipacsi', 'version');
require_once($CFG->dirroot . '/local/ipacsi/db/upgrade.php');
xmldb_local_ipacsi_upgrade($current);
$componentcache = $CFG->dataroot . '/cache/core_component.php';
if (file_exists($componentcache)) {
    unlink($componentcache);
}
$hookcachefile = make_localcache_directory('') . '/hookcallbacks.json';
if (file_exists($hookcachefile)) {
    unlink($hookcachefile);
}
p2_ok('Plugin versão DB = ' . get_config('local_ipacsi', 'version'));

$plugin = new stdClass();
require($CFG->dirroot . '/local/ipacsi/version.php');
p2_assert($plugin->version >= 2026070700, 'version.php >= 2026070700');

p2_assert(file_exists($CFG->dirroot . '/local/ipacsi/db/hooks.php'), 'db/hooks.php existe');

$listeners = \core\di::get(\core\hook\manager::class)
    ->get_callbacks_for_hook(\core_course\hook\after_form_submission::class);
$ipacsilisteners = array_filter($listeners, fn($l) => strpos($l['callback'], 'local_ipacsi') !== false);
p2_assert(count($ipacsilisteners) >= 1, 'Hook after_form_submission registrado para local_ipacsi');

\core\session\manager::set_user(get_admin());
$repo = new course_form_repository();
$cepachcat = $DB->get_record('course_categories', [], '*', IGNORE_MULTIPLE);
foreach ($DB->get_records('course_categories') as $cat) {
    if (core_text::strtolower($cat->name) === 'cepach') {
        $cepachcat = $cat;
        break;
    }
}
$noncepachcat = null;
foreach ($DB->get_records('course_categories') as $cat) {
    if (!local_ipacsi_is_cepach_category((int) $cat->id)) {
        $noncepachcat = $cat;
        break;
    }
}
p2_assert($cepachcat !== null, 'Categoria CEPACH encontrada id=' . ($cepachcat->id ?? ''));
p2_assert($noncepachcat !== null, 'Categoria não-CEPACH encontrada id=' . ($noncepachcat->id ?? ''));

$createdcourseids = [];

try {
    // Test 1: save CEPACH defaults via save function (simula create + hook).
    $suffix = 'p2cep' . random_string(5);
    $coursedata = (object) [
        'fullname' => 'Teste Fase2 CEPACH ' . $suffix,
        'shortname' => 'tf2c' . $suffix,
        'category' => (int) $cepachcat->id,
        'ipacsi_enrollment_enabled' => 1,
        'ipacsi_formtype' => constants::FORM_CEPACH_FULL,
        'ipacsi_requiresapproval' => 1,
        'ipacsi_requiresdocuments' => 1,
        'ipacsi_autoenrol' => 0,
    ];
    $course1 = create_course($coursedata);
    $createdcourseids[] = (int) $course1->id;
    local_ipacsi_save_course_form_config($course1, $coursedata);
    $cfg1 = $repo->get_by_courseid((int) $course1->id);
    p2_assert((int) $cfg1->enabled === 1, 'CEPACH: enabled=1');
    p2_assert($cfg1->formtype === constants::FORM_CEPACH_FULL, 'CEPACH: formtype=cepach_full');
    p2_assert((int) $cfg1->requiresapproval === 1, 'CEPACH: requiresapproval=1');
    p2_assert((int) $cfg1->requiresdocuments === 1, 'CEPACH: requiresdocuments=1');
    p2_assert((int) $cfg1->autoenrol === 0, 'CEPACH: autoenrol=0');
    p2_assert(!empty($cfg1->publictoken), 'CEPACH: publictoken gerado');

    // Test 2: non-CEPACH defaults.
    $suffix = 'p2std' . random_string(5);
    $defaults = local_ipacsi_get_enrollment_defaults_for_category((int) $noncepachcat->id);
    $coursedata2 = (object) [
        'fullname' => 'Teste Fase2 Standard ' . $suffix,
        'shortname' => 'tf2s' . $suffix,
        'category' => (int) $noncepachcat->id,
        'ipacsi_enrollment_enabled' => $defaults['ipacsi_enrollment_enabled'],
        'ipacsi_formtype' => $defaults['ipacsi_formtype'],
        'ipacsi_requiresapproval' => $defaults['ipacsi_requiresapproval'],
        'ipacsi_requiresdocuments' => $defaults['ipacsi_requiresdocuments'],
        'ipacsi_autoenrol' => $defaults['ipacsi_autoenrol'],
    ];
    $course2 = create_course($coursedata2);
    $createdcourseids[] = (int) $course2->id;
    local_ipacsi_save_course_form_config($course2, $coursedata2);
    $cfg2 = $repo->get_by_courseid((int) $course2->id);
    p2_assert($cfg2->formtype === constants::FORM_STANDARD, 'Standard: formtype=standard');
    p2_assert((int) $cfg2->requiresdocuments === 0, 'Standard: requiresdocuments=0');
    p2_assert((int) $cfg2->autoenrol === 0, 'Standard: autoenrol=0');

    // Test 3 & 4: edit CEPACH course — change to standard.
    $tokenbefore = $cfg1->publictoken;
    $editdata = (object) [
        'ipacsi_enrollment_enabled' => 1,
        'ipacsi_formtype' => constants::FORM_STANDARD,
        'ipacsi_requiresapproval' => 1,
        'ipacsi_requiresdocuments' => 0,
        'ipacsi_autoenrol' => 0,
    ];
    local_ipacsi_save_course_form_config($course1, $editdata);
    $cfg1b = $repo->get_by_courseid((int) $course1->id);
    p2_assert($cfg1b->formtype === constants::FORM_STANDARD, 'Edição: alterado para standard');
    p2_assert($cfg1b->publictoken === $tokenbefore, 'Edição: publictoken preservado');

    // Test 5: cepach_full com requiresdocuments=0 — backend normaliza.
    $badcepach = (object) [
        'ipacsi_enrollment_enabled' => 1,
        'ipacsi_formtype' => constants::FORM_CEPACH_FULL,
        'ipacsi_requiresapproval' => 1,
        'ipacsi_requiresdocuments' => 0,
        'ipacsi_autoenrol' => 0,
    ];
    local_ipacsi_save_course_form_config($course1, $badcepach);
    $cfg1c = $repo->get_by_courseid((int) $course1->id);
    p2_assert((int) $cfg1c->requiresdocuments === 1, 'Normalização: cepach_full força requiresdocuments=1');

    // Test 6: autoenrol=1 + requiresapproval=1 — validação bloqueia; normalização corrige no save sem approval.
    $errors = local_ipacsi_validate_course_enrollment_form([
        'ipacsi_formtype' => constants::FORM_STANDARD,
        'ipacsi_requiresapproval' => 1,
        'ipacsi_requiresdocuments' => 0,
        'ipacsi_autoenrol' => 1,
    ]);
    p2_assert(!empty($errors['ipacsi_autoenrol']), 'Validação bloqueia autoenrol + requiresapproval');

    $autoenrol = (object) [
        'ipacsi_enrollment_enabled' => 1,
        'ipacsi_formtype' => constants::FORM_STANDARD,
        'ipacsi_requiresapproval' => 1,
        'ipacsi_requiresdocuments' => 0,
        'ipacsi_autoenrol' => 1,
    ];
    local_ipacsi_save_course_form_config($course2, $autoenrol);
    $cfg2b = $repo->get_by_courseid((int) $course2->id);
    p2_assert((int) $cfg2b->autoenrol === 1, 'Normalização save: autoenrol=1');
    p2_assert((int) $cfg2b->requiresapproval === 0, 'Normalização save: requiresapproval zerado quando autoenrol=1');

    // Test 7: token permanece após múltiplas edições.
    $token2 = $cfg2->publictoken;
    local_ipacsi_save_course_form_config($course2, (object) [
        'ipacsi_enrollment_enabled' => 0,
        'ipacsi_formtype' => constants::FORM_STANDARD,
        'ipacsi_requiresapproval' => 1,
        'ipacsi_requiresdocuments' => 0,
        'ipacsi_autoenrol' => 0,
    ]);
    $cfg2c = $repo->get_by_courseid((int) $course2->id);
    p2_assert($cfg2c->publictoken === $token2, 'publictoken estável após edições');

    // Category helpers.
    p2_assert(local_ipacsi_is_cepach_category((int) $cepachcat->id), 'is_cepach_category positivo');
    p2_assert(!local_ipacsi_is_cepach_category((int) $noncepachcat->id), 'is_cepach_category negativo');

    // Test 8: course_edit_form instancia sem acessar _customdata (cenário category=0 / curso novo).
    require_once($CFG->dirroot . '/course/edit_form.php');
    purge_all_caches();
    p2_assert(
        get_string('enrollment_header', 'local_ipacsi') === 'Inscrições IPACSI',
        'String enrollment_header carregada em pt_br'
    );
    p2_assert(
        get_string('enrollment_formtype_cepach', 'local_ipacsi') === 'Formulário CEPACH completo',
        'String enrollment_formtype_cepach carregada'
    );
    p2_assert(
        get_string('enrollment_autoenrol', 'local_ipacsi') === 'Matricular automaticamente após envio',
        'String enrollment_autoenrol carregada'
    );

    $buildform = function ($category) use ($CFG): course_edit_form {
        $catcontext = context_coursecat::instance($category->id);
        $editoroptions = [
            'maxfiles' => EDITOR_UNLIMITED_FILES,
            'maxbytes' => $CFG->maxbytes,
            'trusttext' => false,
            'noclean' => true,
            'context' => $catcontext,
            'subdirs' => 0,
        ];
        $newcourse = file_prepare_standard_editor(null, 'summary', $editoroptions, null, 'course', 'summary', null);
        return new course_edit_form(null, [
            'course' => $newcourse,
            'category' => $category,
            'editoroptions' => $editoroptions,
            'returnto' => '',
            'returnurl' => new moodle_url('/course/'),
        ]);
    };

    $defaultcategory = \core_course_category::get_default();
    $newform = $buildform($defaultcategory);
    p2_assert($newform instanceof course_edit_form, 'Novo curso (category default): course_edit_form instanciado');

    $cepachform = $buildform($cepachcat);
    $cepachcoursedata = $cepachform->get_course();
    p2_assert(
        ($cepachcoursedata->ipacsi_formtype ?? '') === constants::FORM_CEPACH_FULL,
        'Novo curso CEPACH: defaults aplicados no objeto course'
    );

    $coursecontext = context_course::instance((int) $course1->id);
    $editoreopts = [
        'maxfiles' => EDITOR_UNLIMITED_FILES,
        'maxbytes' => $CFG->maxbytes,
        'trusttext' => false,
        'noclean' => true,
        'context' => $coursecontext,
        'subdirs' => 0,
    ];
    $existingcourse = $DB->get_record('course', ['id' => $course1->id], '*', MUST_EXIST);
    $existingcourse = file_prepare_standard_editor($existingcourse, 'summary', $editoreopts, $coursecontext, 'course', 'summary', 0);
    $existingcategory = $DB->get_record('course_categories', ['id' => (int) $existingcourse->category], '*', MUST_EXIST);
    $editform = new course_edit_form(null, [
        'course' => $existingcourse,
        'category' => $existingcategory,
        'editoroptions' => $editoreopts,
        'returnto' => '',
        'returnurl' => new moodle_url('/course/view.php', ['id' => $course1->id]),
    ]);
    p2_assert(!empty($editform->get_course()->id), 'Curso existente: course_edit_form instanciado');
    p2_assert(!empty($cfg1->publictoken), 'Curso existente: token público disponível para link');

} finally {
    foreach ($createdcourseids as $courseid) {
        $DB->delete_records('local_ipacsi_course_forms', ['courseid' => $courseid]);
        delete_course($courseid, false);
    }
    echo "\n[OK] Cursos e configs de teste removidos\n";
}

echo "\n=== Todos os testes da Fase 2 passaram ===\n";
