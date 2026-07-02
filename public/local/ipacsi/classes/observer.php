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
}