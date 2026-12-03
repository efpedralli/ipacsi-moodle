<?php

$string['pluginname'] = 'IPACSI';
$string['orientations'] = 'Vínculos aluno-professor';

// Enrollment — course edit form.
$string['enrollment_header'] = 'Inscrições IPACSI';
$string['enrollment_enabled'] = 'Habilitar formulário de inscrição';
$string['enrollment_formtype'] = 'Tipo de formulário';
$string['enrollment_formtype_standard'] = 'Padrão (standard)';
$string['enrollment_formtype_cepach'] = 'Formulário CEPACH completo';
$string['enrollment_requiresapproval'] = 'Exigir aprovação antes da matrícula';
$string['enrollment_requiresdocuments'] = 'Exigir documentos';
$string['enrollment_autoenrol'] = 'Matricular automaticamente após envio';
$string['enrollment_publiclink'] = 'Link público de inscrição';
$string['enrollment_publiclink_pending'] = 'O link será gerado ao salvar o curso.';
$string['enrollment_saved_notice'] = 'Inscrições IPACSI habilitadas.';
$string['enrollment_copy_link'] = 'Copiar link';
$string['enrollment_view_applications'] = 'Ver inscrições';
$string['course_nav_enrollment'] = 'Inscrições IPACSI';
$string['enrollment_error_autoenrol_approval'] = 'Matrícula automática não pode coexistir com exigência de aprovação.';
$string['enrollment_error_cepach_documents'] = 'O formulário CEPACH completo exige envio de documentos.';
$string['enrollment_error_cepach_approval'] = 'O formulário CEPACH completo exige aprovação manual.';
$string['enrollment_error_cepach_autoenrol'] = 'O formulário CEPACH completo não permite matrícula automática.';

// Public application form.
$string['application_page_title'] = 'Inscrição — {$a}';
$string['application_error_title'] = 'Inscrição IPACSI';
$string['application_error_invalid_token'] = 'Link de inscrição inválido ou expirado.';
$string['application_error_disabled'] = 'As inscrições para este curso não estão abertas no momento.';
$string['application_error_course_unavailable'] = 'O curso informado não está disponível.';
$string['application_cepach_coming_soon'] = 'O formulário completo CEPACH será disponibilizado em breve.';
$string['application_auth_title'] = 'Inscrição no curso';
$string['application_auth_intro'] = 'Para continuar sua inscrição é necessário possuir uma conta no Moodle do IPACSI.

Se você já possui cadastro, faça login.

Caso ainda não possua, crie sua conta gratuitamente.';
$string['application_auth_login'] = 'Entrar';
$string['application_auth_signup'] = 'Criar cadastro';
$string['application_auth_required'] = 'É necessário estar autenticado para enviar a inscrição.';
$string['signup_page_title'] = 'Criar cadastro — {$a}';
$string['signup_intro'] = 'Preencha os dados abaixo para criar sua conta e continuar a inscrição.';
$string['signup_submit'] = 'Criar conta e continuar';
$string['signup_emailconfirm'] = 'Confirmar e-mail';
$string['signup_error_emailconfirm'] = 'Confirme o e-mail.';
$string['signup_error_email_mismatch'] = 'Os e-mails informados não coincidem.';
$string['application_intro'] = 'Preencha o formulário abaixo para solicitar sua inscrição.';
$string['application_no_immediate_access'] = 'O envio deste formulário não libera acesso imediato ao curso.';
$string['application_approval_notice'] = 'A matrícula depende de confirmação da coordenação e do setor financeiro do IPACSI.';
$string['application_success'] = 'Inscrição recebida. A coordenação do IPACSI analisará sua solicitação.';
$string['application_duplicate'] = 'Já existe uma inscrição ativa para este curso com o mesmo CPF ou e-mail informado.';
$string['application_email_exists'] = 'Já existe um cadastro com este e-mail. Acesse sua conta ou recupere sua senha para continuar.';
$string['application_email_mismatch'] = 'O e-mail informado não corresponde à sua conta logada.';
$string['application_login_prompt'] = 'Já possui cadastro? Faça login para continuar sua inscrição.';
$string['application_section_account'] = 'Acesso à plataforma';
$string['application_password'] = 'Senha';
$string['application_passwordconfirm'] = 'Confirmar senha';
$string['application_error_password'] = 'Informe uma senha.';
$string['application_error_passwordconfirm'] = 'Confirme a senha.';
$string['application_error_password_mismatch'] = 'As senhas informadas não coincidem.';
$string['application_error_password_policy'] = 'A senha não atende aos requisitos de segurança.';
$string['application_fullname'] = 'Nome completo';
$string['application_cpf'] = 'CPF';
$string['application_email'] = 'E-mail';
$string['application_phone'] = 'Telefone';
$string['application_city'] = 'Cidade';
$string['application_uf'] = 'UF';
$string['application_submit'] = 'Enviar inscrição';
$string['application_error_fullname'] = 'Informe o nome completo.';
$string['application_error_cpf'] = 'Informe um CPF válido.';
$string['application_error_email'] = 'Informe um e-mail válido.';
$string['application_error_phone'] = 'Informe um telefone válido.';
$string['application_error_city'] = 'Informe a cidade.';
$string['application_error_uf'] = 'Selecione a UF.';
$string['application_history_submitted'] = 'Inscrição enviada pelo formulário público';

