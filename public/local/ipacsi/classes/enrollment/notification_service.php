<?php
namespace local_ipacsi\enrollment;

defined('MOODLE_INTERNAL') || die();

/**
 * Centralized e-mail notifications for the IPACSI enrollment module.
 */
class notification_service {
    /** @var self|null */
    private static $testinginstance = null;

    /**
     * @param self|null $instance
     */
    public static function set_testing_instance(?self $instance): void {
        self::$testinginstance = $instance;
    }

    /**
     * @return self
     */
    public static function resolve(): self {
        return self::$testinginstance ?? new self();
    }

    /**
     * @param \stdClass $application Application record from repository.
     */
    public function notify_application_received(\stdClass $application): void {
        try {
            if (!$this->is_enabled()) {
                return;
            }

            $user = $this->get_application_user($application);
            if (!$user) {
                return;
            }

            $coursename = $this->get_course_name((int) $application->courseid);
            $subject = get_string('email_subject_received', 'local_ipacsi');
            $context = $this->base_template_context([
                'fullname' => $application->fullname ?? fullname($user),
                'coursename' => $coursename,
            ]);

            $this->send_mail(
                'application_received',
                $user,
                $subject,
                'local_ipacsi/email_application_received',
                $context,
                (int) $application->id,
                (int) $user->id
            );
        } catch (\Throwable $e) {
            // Never interrupt enrollment flow.
        }
    }

    /**
     * @param \stdClass $application Application record from repository.
     */
    public function notify_application_received_admin(\stdClass $application): void {
        try {
            if (!$this->is_enabled()) {
                return;
            }

            $emails = $this->get_approval_notification_emails();
            if ($emails === []) {
                return;
            }

            $coursename = $this->get_course_name((int) $application->courseid);
            $subject = get_string('email_subject_received_admin', 'local_ipacsi', $coursename);
            $applicationurl = (new \moodle_url('/local/ipacsi/application_view.php', [
                'id' => (int) $application->id,
            ]))->out(false);

            $context = $this->base_template_context([
                'coursename' => $coursename,
                'fullname' => (string) ($application->fullname ?? ''),
                'email' => (string) ($application->email ?? ''),
                'cpf' => $this->format_cpf((string) ($application->cpf ?? '')),
                'phone' => (string) ($application->phone ?? ''),
                'formtype' => $this->get_formtype_label((string) ($application->formtype ?? '')),
                'applicationurl' => $applicationurl,
                'applicationid' => (int) $application->id,
            ]);

            foreach ($emails as $email) {
                $recipient = $this->make_external_recipient($email);
                $this->send_mail(
                    'application_received_admin',
                    $recipient,
                    $subject,
                    'local_ipacsi/email_application_received_admin',
                    $context,
                    (int) $application->id,
                    (int) ($application->userid ?? 0)
                );
            }
        } catch (\Throwable $e) {
            // Never interrupt enrollment flow.
        }
    }

    /**
     * @param \stdClass $application Application record from repository.
     */
    public function notify_application_approved(\stdClass $application): void {
        try {
            if (!$this->is_enabled()) {
                return;
            }

            $user = $this->get_application_user($application);
            if (!$user) {
                return;
            }

            $coursename = $this->get_course_name((int) $application->courseid);
            $subject = get_string('email_subject_approved', 'local_ipacsi');
            $context = $this->base_template_context([
                'coursename' => $coursename,
                'loginurl' => (new \moodle_url('/login/index.php'))->out(false),
                'forgotpasswordurl' => (new \moodle_url('/login/forgot_password.php'))->out(false),
            ]);

            $this->send_mail(
                'application_approved',
                $user,
                $subject,
                'local_ipacsi/email_application_approved',
                $context,
                (int) $application->id,
                (int) $user->id
            );
        } catch (\Throwable $e) {
            // Never interrupt enrollment flow.
        }
    }

    /**
     * @param \stdClass $application Application record from repository.
     */
    public function notify_application_rejected(\stdClass $application): void {
        try {
            if (!$this->is_enabled()) {
                return;
            }

            $user = $this->get_application_user($application);
            if (!$user) {
                return;
            }

            $coursename = $this->get_course_name((int) $application->courseid);
            $subject = get_string('email_subject_rejected', 'local_ipacsi');
            $context = $this->base_template_context([
                'coursename' => $coursename,
            ]);

            $this->send_mail(
                'application_rejected',
                $user,
                $subject,
                'local_ipacsi/email_application_rejected',
                $context,
                (int) $application->id,
                (int) $user->id
            );
        } catch (\Throwable $e) {
            // Never interrupt enrollment flow.
        }
    }

