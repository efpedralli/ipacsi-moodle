<?php
namespace local_ipacsi\enrollment;

defined('MOODLE_INTERNAL') || die();

/**
 * Repository for enrollment applications.
 */
class application_repository {
    private const TABLE = 'local_ipacsi_applications';

    /**
     * @param int $id
     * @return \stdClass|false
     */
    public function get_by_id(int $id) {
        global $DB;

        return $DB->get_record(self::TABLE, ['id' => $id]);
    }

    /**
     * @param \stdClass $data
     * @return \stdClass
     */
    public function create(\stdClass $data): \stdClass {
        global $DB;

        $now = time();

        $record = (object) [
            'courseid' => (int) $data->courseid,
            'userid' => isset($data->userid) ? (int) $data->userid : null,
            'formtype' => $this->normalise_formtype($data->formtype ?? constants::FORM_STANDARD),
            'status' => constants::STATUS_PENDING,
            'fullname' => $data->fullname ?? null,
            'birthdate' => $data->birthdate ?? null,
            'cpf' => $data->cpf ?? null,
            'rg' => $data->rg ?? null,
            'email' => $data->email ?? null,
            'phone' => $data->phone ?? null,
            'address_street' => $data->address_street ?? null,
            'address_number' => $data->address_number ?? null,
            'address_complement' => $data->address_complement ?? null,
            'address_district' => $data->address_district ?? null,
            'city' => $data->city ?? null,
            'uf' => $data->uf ?? null,
            'cep' => $data->cep ?? null,
            'professional_activity' => $data->professional_activity ?? null,
            'course_modality' => $data->course_modality ?? null,
            'payment_option' => $data->payment_option ?? null,
            'invoice_responsible' => $data->invoice_responsible ?? null,
            'financial_responsible_info' => $data->financial_responsible_info ?? null,
            'has_degree' => $data->has_degree ?? null,
            'degree_area' => $data->degree_area ?? null,
            'notes' => $data->notes ?? null,
            'timecreated' => $now,
            'timemodified' => $now,
            'approvedby' => null,
            'approvedat' => null,
            'rejectedby' => null,
            'rejectedat' => null,
        ];

        $record->id = $DB->insert_record(self::TABLE, $record);

        return $record;
    }

    /**
     * Whether an active application already exists for this course (pending or approved).
     *
     * @param int $courseid
     * @param string $cpf Normalized or raw CPF
     * @param string $email Normalized or raw e-mail
     */
    public function exists_active_for_course_by_cpf_or_email(int $courseid, string $cpf, string $email): bool {
        global $DB;

        $cpf = preg_replace('/\D/', '', $cpf);
        $email = strtolower(trim($email));

        if ($cpf === '' && $email === '') {
            return false;
        }

        [$insql, $params] = $DB->get_in_or_equal(
            [constants::STATUS_PENDING, constants::STATUS_APPROVED],
            SQL_PARAMS_NAMED,
            'st'
        );
        $params['courseid'] = $courseid;

        $conditions = ["courseid = :courseid", "status $insql"];
        $match = [];

        if ($cpf !== '') {
            $params['cpf'] = $cpf;
            $match[] = 'cpf = :cpf';
        }
        if ($email !== '') {
            $params['email'] = $email;
            $match[] = 'email = :email';
        }

        $conditions[] = '(' . implode(' OR ', $match) . ')';

        return $DB->record_exists_select(self::TABLE, implode(' AND ', $conditions), $params);
    }

    /**
     * @param int $id
     * @return \stdClass|false
     */
    public function get_with_course_and_user(int $id) {
        global $DB;

        $sql = "SELECT a.*,
                       c.fullname AS coursename,
                       c.shortname AS courseshortname,
                       u.firstname AS userfirstname,
                       u.lastname AS userlastname,
                       u.email AS useraccountemail
                  FROM {" . self::TABLE . "} a
                  JOIN {course} c ON c.id = a.courseid
             LEFT JOIN {user} u ON u.id = a.userid AND u.deleted = 0
                 WHERE a.id = :id";

        return $DB->get_record_sql($sql, ['id' => $id]);
    }

