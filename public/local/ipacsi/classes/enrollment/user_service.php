<?php
namespace local_ipacsi\enrollment;

defined('MOODLE_INTERNAL') || die();

/**
 * User resolution and signup for the IPACSI enrollment flow.
 */
class user_service {
    /**
     * Return the current authenticated user id for application submission.
     *
     * @return int
     */
    public function resolve_logged_user(): int {
        global $USER, $DB;

        if (!isloggedin() || isguestuser()) {
            throw new \moodle_exception('application_auth_required', 'local_ipacsi');
        }

        $user = $DB->get_record('user', ['id' => (int) $USER->id, 'deleted' => 0], '*', IGNORE_MISSING);
        if (!$user || isguestuser($user)) {
            throw new \moodle_exception('application_user_missing', 'local_ipacsi');
        }

        return (int) $user->id;
    }

    /**
     * Whether a non-deleted local user already uses this e-mail.
     *
     * @param string $email
     */
    public function email_exists(string $email): bool {
        global $CFG, $DB;

        $email = data_helper::normalize_email($email);
        if ($email === '') {
            return false;
        }

        return $DB->record_exists_select(
            'user',
            $DB->sql_equal('email', ':email', false) . ' AND mnethostid = :mnethostid AND deleted = 0',
            ['email' => $email, 'mnethostid' => $CFG->mnet_localhost_id]
        );
    }

    /**
     * Create an auth_email account for enrollment signup (no confirmation e-mail).
     *
     * @param \stdClass $data fullname, email, password
     * @return \stdClass Created user record
     */
    public function create_signup_user(\stdClass $data): \stdClass {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/user/lib.php');

        $email = data_helper::normalize_email($data->email ?? '');
        if ($email === '' || !validate_email($email)) {
            throw new \invalid_parameter_exception('Invalid email for signup');
        }

        if ($this->email_exists($email)) {
            throw new \moodle_exception('application_email_exists', 'local_ipacsi');
        }

        $passworderror = data_helper::validate_password_pair(
            (string) ($data->password ?? ''),
            (string) ($data->passwordconfirm ?? '')
        );
        if ($passworderror !== null) {
            throw new \moodle_exception('application_password_invalid', 'local_ipacsi', '', $passworderror);
        }

        [$firstname, $lastname] = data_helper::split_fullname((string) ($data->fullname ?? ''));

        $user = new \stdClass();
        $user->auth = 'email';
        $user->confirmed = 1;
        $user->policyagreed = 0;
        $user->deleted = 0;
        $user->suspended = 0;
        $user->mnethostid = $CFG->mnet_localhost_id;
        $user->email = $email;
        $user->firstname = $firstname !== '' ? $firstname : 'Candidato';
        $user->lastname = $lastname !== '' ? $lastname : 'IPACSI';
        $user->country = 'BR';
        $user->lang = $CFG->lang ?? 'pt_br';
        $user->username = $this->generate_unique_username($email);
        $user->password = (string) $data->password;

        $userid = (int) user_create_user($user, true, false);

        return $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);
    }

    /**
     * Log in the given user (after signup).
     *
     * @param \stdClass $user
     */
    public function login_user(\stdClass $user): void {
        global $CFG;

        require_once($CFG->libdir . '/moodlelib.php');
        complete_user_login($user);
    }

    /**
     * @param string $email
     */
    private function generate_unique_username(string $email): string {
        global $DB, $CFG;

        $local = strstr($email, '@', true) ?: $email;
        $base = \core_text::strtolower($local);
        $base = preg_replace('/[^a-z0-9._-]/', '', $base);
        $base = trim($base, '._-');

        if ($base === '') {
            $base = 'candidato';
        }

        $base = \core_user::clean_field(substr($base, 0, 90), 'username');
        if ($base === '') {
            $base = 'candidato';
        }

        $candidate = $base;
        $suffix = 0;

        while ($DB->record_exists('user', [
            'username' => $candidate,
            'mnethostid' => $CFG->mnet_localhost_id,
        ])) {
            $suffix++;
            $candidate = \core_user::clean_field(substr($base, 0, 85) . $suffix, 'username');
        }

        return $candidate;
    }
}
