<?php

$string['pluginname'] = 'IPACSI';
$string['orientations'] = 'Student-teacher links';

// Enrollment — course edit form.
$string['enrollment_header'] = 'IPACSI enrollments';
$string['enrollment_enabled'] = 'Enable enrollment form';
$string['enrollment_formtype'] = 'Form type';
$string['enrollment_formtype_standard'] = 'Standard';
$string['enrollment_formtype_cepach'] = 'CEPACH full form';
$string['enrollment_requiresapproval'] = 'Require approval before enrollment';
$string['enrollment_requiresdocuments'] = 'Require documents';
$string['enrollment_autoenrol'] = 'Enrol automatically after submission';
$string['enrollment_publiclink'] = 'Public enrollment link';
$string['enrollment_publiclink_pending'] = 'The link will be generated when the course is saved.';
$string['enrollment_saved_notice'] = 'IPACSI enrollments enabled.';
$string['enrollment_copy_link'] = 'Copy link';
$string['enrollment_view_applications'] = 'View enrollments';
$string['course_nav_enrollment'] = 'IPACSI enrollments';
$string['enrollment_error_autoenrol_approval'] = 'Automatic enrollment cannot coexist with approval requirement.';
$string['enrollment_error_cepach_documents'] = 'The CEPACH full form requires document upload.';
$string['enrollment_error_cepach_approval'] = 'The CEPACH full form requires manual approval.';
$string['enrollment_error_cepach_autoenrol'] = 'The CEPACH full form does not allow automatic enrollment.';

// Public application form.
$string['application_page_title'] = 'Enrollment — {$a}';
$string['application_error_title'] = 'IPACSI enrollment';
$string['application_error_invalid_token'] = 'Invalid or expired enrollment link.';
$string['application_error_disabled'] = 'Enrollments for this course are not open at the moment.';
$string['application_error_course_unavailable'] = 'The specified course is not available.';
$string['application_cepach_coming_soon'] = 'The full CEPACH form will be available soon.';
$string['application_auth_title'] = 'Course enrollment';
$string['application_auth_intro'] = 'To continue your enrollment you need an account on the IPACSI Moodle.

If you already have an account, please log in.

If you do not have one yet, create your free account.';
$string['application_auth_login'] = 'Log in';
$string['application_auth_signup'] = 'Create account';
$string['application_auth_required'] = 'You must be logged in to submit an enrollment.';
$string['signup_page_title'] = 'Create account — {$a}';
$string['signup_intro'] = 'Fill in the details below to create your account and continue your enrollment.';
$string['signup_submit'] = 'Create account and continue';
$string['signup_emailconfirm'] = 'Confirm email';
$string['signup_error_emailconfirm'] = 'Confirm the email.';
$string['signup_error_email_mismatch'] = 'The emails provided do not match.';
$string['application_intro'] = 'Fill in the form below to request enrollment.';
$string['application_no_immediate_access'] = 'Submitting this form does not grant immediate access to the course.';
$string['application_approval_notice'] = 'Enrollment depends on confirmation by IPACSI coordination and finance.';
$string['application_success'] = 'Enrollment received. IPACSI coordination will review your request.';
$string['application_duplicate'] = 'An active enrollment already exists for this course with the same CPF or email.';
$string['application_email_exists'] = 'An account with this email already exists. Log in or recover your password to continue.';
$string['application_email_mismatch'] = 'The email provided does not match your logged-in account.';
$string['application_login_prompt'] = 'Already have an account? Log in to continue your enrollment.';
$string['application_section_account'] = 'Platform access';
$string['application_password'] = 'Password';
$string['application_passwordconfirm'] = 'Confirm password';
$string['application_error_password'] = 'Enter a password.';
$string['application_error_passwordconfirm'] = 'Confirm the password.';
$string['application_error_password_mismatch'] = 'Passwords do not match.';
$string['application_error_password_policy'] = 'Password does not meet security requirements.';
$string['application_fullname'] = 'Full name';
$string['application_cpf'] = 'CPF';
$string['application_email'] = 'Email';
$string['application_phone'] = 'Phone';
$string['application_city'] = 'City';
$string['application_uf'] = 'State';
$string['application_submit'] = 'Submit enrollment';
$string['application_error_fullname'] = 'Enter your full name.';
$string['application_error_cpf'] = 'Enter a valid CPF.';
$string['application_error_email'] = 'Enter a valid email.';
$string['application_error_phone'] = 'Enter a valid phone number.';
$string['application_error_city'] = 'Enter the city.';
$string['application_error_uf'] = 'Select the state.';
$string['application_history_submitted'] = 'Enrollment submitted via public form';

