<?php
// Regras da agenda: quais horários estão livres para agendar.
// Funções puras (não acessam o banco), por isso são fáceis de testar.

const DIAS_SEMANA = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
const DIAS_CURTOS = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];
const MESES = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];

/**
 * Horários livres de um profissional em um dia.
 *
 * @param array  $janelas   disponibilidades do dia: [['hora_inicio' => '08:00:00', 'hora_fim' => '12:00:00'], ...]
 * @param int    $duracao   duração da consulta, em minutos
 * @param array  $ocupados  inícios já ocupados nesse dia: ['2026-03-10 09:00:00', ...]
 * @param string $data      dia, 'AAAA-MM-DD'
 * @param DateTimeImmutable $agora     momento atual
 * @param int    $antecedencia minutos mínimos entre agora e o horário
 * @return string[] horários 'HH:MM', em ordem
 */
function horarios_livres(array $janelas, int $duracao, array $ocupados, string $data,
                         DateTimeImmutable $agora, int $antecedencia = 60): array
{
    if ($duracao <= 0) {
        return [];
    }
    $limite = $agora->modify("+{$antecedencia} minutes");
    $ocupadosHora = [];
    foreach ($ocupados as $inicio) {
        $ocupadosHora[substr((string) $inicio, 11, 5)] = true;
    }

    $livres = [];
    foreach ($janelas as $janela) {
        $inicio = new DateTimeImmutable("$data " . $janela['hora_inicio']);
        $fim = new DateTimeImmutable("$data " . $janela['hora_fim']);
        // Cabe uma consulta inteira antes do fim da janela?
        for ($t = $inicio; $t->modify("+{$duracao} minutes") <= $fim; $t = $t->modify("+{$duracao} minutes")) {
            $hora = $t->format('H:i');
            if ($t < $limite || isset($ocupadosHora[$hora])) {
                continue;
            }
            $livres[$hora] = true;
        }
    }
    $lista = array_keys($livres);
    sort($lista);
    return $lista;
}

/** Janelas de um dia da semana, a partir de todas as disponibilidades do profissional. */
function janelas_do_dia(array $disponibilidades, string $data): array
{
    $dia = (int) (new DateTimeImmutable($data))->format('w');
    return array_values(array_filter($disponibilidades, fn($d) => (int) $d['dia_semana'] === $dia));
}

/** Confere se dá para agendar exatamente neste início (usado antes de gravar). */
function horario_valido(array $disponibilidades, int $duracao, array $ocupados, string $inicio,
                        DateTimeImmutable $agora, int $antecedencia = 60): bool
{
    $data = substr($inicio, 0, 10);
    $hora = substr($inicio, 11, 5);
    $livres = horarios_livres(janelas_do_dia($disponibilidades, $data), $duracao, $ocupados, $data, $agora, $antecedencia);
    return in_array($hora, $livres, true);
}

/** "seg, 10 mar" */
function data_curta(string $data): string
{
    $d = new DateTimeImmutable($data);
    return DIAS_CURTOS[(int) $d->format('w')] . ', ' . $d->format('j') . ' ' . MESES[(int) $d->format('n') - 1];
}

/** "segunda, 10 de mar às 09:00" */
function data_hora_extenso(string $dataHora): string
{
    $d = new DateTimeImmutable($dataHora);
    $dia = mb_strtolower(DIAS_SEMANA[(int) $d->format('w')]);
    return $dia . ', ' . $d->format('j') . ' de ' . MESES[(int) $d->format('n') - 1] . ' às ' . $d->format('H:i');
}
