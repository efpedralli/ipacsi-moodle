<?php
require_once(__DIR__ . '/../../../config.php');

use local_ipacsi\enrollment\application_repository;
use local_ipacsi\enrollment\constants;

require_login();

$context = context_system::instance();
require_capability('local/ipacsi:manage', $context);

$courseid = optional_param('courseid', 0, PARAM_INT);
$status = optional_param('status', '', PARAM_ALPHA);
$formtype = optional_param('formtype', '', PARAM_ALPHA);
$search = optional_param('search', '', PARAM_RAW_TRIMMED);

$filters = [];
if ($courseid) {
    $filters['courseid'] = $courseid;
}
if ($status !== '' && in_array($status, constants::statuses(), true)) {
    $filters['status'] = $status;
}
if ($formtype !== '' && in_array($formtype, constants::form_types(), true)) {
    $filters['formtype'] = $formtype;
}
if ($search !== '') {
    $filters['search'] = $search;
}

$PAGE->set_url(new moodle_url('/local/ipacsi/applications.php', array_filter([
    'courseid' => $courseid ?: null,
    'status' => $status ?: null,
    'formtype' => $formtype ?: null,
    'search' => $search ?: null,
])));
$PAGE->set_context($context);
$PAGE->set_title(get_string('applications_title', 'local_ipacsi'));
$PAGE->set_heading(get_string('applications_title', 'local_ipacsi'));

$repo = new application_repository();
$applications = $repo->search($filters);

$courses = $DB->get_records_sql(
    "SELECT id, fullname FROM {course} WHERE id <> :siteid ORDER BY fullname",
    ['siteid' => SITEID]
);
$courseoptions = ['' => get_string('all')];
foreach ($courses as $course) {
    $courseoptions[$course->id] = $course->fullname;
}

$statusoptions = ['' => get_string('all')];
foreach (constants::statuses() as $s) {
    $statusoptions[$s] = get_string('application_status_' . $s, 'local_ipacsi');
}

$formtypeoptions = ['' => get_string('all')];
$formtypeoptions[constants::FORM_STANDARD] = get_string('enrollment_formtype_standard', 'local_ipacsi');
$formtypeoptions[constants::FORM_CEPACH_FULL] = get_string('enrollment_formtype_cepach', 'local_ipacsi');

$statuslabels = [];
foreach (constants::statuses() as $s) {
    $statuslabels[$s] = get_string('application_status_' . $s, 'local_ipacsi');
}

echo $OUTPUT->header();

echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'mb-3']);
echo html_writer::start_div('row');
echo html_writer::start_div('col-md-3');
echo html_writer::label(get_string('application_filter_course', 'local_ipacsi'), 'courseid');
echo html_writer::select($courseoptions, 'courseid', (string) $courseid, false, ['id' => 'courseid', 'class' => 'form-control']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-2');
echo html_writer::label(get_string('application_filter_status', 'local_ipacsi'), 'status');
echo html_writer::select($statusoptions, 'status', $status, false, ['id' => 'status', 'class' => 'form-control']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-2');
echo html_writer::label(get_string('application_filter_formtype', 'local_ipacsi'), 'formtype');
echo html_writer::select($formtypeoptions, 'formtype', $formtype, false, ['id' => 'formtype', 'class' => 'form-control']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-3');
echo html_writer::label(get_string('application_filter_search', 'local_ipacsi'), 'search');
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'search',
    'id' => 'search',
    'value' => s($search),
    'class' => 'form-control',
    'placeholder' => get_string('application_filter_search_placeholder', 'local_ipacsi'),
]);
echo html_writer::end_div();
echo html_writer::start_div('col-md-2 d-flex align-items-end');
echo html_writer::empty_tag('input', ['type' => 'submit', 'value' => get_string('filter'), 'class' => 'btn btn-secondary']);
echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::end_tag('form');

$table = new html_table();
$table->head = [
    get_string('application_col_id', 'local_ipacsi'),
    get_string('application_col_date', 'local_ipacsi'),
    get_string('application_col_course', 'local_ipacsi'),
    get_string('application_col_name', 'local_ipacsi'),
    get_string('application_col_cpf', 'local_ipacsi'),
    get_string('application_col_email', 'local_ipacsi'),
    get_string('application_col_phone', 'local_ipacsi'),
    get_string('application_col_city', 'local_ipacsi'),
    get_string('application_col_type', 'local_ipacsi'),
    get_string('application_col_status', 'local_ipacsi'),
    get_string('application_col_actions', 'local_ipacsi'),
];
$table->data = [];

foreach ($applications as $app) {
    $viewurl = new moodle_url('/local/ipacsi/application_view.php', ['id' => $app->id]);
    $actions = html_writer::link($viewurl, get_string('application_action_view', 'local_ipacsi'));

    if ($app->status === constants::STATUS_PENDING) {
        $approveform = html_writer::start_tag('form', [
            'method' => 'post',
            'action' => (new moodle_url('/local/ipacsi/application_action.php'))->out(false),
            'class' => 'd-inline',
            'onsubmit' => "return confirm('" . get_string('application_confirm_approve', 'local_ipacsi') . "');",
        ]);
        $approveform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
        $approveform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'applicationid', 'value' => $app->id]);
        $approveform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'approve']);
        $approveform .= html_writer::tag('button', get_string('application_action_approve', 'local_ipacsi'), [
            'type' => 'submit',
            'class' => 'btn btn-link btn-sm p-0',
        ]);
        $approveform .= html_writer::end_tag('form');

        $rejectform = html_writer::start_tag('form', [
            'method' => 'post',
            'action' => (new moodle_url('/local/ipacsi/application_action.php'))->out(false),
            'class' => 'd-inline',
            'onsubmit' => "return confirm('" . get_string('application_confirm_reject', 'local_ipacsi') . "');",
        ]);
        $rejectform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
        $rejectform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'applicationid', 'value' => $app->id]);
        $rejectform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'reject']);
        $rejectform .= html_writer::tag('button', get_string('application_action_reject', 'local_ipacsi'), [
            'type' => 'submit',
            'class' => 'btn btn-link btn-sm p-0',
        ]);
        $rejectform .= html_writer::end_tag('form');

        $actions .= ' | ' . $approveform . ' | ' . $rejectform;
    }

    $formtypelabel = $app->formtype === constants::FORM_CEPACH_FULL
        ? get_string('enrollment_formtype_cepach', 'local_ipacsi')
        : get_string('enrollment_formtype_standard', 'local_ipacsi');

    $cpfdisplay = $app->cpf;
    if (strlen($cpfdisplay) === 11) {
        $cpfdisplay = substr($cpfdisplay, 0, 3) . '.' . substr($cpfdisplay, 3, 3) . '.'
            . substr($cpfdisplay, 6, 3) . '-' . substr($cpfdisplay, 9, 2);
    }

    $table->data[] = [
        $app->id,
        userdate($app->timecreated),
        format_string($app->coursename),
        format_string($app->fullname),
        s($cpfdisplay),
        s($app->email),
        s($app->phone),
        s($app->city) . ($app->uf ? ' / ' . s($app->uf) : ''),
        $formtypelabel,
        $statuslabels[$app->status] ?? $app->status,
        $actions,
    ];
}

if (empty($table->data)) {
    echo $OUTPUT->notification(get_string('application_none_found', 'local_ipacsi'), 'info');
} else {
    echo html_writer::table($table);
}

echo $OUTPUT->footer();