// Admin — enrollment applications.
$string['applications_menu'] = 'Inscrições';
$string['applications_title'] = 'Inscrições';
$string['application_view_title'] = 'Inscrição #{$a}';
$string['application_details_title'] = 'Dados da inscrição';
$string['application_history_title'] = 'Histórico';
$string['application_actions_title'] = 'Ações';
$string['application_history_user'] = 'Usuário';
$string['application_history_empty'] = 'Nenhum registro no histórico.';
$string['application_observation'] = 'Observação';
$string['application_user_account'] = 'Conta Moodle';
$string['application_approved_at'] = 'Aprovada em';
$string['application_approved_by'] = 'Aprovada por';
$string['application_rejected_at'] = 'Rejeitada em';
$string['application_rejected_by'] = 'Rejeitada por';
$string['application_approved_success'] = 'Inscrição aprovada e aluno matriculado no curso.';
$string['application_rejected_success'] = 'Inscrição rejeitada.';
$string['application_cancelled_success'] = 'Inscrição cancelada.';
$string['application_not_pending'] = 'Esta inscrição não está pendente de aprovação.';
$string['application_user_missing'] = 'Usuário da inscrição não encontrado.';
$string['application_course_missing'] = 'Curso da inscrição não encontrado.';
$string['application_action_invalid'] = 'Ação inválida.';
$string['enrol_manual_disabled'] = 'Matrícula manual não está habilitada no Moodle.';
$string['enrol_manual_create_failed'] = 'Não foi possível criar instância de matrícula manual no curso.';
$string['application_none_found'] = 'Nenhuma inscrição encontrada com os filtros informados.';
$string['application_confirm_approve'] = 'Confirmar aprovação desta inscrição?';
$string['application_confirm_reject'] = 'Confirmar rejeição desta inscrição?';
$string['application_filter_course'] = 'Curso';
$string['application_filter_status'] = 'Status';
$string['application_filter_formtype'] = 'Tipo de formulário';
$string['application_filter_search'] = 'Busca';
$string['application_filter_search_placeholder'] = 'Nome, e-mail ou CPF';
$string['application_col_id'] = 'ID';
$string['application_col_date'] = 'Data';
$string['application_col_course'] = 'Curso';
$string['application_col_name'] = 'Nome';
$string['application_col_cpf'] = 'CPF';
$string['application_col_email'] = 'E-mail';
$string['application_col_phone'] = 'Telefone';
$string['application_col_city'] = 'Cidade/UF';
$string['application_col_type'] = 'Tipo';
$string['application_col_status'] = 'Status';
$string['application_col_actions'] = 'Ações';
$string['application_action_view'] = 'Visualizar';
$string['application_action_approve'] = 'Aprovar';
$string['application_action_reject'] = 'Rejeitar';
$string['application_action_cancel'] = 'Cancelar';
$string['application_status_pending'] = 'Pendente';
$string['application_status_approved'] = 'Aprovada';
$string['application_status_rejected'] = 'Rejeitada';
$string['application_status_cancelled'] = 'Cancelada';
$string['application_history_approved'] = 'Inscrição aprovada';
$string['application_history_rejected'] = 'Inscrição rejeitada';
$string['application_history_cancelled'] = 'Inscrição cancelada';

