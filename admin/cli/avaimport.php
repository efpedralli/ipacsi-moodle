<?php
// CLI Moodle importer: folders -> courses -> sections -> file resources.
// Place this file in: MOODLE/admin/cli/avaimport.php

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->libdir . '/resourcelib.php');

global $DB, $CFG, $USER;

[$options, $unrecognized] = cli_get_params(
    [
        'help' => false,
        'root' => null,
        'categoryid' => 1,
        'dry-run' => 0,
        'onlycourse' => null,
        'visible' => 1,
    ],
    [
        'h' => 'help',
    ]
);

if (!empty($unrecognized)) {
    cli_error('Unknown options: ' . implode(', ', $unrecognized));
}

if ($options['help'] || empty($options['root'])) {
    $help = <<<EOF
Importa estrutura local para o Moodle:

Curso
- Seções = módulos
- Recursos = PDFs e MP4s encontrados dentro das pastas das aulas

Uso:
  php admin/cli/avaimport.php --root="C:\\wamp64\\www\\ipacsi\\scripts\\ava_downloader\\downloads_ava" --categoryid=1 --dry-run=1

Opções:
  --root=PATH         Pasta raiz contendo os cursos (obrigatório)
  --categoryid=ID     Categoria Moodle onde criar os cursos (default: 1)
  --dry-run=0|1       Se 1, simula sem gravar nada
  --onlycourse=NAME   Importa apenas um curso específico (nome da pasta)
  --visible=0|1       Cursos/recursos visíveis (default: 1)
  -h, --help          Mostra ajuda

Exemplo:
  php admin/cli/avaimport.php --root="C:\\wamp64\\www\\ipacsi\\scripts\\ava_downloader\\downloads_ava" --categoryid=1 --dry-run=1

EOF;
    echo $help;
    exit(0);
}

$root = rtrim($options['root'], "\\/");
$categoryid = (int)$options['categoryid'];
$dryrun = (int)$options['dry-run'] === 1;
$onlycourse = $options['onlycourse'] ? trim($options['onlycourse']) : null;
$visible = (int)$options['visible'] === 1 ? 1 : 0;

if (!is_dir($root)) {
    cli_error("Pasta root não encontrada: {$root}");
}

if (!$DB->record_exists('course_categories', ['id' => $categoryid])) {
    cli_error("Categoria Moodle não encontrada: {$categoryid}");
}

// Rodar como admin.
admin_externalpage_setup('frontpagebackup');
\core\session\manager::set_user(get_admin());
$USER = get_admin();

cli_writeln(str_repeat('=', 70));
cli_writeln('AVA IMPORTER Moodle');
cli_writeln('Root: ' . $root);
cli_writeln('Category ID: ' . $categoryid);
cli_writeln('Dry run: ' . ($dryrun ? 'YES' : 'NO'));
cli_writeln(str_repeat('=', 70));

/**
 * Helpers
 */
function ai_log(string $msg): void {
    cli_writeln($msg);
}

function ai_slugify(string $text): string {
    $text = trim($text);
    $text = core_text::strtolower($text);
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    $text = trim($text, '-');
    return $text ?: 'curso';
}

function ai_sanitize_name(string $name): string {
    $name = trim($name);
    $name = preg_replace('/[<>:"\/\\\\|?*]+/', ' ', $name);
    $name = preg_replace('/\s+/', ' ', $name);
    return trim($name);
}

function ai_sha1_file_safe(string $path): ?string {
    if (!is_file($path)) {
        return null;
    }
    return @sha1_file($path) ?: null;
}

function ai_is_importable_file(string $path): bool {
    if (!is_file($path)) {
        return false;
    }

    $basename = basename($path);
    if ($basename === '_videos.txt') {
        return false;
    }

    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return in_array($ext, ['pdf', 'mp4'], true);
}

function ai_list_course_dirs(string $root): array {
    $dirs = [];
    foreach (scandir($root) as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $full = $root . DIRECTORY_SEPARATOR . $item;
        if (is_dir($full)) {
            $dirs[] = $full;
        }
    }
    natcasesort($dirs);
    return array_values($dirs);
}

function ai_list_subdirs(string $dir): array {
    $dirs = [];
    foreach (scandir($dir) as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $full = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($full)) {
            $dirs[] = $full;
        }
    }
    natcasesort($dirs);
    return array_values($dirs);
}

