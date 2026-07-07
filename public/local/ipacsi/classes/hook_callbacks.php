<?php
namespace local_ipacsi;

defined('MOODLE_INTERNAL') || die();

/**
 * Hook callbacks for extending the Moodle course edit form.
 */
class hook_callbacks {
    /**
     * @param \core_course\hook\after_form_definition $hook
     */
    public static function after_form_definition(\core_course\hook\after_form_definition $hook): void {
        global $CFG;

        require_once($CFG->dirroot . '/local/ipacsi/lib.php');

        $course = $hook->formwrapper->get_course();
        $category = local_ipacsi_get_category_from_course_edit_form($hook->formwrapper);

        local_ipacsi_course_edit_form_set_data($course, $category);
        local_ipacsi_extend_course_edit_form($hook->mform, $course);
    }

    /**
     * @param \core_course\hook\after_form_definition_after_data $hook
     */
    public static function after_form_definition_after_data(
        \core_course\hook\after_form_definition_after_data $hook
    ): void {
        global $CFG;

        require_once($CFG->dirroot . '/local/ipacsi/lib.php');

        local_ipacsi_course_edit_form_after_data($hook->mform);
    }

    /**
     * @param \core_course\hook\after_form_validation $hook
     */
    public static function after_form_validation(\core_course\hook\after_form_validation $hook): void {
        global $CFG;

        require_once($CFG->dirroot . '/local/ipacsi/lib.php');

        $errors = local_ipacsi_validate_course_enrollment_form($hook->get_data());
        if (!empty($errors)) {
            $hook->add_errors($errors);
        }
    }

    /**
     * @param \core_course\hook\after_form_submission $hook
     */
    public static function after_form_submission(\core_course\hook\after_form_submission $hook): void {
        global $CFG;

        require_once($CFG->dirroot . '/local/ipacsi/lib.php');

        $data = $hook->get_data();
        if (empty($data->id)) {
            return;
        }

        local_ipacsi_save_course_form_config((object) ['id' => (int) $data->id], $data);
        local_ipacsi_notify_enrollment_enabled((int) $data->id, $data);
    }
}
