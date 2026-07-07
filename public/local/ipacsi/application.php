<?php
require_once(__DIR__ . '/../../../config.php');

use local_ipacsi\enrollment\application_submitter;
use local_ipacsi\enrollment\constants;
use local_ipacsi\enrollment\course_form_repository;
use local_ipacsi\form\application_cepach_form;
use local_ipacsi\form\application_standard_form;

$token = required_param('t', PARAM_ALPHANUM);

$PAGE->set_url(new moodle_url('/local/ipacsi/application.php', ['t' => $token]));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');

$configrepo = new course_form_repository();
$config = $configrepo->get_by_publictoken($token);

if (!$config) {
    $PAGE->set_title(get_string('application_error_title', 'local_ipacsi'));
    $PAGE->set_heading(get_string('application_error_title', 'local_ipacsi'));
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('application_error_invalid_token', 'local_ipacsi'), 'notifyproblem');
    echo $OUTPUT->footer();
    die;
}

$course = $DB->get_record('course', ['id' => (int) $config->courseid], '*', IGNORE_MISSING);
if (!$course || (int) $course->id === SITEID) {
    $PAGE->set_title(get_string('application_error_title', 'local_ipacsi'));
    $PAGE->set_heading(get_string('application_error_title', 'local_ipacsi'));
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('application_error_course_unavailable', 'local_ipacsi'), 'notifyproblem');
    echo $OUTPUT->footer();
    die;
}

$PAGE->set_title(get_string('application_page_title', 'local_ipacsi', $course->fullname));
$PAGE->set_heading(format_string($course->fullname));

if (empty($config->enabled)) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('application_error_disabled', 'local_ipacsi'), 'notifymessage');
    echo $OUTPUT->footer();
    die;
}

if (!empty($SESSION->local_ipacsi_application_success)) {
    unset($SESSION->local_ipacsi_application_success);
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('application_success', 'local_ipacsi'), 'notifysuccess');
    echo $OUTPUT->footer();
    die;
}

$iscepach = ($config->formtype === constants::FORM_CEPACH_FULL);
$isstandard = ($config->formtype === constants::FORM_STANDARD);

if (!$isstandard && !$iscepach) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('application_error_invalid_token', 'local_ipacsi'), 'notifyproblem');
    echo $OUTPUT->footer();
    die;
}

$loggedinuser = (isloggedin() && !isguestuser()) ? $USER : null;

if ($loggedinuser === null) {
    $wantsurl = $PAGE->url->out_as_local_url(false);
    $loginurl = new moodle_url('/login/index.php', ['wantsurl' => $wantsurl]);
    $signupurl = new moodle_url('/local/ipacsi/signup.php', ['t' => $token]);

    $PAGE->set_title(get_string('application_auth_title', 'local_ipacsi'));
    $PAGE->set_heading(get_string('application_auth_title', 'local_ipacsi'));

    echo $OUTPUT->header();
    echo html_writer::tag('p', get_string('application_auth_intro', 'local_ipacsi'), ['class' => 'lead']);
    echo html_writer::start_div('d-flex flex-wrap gap-2 mt-3');
    echo $OUTPUT->single_button($loginurl, get_string('application_auth_login', 'local_ipacsi'), 'get');
    echo $OUTPUT->single_button($signupurl, get_string('application_auth_signup', 'local_ipacsi'), 'get');
    echo html_writer::end_div();
    echo $OUTPUT->footer();
    die;
}

// Filemanager passes $PAGE->context to repository_ajax; applicants are not enrolled yet.
$PAGE->set_context(context_user::instance($USER->id));

$formargs = [
    'token' => $token,
    'loggedinuser' => $loggedinuser,
];

if ($isstandard) {
    $mform = new application_standard_form(null, $formargs);
    $submitmethod = 'submit_standard';
} else {
    $mform = new application_cepach_form(null, array_merge($formargs, [
        'requiresdocuments' => (int) $config->requiresdocuments,
    ]));
    $submitmethod = 'submit_cepach';
}

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/'));
}

$submitter = new application_submitter();

if ($data = $mform->get_data()) {
    try {
        $submitter->$submitmethod($config, $data);
        $SESSION->local_ipacsi_application_success = true;
        redirect(new moodle_url('/local/ipacsi/application.php', ['t' => $token]));
    } catch (\moodle_exception $e) {
        if ($e->errorcode === 'application_duplicate') {
            echo $OUTPUT->header();
            echo html_writer::tag('p', get_string('application_intro', 'local_ipacsi'), ['class' => 'lead']);
            echo html_writer::tag('p', get_string('application_no_immediate_access', 'local_ipacsi'));
            echo $OUTPUT->notification(get_string('application_duplicate', 'local_ipacsi'), 'notifymessage');
            $mform->display();
            echo $OUTPUT->footer();
            die;
        }
        if ($e->errorcode === 'application_email_mismatch') {
            echo $OUTPUT->header();
            echo html_writer::tag('p', get_string('application_intro', 'local_ipacsi'), ['class' => 'lead']);
            echo $OUTPUT->notification(get_string('application_email_mismatch', 'local_ipacsi'), 'notifyproblem');
            $mform->display();
            echo $OUTPUT->footer();
            die;
        }
        if ($e->errorcode === 'application_auth_required') {
            redirect(new moodle_url('/local/ipacsi/application.php', ['t' => $token]));
        }
        if ($e->errorcode === 'application_documents_invalid') {
            echo $OUTPUT->header();
            echo html_writer::tag('p', get_string('application_intro', 'local_ipacsi'), ['class' => 'lead']);
            echo $OUTPUT->notification($e->a, 'notifyproblem');
            $mform->display();
            echo $OUTPUT->footer();
            die;
        }
        throw $e;
    }
}

echo $OUTPUT->header();
echo html_writer::tag('p', get_string('application_intro', 'local_ipacsi'), ['class' => 'lead']);
echo html_writer::tag('p', get_string('application_no_immediate_access', 'local_ipacsi'));
echo html_writer::tag('p', get_string('application_approval_notice', 'local_ipacsi'));
$mform->display();
echo $OUTPUT->footer();