function ai_collect_files_from_module(string $moduledir): array {
    $result = [];

    $lessondirs = ai_list_subdirs($moduledir);
    foreach ($lessondirs as $lessondir) {
        $lessonname = basename($lessondir);

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($lessondir, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $fileinfo) {
            /** @var SplFileInfo $fileinfo */
            if (!$fileinfo->isFile()) {
                continue;
            }
            $path = $fileinfo->getPathname();
            if (!ai_is_importable_file($path)) {
                continue;
            }

            $filename = $fileinfo->getFilename();
            $resourcename = ai_sanitize_name($lessonname . ' - ' . $filename);

            $result[] = [
                'lessonname' => $lessonname,
                'filepath' => $path,
                'filename' => $filename,
                'resourcename' => $resourcename,
                'sha1' => ai_sha1_file_safe($path),
                'filesize' => filesize($path),
            ];
        }
    }

    return $result;
}

function ai_find_course_by_idnumber_or_shortname(string $idnumber, string $shortname) {
    global $DB;

    $course = $DB->get_record('course', ['idnumber' => $idnumber]);
    if ($course) {
        return $course;
    }

    $course = $DB->get_record('course', ['shortname' => $shortname]);
    if ($course) {
        return $course;
    }

    return false;
}

function ai_ensure_course(string $coursename, int $categoryid, int $visible, bool $dryrun) {
    global $DB;

    $shortname = ai_slugify($coursename);
    $idnumber = 'ava-' . $shortname;

    $course = ai_find_course_by_idnumber_or_shortname($idnumber, $shortname);
    if ($course) {
        ai_log("  [CURSO] reutilizando: {$course->fullname} (#{$course->id})");
        return $course;
    }

    if ($dryrun) {
        ai_log("  [DRY] criaria curso: {$coursename}");
        return (object)[
            'id' => 0,
            'fullname' => $coursename,
            'shortname' => $shortname,
            'idnumber' => $idnumber,
            'category' => $categoryid,
            'format' => 'topics',
        ];
    }

    $data = new stdClass();
    $data->fullname = $coursename;
    $data->shortname = $shortname;
    $data->category = $categoryid;
    $data->idnumber = $idnumber;
    $data->summary = '';
    $data->summaryformat = FORMAT_HTML;
    $data->format = 'topics';
    $data->visible = $visible;
    $data->newsitems = 0;
    $data->showgrades = 0;

    $course = create_course($data);
    ai_log("  [CURSO] criado: {$course->fullname} (#{$course->id})");
    return $course;
}

function ai_get_section_by_name(int $courseid, string $sectionname) {
    global $DB;

    $sql = "SELECT *
              FROM {course_sections}
             WHERE course = :course
               AND name = :name
          ORDER BY section ASC";
    return $DB->get_record_sql($sql, [
        'course' => $courseid,
        'name' => $sectionname,
    ]);
}

function ai_get_or_create_section(int $courseid, string $sectionname, int $fallbacksectionnum, bool $dryrun) {
    global $DB;

    $section = ai_get_section_by_name($courseid, $sectionname);
    if ($section) {
        return $section;
    }

    if ($dryrun) {
        ai_log("    [DRY] criaria seção '{$sectionname}' na posição {$fallbacksectionnum}");
        return (object)[
            'id' => 0,
            'course' => $courseid,
            'section' => $fallbacksectionnum,
            'name' => $sectionname,
        ];
    }

    course_create_sections_if_missing($courseid, [$fallbacksectionnum]);

    $section = $DB->get_record('course_sections', [
        'course' => $courseid,
        'section' => $fallbacksectionnum,
    ], '*', MUST_EXIST);

    if ((string)$section->name !== (string)$sectionname) {
        course_update_section($courseid, $section, ['name' => $sectionname]);
        $section = $DB->get_record('course_sections', ['id' => $section->id], '*', MUST_EXIST);
    }

    return $section;
}