// Admin — enrollment applications.
$string['applications_menu'] = 'Enrollments';
$string['applications_title'] = 'Enrollments';
$string['application_view_title'] = 'Enrollment #{$a}';
$string['application_details_title'] = 'Enrollment details';
$string['application_history_title'] = 'History';
$string['application_actions_title'] = 'Actions';
$string['application_history_user'] = 'User';
$string['application_history_empty'] = 'No history records.';
$string['application_observation'] = 'Observation';
$string['application_user_account'] = 'Moodle account';
$string['application_approved_at'] = 'Approved at';
$string['application_approved_by'] = 'Approved by';
$string['application_rejected_at'] = 'Rejected at';
$string['application_rejected_by'] = 'Rejected by';
$string['application_approved_success'] = 'Enrollment approved and student enrolled in the course.';
$string['application_rejected_success'] = 'Enrollment rejected.';
$string['application_cancelled_success'] = 'Enrollment cancelled.';
$string['application_not_pending'] = 'This enrollment is not pending approval.';
$string['application_user_missing'] = 'Enrollment user not found.';
$string['application_course_missing'] = 'Enrollment course not found.';
$string['application_action_invalid'] = 'Invalid action.';
$string['enrol_manual_disabled'] = 'Manual enrollment is not enabled in Moodle.';
$string['enrol_manual_create_failed'] = 'Could not create manual enrollment instance in the course.';
$string['application_none_found'] = 'No enrollments found with the specified filters.';
$string['application_confirm_approve'] = 'Confirm approval of this enrollment?';
$string['application_confirm_reject'] = 'Confirm rejection of this enrollment?';
$string['application_filter_course'] = 'Course';
$string['application_filter_status'] = 'Status';
$string['application_filter_formtype'] = 'Form type';
$string['application_filter_search'] = 'Search';
$string['application_filter_search_placeholder'] = 'Name, email or CPF';
$string['application_col_id'] = 'ID';
$string['application_col_date'] = 'Date';
$string['application_col_course'] = 'Course';
$string['application_col_name'] = 'Name';
$string['application_col_cpf'] = 'CPF';
$string['application_col_email'] = 'Email';
$string['application_col_phone'] = 'Phone';
$string['application_col_city'] = 'City/State';
$string['application_col_type'] = 'Type';
$string['application_col_status'] = 'Status';
$string['application_col_actions'] = 'Actions';
$string['application_action_view'] = 'View';
$string['application_action_approve'] = 'Approve';
$string['application_action_reject'] = 'Reject';
$string['application_action_cancel'] = 'Cancel';
$string['application_status_pending'] = 'Pending';
$string['application_status_approved'] = 'Approved';
$string['application_status_rejected'] = 'Rejected';
$string['application_status_cancelled'] = 'Cancelled';
$string['application_history_approved'] = 'Enrollment approved';
$string['application_history_rejected'] = 'Enrollment rejected';
$string['application_history_cancelled'] = 'Enrollment cancelled';

