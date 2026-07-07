<?php
require_once(__DIR__ . '/../../../config.php');

use local_ipacsi\enrollment\constants;
use local_ipacsi\enrollment\course_form_repository;
use local_ipacsi\enrollment\user_service;
use local_ipacsi\form\application_signup_form;

$token = required_param('t', PARAM_ALPHANUM);

$PAGE->set_url(new moodle_url('/local/ipacsi/signup.php', ['t' => $token]));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');

if (isloggedin() && !isguestuser()) {
    redirect(new moodle_url('/local/ipacsi/application.php', ['t' => $token]));
}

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

$iscepach = ($config->formtype === constants::FORM_CEPACH_FULL);
$isstandard = ($config->formtype === constants::FORM_STANDARD);

if (!$isstandard && !$iscepach) {
    $PAGE->set_title(get_string('application_error_title', 'local_ipacsi'));
    $PAGE->set_heading(get_string('application_error_title', 'local_ipacsi'));
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('application_error_invalid_token', 'local_ipacsi'), 'notifyproblem');
    echo $OUTPUT->footer();
    die;
}

if (empty($config->enabled)) {
    $PAGE->set_title(get_string('application_error_title', 'local_ipacsi'));
    $PAGE->set_heading(get_string('application_error_title', 'local_ipacsi'));
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('application_error_disabled', 'local_ipacsi'), 'notifymessage');
    echo $OUTPUT->footer();
    die;
}

$coursecontext = context_course::instance($course->id);
$PAGE->set_context($coursecontext);
$PAGE->set_title(get_string('signup_page_title', 'local_ipacsi', $course->fullname));
$PAGE->set_heading(get_string('signup_page_title', 'local_ipacsi', $course->fullname));

$mform = new application_signup_form(null, ['token' => $token]);

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/local/ipacsi/application.php', ['t' => $token]));
}

if ($data = $mform->get_data()) {
    $userservice = new user_service();
    $user = $userservice->create_signup_user($data);
    $userservice->login_user($user);
    redirect(new moodle_url('/local/ipacsi/application.php', ['t' => $token]));
}

echo $OUTPUT->header();
echo html_writer::tag('p', get_string('signup_intro', 'local_ipacsi'), ['class' => 'lead']);
$mform->display();
echo $OUTPUT->footer();