// CEPACH full application form.
$string['application_history_submitted_cepach'] = 'Inscrição CEPACH enviada pelo formulário público';
$string['application_section_personal'] = 'Dados pessoais';
$string['application_section_address'] = 'Endereço';
$string['application_section_professional'] = 'Dados profissionais';
$string['application_section_modality'] = 'Modalidade do curso';
$string['application_section_payment'] = 'Forma de pagamento';
$string['application_section_invoice'] = 'Responsável financeiro / nota fiscal';
$string['application_section_education'] = 'Formação acadêmica';
$string['application_section_documents'] = 'Documentos';
$string['application_birthdate'] = 'Data de nascimento';
$string['application_rg'] = 'RG';
$string['application_cep'] = 'CEP';
$string['application_address_street'] = 'Logradouro';
$string['application_address_number'] = 'Número';
$string['application_address_complement'] = 'Complemento';
$string['application_address_district'] = 'Bairro';
$string['application_professional_activity'] = 'Atividade profissional';
$string['application_course_modality'] = 'Modalidade';
$string['application_modality_hybrid'] = 'Híbrido (presencial em Curitiba/PR e online)';
$string['application_modality_online'] = '100% online (EaD)';
$string['application_payment_option'] = 'Forma de pagamento';
$string['application_payment_group_caudem'] = 'CAUDEM: Curso de Autoconhecimento e Desenvolvimento Mental';
$string['application_payment_caudem_cash_5'] = 'Matrícula R$ 599 + pagamento à vista com 5% de desconto (R$ 6.729,00)';
$string['application_payment_caudem_9x787'] = 'Matrícula R$ 599 + 09 parcelas mensais de R$ 787,00 (Total parcelado R$ 7.083,00)';
$string['application_payment_caudem_12x640'] = 'Matrícula R$ 599 + 12 parcelas mensais de R$ 640,00 (Total parcelado R$ 7.680,00)';
$string['application_payment_caudem_15x540'] = 'Matrícula R$ 599 + 15 parcelas mensais de R$ 540,00 (Total parcelado R$ 8.100,00)';
$string['application_payment_group_esp'] = 'CEPACH: Curso de Parapsicologia Clínica e Hipnoterapia Sistêmica';
$string['application_payment_esp_cash_5'] = 'Matrícula R$ 599 + pagamento à vista com 5% de desconto (R$ 15.700,00)';
$string['application_payment_esp_21x787'] = 'Matrícula R$ 599 + 21 parcelas mensais de R$ 787,00 (Total parcelado R$ 16.527,00)';
$string['application_payment_esp_27x640'] = 'Matrícula R$ 599 + 27 parcelas mensais de R$ 640,00 (Total parcelado R$ 17.280,00)';
$string['application_payment_esp_33x540'] = 'Matrícula R$ 599 + 33 parcelas mensais de R$ 540,00 (Total parcelado R$ 17.820,00)';
// Legacy labels (inscrições antigas).
$string['application_payment_cash_5'] = 'Matrícula R$ 599 + pagamento à vista com 5% de desconto (R$ 6.832,00)';
$string['application_payment_9x799'] = 'Matrícula R$ 599 + 09 parcelas mensais de R$ 799 (Total parcelado: R$ 7.191)';
$string['application_payment_12x640'] = 'Matrícula R$ 599 + 12 parcelas mensais de R$ 640 (Total parcelado R$ 7.680,00 - parcelamento estendido)';
$string['application_payment_15x540'] = 'Matrícula R$ 599 + 15 parcelas mensais de R$ 540 (Total parcelado R$ 8.100,00 - parcelamento estendido)';
$string['application_payment_info'] = 'Desconto "Pague em dia": 2% até o vencimento. Parcelamento: vencimento dia 10. Pagamento via boleto, QRCode Pix, enviado no e-mail do aluno e também via DDA. Nota Fiscal: emitida após conciliação/recebimento.';
$string['application_invoice_responsible'] = 'Responsável financeiro';
$string['application_invoice_self'] = 'Eu mesmo, sou o responsável financeiro';
$string['application_invoice_other'] = 'Outro responsável';
$string['application_financial_responsible_info'] = 'Dados do responsável financeiro';
$string['application_has_degree'] = 'Possui curso superior?';
$string['application_degree_available'] = 'Sim, e já tenho meu diploma';
$string['application_degree_pending'] = 'Sim, mas ainda terei que solicitar meu diploma, por isso enviarei depois';
$string['application_degree_no_free'] = 'Não possuo graduação, farei o curso na modalidade qualificação profissional/livre';
$string['application_degree_area'] = 'Área do curso superior';
$string['application_degree_info'] = 'Caso ainda não tenha o diploma, será necessário enviá-lo no prazo máximo de 30 dias.';
$string['application_documents'] = 'Documentos anexados';
$string['application_documents_help'] = 'Anexar documentos pessoais: 1. Diploma da Graduação (frente e verso); 2. Documentos pessoais: RG e CPF; 3. Certidão de nascimento ou casamento; 4. Comprovante de residência.';
$string['application_documents_attached'] = 'Documentos anexados';
$string['application_documents_none'] = 'Nenhum documento anexado.';
$string['application_documents_filename'] = 'Arquivo';
$string['application_documents_download'] = 'Baixar';
$string['application_error_birthdate'] = 'Informe uma data de nascimento válida.';
$string['application_error_rg'] = 'Informe o RG.';
$string['application_error_cep'] = 'Informe um CEP válido.';
$string['application_error_address_street'] = 'Informe o logradouro.';
$string['application_error_address_number'] = 'Informe o número.';
$string['application_error_address_district'] = 'Informe o bairro.';
$string['application_error_professional_activity'] = 'Informe a atividade profissional.';
$string['application_error_course_modality'] = 'Selecione a modalidade do curso.';
$string['application_error_payment_option'] = 'Selecione a forma de pagamento.';
$string['application_error_invoice_responsible'] = 'Selecione o responsável financeiro.';
$string['application_error_financial_responsible'] = 'Informe os dados do responsável financeiro.';
$string['application_error_has_degree'] = 'Selecione a opção de formação acadêmica.';
$string['application_error_degree_area'] = 'Informe a área do curso superior.';
$string['application_error_documents_required'] = 'Anexe pelo menos um documento.';
$string['application_error_documents_maxfiles'] = 'É permitido anexar no máximo 10 arquivos.';
$string['application_error_documents_maxsize'] = 'Cada arquivo pode ter no máximo 10 MB.';
$string['application_error_documents_type'] = 'Tipo de arquivo não permitido. Use PDF, JPG, PNG, DOC ou DOCX.';
$string['application_documents_invalid'] = 'Documentos inválidos: {$a}';

