<?php
// Testes das regras da agenda. Rode com: php tests/test_agenda.php

require __DIR__ . '/../app/agenda.php';

$falhas = 0;
function confere(string $nome, $obtido, $esperado): void
{
    global $falhas;
    if ($obtido !== $esperado) {
        $falhas++;
        echo "FALHOU: $nome\n  esperado: " . json_encode($esperado) . "\n  obtido:   " . json_encode($obtido) . "\n";
    }
}

$agora = new DateTimeImmutable('2026-03-09 08:00:00'); // segunda-feira, 8h
$manha = [['hora_inicio' => '09:00:00', 'hora_fim' => '11:00:00']];

confere('janela da manhã em blocos de 30 min',
    horarios_livres($manha, 30, [], '2026-03-10', $agora),
    ['09:00', '09:30', '10:00', '10:30']);

confere('consulta de 45 min só onde cabe inteira',
    horarios_livres($manha, 45, [], '2026-03-10', $agora),
    ['09:00', '09:45']);

confere('horários ocupados saem da lista',
    horarios_livres($manha, 30, ['2026-03-10 09:30:00', '2026-03-10 10:30:00'], '2026-03-10', $agora),
    ['09:00', '10:00']);

confere('respeita a antecedência mínima de 1 hora no mesmo dia',
    horarios_livres($manha, 30, [], '2026-03-09', new DateTimeImmutable('2026-03-09 08:45:00')),
    ['10:00', '10:30']);

confere('dia que já passou não tem horários',
    horarios_livres($manha, 30, [], '2026-03-08', $agora),
    []);

confere('duas janelas no mesmo dia, em ordem',
    horarios_livres([['hora_inicio' => '14:00:00', 'hora_fim' => '15:00:00'],
                     ['hora_inicio' => '09:00:00', 'hora_fim' => '10:00:00']], 30, [], '2026-03-10', $agora),
    ['09:00', '09:30', '14:00', '14:30']);

confere('duração inválida não gera horários', horarios_livres($manha, 0, [], '2026-03-10', $agora), []);

$disp = [
    ['dia_semana' => 2, 'hora_inicio' => '09:00:00', 'hora_fim' => '10:00:00'], // terça
    ['dia_semana' => 4, 'hora_inicio' => '14:00:00', 'hora_fim' => '15:00:00'], // quinta
];
confere('janelas da terça', count(janelas_do_dia($disp, '2026-03-10')), 1);
confere('nenhuma janela na quarta', janelas_do_dia($disp, '2026-03-11'), []);

confere('horário válido', horario_valido($disp, 30, [], '2026-03-10 09:30:00', $agora), true);
confere('horário fora da grade', horario_valido($disp, 30, [], '2026-03-10 09:15:00', $agora), false);
confere('horário ocupado', horario_valido($disp, 30, ['2026-03-10 09:30:00'], '2026-03-10 09:30:00', $agora), false);
confere('dia sem atendimento', horario_valido($disp, 30, [], '2026-03-11 09:00:00', $agora), false);

confere('data curta', data_curta('2026-03-10'), 'ter, 10 mar');
confere('data por extenso', data_hora_extenso('2026-03-10 09:30:00'), 'terça, 10 de mar às 09:30');

if ($falhas) {
    echo "\n$falhas teste(s) falharam.\n";
    exit(1);
}
echo "Todos os testes passaram.\n";