// CEPACH full application form.
$string['application_history_submitted_cepach'] = 'CEPACH enrollment submitted via public form';
$string['application_section_personal'] = 'Personal data';
$string['application_section_address'] = 'Address';
$string['application_section_professional'] = 'Professional data';
$string['application_section_modality'] = 'Course modality';
$string['application_section_payment'] = 'Payment method';
$string['application_section_invoice'] = 'Financial responsible / invoice';
$string['application_section_education'] = 'Academic background';
$string['application_section_documents'] = 'Documents';
$string['application_birthdate'] = 'Date of birth';
$string['application_rg'] = 'ID number';
$string['application_cep'] = 'Postal code';
$string['application_address_street'] = 'Street';
$string['application_address_number'] = 'Number';
$string['application_address_complement'] = 'Complement';
$string['application_address_district'] = 'District';
$string['application_professional_activity'] = 'Professional activity';
$string['application_course_modality'] = 'Modality';
$string['application_modality_hybrid'] = 'Hybrid (in-person in Curitiba/PR and online)';
$string['application_modality_online'] = '100% online (EaD)';
$string['application_payment_option'] = 'Payment method';
$string['application_payment_group_caudem'] = 'CAUDEM: Self-knowledge and Mental Development Course';
$string['application_payment_caudem_cash_5'] = 'Registration R$ 499 + cash payment with 5% discount (R$ 6,729.00)';
$string['application_payment_caudem_9x787'] = 'Registration R$ 499 + 9 monthly installments of R$ 787.00 (Total R$ 7,083.00)';
$string['application_payment_caudem_12x640'] = 'Registration R$ 499 + 12 monthly installments of R$ 640.00 (Total R$ 7,680.00)';
$string['application_payment_caudem_15x540'] = 'Registration R$ 499 + 15 monthly installments of R$ 540.00 (Total R$ 8,100.00)';
$string['application_payment_group_esp'] = 'Specialization Course in Clinical Parapsychology and Hypnotherapy';
$string['application_payment_esp_cash_5'] = 'Registration R$ 499 + cash payment with 5% discount (R$ 15,700.00)';
$string['application_payment_esp_21x787'] = 'Registration R$ 499 + 21 monthly installments of R$ 787.00 (Total R$ 16,527.00)';
$string['application_payment_esp_27x640'] = 'Registration R$ 499 + 27 monthly installments of R$ 640.00 (Total R$ 17,280.00)';
$string['application_payment_esp_33x540'] = 'Registration R$ 499 + 33 monthly installments of R$ 540.00 (Total R$ 17,820.00)';
// Legacy labels (older applications).
$string['application_payment_cash_5'] = 'Registration R$ 499 + cash payment with 5% discount (R$ 6,832.00)';
$string['application_payment_9x799'] = 'Registration R$ 499 + 9 monthly installments of R$ 799 (Total: R$ 7,191)';
$string['application_payment_12x640'] = 'Registration R$ 499 + 12 monthly installments of R$ 640 (Total R$ 7,680.00 - extended)';
$string['application_payment_15x540'] = 'Registration R$ 499 + 15 monthly installments of R$ 540 (Total R$ 8,100.00 - extended)';
$string['application_payment_info'] = '"Pay on time" discount: 2% until due date. Installments due on the 10th. Payment via bank slip, Pix QRCode, sent to student email and via DDA. Invoice issued after reconciliation/receipt.';
$string['application_invoice_responsible'] = 'Financial responsible';
$string['application_invoice_self'] = 'I am the financial responsible';
$string['application_invoice_other'] = 'Other responsible';
$string['application_financial_responsible_info'] = 'Financial responsible details';
$string['application_has_degree'] = 'Do you have a higher education degree?';
$string['application_degree_available'] = 'Yes, and I already have my diploma';
$string['application_degree_pending'] = 'Yes, but I still need to request my diploma, so I will send it later';
$string['application_degree_no_free'] = 'No degree; I will take the course as professional qualification/free course';
$string['application_degree_area'] = 'Degree field of study';
$string['application_degree_info'] = 'If you do not have your diploma yet, you must submit it within 30 days.';
$string['application_documents'] = 'Attached documents';
$string['application_documents_help'] = 'Attach personal documents: 1. Bachelor diploma (front and back); 2. Personal ID: RG and CPF; 3. Birth or marriage certificate; 4. Proof of residence.';
$string['application_documents_attached'] = 'Attached documents';
$string['application_documents_none'] = 'No documents attached.';
$string['application_documents_filename'] = 'File';
$string['application_documents_download'] = 'Download';
$string['application_error_birthdate'] = 'Enter a valid date of birth.';
$string['application_error_rg'] = 'Enter your ID number.';
$string['application_error_cep'] = 'Enter a valid postal code.';
$string['application_error_address_street'] = 'Enter the street.';
$string['application_error_address_number'] = 'Enter the number.';
$string['application_error_address_district'] = 'Enter the district.';
$string['application_error_professional_activity'] = 'Enter your professional activity.';
$string['application_error_course_modality'] = 'Select the course modality.';
$string['application_error_payment_option'] = 'Select the payment method.';
$string['application_error_invoice_responsible'] = 'Select the financial responsible.';
$string['application_error_financial_responsible'] = 'Enter financial responsible details.';
$string['application_error_has_degree'] = 'Select the academic background option.';
$string['application_error_degree_area'] = 'Enter the degree field of study.';
$string['application_error_documents_required'] = 'Attach at least one document.';
$string['application_error_documents_maxfiles'] = 'A maximum of 10 files is allowed.';
$string['application_error_documents_maxsize'] = 'Each file may be at most 10 MB.';
$string['application_error_documents_type'] = 'File type not allowed. Use PDF, JPG, PNG, DOC or DOCX.';
$string['application_documents_invalid'] = 'Invalid documents: {$a}';

