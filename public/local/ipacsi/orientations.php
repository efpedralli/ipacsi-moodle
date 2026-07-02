<?php
require_once(__DIR__ . '/../../../config.php');

require_login();

$context = context_system::instance();
require_capability('local/ipacsi:manage', $context);

$courseid = optional_param('courseid', 0, PARAM_INT);

$PAGE->set_url(new moodle_url('/local/ipacsi/orientations.php', ['courseid' => $courseid]));
$PAGE->set_context($context);
$PAGE->set_title('Vínculos aluno-professor');
$PAGE->set_heading('Vínculos aluno-professor');

$mform = new \local_ipacsi\form\orientation_form(null, ['courseid' => $courseid]);

if ($data = $mform->get_data()) {
    $courseid = (int)$data->courseid;

    if (!empty($data->studentids) && !empty($data->teacherid)) {
        $now = time();

foreach ($data->studentids as $studentid) {
    $studentid = (int)$studentid;

    $DB->set_field('local_ipacsi_orientation', 'active', 0, [
        'courseid' => $courseid,
        'studentid' => $studentid,
        'active' => 1,
    ]);

    $record = (object)[
        'courseid' => $courseid,
        'studentid' => $studentid,
        'teacherid' => (int)$data->teacherid,
        'active' => 1,
        'timecreated' => $now,
        'timemodified' => $now,
    ];

    $DB->insert_record('local_ipacsi_orientation', $record);
}

        redirect(
            new moodle_url('/local/ipacsi/orientations.php', ['courseid' => $courseid]),
            'Vínculo salvo com sucesso.'
        );
    }

    redirect(new moodle_url('/local/ipacsi/orientations.php', ['courseid' => $courseid]));
}

echo $OUTPUT->header();
echo $OUTPUT->heading('Vínculos aluno-professor');

$mform->display();

if ($courseid) {
    echo $OUTPUT->heading('Vínculos ativos', 3);

    $sql = "
        SELECT o.id,
               s.firstname AS sfirstname,
               s.lastname AS slastname,
               t.firstname AS tfirstname,
               t.lastname AS tlastname
          FROM {local_ipacsi_orientation} o
          JOIN {user} s ON s.id = o.studentid
          JOIN {user} t ON t.id = o.teacherid
         WHERE o.courseid = :courseid
           AND o.active = 1
      ORDER BY s.firstname, s.lastname
    ";

    $records = $DB->get_records_sql($sql, ['courseid' => $courseid]);

    $table = new html_table();
    $table->head = ['Aluno', 'Professor orientador'];

    foreach ($records as $record) {
        $table->data[] = [
            $record->sfirstname . ' ' . $record->slastname,
            $record->tfirstname . ' ' . $record->tlastname,
        ];
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();