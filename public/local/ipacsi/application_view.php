<?php
require_once(__DIR__ . '/../../../config.php');

use local_ipacsi\enrollment\application_history_repository;
use local_ipacsi\enrollment\application_repository;
use local_ipacsi\enrollment\constants;
use local_ipacsi\enrollment\data_helper;
use local_ipacsi\enrollment\document_service;

require_login();

$context = context_system::instance();
require_capability('local/ipacsi:manage', $context);

$id = required_param('id', PARAM_INT);

$apprepo = new application_repository();
$histrepo = new application_history_repository();

$application = $apprepo->get_with_course_and_user($id);
if (!$application) {
    throw new moodle_exception('invalidapplicationid', 'error');
}

$PAGE->set_url(new moodle_url('/local/ipacsi/application_view.php', ['id' => $id]));
$PAGE->set_context($context);
$PAGE->set_title(get_string('application_view_title', 'local_ipacsi', $id));
$PAGE->set_heading(get_string('application_view_title', 'local_ipacsi', $id));

$statuslabel = get_string('application_status_' . $application->status, 'local_ipacsi');
$formtypelabel = $application->formtype === constants::FORM_CEPACH_FULL
    ? get_string('enrollment_formtype_cepach', 'local_ipacsi')
    : get_string('enrollment_formtype_standard', 'local_ipacsi');

$cpfdisplay = $application->cpf;
if (strlen($cpfdisplay) === 11) {
    $cpfdisplay = substr($cpfdisplay, 0, 3) . '.' . substr($cpfdisplay, 3, 3) . '.'
        . substr($cpfdisplay, 6, 3) . '-' . substr($cpfdisplay, 9, 2);
}

$cepdisplay = $application->cep ?? '';
if (strlen($cepdisplay) === 8) {
    $cepdisplay = substr($cepdisplay, 0, 5) . '-' . substr($cepdisplay, 5, 3);
}

echo $OUTPUT->header();

echo html_writer::link(
    new moodle_url('/local/ipacsi/applications.php'),
    get_string('back'),
    ['class' => 'mb-3 d-inline-block']
);

echo $OUTPUT->heading(get_string('application_details_title', 'local_ipacsi'), 3);

$details = [
    get_string('application_col_id', 'local_ipacsi') => $application->id,
    get_string('application_col_date', 'local_ipacsi') => userdate($application->timecreated),
    get_string('application_col_course', 'local_ipacsi') => format_string($application->coursename)
        . ' (' . format_string($application->courseshortname) . ')',
    get_string('application_col_name', 'local_ipacsi') => format_string($application->fullname),
    get_string('application_col_cpf', 'local_ipacsi') => s($cpfdisplay),
    get_string('application_col_email', 'local_ipacsi') => s($application->email),
    get_string('application_col_phone', 'local_ipacsi') => s($application->phone),
    get_string('application_col_city', 'local_ipacsi') => s($application->city)
        . ($application->uf ? ' / ' . s($application->uf) : ''),
    get_string('application_col_type', 'local_ipacsi') => $formtypelabel,
    get_string('application_col_status', 'local_ipacsi') => $statuslabel,
];

if ($application->formtype === constants::FORM_CEPACH_FULL) {
    if (!empty($application->birthdate)) {
        $details[get_string('application_birthdate', 'local_ipacsi')] = userdate($application->birthdate);
    }
    if (!empty($application->rg)) {
        $details[get_string('application_rg', 'local_ipacsi')] = s($application->rg);
    }
    $addressparts = array_filter([
        $application->address_street,
        $application->address_number ? 'nº ' . $application->address_number : '',
        $application->address_complement,
        $application->address_district,
    ]);
    if ($addressparts) {
        $details[get_string('application_section_address', 'local_ipacsi')] = s(implode(', ', $addressparts));
    }
    if ($cepdisplay) {
        $details[get_string('application_cep', 'local_ipacsi')] = s($cepdisplay);
    }
    if (!empty($application->professional_activity)) {
        $details[get_string('application_professional_activity', 'local_ipacsi')] = s($application->professional_activity);
    }
    if (!empty($application->course_modality)) {
        $details[get_string('application_course_modality', 'local_ipacsi')] =
            data_helper::cepach_label_for('course_modality', $application->course_modality);
    }
    if (!empty($application->payment_option)) {
        $details[get_string('application_payment_option', 'local_ipacsi')] =
            data_helper::cepach_label_for('payment_option', $application->payment_option);
    }
    if (!empty($application->invoice_responsible)) {
        $details[get_string('application_invoice_responsible', 'local_ipacsi')] =
            data_helper::cepach_label_for('invoice_responsible', $application->invoice_responsible);
    }
    if (!empty($application->financial_responsible_info)) {
        $details[get_string('application_financial_responsible_info', 'local_ipacsi')] =
            format_text($application->financial_responsible_info, FORMAT_PLAIN);
    }
    if (!empty($application->has_degree)) {
        $details[get_string('application_has_degree', 'local_ipacsi')] =
            data_helper::cepach_label_for('has_degree', $application->has_degree);
    }
    if (!empty($application->degree_area)) {
        $details[get_string('application_degree_area', 'local_ipacsi')] = s($application->degree_area);
    }
}