// Settings.
$string['settings'] = 'Configurações de inscrições';
$string['settings_enable_notifications'] = 'Habilitar notificações por e-mail';
$string['settings_enable_notifications_desc'] = 'Habilitar envio automático de notificações do módulo IPACSI.';
$string['settings_approval_notification_emails'] = 'E-mails de aviso de novas inscrições';
$string['settings_approval_notification_emails_desc'] = 'Lista de e-mails que receberão aviso sempre que uma nova inscrição for enviada. Separe múltiplos endereços por vírgula. Exemplo: secretaria@ipacsi.com.br,financeiro@ipacsi.com.br. Se vazio, não enviar notificação interna.';

// E-mail notifications.
$string['email_footer_automatic'] = 'Este é um e-mail automático. Não responda esta mensagem.';
$string['email_subject_received'] = 'Recebemos sua inscrição - IPACSI';
$string['email_subject_received_admin'] = 'Nova inscrição recebida - {$a}';
$string['email_subject_approved'] = 'Sua inscrição foi aprovada';
$string['email_subject_rejected'] = 'Atualização da sua inscrição';
$string['email_received_greeting'] = 'Olá, {$a}';
$string['email_received_intro'] = 'Recebemos sua inscrição para:';
$string['email_received_body'] = 'Sua inscrição foi registrada com sucesso e encontra-se em análise pela coordenação.';
$string['email_received_followup'] = 'Caso seja necessária alguma informação complementar entraremos em contato.';
$string['email_received_analysis'] = 'Você receberá um novo e-mail quando sua inscrição for analisada.';
$string['email_admin_intro'] = 'Nova inscrição recebida.';
$string['email_admin_label_course'] = 'Curso';
$string['email_admin_label_student'] = 'Aluno';
$string['email_admin_label_email'] = 'E-mail';
$string['email_admin_label_phone'] = 'Telefone';
$string['email_admin_label_type'] = 'Tipo';
$string['email_admin_label_status'] = 'Status';
$string['email_admin_status_pending'] = 'Pendente';
$string['email_admin_review_link'] = 'Link direto para análise:';
$string['email_approved_greeting'] = 'Olá,';
$string['email_approved_intro'] = 'Sua inscrição para:';
$string['email_approved_body'] = 'foi aprovada. Seu acesso ao curso já está liberado.';
$string['email_approved_access'] = 'Acesse:';
$string['email_approved_forgotpassword'] = 'Caso tenha esquecido sua senha utilize:';
$string['email_rejected_intro'] = 'Sua inscrição para:';
$string['email_rejected_body'] = 'foi analisada. No momento ela não pôde ser aprovada.';
$string['email_rejected_contact'] = 'Caso tenha dúvidas entre em contato com a secretaria do IPACSI.';

