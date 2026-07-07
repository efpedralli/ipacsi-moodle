<?php
namespace local_ipacsi\enrollment;

defined('MOODLE_INTERNAL') || die();

/**
 * Process public enrollment submissions (standard and CEPACH).
 */
class application_submitter {
    /**
     * @param \stdClass $config local_ipacsi_course_forms row
     * @param \stdClass $formdata Submitted form data
     * @return \stdClass Created application record
     */
    public function submit_standard(\stdClass $config, \stdClass $formdata): \stdClass {
        $normalized = (object) [
            'fullname' => trim((string) ($formdata->fullname ?? '')),
            'cpf' => data_helper::normalize_cpf($formdata->cpf ?? ''),
            'email' => data_helper::normalize_email($formdata->email ?? ''),
            'phone' => data_helper::normalize_phone($formdata->phone ?? ''),
            'city' => trim((string) ($formdata->city ?? '')),
            'uf' => strtoupper(trim((string) ($formdata->uf ?? ''))),
        ];

        $application = $this->submit_application($config, $normalized, constants::FORM_STANDARD, [
            'fullname' => $normalized->fullname,
            'cpf' => $normalized->cpf,
            'email' => $normalized->email,
            'phone' => $normalized->phone,
            'city' => $normalized->city,
            'uf' => $normalized->uf,
        ], get_string('application_history_submitted', 'local_ipacsi'));

        $this->dispatch_submission_notifications($application);

        return $application;
    }

    /**
     * @param \stdClass $config local_ipacsi_course_forms row
     * @param \stdClass $formdata Submitted form data
     * @return \stdClass Created application record
     */
    public function submit_cepach(\stdClass $config, \stdClass $formdata): \stdClass {
        $requiresdocuments = !empty($config->requiresdocuments);
        $draftitemid = (int) ($formdata->applicationdocuments ?? 0);
        $docerror = document_service::validate_draft($draftitemid, $requiresdocuments);
        if ($docerror !== null) {
            throw new \moodle_exception('application_documents_invalid', 'local_ipacsi', '', $docerror);
        }

        $hasdegree = (string) ($formdata->has_degree ?? '');
        $invoiceresponsible = (string) ($formdata->invoice_responsible ?? '');

        $normalized = (object) [
            'fullname' => trim((string) ($formdata->fullname ?? '')),
            'birthdate' => (int) ($formdata->birthdate ?? 0),
            'cpf' => data_helper::normalize_cpf($formdata->cpf ?? ''),
            'rg' => trim((string) ($formdata->rg ?? '')),
            'email' => data_helper::normalize_email($formdata->email ?? ''),
            'phone' => data_helper::normalize_phone($formdata->phone ?? ''),
            'address_street' => trim((string) ($formdata->address_street ?? '')),
            'address_number' => trim((string) ($formdata->address_number ?? '')),
            'address_complement' => trim((string) ($formdata->address_complement ?? '')),
            'address_district' => trim((string) ($formdata->address_district ?? '')),
            'city' => trim((string) ($formdata->city ?? '')),
            'uf' => strtoupper(trim((string) ($formdata->uf ?? ''))),
            'cep' => data_helper::normalize_cep($formdata->cep ?? ''),
            'professional_activity' => trim((string) ($formdata->professional_activity ?? '')),
            'course_modality' => (string) ($formdata->course_modality ?? ''),
            'payment_option' => (string) ($formdata->payment_option ?? ''),
            'invoice_responsible' => $invoiceresponsible,
            'financial_responsible_info' => $invoiceresponsible === constants::INVOICE_OTHER
                ? trim((string) ($formdata->financial_responsible_info ?? ''))
                : null,
            'has_degree' => $hasdegree,
            'degree_area' => constants::degree_area_required($hasdegree)
                ? trim((string) ($formdata->degree_area ?? ''))
                : null,
        ];

        $this->validate_cepach_normalized($normalized, $invoiceresponsible, $hasdegree);

        $application = $this->submit_application(
            $config,
            $normalized,
            constants::FORM_CEPACH_FULL,
            (array) $normalized,
            get_string('application_history_submitted_cepach', 'local_ipacsi')
        );

        if ($draftitemid) {
            document_service::save_from_draft($draftitemid, (int) $application->id);
        }

        $this->dispatch_submission_notifications($application);

        return $application;
    }

    /**
     * @param \stdClass $normalized
     * @param string $invoiceresponsible
     * @param string $hasdegree
     */
    private function validate_cepach_normalized(\stdClass $normalized, string $invoiceresponsible, string $hasdegree): void {
        if ($invoiceresponsible === constants::INVOICE_OTHER && empty($normalized->financial_responsible_info)) {
            throw new \moodle_exception('application_error_financial_responsible', 'local_ipacsi');
        }
        if (constants::degree_area_required($hasdegree) && empty($normalized->degree_area)) {
            throw new \moodle_exception('application_error_degree_area', 'local_ipacsi');
        }
        if (!data_helper::is_valid_cpf($normalized->cpf)) {
            throw new \moodle_exception('application_error_cpf', 'local_ipacsi');
        }
        if (!data_helper::is_valid_birthdate($normalized->birthdate)) {
            throw new \moodle_exception('application_error_birthdate', 'local_ipacsi');
        }
    }

    /**
     * @param \stdClass $config
     * @param \stdClass $normalized For duplicate check
     * @param string $formtype
     * @param array $recordfields Fields for application_repository::create
     * @param string $historymessage
     */
    private function submit_application(
        \stdClass $config,
        \stdClass $normalized,
        string $formtype,
        array $recordfields,
        string $historymessage
    ): \stdClass {
        global $DB, $USER;

        $courseid = (int) $config->courseid;

        $apprepo = new application_repository();
        if ($apprepo->exists_active_for_course_by_cpf_or_email($courseid, $normalized->cpf, $normalized->email)) {
            throw new \moodle_exception('application_duplicate', 'local_ipacsi');
        }

        $userservice = new user_service();
        $userid = $userservice->resolve_logged_user();

        if (data_helper::normalize_email($normalized->email) !== data_helper::normalize_email($USER->email)) {
            throw new \moodle_exception('application_email_mismatch', 'local_ipacsi');
        }

        $transaction = $DB->start_delegated_transaction();

        try {
            $application = $apprepo->create((object) array_merge([
                'courseid' => $courseid,
                'userid' => $userid,
                'formtype' => $formtype,
            ], $recordfields));

            (new application_history_repository())->add(
                (int) $application->id,
                constants::STATUS_PENDING,
                $userid,
                $historymessage
            );

            $transaction->allow_commit();
        } catch (\Exception $e) {
            $transaction->rollback($e);
            throw $e;
        }

        return $application;
    }

    /**
     * @param \stdClass $application
     */
    private function dispatch_submission_notifications(\stdClass $application): void {
        $notifications = notification_service::resolve();
        $notifications->notify_application_received($application);
        $notifications->notify_application_received_admin($application);
    }
}
