<?php
namespace local_ipacsi\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_ipacsi\enrollment\data_helper;
use local_ipacsi\enrollment\user_service;

/**
 * Signup form for the IPACSI enrollment flow.
 */
class application_signup_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;
        $token = $this->_customdata['token'] ?? '';

        $mform->addElement('hidden', 't', $token);
        $mform->setType('t', PARAM_ALPHANUM);

        $mform->addElement('text', 'fullname', get_string('application_fullname', 'local_ipacsi'), 'size="60"');
        $mform->setType('fullname', PARAM_TEXT);
        $mform->addRule('fullname', get_string('required'), 'required', null, 'client');

        $mform->addElement('text', 'email', get_string('application_email', 'local_ipacsi'), 'size="60"');
        $mform->setType('email', PARAM_EMAIL);
        $mform->addRule('email', get_string('required'), 'required', null, 'client');

        $mform->addElement('text', 'emailconfirm', get_string('signup_emailconfirm', 'local_ipacsi'), 'size="60"');
        $mform->setType('emailconfirm', PARAM_EMAIL);
        $mform->addRule('emailconfirm', get_string('required'), 'required', null, 'client');

        $mform->addElement('passwordunmask', 'password', get_string('application_password', 'local_ipacsi'), 'size="20"');
        $mform->setType('password', PARAM_RAW);
        $mform->addRule('password', get_string('required'), 'required', null, 'client');

        $mform->addElement('passwordunmask', 'passwordconfirm', get_string('application_passwordconfirm', 'local_ipacsi'), 'size="20"');
        $mform->setType('passwordconfirm', PARAM_RAW);
        $mform->addRule('passwordconfirm', get_string('required'), 'required', null, 'client');

        $this->add_action_buttons(true, get_string('signup_submit', 'local_ipacsi'));
    }

    /**
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if (empty(trim($data['fullname'] ?? ''))) {
            $errors['fullname'] = get_string('application_error_fullname', 'local_ipacsi');
        }

        $emailerror = data_helper::validate_email_pair($data['email'] ?? '', $data['emailconfirm'] ?? '');
        if ($emailerror !== null) {
            if (empty($data['emailconfirm']) || !validate_email($data['emailconfirm'] ?? '')) {
                $errors['emailconfirm'] = $emailerror;
            } else if (empty($data['email']) || !validate_email($data['email'] ?? '')) {
                $errors['email'] = $emailerror;
            } else {
                $errors['emailconfirm'] = $emailerror;
            }
        } else if ((new user_service())->email_exists($data['email'] ?? '')) {
            $errors['email'] = get_string('application_email_exists', 'local_ipacsi');
        }

        $passworderror = data_helper::validate_password_pair($data['password'] ?? '', $data['passwordconfirm'] ?? '');
        if ($passworderror !== null) {
            if (($data['password'] ?? '') === '') {
                $errors['password'] = $passworderror;
            } else if (($data['passwordconfirm'] ?? '') === '') {
                $errors['passwordconfirm'] = $passworderror;
            } else if (($data['password'] ?? '') !== ($data['passwordconfirm'] ?? '')) {
                $errors['passwordconfirm'] = $passworderror;
            } else {
                $errors['password'] = $passworderror;
            }
        }

        return $errors;
    }
}