function ai_find_existing_resource(int $courseid, int $sectionnum, string $name) {
    global $DB;

    $sql = "SELECT cm.id AS cmid,
                   r.id AS resourceid,
                   r.name AS resourcename,
                   cs.section AS sectionnum
              FROM {course_modules} cm
              JOIN {modules} m
                ON m.id = cm.module
              JOIN {resource} r
                ON r.id = cm.instance
              JOIN {course_sections} cs
                ON cs.id = cm.section
             WHERE cm.course = :courseid
               AND m.name = 'resource'
               AND cs.section = :sectionnum
               AND r.name = :name";
    return $DB->get_record_sql($sql, [
        'courseid' => $courseid,
        'sectionnum' => $sectionnum,
        'name' => $name,
    ]);
}

function ai_add_file_to_user_draft(string $filepath): int {
    global $USER;

    $usercontext = context_user::instance($USER->id);
    $fs = get_file_storage();

    $draftitemid = file_get_unused_draft_itemid();

    $record = [
        'contextid' => $usercontext->id,
        'component' => 'user',
        'filearea'  => 'draft',
        'itemid'    => $draftitemid,
        'filepath'  => '/',
        'filename'  => basename($filepath),
    ];

    $existing = $fs->get_file(
        $record['contextid'],
        $record['component'],
        $record['filearea'],
        $record['itemid'],
        $record['filepath'],
        $record['filename']
    );

    if ($existing) {
        $existing->delete();
    }

    $fs->create_file_from_pathname($record, $filepath);

    return $draftitemid;
}

function ai_get_existing_resource_hash(int $cmid): ?string {
    $context = context_module::instance($cmid);
    $fs = get_file_storage();

    $files = $fs->get_area_files(
        $context->id,
        'mod_resource',
        'content',
        false,
        'filename',
        false
    );

    foreach ($files as $file) {
        if ($file->is_directory()) {
            continue;
        }
        return $file->get_contenthash();
    }

    return null;
}

function ai_create_resource(
    stdClass $course,
    stdClass $section,
    string $resourcename,
    string $filepath,
    int $visible,
    bool $dryrun
) {
    global $DB;

    if ($dryrun) {
        ai_log("      [DRY] criaria recurso '{$resourcename}' em seção {$section->section}");
        return (object)['id' => 0];
    }

    $draftitemid = ai_add_file_to_user_draft($filepath);
    $moduleid = $DB->get_field('modules', 'id', ['name' => 'resource'], MUST_EXIST);

    $data = new stdClass();
    $data->course = $course->id;
    $data->section = $section->section;
    $data->module = $moduleid;
    $data->modulename = 'resource';
    $data->add = 'resource';
    $data->name = $resourcename;
    $data->intro = '';
    $data->introformat = FORMAT_HTML;
    $data->visible = $visible;
    $data->showdescription = 0;
    $data->files = $draftitemid;
    $data->display = RESOURCELIB_DISPLAY_AUTO;
    $data->popupwidth = 620;
    $data->popupheight = 450;
    $data->printintro = 0;
    $data->showsize = 1;
    $data->showtype = 1;

    return add_moduleinfo($data, $course);
}

function ai_update_resource_file(
    stdClass $course,
    stdClass $section,
    stdClass $existing,
    string $resourcename,
    string $filepath,
    int $visible,
    bool $dryrun
) {
    global $DB;

    if ($dryrun) {
        ai_log("      [DRY] atualizaria recurso '{$resourcename}' (cmid {$existing->cmid})");
        return true;
    }

    $cm = get_coursemodule_from_id('resource', $existing->cmid, $course->id, false, MUST_EXIST);
    $instance = $DB->get_record('resource', ['id' => $cm->instance], '*', MUST_EXIST);

    $draftitemid = file_get_unused_draft_itemid();
    file_prepare_draft_area(
        $draftitemid,
        $cm->context,
        'mod_resource',
        'content',
        0,
        ['subdirs' => 0, 'maxfiles' => 1]
    );

    $usercontext = context_user::instance(get_admin()->id);
    $fs = get_file_storage();

    // Limpa o draft criado.
    $draftfiles = $fs->get_area_files($usercontext->id, 'user', 'draft', $draftitemid, 'id', false);
    foreach ($draftfiles as $df) {
        $df->delete();
    }

    $record = [
        'contextid' => $usercontext->id,
        'component' => 'user',
        'filearea'  => 'draft',
        'itemid'    => $draftitemid,
        'filepath'  => '/',
        'filename'  => basename($filepath),
    ];
    $fs->create_file_from_pathname($record, $filepath);

    $data = new stdClass();
    $data->coursemodule = $cm->id;
    $data->course = $course->id;
    $data->section = $section->section;
    $data->module = $cm->module;
    $data->modulename = 'resource';
    $data->instance = $instance->id;
    $data->update = $instance->id;
    $data->name = $resourcename;
    $data->intro = $instance->intro ?? '';
    $data->introformat = $instance->introformat ?? FORMAT_HTML;
    $data->visible = $visible;
    $data->showdescription = 0;
    $data->files = $draftitemid;
    $data->display = $instance->display ?? RESOURCELIB_DISPLAY_AUTO;
    $data->popupwidth = $instance->popupwidth ?? 620;
    $data->popupheight = $instance->popupheight ?? 450;
    $data->printintro = $instance->printintro ?? 0;
    $data->showsize = $instance->showsize ?? 1;
    $data->showtype = $instance->showtype ?? 1;

    update_moduleinfo($cm, $data, $course);

    return true;
}