// Settings.
$string['settings'] = 'Enrollment settings';
$string['settings_enable_notifications'] = 'Enable e-mail notifications';
$string['settings_enable_notifications_desc'] = 'Enable automatic notifications from the IPACSI module.';
$string['settings_approval_notification_emails'] = 'New application notification e-mails';
$string['settings_approval_notification_emails_desc'] = 'Comma-separated list of e-mails to notify when a new application is submitted. Example: secretaria@ipacsi.com.br,financeiro@ipacsi.com.br. If empty, no internal notification is sent.';

// E-mail notifications.
$string['email_footer_automatic'] = 'This is an automated e-mail. Do not reply to this message.';
$string['email_subject_received'] = 'We received your application - IPACSI';
$string['email_subject_received_admin'] = 'New application received - {$a}';
$string['email_subject_approved'] = 'Your application was approved';
$string['email_subject_rejected'] = 'Update on your application';
$string['email_received_greeting'] = 'Hello, {$a}';
$string['email_received_intro'] = 'We received your application for:';
$string['email_received_body'] = 'Your application was registered successfully and is under review by the coordination team.';
$string['email_received_followup'] = 'If we need additional information, we will contact you.';
$string['email_received_analysis'] = 'You will receive a new e-mail when your application is reviewed.';
$string['email_admin_intro'] = 'New application received.';
$string['email_admin_label_course'] = 'Course';
$string['email_admin_label_student'] = 'Student';
$string['email_admin_label_email'] = 'E-mail';
$string['email_admin_label_phone'] = 'Phone';
$string['email_admin_label_type'] = 'Type';
$string['email_admin_label_status'] = 'Status';
$string['email_admin_status_pending'] = 'Pending';
$string['email_admin_review_link'] = 'Direct link for review:';
$string['email_approved_greeting'] = 'Hello,';
$string['email_approved_intro'] = 'Your application for:';
$string['email_approved_body'] = 'was approved. Your course access is now available.';
$string['email_approved_access'] = 'Access:';
$string['email_approved_forgotpassword'] = 'If you forgot your password, use:';
$string['email_rejected_intro'] = 'Your application for:';
$string['email_rejected_body'] = 'was reviewed. It could not be approved at this time.';
$string['email_rejected_contact'] = 'If you have questions, contact the IPACSI office.';

// Forum Q&A.
$string['forum_qa_header'] = 'IPACSI questions';
$string['forum_qa_enabled'] = 'Enable IPACSI Q&A forum';
$string['forum_qa_enabled_help'] = 'When enabled, students can post questions (new discussions) but cannot reply. Only teachers can reply. Creating a question e-mails the configured teachers; a teacher reply e-mails the student.';
$string['forum_qa_recipientmode'] = 'Who receives e-mail?';
$string['forum_qa_mode_all_teachers'] = 'All teachers';
$string['forum_qa_mode_creator'] = 'Forum creator';
$string['forum_qa_mode_orientation'] = 'Student advisor teacher';
$string['forum_qa_mode_manual'] = 'Selected teachers';
$string['forum_qa_manualteachers'] = 'Selected teachers';
$string['forum_qa_manualteachers_noselection'] = 'Type to search teachers';
$string['forum_qa_email_subject'] = 'New question in forum {$a}';
$string['forum_qa_email_intro'] = 'A new question was posted and needs your attention.';
$string['forum_qa_email_label_course'] = 'Course';
$string['forum_qa_email_label_forum'] = 'Forum';
$string['forum_qa_email_label_student'] = 'Student';
$string['forum_qa_email_label_subject'] = 'Subject';
$string['forum_qa_email_label_message'] = 'Question';
$string['forum_qa_email_review_link'] = 'Open question:';
$string['forum_qa_email_body_text'] = 'New question from {$a->studentname} in forum "{$a->forumname}" ({$a->coursename}).

Subject: {$a->questionsubject}

Open: {$a->discussionurl}';
$string['forum_qa_answer_email_subject'] = 'Reply to your question in forum {$a}';
$string['forum_qa_answer_email_greeting'] = 'Hello, {$a}.';
$string['forum_qa_answer_email_intro'] = 'A teacher replied to your question.';
$string['forum_qa_answer_email_label_teacher'] = 'Teacher';
$string['forum_qa_answer_email_label_answer'] = 'Reply';
$string['forum_qa_answer_email_review_link'] = 'Open reply:';
$string['forum_qa_answer_email_body_text'] = '{$a->teachername} replied to your question in forum "{$a->forumname}" ({$a->coursename}).

Subject: {$a->questionsubject}

Open: {$a->discussionurl}';
