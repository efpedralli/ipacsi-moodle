<?php
namespace local_ipacsi;

defined('MOODLE_INTERNAL') || die();

class observer {
    public static function course_module_saved(\core\event\base $event) {
        global $DB, $USER;

        $cmid = $event->objectid;
        $cm = get_coursemodule_from_id(null, $cmid, 0, false, MUST_EXIST);

        if ($cm->modname !== 'assign') {
            return;
        }

        $assignid = (int)$cm->instance;
        $courseid = (int)$cm->course;

        // Por enquanto cria regra padrão se não existir.
        if (!$DB->record_exists('local_ipacsi_assign_rules', ['assignid' => $assignid])) {
            $now = time();

            $DB->insert_record('local_ipacsi_assign_rules', (object)[
                'assignid' => $assignid,
                'courseid' => $courseid,
                'recipientmode' => 'all_teachers',
                'createdby' => $USER->id,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }
    }

    /**
     * Replicate IPACSI team grades when a submission is graded.
     *
     * @param \mod_assign\event\submission_graded $event
     */
    public static function submission_graded(\mod_assign\event\submission_graded $event): void {
        global $CFG;

        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        require_once($CFG->dirroot . '/local/ipacsi/lib.php');

        $sourcegrade = $event->get_record_snapshot('assign_grades', $event->objectid);
        if (!$sourcegrade) {
            return;
        }

        $cmid = (int)$event->get_context()->instanceid;
        $cm = get_coursemodule_from_id('assign', $cmid, 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        $course = get_course($cm->course);
        $assign = new \assign($context, $cm, $course);

        local_ipacsi_replicate_team_grade($assign, $sourcegrade, (int)$event->relateduserid);
    }

    /**
     * Notify designated teachers when a student asks a question in an IPACSI Q&A forum.
     *
     * @param \mod_forum\event\discussion_created $event
     */
    public static function forum_discussion_created(\mod_forum\event\discussion_created $event): void {
        global $CFG;

        require_once($CFG->dirroot . '/local/ipacsi/lib.php');
        local_ipacsi_notify_forum_question($event);
    }

    /**
     * Notify the student when a teacher replies in an IPACSI Q&A forum.
     *
     * @param \mod_forum\event\post_created $event
     */
    public static function forum_post_created(\mod_forum\event\post_created $event): void {
        global $CFG;

        require_once($CFG->dirroot . '/local/ipacsi/lib.php');
        local_ipacsi_notify_forum_answer($event);
    }
}