<?php
namespace local_ipacsi\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

class orientation_form extends \moodleform {
    public function definition() {
        global $DB;

        $mform = $this->_form;
        $courseid = $this->_customdata['courseid'] ?? 0;

        $courses = ['0' => 'Selecione um curso'];
        foreach ($DB->get_records('course', null, 'fullname ASC', 'id, fullname') as $course) {
            if ((int)$course->id !== SITEID) {
                $courses[$course->id] = $course->fullname;
            }
        }

        $courseselect = $mform->addElement('select', 'courseid', 'Curso', $courses);
        $courseselect->updateAttributes([
            'onchange' => "window.location.href='orientations.php?courseid=' + this.value;"
        ]);
        $mform->setType('courseid', PARAM_INT);
        $mform->setDefault('courseid', $courseid);

        $students = [];
        $teachers = ['0' => 'Selecione um professor'];

        if ($courseid) {
            $context = \context_course::instance($courseid);
            $users = get_enrolled_users($context, '', 0, 'u.id, u.firstname, u.lastname, u.email');

            foreach ($users as $user) {
                $name = fullname($user) . ' (' . $user->email . ')';

                if (has_capability('mod/assign:submit', $context, $user)) {
                    $students[$user->id] = $name;
                }

                if (has_capability('mod/assign:grade', $context, $user)) {
                    $teachers[$user->id] = $name;
                }
            }
        }

        $mform->addElement('autocomplete', 'teacherid', 'Professor orientador', $teachers, [
            'noselectionstring' => 'Digite para buscar professor',
        ]);
        $mform->setType('teacherid', PARAM_INT);

        $mform->addElement('autocomplete', 'studentids', 'Alunos', $students, [
            'multiple' => true,
            'noselectionstring' => 'Digite para buscar alunos',
        ]);
        $mform->setType('studentids', PARAM_INT);

        $mform->addElement('submit', 'save', 'Salvar vínculos');
    }
}