// Forum Q&A.
$string['forum_qa_header'] = 'Perguntas IPACSI';
$string['forum_qa_enabled'] = 'Ativar fórum de perguntas IPACSI';
$string['forum_qa_enabled_help'] = 'Quando ativado, os alunos podem criar perguntas (novas discussões), mas não podem responder. Apenas professores podem responder. Ao criar uma pergunta, um e-mail é enviado aos professores configurados; ao responder, o aluno recebe e-mail com a resposta.';
$string['forum_qa_recipientmode'] = 'Quem recebe e-mail?';
$string['forum_qa_mode_all_teachers'] = 'Todos os professores';
$string['forum_qa_mode_creator'] = 'Quem criou o fórum';
$string['forum_qa_mode_orientation'] = 'Professor orientador do aluno';
$string['forum_qa_mode_manual'] = 'Professores selecionados';
$string['forum_qa_manualteachers'] = 'Professores selecionados';
$string['forum_qa_manualteachers_noselection'] = 'Digite para buscar professores';
$string['forum_qa_email_subject'] = 'Nova pergunta no fórum {$a}';
$string['forum_qa_email_intro'] = 'Uma nova pergunta foi publicada e requer sua atenção.';
$string['forum_qa_email_label_course'] = 'Curso';
$string['forum_qa_email_label_forum'] = 'Fórum';
$string['forum_qa_email_label_student'] = 'Aluno';
$string['forum_qa_email_label_subject'] = 'Assunto';
$string['forum_qa_email_label_message'] = 'Pergunta';
$string['forum_qa_email_review_link'] = 'Abrir pergunta:';
$string['forum_qa_email_body_text'] = 'Nova pergunta de {$a->studentname} no fórum "{$a->forumname}" ({$a->coursename}).

Assunto: {$a->questionsubject}

Abrir: {$a->discussionurl}';

$string['forum_qa_answer_email_subject'] = 'Resposta à sua pergunta no fórum {$a}';
$string['forum_qa_answer_email_greeting'] = 'Olá, {$a}.';
$string['forum_qa_answer_email_intro'] = 'Um professor respondeu à sua pergunta.';
$string['forum_qa_answer_email_label_teacher'] = 'Professor';
$string['forum_qa_answer_email_label_answer'] = 'Resposta';
$string['forum_qa_answer_email_review_link'] = 'Abrir resposta:';
$string['forum_qa_answer_email_body_text'] = '{$a->teachername} respondeu à sua pergunta no fórum "{$a->forumname}" ({$a->coursename}).

Assunto: {$a->questionsubject}

Abrir: {$a->discussionurl}';
