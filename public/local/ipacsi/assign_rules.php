<?php
require_once(__DIR__ . '/../../../config.php');

require_login();

$context = context_system::instance();
require_capability('local/ipacsi:manage', $context);

$courseid = optional_param('courseid', 0, PARAM_INT);
$assignid = optional_param('assignid', 0, PARAM_INT);
$mode = optional_param('recipientmode', '', PARAM_ALPHAEXT);
$manualteachers = optional_param_array('manualteachers', [], PARAM_INT);

$PAGE->set_url(new moodle_url('/local/ipacsi/assign_rules.php', ['courseid' => $courseid]));
$PAGE->set_context($context);
$PAGE->set_title('Regras de tarefas');
$PAGE->set_heading('Regras de tarefas');

if ($courseid && $assignid && $mode && confirm_sesskey()) {
    $now = time();

    $rule = $DB->get_record('local_ipacsi_assign_rules', ['assignid' => $assignid]);

    if ($rule) {
        $rule->recipientmode = $mode;
        $rule->timemodified = $now;
        $DB->update_record('local_ipacsi_assign_rules', $rule);
        $ruleid = $rule->id;
    } else {
        $ruleid = $DB->insert_record('local_ipacsi_assign_rules', (object)[
            'assignid' => $assignid,
            'courseid' => $courseid,
            'recipientmode' => $mode,
            'createdby' => $USER->id,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
    }

    $DB->delete_records('local_ipacsi_assign_recips', ['ruleid' => $ruleid]);

    if ($mode === 'manual') {
        foreach ($manualteachers as $teacherid) {
            $DB->insert_record('local_ipacsi_assign_recips', (object)[
                'ruleid' => $ruleid,
                'teacherid' => $teacherid,
            ]);
        }
    }

    redirect(new moodle_url('/local/ipacsi/assign_rules.php', ['courseid' => $courseid]), 'Regra salva.');
}

echo $OUTPUT->header();
echo $OUTPUT->heading('Regras de tarefas');

$courses = $DB->get_records('course', null, 'fullname ASC', 'id, fullname');

echo html_writer::start_tag('form', ['method' => 'get']);
echo html_writer::label('Curso', 'courseid');
echo html_writer::select(
    array_filter(array_map(fn($c) => $c->id == SITEID ? null : $c->fullname, $courses)),
    'courseid',
    $courseid,
    ['0' => 'Selecione um curso'],
    ['onchange' => 'this.form.submit();']
);
echo html_writer::end_tag('form');

if ($courseid) {
    $contextcourse = context_course::instance($courseid);

    $teachers = [];
    $users = get_enrolled_users($contextcourse, '', 0, 'u.id, u.firstname, u.lastname, u.email');

    foreach ($users as $user) {
        if (has_capability('mod/assign:grade', $contextcourse, $user)) {
            $teachers[$user->id] = fullname($user) . ' (' . $user->email . ')';
        }
    }

    $sql = "
        SELECT a.id, a.name
          FROM {assign} a
         WHERE a.course = :courseid
      ORDER BY a.name
    ";
    $assigns = $DB->get_records_sql($sql, ['courseid' => $courseid]);

    $modes = [
        'all_teachers' => 'Todos os professores',
        'creator' => 'Quem criou a tarefa',
        'orientation' => 'Professor orientador do aluno',
        'manual' => 'Professores selecionados',
    ];

    $table = new html_table();
    $table->head = ['Tarefa', 'Regra atual', 'Editar'];

    foreach ($assigns as $assign) {
        $rule = $DB->get_record('local_ipacsi_assign_rules', ['assignid' => $assign->id]);
        $currentmode = $rule->recipientmode ?? 'all_teachers';

        $form = html_writer::start_tag('form', ['method' => 'post']);
        $form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
        $form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'courseid', 'value' => $courseid]);
        $form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'assignid', 'value' => $assign->id]);
        $form .= html_writer::select($modes, 'recipientmode', $currentmode, false);

        $selected = [];
        if ($rule) {
            $selected = $DB->get_fieldset_select(
                'local_ipacsi_assign_recips',
                'teacherid',
                'ruleid = :ruleid',
                ['ruleid' => $rule->id]
            );
        }

        $form .= html_writer::select($teachers, 'manualteachers[]', array_map('intval', $selected), false, [
            'multiple' => 'multiple',
            'size' => 3,
        ]);

        $form .= html_writer::empty_tag('input', ['type' => 'submit', 'value' => 'Salvar']);
        $form .= html_writer::end_tag('form');

        $table->data[] = [
            $assign->name,
            $modes[$currentmode] ?? $currentmode,
            $form,
        ];
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();