/**
 * Main
 */
$totalcourses = 0;
$totalsections = 0;
$totalcreated = 0;
$totalupdated = 0;
$totalskipped = 0;
$totalerrors = 0;

$coursedirs = ai_list_course_dirs($root);

foreach ($coursedirs as $coursedir) {
    $coursename = basename($coursedir);

    if ($onlycourse !== null && $coursename !== $onlycourse) {
        continue;
    }

    ai_log('');
    ai_log(str_repeat('-', 70));
    ai_log("[CURSO PASTA] {$coursename}");
    ai_log(str_repeat('-', 70));

    try {
        $course = ai_ensure_course($coursename, $categoryid, $visible, $dryrun);
        $totalcourses++;

        $moduledirs = ai_list_subdirs($coursedir);
        $sectionindex = 1;

        foreach ($moduledirs as $moduledir) {
            $modulename = basename($moduledir);
            ai_log("  [MÓDULO] {$modulename}");

            $section = ai_get_or_create_section((int)$course->id, $modulename, $sectionindex, $dryrun);
            $totalsections++;

            $files = ai_collect_files_from_module($moduledir);
            ai_log("    Arquivos encontrados: " . count($files));

            foreach ($files as $fileinfo) {
                $resourcename = $fileinfo['resourcename'];
                $filepath = $fileinfo['filepath'];
                $localsha1 = $fileinfo['sha1'];

                try {
                    $existing = false;
                    if (!empty($course->id)) {
                        $existing = ai_find_existing_resource((int)$course->id, (int)$section->section, $resourcename);
                    }

                    if (!$existing) {
                        ai_log("      [CRIAR] {$resourcename}");
                        ai_create_resource($course, $section, $resourcename, $filepath, $visible, $dryrun);
                        $totalcreated++;
                        continue;
                    }

                    $remotehash = null;
                    if (!$dryrun && !empty($existing->cmid)) {
                        $remotehash = ai_get_existing_resource_hash((int)$existing->cmid);
                    }

                    if (!$dryrun && $remotehash && $localsha1 && $remotehash === $localsha1) {
                        ai_log("      [PULAR] sem mudança: {$resourcename}");
                        $totalskipped++;
                        continue;
                    }

                    ai_log("      [ATUALIZAR] {$resourcename}");
                    ai_update_resource_file($course, $section, $existing, $resourcename, $filepath, $visible, $dryrun);
                    $totalupdated++;

                } catch (Throwable $e) {
                    $totalerrors++;
                    ai_log("      [ERRO] {$resourcename}: " . $e->getMessage());
                }
            }

            $sectionindex++;
        }

    } catch (Throwable $e) {
        $totalerrors++;
        ai_log("[ERRO CURSO] {$coursename}: " . $e->getMessage());
    }
}

ai_log('');
ai_log(str_repeat('=', 70));
ai_log('RESUMO');
ai_log(str_repeat('=', 70));
ai_log("Cursos processados:   {$totalcourses}");
ai_log("Seções processadas:   {$totalsections}");
ai_log("Recursos criados:     {$totalcreated}");
ai_log("Recursos atualizados: {$totalupdated}");
ai_log("Recursos pulados:     {$totalskipped}");
ai_log("Erros:                {$totalerrors}");
ai_log(str_repeat('=', 70));