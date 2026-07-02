<?php
define('CLI_SCRIPT', true);
require __DIR__ . '/../../../../config.php';

echo "=== DADOS REAIS NO BANCO ===\n\n";

// Todas as orientações ativas.
$sql = "
    SELECT o.id, o.courseid, c.shortname AS course,
           o.studentid, s.firstname AS sfn, s.lastname AS sln,
           o.teacherid, t.firstname AS tfn, t.lastname AS tln,
           t.deleted AS tdel, t.suspended AS tsusp
      FROM {local_ipacsi_orientation} o
      JOIN {course} c ON c.id = o.courseid
      JOIN {user} s ON s.id = o.studentid
      JOIN {user} t ON t.id = o.teacherid
     WHERE o.active = 1
  ORDER BY c.shortname, s.lastname
";
$orientations = $DB->get_records_sql($sql);
echo "Orientações ativas: " . count($orientations) . "\n";
foreach ($orientations as $o) {
    echo "  curso={$o->course} ({$o->courseid}) aluno={$o->sfn} {$o->sln} ({$o->studentid})"
        . " orientador={$o->tfn} {$o->tln} ({$o->teacherid})"
        . " del={$o->tdel} susp={$o->tsusp}\n";
}

echo "\n--- Regras assign ---\n";
$rules = $DB->get_records_sql("
    SELECT r.id, r.assignid, a.name, a.course, r.recipientmode, r.createdby
      FROM {local_ipacsi_assign_rules} r
      JOIN {assign} a ON a.id = r.assignid
  ORDER BY a.course, a.name
");
foreach ($rules as $r) {
    $recips = $DB->get_fieldset_select('local_ipacsi_assign_recips', 'teacherid', 'ruleid = :rid', ['rid' => $r->id]);
    echo "  assign={$r->name} ({$r->assignid}) curso={$r->course} mode={$r->recipientmode}"
        . " createdby={$r->createdby} manual_recips=" . json_encode($recips) . "\n";
}

// Cruzar: alunos com orientação no curso 5 (Tarefa teste).
echo "\n--- Curso da Tarefa teste (assign 504) ---\n";
$assign = $DB->get_record('assign', ['id' => 504]);
$courseid = (int)$assign->course;
echo "courseid={$courseid}\n";

$orientscourse = array_filter($orientations, fn($o) => (int)$o->courseid === $courseid);
echo "Orientações neste curso: " . count($orientscourse) . "\n";
foreach ($orientscourse as $o) {
    echo "  aluno {$o->studentid} ({$o->sfn} {$o->sln}) -> prof {$o->teacherid} ({$o->tfn} {$o->tln})\n";
}

// Assigns no mesmo curso.
$assigns = $DB->get_records('assign', ['course' => $courseid], 'name');
echo "\nAssigns no curso:\n";
foreach ($assigns as $a) {
    $rule = $DB->get_record('local_ipacsi_assign_rules', ['assignid' => $a->id]);
    $mode = $rule ? $rule->recipientmode : '(sem regra)';
    echo "  {$a->id}: {$a->name} mode={$mode}\n";
}
