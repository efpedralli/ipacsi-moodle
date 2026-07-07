<?php
namespace local_ipacsi\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_ipacsi\enrollment\data_helper;

/**
 * Standard public enrollment form.
 */
class application_standard_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;
        $token = $this->_customdata['token'] ?? '';

        $mform->addElement('hidden', 't', $token);
        $mform->setType('t', PARAM_ALPHANUM);

        $mform->addElement('text', 'fullname', get_string('application_fullname', 'local_ipacsi'), 'size="60"');
        $mform->setType('fullname', PARAM_TEXT);
        $mform->addRule('fullname', get_string('required'), 'required', null, 'client');

        $mform->addElement('text', 'cpf', get_string('application_cpf', 'local_ipacsi'), 'size="20"');
        $mform->setType('cpf', PARAM_TEXT);
        $mform->addRule('cpf', get_string('required'), 'required', null, 'client');

        data_helper::add_authenticated_user_email_field($mform, $this->_customdata['loggedinuser']);

        $mform->addElement('text', 'phone', get_string('application_phone', 'local_ipacsi'), 'size="20"');
        $mform->setType('phone', PARAM_TEXT);
        $mform->addRule('phone', get_string('required'), 'required', null, 'client');

        $mform->addElement('text', 'city', get_string('application_city', 'local_ipacsi'), 'size="40"');
        $mform->setType('city', PARAM_TEXT);
        $mform->addRule('city', get_string('required'), 'required', null, 'client');

        $ufs = ['' => get_string('choosedots')] + data_helper::brazilian_ufs();
        $mform->addElement('select', 'uf', get_string('application_uf', 'local_ipacsi'), $ufs);
        $mform->setType('uf', PARAM_ALPHA);
        $mform->addRule('uf', get_string('required'), 'required', null, 'client');

        $this->add_action_buttons(true, get_string('application_submit', 'local_ipacsi'));
    }

    /**
     * @param array $defaultvalues
     */
    public function data_preprocessing(&$defaultvalues) {
        data_helper::set_loggedin_user_form_defaults($defaultvalues, $this->_customdata['loggedinuser']);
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

        if (!data_helper::is_valid_cpf($data['cpf'] ?? '')) {
            $errors['cpf'] = get_string('application_error_cpf', 'local_ipacsi');
        }

        $errors = array_merge($errors, data_helper::validate_authenticated_user_email(
            $data,
            $this->_customdata['loggedinuser']
        ));

        if (data_helper::normalize_phone($data['phone'] ?? '') === '') {
            $errors['phone'] = get_string('application_error_phone', 'local_ipacsi');
        }

        if (empty(trim($data['city'] ?? ''))) {
            $errors['city'] = get_string('application_error_city', 'local_ipacsi');
        }

        $uf = strtoupper(trim($data['uf'] ?? ''));
        if ($uf === '' || !array_key_exists($uf, data_helper::brazilian_ufs())) {
            $errors['uf'] = get_string('application_error_uf', 'local_ipacsi');
        }

        return $errors;
    }
}
