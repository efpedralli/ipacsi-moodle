<?php
namespace local_ipacsi\enrollment;

defined('MOODLE_INTERNAL') || die();

/**
 * Approve, reject or cancel enrollment applications and enrol users.
 */
class approval_service {
    /** @var application_repository */
    private $apprepo;

    /** @var application_history_repository */
    private $histrepo;

    public function __construct(
        ?application_repository $apprepo = null,
        ?application_history_repository $histrepo = null
    ) {
        $this->apprepo = $apprepo ?? new application_repository();
        $this->histrepo = $histrepo ?? new application_history_repository();
    }

    /**
     * @param int $applicationid
     * @param int $approverid
     * @param string $observation
     */
    public function approve(int $applicationid, int $approverid, string $observation = ''): void {
        global $DB;

        $application = $this->apprepo->get_by_id($applicationid);
        if (!$application) {
            throw new \dml_missing_record_exception('local_ipacsi_applications', '', $applicationid);
        }
        if ($application->status !== constants::STATUS_PENDING) {
            throw new \moodle_exception('application_not_pending', 'local_ipacsi');
        }
        if (empty($application->userid) || !$DB->record_exists('user', ['id' => $application->userid, 'deleted' => 0])) {
            throw new \moodle_exception('application_user_missing', 'local_ipacsi');
        }
        if (!$DB->record_exists('course', ['id' => $application->courseid])) {
            throw new \moodle_exception('application_course_missing', 'local_ipacsi');
        }

        $transaction = $DB->start_delegated_transaction();

        try {
            $this->enrol_user_in_course($application);
            $this->apprepo->mark_approved($applicationid, $approverid);
            $this->histrepo->add(
                $applicationid,
                constants::STATUS_APPROVED,
                $approverid,
                $observation !== '' ? $observation : get_string('application_history_approved', 'local_ipacsi')
            );
            $transaction->allow_commit();
        } catch (\Exception $e) {
            $transaction->rollback($e);
            throw $e;
        }

        $updated = $this->apprepo->get_by_id($applicationid);
        if ($updated) {
            notification_service::resolve()->notify_application_approved($updated);
        }
    }

    /**
     * @param int $applicationid
     * @param int $rejecterid
     * @param string $observation
     */
    public function reject(int $applicationid, int $rejecterid, string $observation = ''): void {
        global $DB;

        $application = $this->apprepo->get_by_id($applicationid);
        if (!$application) {
            throw new \dml_missing_record_exception('local_ipacsi_applications', '', $applicationid);
        }
        if ($application->status !== constants::STATUS_PENDING) {
            throw new \moodle_exception('application_not_pending', 'local_ipacsi');
        }

        $transaction = $DB->start_delegated_transaction();

        try {
            $this->apprepo->mark_rejected($applicationid, $rejecterid);
            $this->histrepo->add(
                $applicationid,
                constants::STATUS_REJECTED,
                $rejecterid,
                $observation !== '' ? $observation : get_string('application_history_rejected', 'local_ipacsi')
            );
            $transaction->allow_commit();
        } catch (\Exception $e) {
            $transaction->rollback($e);
            throw $e;
        }

        $updated = $this->apprepo->get_by_id($applicationid);
        if ($updated) {
            notification_service::resolve()->notify_application_rejected($updated);
        }
    }

    /**
     * @param int $applicationid
     * @param int $userid Acting administrator id.
     * @param string $observation
     */
    public function cancel(int $applicationid, int $userid, string $observation = ''): void {
        global $DB;

        $application = $this->apprepo->get_by_id($applicationid);
        if (!$application) {
            throw new \dml_missing_record_exception('local_ipacsi_applications', '', $applicationid);
        }
        if ($application->status !== constants::STATUS_PENDING) {
            throw new \moodle_exception('application_not_pending', 'local_ipacsi');
        }

        $transaction = $DB->start_delegated_transaction();

        try {
            $this->apprepo->mark_cancelled($applicationid, $userid);
            $this->histrepo->add(
                $applicationid,
                constants::STATUS_CANCELLED,
                $userid,
                $observation !== '' ? $observation : get_string('application_history_cancelled', 'local_ipacsi')
            );
            $transaction->allow_commit();
        } catch (\Exception $e) {
            $transaction->rollback($e);
            throw $e;
        }
    }

    /**
     * Enrol the application user in the course via enrol_manual (idempotent).
     *
     * @param \stdClass $application
     */
    public function enrol_user_in_course(\stdClass $application): void {
        global $DB;

        require_once($GLOBALS['CFG']->libdir . '/enrollib.php');

        $courseid = (int) $application->courseid;
        $userid = (int) $application->userid;

        if (!$userid || !$courseid) {
            throw new \moodle_exception('application_user_missing', 'local_ipacsi');
        }

        $context = \context_course::instance($courseid);
        if (is_enrolled($context, $userid, '', true)) {
            return;
        }

        if (!enrol_is_enabled('manual')) {
            throw new \moodle_exception('enrol_manual_disabled', 'local_ipacsi');
        }

        /** @var \enrol_manual_plugin $plugin */
        $plugin = enrol_get_plugin('manual');
        if (!$plugin) {
            throw new \moodle_exception('enrol_manual_disabled', 'local_ipacsi');
        }

        $instance = $this->get_or_create_manual_instance($courseid, $plugin);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);

        $plugin->enrol_user($instance, $userid, $roleid);
    }

    /**
     * @param int $courseid
     * @param \enrol_manual_plugin $plugin
     */
    private function get_or_create_manual_instance(int $courseid, \enrol_manual_plugin $plugin): \stdClass {
        global $DB;

        $instances = $DB->get_records('enrol', ['courseid' => $courseid, 'enrol' => 'manual'], 'sortorder, id ASC');

        if ($instances) {
            $instance = reset($instances);
            if ((int) $instance->status !== ENROL_INSTANCE_ENABLED) {
                $plugin->update_status($instance, ENROL_INSTANCE_ENABLED);
                $instance = $DB->get_record('enrol', ['id' => $instance->id], '*', MUST_EXIST);
            }
            return $instance;
        }

        $course = get_course($courseid);
        $instanceid = $plugin->add_default_instance($course);
        if (!$instanceid) {
            throw new \moodle_exception('enrol_manual_create_failed', 'local_ipacsi');
        }

        return $DB->get_record('enrol', ['id' => $instanceid], '*', MUST_EXIST);
    }
}
