<?php
require_once(__DIR__ . '/../../../config.php');

use local_ipacsi\enrollment\approval_service;

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    throw new moodle_exception('invalidaccess');
}

$context = context_system::instance();
require_capability('local/ipacsi:manage', $context);
require_sesskey();

$applicationid = required_param('applicationid', PARAM_INT);
$action = required_param('action', PARAM_ALPHA);
$observation = optional_param('observation', '', PARAM_TEXT);

$returnurl = new moodle_url('/local/ipacsi/application_view.php', ['id' => $applicationid]);
$service = new approval_service();

try {
    switch ($action) {
        case 'approve':
            $service->approve($applicationid, $USER->id, $observation);
            redirect($returnurl, get_string('application_approved_success', 'local_ipacsi'));
        case 'reject':
            $service->reject($applicationid, $USER->id, $observation);
            redirect($returnurl, get_string('application_rejected_success', 'local_ipacsi'));
        case 'cancel':
            $service->cancel($applicationid, $USER->id, $observation);
            redirect($returnurl, get_string('application_cancelled_success', 'local_ipacsi'));
        default:
            throw new moodle_exception('application_action_invalid', 'local_ipacsi');
    }
} catch (moodle_exception $e) {
    redirect($returnurl, $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
}
