<?php
namespace local_ipacsi\enrollment;

defined('MOODLE_INTERNAL') || die();

/**
 * Normalization and validation helpers for enrollment data.
 */
class data_helper {
    /**
     * @param string|null $cpf
     */
    public static function normalize_cpf(?string $cpf): string {
        return preg_replace('/\D/', '', (string) $cpf);
    }

    /**
     * @param string|null $phone
     */
    public static function normalize_phone(?string $phone): string {
        return preg_replace('/\D/', '', (string) $phone);
    }

    /**
     * @param string|null $email
     */
    public static function normalize_email(?string $email): string {
        return strtolower(trim((string) $email));
    }

    /**
     * Validate Brazilian CPF (format + check digits).
     *
     * @param string|null $cpf
     */
    public static function is_valid_cpf(?string $cpf): bool {
        $cpf = self::normalize_cpf($cpf);

        if (strlen($cpf) !== 11 || !ctype_digit($cpf)) {
            return false;
        }

        if (preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $cpf[$i] * (($t + 1) - $i);
            }
            $digit = ((10 * $sum) % 11) % 10;
            if ((int) $cpf[$t] !== $digit) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, string>
     */
    public static function brazilian_ufs(): array {
        return [
            'AC' => 'AC', 'AL' => 'AL', 'AP' => 'AP', 'AM' => 'AM', 'BA' => 'BA', 'CE' => 'CE',
            'DF' => 'DF', 'ES' => 'ES', 'GO' => 'GO', 'MA' => 'MA', 'MT' => 'MT', 'MS' => 'MS',
            'MG' => 'MG', 'PA' => 'PA', 'PB' => 'PB', 'PR' => 'PR', 'PE' => 'PE', 'PI' => 'PI',
            'RJ' => 'RJ', 'RN' => 'RN', 'RS' => 'RS', 'RO' => 'RO', 'RR' => 'RR', 'SC' => 'SC',
            'SP' => 'SP', 'SE' => 'SE', 'TO' => 'TO',
        ];
    }

    /**
     * Split a full name into firstname and lastname for Moodle user records.
     *
     * @param string $fullname
     * @return array{0: string, 1: string}
     */
    public static function split_fullname(string $fullname): array {
        $fullname = trim(preg_replace('/\s+/', ' ', $fullname));
        $parts = explode(' ', $fullname, 2);
        $firstname = $parts[0] ?? '';
        $lastname = $parts[1] ?? '.';
        return [$firstname, $lastname];
    }

    /**
     * @param string|null $cep
     */
    public static function normalize_cep(?string $cep): string {
        return preg_replace('/\D/', '', (string) $cep);
    }

    /**
     * @param string|null $cep
     */
    public static function is_valid_cep(?string $cep): bool {
        $cep = self::normalize_cep($cep);
        return strlen($cep) === 8 && ctype_digit($cep);
    }

    /**
     * @param int|null $timestamp
     */
    public static function is_valid_birthdate(?int $timestamp): bool {
        if (empty($timestamp)) {
            return false;
        }
        $now = time();
        if ($timestamp > $now) {
            return false;
        }
        $min = strtotime('1900-01-01');
        return $timestamp >= $min;
    }

    /**
     * @return array<string, string>
     */
    public static function cepach_course_modality_options(): array {
        return [
            constants::MODALITY_HYBRID_CURITIBA => get_string('application_modality_hybrid', 'local_ipacsi'),
            constants::MODALITY_ONLINE => get_string('application_modality_online', 'local_ipacsi'),
        ];
    }

    /**
     * Payment options grouped by course (optgroup labels are not selectable).
     *
     * @return array<string, array<string, string>>
     */
    public static function cepach_payment_options(): array {
        return [
            get_string('application_payment_group_caudem', 'local_ipacsi') => [
                constants::PAYMENT_CAUDEM_CASH_5 => get_string('application_payment_caudem_cash_5', 'local_ipacsi'),
                constants::PAYMENT_CAUDEM_9X787 => get_string('application_payment_caudem_9x787', 'local_ipacsi'),
                constants::PAYMENT_CAUDEM_12X640 => get_string('application_payment_caudem_12x640', 'local_ipacsi'),
                constants::PAYMENT_CAUDEM_15X540 => get_string('application_payment_caudem_15x540', 'local_ipacsi'),
            ],
            get_string('application_payment_group_esp', 'local_ipacsi') => [
                constants::PAYMENT_ESP_CASH_5 => get_string('application_payment_esp_cash_5', 'local_ipacsi'),
                constants::PAYMENT_ESP_21X787 => get_string('application_payment_esp_21x787', 'local_ipacsi'),
                constants::PAYMENT_ESP_27X640 => get_string('application_payment_esp_27x640', 'local_ipacsi'),
                constants::PAYMENT_ESP_33X540 => get_string('application_payment_esp_33x540', 'local_ipacsi'),
            ],
        ];
    }

    /**
     * Flat map of payment option keys to labels (includes legacy keys for display).
     *
     * @return array<string, string>
     */
    public static function cepach_payment_labels(): array {
        $labels = [];
        foreach (self::cepach_payment_options() as $options) {
            foreach ($options as $key => $label) {
                $labels[$key] = $label;
            }
        }
        // Legacy values stored before course-grouped plans.
        $labels[constants::PAYMENT_CASH_5] = get_string('application_payment_cash_5', 'local_ipacsi');
        $labels[constants::PAYMENT_INSTALLMENTS_9X799] = get_string('application_payment_9x799', 'local_ipacsi');
        $labels[constants::PAYMENT_INSTALLMENTS_12X640] = get_string('application_payment_12x640', 'local_ipacsi');
        $labels[constants::PAYMENT_INSTALLMENTS_15X540] = get_string('application_payment_15x540', 'local_ipacsi');
        return $labels;
    }

    /**
     * @return array<string, string>
     */
    public static function cepach_invoice_responsible_options(): array {
        return [
            constants::INVOICE_SELF => get_string('application_invoice_self', 'local_ipacsi'),
            constants::INVOICE_OTHER => get_string('application_invoice_other', 'local_ipacsi'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function cepach_has_degree_options(): array {
        return [
            constants::DEGREE_DIPLOMA_AVAILABLE => get_string('application_degree_available', 'local_ipacsi'),
            constants::DEGREE_DIPLOMA_PENDING => get_string('application_degree_pending', 'local_ipacsi'),
            constants::DEGREE_NO_FREE => get_string('application_degree_no_free', 'local_ipacsi'),
        ];
    }

    /**
     * @param string|null $key
     */
    public static function cepach_label_for(string $type, ?string $key): string {
        if ($key === null || $key === '') {
            return '';
        }
        $maps = [
            'course_modality' => self::cepach_course_modality_options(),
            'payment_option' => self::cepach_payment_labels(),
            'invoice_responsible' => self::cepach_invoice_responsible_options(),
            'has_degree' => self::cepach_has_degree_options(),
        ];
        return $maps[$type][$key] ?? $key;
    }

    /**
     * Add readonly e-mail from the authenticated applicant.
     *
     * @param \MoodleQuickForm $mform
     * @param \stdClass $loggedinuser
     */
    public static function add_authenticated_user_email_field(\MoodleQuickForm $mform, \stdClass $loggedinuser): void {
        $mform->addElement('static', 'emaildisplay', get_string('application_email', 'local_ipacsi'), s($loggedinuser->email));
        $mform->addElement('hidden', 'email', $loggedinuser->email);
        $mform->setType('email', PARAM_EMAIL);
    }

    /**
     * @param array $defaultvalues
     * @param \stdClass $loggedinuser
     */
    public static function set_loggedin_user_form_defaults(array &$defaultvalues, \stdClass $loggedinuser): void {
        if (empty($defaultvalues['fullname'])) {
            $defaultvalues['fullname'] = fullname($loggedinuser);
        }
        $defaultvalues['email'] = $loggedinuser->email;
        if (empty($defaultvalues['city']) && !empty($loggedinuser->city)) {
            $defaultvalues['city'] = $loggedinuser->city;
        }
    }

    /**
     * Validate e-mail matches the authenticated user.
     *
     * @param array $data
     * @param \stdClass $loggedinuser
     * @return array<string, string>
     */
    public static function validate_authenticated_user_email(array $data, \stdClass $loggedinuser): array {
        $errors = [];

        if (empty($data['email']) || !validate_email($data['email'])) {
            $errors['email'] = get_string('application_error_email', 'local_ipacsi');
        } else if (self::normalize_email($data['email']) !== self::normalize_email($loggedinuser->email)) {
            $errors['email'] = get_string('application_email_mismatch', 'local_ipacsi');
        }

        return $errors;
    }

    /**
     * Validate password and confirmation for signup. Returns error message or null if valid.
     *
     * @param string|null $password
     * @param string|null $passwordconfirm
     * @param \stdClass|null $user Optional user context for password policy.
     */
    public static function validate_password_pair(
        ?string $password,
        ?string $passwordconfirm,
        ?\stdClass $user = null
    ): ?string {
        global $CFG;

        require_once($CFG->libdir . '/moodlelib.php');

        $password = (string) $password;
        $passwordconfirm = (string) $passwordconfirm;

        if ($password === '') {
            return get_string('application_error_password', 'local_ipacsi');
        }
        if ($passwordconfirm === '') {
            return get_string('application_error_passwordconfirm', 'local_ipacsi');
        }
        if ($password !== $passwordconfirm) {
            return get_string('application_error_password_mismatch', 'local_ipacsi');
        }

        $errmsg = '';
        if (!check_password_policy($password, $errmsg, $user)) {
            return $errmsg !== '' ? $errmsg : get_string('application_error_password_policy', 'local_ipacsi');
        }

        return null;
    }

    /**
     * Validate e-mail and confirmation for signup. Returns error message or null if valid.
     *
     * @param string|null $email
     * @param string|null $emailconfirm
     */
    public static function validate_email_pair(?string $email, ?string $emailconfirm): ?string {
        if (empty($email) || !validate_email($email)) {
            return get_string('application_error_email', 'local_ipacsi');
        }
        if (empty($emailconfirm) || !validate_email($emailconfirm)) {
            return get_string('signup_error_emailconfirm', 'local_ipacsi');
        }
        if (self::normalize_email($email) !== self::normalize_email($emailconfirm)) {
            return get_string('signup_error_email_mismatch', 'local_ipacsi');
        }
        return null;
    }
}