if (!empty($application->userid)) {
    $userlabel = fullname((object) [
        'firstname' => $application->userfirstname ?? '',
        'lastname' => $application->userlastname ?? '',
    ]);
    if (!empty($application->useraccountemail)) {
        $userlabel .= ' (' . s($application->useraccountemail) . ')';
    }
    $details[get_string('application_user_account', 'local_ipacsi')] = $userlabel . ' [#' . $application->userid . ']';
}

if (!empty($application->approvedat)) {
    $details[get_string('application_approved_at', 'local_ipacsi')] = userdate($application->approvedat);
}
if (!empty($application->approvedby)) {
    $details[get_string('application_approved_by', 'local_ipacsi')] = fullname($DB->get_record('user', ['id' => $application->approvedby]));
}
if (!empty($application->rejectedat)) {
    $details[get_string('application_rejected_at', 'local_ipacsi')] = userdate($application->rejectedat);
}
if (!empty($application->rejectedby)) {
    $details[get_string('application_rejected_by', 'local_ipacsi')] = fullname($DB->get_record('user', ['id' => $application->rejectedby]));
}

$table = new html_table();
$table->attributes['class'] = 'generaltable table-striped';
foreach ($details as $label => $value) {
    $table->data[] = [html_writer::tag('strong', $label), $value];
}
echo html_writer::table($table);

if ($application->formtype === constants::FORM_CEPACH_FULL) {
    echo $OUTPUT->heading(get_string('application_documents_attached', 'local_ipacsi'), 3);
    $docfiles = document_service::get_files((int) $application->id);
    if (empty($docfiles)) {
        echo $OUTPUT->notification(get_string('application_documents_none', 'local_ipacsi'), 'info');
    } else {
        $doctable = new html_table();
        $doctable->head = [get_string('application_documents_filename', 'local_ipacsi'), get_string('application_col_actions', 'local_ipacsi')];
        foreach ($docfiles as $file) {
            $url = document_service::get_file_url($file);
            $doctable->data[] = [
                s($file->get_filename()),
                html_writer::link($url, get_string('application_documents_download', 'local_ipacsi')),
            ];
        }
        echo html_writer::table($doctable);
    }
}

echo $OUTPUT->heading(get_string('application_history_title', 'local_ipacsi'), 3);

$history = $histrepo->get_by_applicationid($id);
$histtable = new html_table();
$histtable->head = [
    get_string('application_col_date', 'local_ipacsi'),
    get_string('application_col_status', 'local_ipacsi'),
    get_string('application_history_user', 'local_ipacsi'),
    get_string('application_observation', 'local_ipacsi'),
];

foreach ($history as $entry) {
    $actor = '';
    if (!empty($entry->userid)) {
        $user = $DB->get_record('user', ['id' => $entry->userid], 'id, firstname, lastname', IGNORE_MISSING);
        if ($user) {
            $actor = fullname($user);
        }
    }
    $histtable->data[] = [
        userdate($entry->timecreated),
        get_string('application_status_' . $entry->status, 'local_ipacsi'),
        $actor,
        format_text($entry->observation, FORMAT_PLAIN),
    ];
}

if (empty($histtable->data)) {
    echo $OUTPUT->notification(get_string('application_history_empty', 'local_ipacsi'), 'info');
} else {
    echo html_writer::table($histtable);
}

if ($application->status === constants::STATUS_PENDING) {
    echo $OUTPUT->heading(get_string('application_actions_title', 'local_ipacsi'), 3);

    $actionurl = new moodle_url('/local/ipacsi/application_action.php');

    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $actionurl, 'class' => 'mb-3']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'applicationid', 'value' => $id]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'approve']);
    echo html_writer::tag('label', get_string('application_observation', 'local_ipacsi'), ['for' => 'observation_approve']);
    echo html_writer::tag('textarea', '', [
        'name' => 'observation',
        'id' => 'observation_approve',
        'rows' => 3,
        'class' => 'form-control mb-2',
    ]);
    echo html_writer::empty_tag('input', [
        'type' => 'submit',
        'value' => get_string('application_action_approve', 'local_ipacsi'),
        'class' => 'btn btn-success',
    ]);
    echo html_writer::end_tag('form');

    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $actionurl, 'class' => 'mb-3']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'applicationid', 'value' => $id]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'reject']);
    echo html_writer::tag('label', get_string('application_observation', 'local_ipacsi'), ['for' => 'observation_reject']);
    echo html_writer::tag('textarea', '', [
        'name' => 'observation',
        'id' => 'observation_reject',
        'rows' => 3,
        'class' => 'form-control mb-2',
    ]);
    echo html_writer::empty_tag('input', [
        'type' => 'submit',
        'value' => get_string('application_action_reject', 'local_ipacsi'),
        'class' => 'btn btn-danger',
    ]);
    echo html_writer::end_tag('form');

    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $actionurl, 'class' => 'mb-3']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'applicationid', 'value' => $id]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'cancel']);
    echo html_writer::tag('label', get_string('application_observation', 'local_ipacsi'), ['for' => 'observation_cancel']);
    echo html_writer::tag('textarea', '', [
        'name' => 'observation',
        'id' => 'observation_cancel',
        'rows' => 3,
        'class' => 'form-control mb-2',
    ]);
    echo html_writer::empty_tag('input', [
        'type' => 'submit',
        'value' => get_string('application_action_cancel', 'local_ipacsi'),
        'class' => 'btn btn-secondary',
    ]);
    echo html_writer::end_tag('form');
}

echo $OUTPUT->footer();