    /**
     * @param string $type
     * @param \stdClass $to
     * @param string $subject
     * @param string $templatename
     * @param array $context
     * @param int|null $applicationid
     * @param int|null $userid
     * @return bool
     */
    protected function send_mail(
        string $type,
        \stdClass $to,
        string $subject,
        string $templatename,
        array $context,
        ?int $applicationid,
        ?int $userid
    ): bool {
        try {
            $output = $this->get_output();
            $messagehtml = $output->render_from_template($templatename, $context);
            $messagetext = html_to_text($messagehtml);
            $from = \core_user::get_noreply_user();

            $sent = email_to_user($to, $from, $subject, $messagetext, $messagehtml);

            if (!$sent) {
                error_log(sprintf(
                    'local_ipacsi notification failed: type=%s applicationid=%s userid=%s recipient=%s',
                    $type,
                    $applicationid ?? '',
                    $userid ?? '',
                    $to->email ?? ''
                ));
            }

            return $sent;
        } catch (\Throwable $e) {
            error_log(sprintf(
                'local_ipacsi notification exception: type=%s applicationid=%s userid=%s recipient=%s message=%s',
                $type,
                $applicationid ?? '',
                $userid ?? '',
                $to->email ?? '',
                $e->getMessage()
            ));
            return false;
        }
    }

    /**
     * @return bool
     */
    private function is_enabled(): bool {
        $value = get_config('local_ipacsi', 'enable_notifications');
        if ($value === false) {
            return true;
        }
        return (bool) $value;
    }

    /**
     * @return string[]
     */
    private function get_approval_notification_emails(): array {
        $raw = (string) get_config('local_ipacsi', 'approval_notification_emails');
        if (trim($raw) === '') {
            return [];
        }

        $emails = [];
        foreach (explode(',', $raw) as $part) {
            $email = trim($part);
            if ($email !== '' && validate_email($email)) {
                $emails[strtolower($email)] = $email;
            }
        }

        return array_values($emails);
    }

    /**
     * @param int $courseid
     * @return string
     */
    private function get_course_name(int $courseid): string {
        global $DB;

        if (!$courseid) {
            return '';
        }

        $course = $DB->get_record('course', ['id' => $courseid], 'id, fullname', IGNORE_MISSING);
        if (!$course) {
            return '';
        }

        return format_string($course->fullname, true, ['context' => \context_course::instance($courseid)]);
    }

    /**
     * @param \stdClass $application
     * @return \stdClass|null
     */
    private function get_application_user(\stdClass $application): ?\stdClass {
        if (empty($application->userid)) {
            return null;
        }

        $user = \core_user::get_user((int) $application->userid, '*', MUST_EXIST);
        if (!$user || !empty($user->deleted) || empty($user->email)) {
            return null;
        }

        return $user;
    }

    /**
     * @param string $formtype
     * @return string
     */
    private function get_formtype_label(string $formtype): string {
        if ($formtype === constants::FORM_CEPACH_FULL) {
            return get_string('enrollment_formtype_cepach', 'local_ipacsi');
        }

        return get_string('enrollment_formtype_standard', 'local_ipacsi');
    }

    /**
     * @param string $cpf
     * @return string
     */
    private function format_cpf(string $cpf): string {
        $cpf = preg_replace('/\D/', '', $cpf);
        if (strlen($cpf) === 11) {
            return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.'
                . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
        }

        return $cpf;
    }

    /**
     * @param array $context
     * @return array
     */
    private function base_template_context(array $context): array {
        global $SITE;

        return array_merge([
            'sitefullname' => format_string($SITE->fullname, true, ['context' => \context_system::instance()]),
            'sitewwwroot' => $GLOBALS['CFG']->wwwroot,
        ], $context);
    }

    /**
     * @param string $email
     * @return \stdClass
     */
    private function make_external_recipient(string $email): \stdClass {
        global $CFG;

        $user = new \stdClass();
        $user->id = -99;
        $user->email = $email;
        $user->mailformat = 1;
        $user->firstname = '';
        $user->lastname = '';
        $user->maildisplay = true;
        $user->deleted = 0;
        $user->suspended = 0;
        $user->auth = 'manual';
        $user->timezone = $CFG->timezone ?? '99';
        $user->lang = $CFG->lang ?? 'en';

        return $user;
    }

    /**
     * @return \renderer_base
     */
    private function get_output(): \renderer_base {
        global $PAGE, $OUTPUT;

        if (!empty($OUTPUT)) {
            return $OUTPUT;
        }

        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url(new \moodle_url('/'));
        return $page->get_renderer('core');
    }
}
