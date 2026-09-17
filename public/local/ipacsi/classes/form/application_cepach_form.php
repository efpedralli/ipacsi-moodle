<?php
namespace local_ipacsi\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_ipacsi\enrollment\constants;
use local_ipacsi\enrollment\data_helper;
use local_ipacsi\enrollment\document_service;

/**
 * CEPACH full public enrollment form.
 */
class application_cepach_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;
        $token = $this->_customdata['token'] ?? '';

        $mform->addElement('hidden', 't', $token);
        $mform->setType('t', PARAM_ALPHANUM);

        // Personal data.
        $mform->addElement('header', 'personal', get_string('application_section_personal', 'local_ipacsi'));

        $mform->addElement('text', 'fullname', get_string('application_fullname', 'local_ipacsi'), 'size="60"');
        $mform->setType('fullname', PARAM_TEXT);
        $mform->addRule('fullname', get_string('required'), 'required', null, 'client');

        $mform->addElement('date_selector', 'birthdate', get_string('application_birthdate', 'local_ipacsi'), [
            'startyear' => 1940,
            'stopyear' => (int) date('Y'),
        ]);
        $mform->setType('birthdate', PARAM_INT);
        $mform->addRule('birthdate', get_string('required'), 'required', null, 'client');

        $mform->addElement('text', 'cpf', get_string('application_cpf', 'local_ipacsi'), 'size="20"');
        $mform->setType('cpf', PARAM_TEXT);
        $mform->addRule('cpf', get_string('required'), 'required', null, 'client');

        $mform->addElement('text', 'rg', get_string('application_rg', 'local_ipacsi'), 'size="20"');
        $mform->setType('rg', PARAM_TEXT);
        $mform->addRule('rg', get_string('required'), 'required', null, 'client');

        data_helper::add_authenticated_user_email_field($mform, $this->_customdata['loggedinuser']);

        $mform->addElement('text', 'phone', get_string('application_phone', 'local_ipacsi'), 'size="20"');
        $mform->setType('phone', PARAM_TEXT);
        $mform->addRule('phone', get_string('required'), 'required', null, 'client');

        // Address.
        $mform->addElement('header', 'address', get_string('application_section_address', 'local_ipacsi'));

        $mform->addElement('text', 'address_street', get_string('application_address_street', 'local_ipacsi'), 'size="60"');
        $mform->setType('address_street', PARAM_TEXT);
        $mform->addRule('address_street', get_string('required'), 'required', null, 'client');

        $mform->addElement('text', 'address_number', get_string('application_address_number', 'local_ipacsi'), 'size="10"');
        $mform->setType('address_number', PARAM_TEXT);
        $mform->addRule('address_number', get_string('required'), 'required', null, 'client');

        $mform->addElement('text', 'address_complement', get_string('application_address_complement', 'local_ipacsi'), 'size="40"');
        $mform->setType('address_complement', PARAM_TEXT);

        $mform->addElement('text', 'address_district', get_string('application_address_district', 'local_ipacsi'), 'size="40"');
        $mform->setType('address_district', PARAM_TEXT);
        $mform->addRule('address_district', get_string('required'), 'required', null, 'client');

        $mform->addElement('text', 'city', get_string('application_city', 'local_ipacsi'), 'size="40"');
        $mform->setType('city', PARAM_TEXT);
        $mform->addRule('city', get_string('required'), 'required', null, 'client');

        $ufs = ['' => get_string('choosedots')] + data_helper::brazilian_ufs();
        $mform->addElement('select', 'uf', get_string('application_uf', 'local_ipacsi'), $ufs);
        $mform->setType('uf', PARAM_ALPHA);
        $mform->addRule('uf', get_string('required'), 'required', null, 'client');

        $mform->addElement('text', 'cep', get_string('application_cep', 'local_ipacsi'), 'size="12"');
        $mform->setType('cep', PARAM_TEXT);
        $mform->addRule('cep', get_string('required'), 'required', null, 'client');

        // Professional.
        $mform->addElement('header', 'professional', get_string('application_section_professional', 'local_ipacsi'));

        $mform->addElement('text', 'professional_activity', get_string('application_professional_activity', 'local_ipacsi'), 'size="60"');
        $mform->setType('professional_activity', PARAM_TEXT);
        $mform->addRule('professional_activity', get_string('required'), 'required', null, 'client');

        // Modality.
        $mform->addElement('header', 'modality', get_string('application_section_modality', 'local_ipacsi'));
        $modalities = ['' => get_string('choosedots')] + data_helper::cepach_course_modality_options();
        $mform->addElement('select', 'course_modality', get_string('application_course_modality', 'local_ipacsi'), $modalities);
        $mform->setType('course_modality', PARAM_ALPHANUMEXT);
        $mform->addRule('course_modality', get_string('required'), 'required', null, 'client');

        // Payment (selectgroups = optgroup headers are not selectable).
        $mform->addElement('header', 'payment', get_string('application_section_payment', 'local_ipacsi'));
        $mform->addElement(
            'selectgroups',
            'payment_option',
            get_string('application_payment_option', 'local_ipacsi'),
            data_helper::cepach_payment_options(),
            null,
            true
        );
        $mform->setType('payment_option', PARAM_ALPHANUMEXT);
        $mform->addRule('payment_option', get_string('required'), 'required', null, 'client');

        $mform->addElement('static', 'payment_info', '', get_string('application_payment_info', 'local_ipacsi'));

        // Invoice.
        $mform->addElement('header', 'invoice', get_string('application_section_invoice', 'local_ipacsi'));
        $invoiceoptions = ['' => get_string('choosedots')] + data_helper::cepach_invoice_responsible_options();
        $mform->addElement('select', 'invoice_responsible', get_string('application_invoice_responsible', 'local_ipacsi'), $invoiceoptions);
        $mform->setType('invoice_responsible', PARAM_ALPHA);
        $mform->addRule('invoice_responsible', get_string('required'), 'required', null, 'client');

        $mform->addElement('textarea', 'financial_responsible_info', get_string('application_financial_responsible_info', 'local_ipacsi'), 'rows="4" cols="60"');
        $mform->setType('financial_responsible_info', PARAM_TEXT);

        // Education.
        $mform->addElement('header', 'education', get_string('application_section_education', 'local_ipacsi'));
        $degreeoptions = ['' => get_string('choosedots')] + data_helper::cepach_has_degree_options();
        $mform->addElement('select', 'has_degree', get_string('application_has_degree', 'local_ipacsi'), $degreeoptions);
        $mform->setType('has_degree', PARAM_ALPHANUMEXT);
        $mform->addRule('has_degree', get_string('required'), 'required', null, 'client');

        $mform->addElement('text', 'degree_area', get_string('application_degree_area', 'local_ipacsi'), 'size="60"');
        $mform->setType('degree_area', PARAM_TEXT);

        $mform->addElement('static', 'degree_info', '', get_string('application_degree_info', 'local_ipacsi'));

        // Documents.
        $mform->addElement('header', 'documents', get_string('application_section_documents', 'local_ipacsi'));
        $mform->addElement('static', 'documents_help', '', get_string('application_documents_help', 'local_ipacsi'));

        $requiresdocuments = !empty($this->_customdata['requiresdocuments']);
        $mform->addElement('filemanager', 'applicationdocuments', get_string('application_documents', 'local_ipacsi'), null,
            document_service::file_options());
        if ($requiresdocuments) {
            $mform->addRule('applicationdocuments', get_string('required'), 'required', null, 'client');
        }

        $this->add_action_buttons(true, get_string('application_submit', 'local_ipacsi'));
    }

    /**
     * @param array $defaultvalues
     */
    public function data_preprocessing(&$defaultvalues) {
        $loggedinuser = $this->_customdata['loggedinuser'];
        data_helper::set_loggedin_user_form_defaults($defaultvalues, $loggedinuser);

        $draftitemid = file_get_submitted_draft_itemid('applicationdocuments');
        file_prepare_draft_area(
            $draftitemid,
            \context_system::instance()->id,
            document_service::COMPONENT,
            document_service::FILEAREA,
            0,
            document_service::file_options()
        );
        $defaultvalues['applicationdocuments'] = $draftitemid;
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

        if (!data_helper::is_valid_birthdate((int) ($data['birthdate'] ?? 0))) {
            $errors['birthdate'] = get_string('application_error_birthdate', 'local_ipacsi');
        }

        if (!data_helper::is_valid_cpf($data['cpf'] ?? '')) {
            $errors['cpf'] = get_string('application_error_cpf', 'local_ipacsi');
        }

        if (empty(trim($data['rg'] ?? ''))) {
            $errors['rg'] = get_string('application_error_rg', 'local_ipacsi');
        }

        if (empty($data['email']) || !validate_email($data['email'])) {
            $errors['email'] = get_string('application_error_email', 'local_ipacsi');
        }

        $errors = array_merge($errors, data_helper::validate_authenticated_user_email(
            $data,
            $this->_customdata['loggedinuser']
        ));

        if (data_helper::normalize_phone($data['phone'] ?? '') === '') {
            $errors['phone'] = get_string('application_error_phone', 'local_ipacsi');
        }

        if (empty(trim($data['address_street'] ?? ''))) {
            $errors['address_street'] = get_string('application_error_address_street', 'local_ipacsi');
        }
        if (empty(trim($data['address_number'] ?? ''))) {
            $errors['address_number'] = get_string('application_error_address_number', 'local_ipacsi');
        }
        if (empty(trim($data['address_district'] ?? ''))) {
            $errors['address_district'] = get_string('application_error_address_district', 'local_ipacsi');
        }
        if (empty(trim($data['city'] ?? ''))) {
            $errors['city'] = get_string('application_error_city', 'local_ipacsi');
        }

        $uf = strtoupper(trim($data['uf'] ?? ''));
        if ($uf === '' || !array_key_exists($uf, data_helper::brazilian_ufs())) {
            $errors['uf'] = get_string('application_error_uf', 'local_ipacsi');
        }

        if (!data_helper::is_valid_cep($data['cep'] ?? '')) {
            $errors['cep'] = get_string('application_error_cep', 'local_ipacsi');
        }

        if (empty(trim($data['professional_activity'] ?? ''))) {
            $errors['professional_activity'] = get_string('application_error_professional_activity', 'local_ipacsi');
        }

        $modality = $data['course_modality'] ?? '';
        if (!in_array($modality, constants::course_modalities(), true)) {
            $errors['course_modality'] = get_string('application_error_course_modality', 'local_ipacsi');
        }

        $payment = $data['payment_option'] ?? '';
        if (!in_array($payment, constants::payment_options(), true)) {
            $errors['payment_option'] = get_string('application_error_payment_option', 'local_ipacsi');
        }

        $invoice = $data['invoice_responsible'] ?? '';
        if (!in_array($invoice, constants::invoice_responsible_options(), true)) {
            $errors['invoice_responsible'] = get_string('application_error_invoice_responsible', 'local_ipacsi');
        } else if ($invoice === constants::INVOICE_OTHER && empty(trim($data['financial_responsible_info'] ?? ''))) {
            $errors['financial_responsible_info'] = get_string('application_error_financial_responsible', 'local_ipacsi');
        }

        $hasdegree = $data['has_degree'] ?? '';
        if (!in_array($hasdegree, constants::has_degree_options(), true)) {
            $errors['has_degree'] = get_string('application_error_has_degree', 'local_ipacsi');
        } else if (constants::degree_area_required($hasdegree) && empty(trim($data['degree_area'] ?? ''))) {
            $errors['degree_area'] = get_string('application_error_degree_area', 'local_ipacsi');
        }

        $requiresdocuments = !empty($this->_customdata['requiresdocuments']);
        $docerror = document_service::validate_draft((int) ($data['applicationdocuments'] ?? 0), $requiresdocuments);
        if ($docerror !== null) {
            $errors['applicationdocuments'] = $docerror;
        }

        return $errors;
    }
}
