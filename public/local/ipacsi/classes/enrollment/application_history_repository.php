<?php
namespace local_ipacsi\enrollment;

defined('MOODLE_INTERNAL') || die();

/**
 * Repository for enrollment application status history.
 */
class application_history_repository {
    private const TABLE = 'local_ipacsi_application_history';

    /**
     * @param int $applicationid
     * @param string $status
     * @param int|null $userid
     * @param string $observation
     * @return \stdClass
     */
    public function add(
        int $applicationid,
        string $status,
        ?int $userid = null,
        string $observation = ''
    ): \stdClass {
        global $DB;

        if (!in_array($status, constants::statuses(), true)) {
            throw new \invalid_parameter_exception('Invalid application status: ' . $status);
        }

        $record = (object) [
            'applicationid' => $applicationid,
            'status' => $status,
            'userid' => $userid,
            'observation' => $observation,
            'timecreated' => time(),
        ];

        $record->id = $DB->insert_record(self::TABLE, $record);

        return $record;
    }

    /**
     * @param int $applicationid
     * @return \stdClass[]
     */
    public function get_by_applicationid(int $applicationid): array {
        global $DB;

        return $DB->get_records(
            self::TABLE,
            ['applicationid' => $applicationid],
            'timecreated ASC, id ASC'
        );
    }
}