    /**
     * @param array $filters Keys: courseid, status, formtype, search
     * @return \stdClass[]
     */
    public function search(array $filters): array {
        global $DB;

        $where = ['1 = 1'];
        $params = [];

        if (!empty($filters['courseid'])) {
            $where[] = 'a.courseid = :courseid';
            $params['courseid'] = (int) $filters['courseid'];
        }

        if (!empty($filters['status'])) {
            $where[] = 'a.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['formtype'])) {
            $where[] = 'a.formtype = :formtype';
            $params['formtype'] = $filters['formtype'];
        }

        if (!empty($filters['search'])) {
            $like = '%' . $DB->sql_like_escape(trim($filters['search'])) . '%';
            $cpfsearch = '%' . $DB->sql_like_escape(preg_replace('/\D/', '', $filters['search'])) . '%';
            $where[] = '(' . $DB->sql_like('a.fullname', ':searchname', false, false)
                . ' OR ' . $DB->sql_like('a.email', ':searchemail', false, false)
                . ' OR ' . $DB->sql_like('a.cpf', ':searchcpf', false, false) . ')';
            $params['searchname'] = $like;
            $params['searchemail'] = $like;
            $params['searchcpf'] = $cpfsearch !== '%%' ? $cpfsearch : $like;
        }

        $sql = "SELECT a.*, c.fullname AS coursename
                  FROM {" . self::TABLE . "} a
                  JOIN {course} c ON c.id = a.courseid
                 WHERE " . implode(' AND ', $where) . "
              ORDER BY a.timecreated DESC, a.id DESC";

        return $DB->get_records_sql($sql, $params);
    }

    /**
     * @param int $applicationid
     * @param int $approverid
     */
    public function mark_approved(int $applicationid, int $approverid): \stdClass {
        global $DB;

        $application = $this->get_by_id($applicationid);
        if (!$application) {
            throw new \dml_missing_record_exception(self::TABLE, '', $applicationid);
        }
        if ($application->status !== constants::STATUS_PENDING) {
            throw new \moodle_exception('application_not_pending', 'local_ipacsi');
        }

        $now = time();
        $application->status = constants::STATUS_APPROVED;
        $application->approvedby = $approverid;
        $application->approvedat = $now;
        $application->timemodified = $now;
        $DB->update_record(self::TABLE, $application);

        return $application;
    }

    /**
     * @param int $applicationid
     * @param int $rejecterid
     */
    public function mark_rejected(int $applicationid, int $rejecterid): \stdClass {
        global $DB;

        $application = $this->get_by_id($applicationid);
        if (!$application) {
            throw new \dml_missing_record_exception(self::TABLE, '', $applicationid);
        }
        if ($application->status !== constants::STATUS_PENDING) {
            throw new \moodle_exception('application_not_pending', 'local_ipacsi');
        }

        $now = time();
        $application->status = constants::STATUS_REJECTED;
        $application->rejectedby = $rejecterid;
        $application->rejectedat = $now;
        $application->timemodified = $now;
        $DB->update_record(self::TABLE, $application);

        return $application;
    }

    /**
     * @param int $applicationid
     * @param int $actorid
     */
    public function mark_cancelled(int $applicationid, int $actorid): \stdClass {
        global $DB;

        $application = $this->get_by_id($applicationid);
        if (!$application) {
            throw new \dml_missing_record_exception(self::TABLE, '', $applicationid);
        }
        if ($application->status !== constants::STATUS_PENDING) {
            throw new \moodle_exception('application_not_pending', 'local_ipacsi');
        }

        $application->status = constants::STATUS_CANCELLED;
        $application->timemodified = time();
        $DB->update_record(self::TABLE, $application);

        return $application;
    }

    /**
     * @param int $applicationid
     * @param string $status
     * @param int|null $userid Acting user or linked Moodle user.
     * @return \stdClass
     */
    public function update_status(int $applicationid, string $status, ?int $userid = null): \stdClass {
        global $DB;

        $status = $this->normalise_status($status);
        $application = $this->get_by_id($applicationid);

        if (!$application) {
            throw new \dml_missing_record_exception(self::TABLE, '', $applicationid);
        }

        $now = time();
        $application->status = $status;
        $application->timemodified = $now;

        if ($userid !== null) {
            $application->userid = $userid;
        }

        if ($status === constants::STATUS_APPROVED) {
            $application->approvedby = $userid;
            $application->approvedat = $now;
        } else if ($status === constants::STATUS_REJECTED) {
            $application->rejectedby = $userid;
            $application->rejectedat = $now;
        }

        $DB->update_record(self::TABLE, $application);

        return $application;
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

    /**
     * @param string $status
     * @return string
     */
    private function normalise_status(string $status): string {
        if (!in_array($status, constants::statuses(), true)) {
            throw new \invalid_parameter_exception('Invalid application status: ' . $status);
        }
        return $status;
    }
}
