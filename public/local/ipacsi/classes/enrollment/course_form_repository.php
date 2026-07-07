<?php
namespace local_ipacsi\enrollment;

defined('MOODLE_INTERNAL') || die();

/**
 * Repository for per-course enrollment form configuration.
 */
class course_form_repository {
    private const TABLE = 'local_ipacsi_course_forms';

    /**
     * @param int $courseid
     * @return \stdClass|false
     */
    public function get_by_courseid(int $courseid) {
        global $DB;

        return $DB->get_record(self::TABLE, ['courseid' => $courseid]);
    }

    /**
     * @param string $token
     * @return \stdClass|false
     */
    public function get_by_publictoken(string $token) {
        global $DB;

        $token = trim($token);
        if ($token === '') {
            return false;
        }

        return $DB->get_record(self::TABLE, ['publictoken' => $token]);
    }

    /**
     * Create default configuration for a course if none exists.
     *
     * @param int $courseid
     * @param string $formtype
     * @return \stdClass
     */
    public function create_default_for_course(int $courseid, string $formtype = constants::FORM_STANDARD): \stdClass {
        global $DB;

        $existing = $this->get_by_courseid($courseid);
        if ($existing) {
            return $existing;
        }

        if (!$DB->record_exists('course', ['id' => $courseid])) {
            throw new \moodle_exception('invalidcourseid');
        }

        $formtype = $this->normalise_formtype($formtype);
        $now = time();

        $requiresdocuments = ($formtype === constants::FORM_CEPACH_FULL) ? 1 : 0;

        $record = (object) [
            'courseid' => $courseid,
            'enabled' => 0,
            'formtype' => $formtype,
            'requiresapproval' => 1,
            'requiresdocuments' => $requiresdocuments,
            'autoenrol' => 0,
            'publictoken' => '',
            'timecreated' => $now,
            'timemodified' => $now,
        ];

        $record->id = $DB->insert_record(self::TABLE, $record);

        return $record;
    }

    /**
     * Insert or update configuration for a course.
     *
     * @param \stdClass $data Must include courseid.
     * @return \stdClass
     */
    public function upsert_config(\stdClass $data): \stdClass {
        global $DB;

        if (empty($data->courseid)) {
            throw new \invalid_parameter_exception('courseid is required');
        }

        $courseid = (int) $data->courseid;
        $now = time();
        $existing = $this->get_by_courseid($courseid);

        if ($existing) {
            $existing->enabled = isset($data->enabled) ? (int) $data->enabled : (int) $existing->enabled;
            if (isset($data->formtype)) {
                $existing->formtype = $this->normalise_formtype($data->formtype);
            }
            if (isset($data->requiresapproval)) {
                $existing->requiresapproval = (int) $data->requiresapproval;
            }
            if (isset($data->requiresdocuments)) {
                $existing->requiresdocuments = (int) $data->requiresdocuments;
            }
            if (isset($data->autoenrol)) {
                $existing->autoenrol = (int) $data->autoenrol;
            }
            if (isset($data->publictoken)) {
                $existing->publictoken = (string) $data->publictoken;
            }
            $existing->timemodified = $now;
            $DB->update_record(self::TABLE, $existing);
            return $existing;
        }

        $formtype = isset($data->formtype)
            ? $this->normalise_formtype($data->formtype)
            : constants::FORM_STANDARD;

        $record = (object) [
            'courseid' => $courseid,
            'enabled' => isset($data->enabled) ? (int) $data->enabled : 0,
            'formtype' => $formtype,
            'requiresapproval' => isset($data->requiresapproval) ? (int) $data->requiresapproval : 1,
            'requiresdocuments' => isset($data->requiresdocuments) ? (int) $data->requiresdocuments : 0,
            'autoenrol' => isset($data->autoenrol) ? (int) $data->autoenrol : 0,
            'publictoken' => isset($data->publictoken) ? (string) $data->publictoken : '',
            'timecreated' => $now,
            'timemodified' => $now,
        ];

        $record->id = $DB->insert_record(self::TABLE, $record);

        return $record;
    }

    /**
     * @param string $formtype
     * @return string
     */
    private function normalise_formtype(string $formtype): string {
        if (!in_array($formtype, constants::form_types(), true)) {
            return constants::FORM_STANDARD;
        }
        return $formtype;
    }
}
