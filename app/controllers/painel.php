<?php
// Área do profissional: consultas, horários de atendimento e perfil.

function pagina_painel(): void
{
    $u = exigir_login('profissional');
    $prof = profissional((int) $u['id']);
    $hoje = agora()->format('Y-m-d');
    $semana = agora()->modify('+6 days')->format('Y-m-d');
    $consultas = consultas_do_profissional((int) $u['id'], $hoje, $semana);

    $dias = [];
    for ($i = 0; $i < 7; $i++) {
        $dias[agora()->modify("+$i days")->format('Y-m-d')] = [];
    }
    foreach ($consultas as $c) {
        $dias[substr($c['inicio'], 0, 10)][] = $c;
    }
    $pendentes = array_values(array_filter(
        consultas_do_profissional((int) $u['id'], $hoje),
        fn($c) => $c['status'] === 'agendada'
    ));

    tela('profissional/painel', [
        'titulo' => 'Meu painel',
        'prof' => $prof,
        'dias' => $dias,
        'pendentes' => $pendentes,
        'sem_agenda' => !disponibilidades((int) $u['id']),
        'hoje' => array_values(array_filter($dias[$hoje], fn($c) => $c['status'] !== 'cancelada')),
        'proximo' => proximo_horario((int) $u['id'], (int) $prof['duracao_min']),
    ]);
}

function pagina_agenda(): void
{
    $u = exigir_login('profissional');
    $prof = profissional((int) $u['id']);
    $porDia = array_fill(0, 7, []);
    foreach (disponibilidades((int) $u['id']) as $d) {
        $porDia[(int) $d['dia_semana']][] = [substr($d['hora_inicio'], 0, 5), substr($d['hora_fim'], 0, 5)];
    }
    tela('profissional/agenda', [
        'titulo' => 'Meus horários',
        'prof' => $prof,
        'por_dia' => $porDia,
        'previa' => agenda_livre((int) $u['id'], (int) $prof['duracao_min'], 7),
    ]);
}

function acao_salvar_agenda(): void
{
    $u = exigir_login('profissional');
    $janelas = [];
    foreach (range(0, 6) as $dia) {
        if (empty($_POST['ativo'][$dia])) {
            continue;
        }
        $inicios = (array) ($_POST['inicio'][$dia] ?? []);
        $fins = (array) ($_POST['fim'][$dia] ?? []);
        foreach ($inicios as $i => $inicio) {
            if ($inicio === '' && ($fins[$i] ?? '') === '') {
                continue;
            }
            $janelas[] = ['dia_semana' => $dia, 'hora_inicio' => (string) $inicio, 'hora_fim' => (string) ($fins[$i] ?? '')];
        }
    }
    try {
        salvar_disponibilidades((int) $u['id'], $janelas, (int) ($_POST['duracao'] ?? 0));
        aviso($janelas ? 'Horários salvos. Os pacientes já podem agendar.' : 'Horários salvos. Sem nenhum dia marcado, ninguém consegue agendar.');
    } catch (RuntimeException $ex) {
        aviso($ex->getMessage(), 'erro');
    }
    redirecionar('/painel/agenda');
}

function pagina_perfil(): void
{
    $u = exigir_login('profissional');
    tela('profissional/perfil', [
        'titulo' => 'Meu perfil',
        'prof' => profissional((int) $u['id']),
        'especialidades' => especialidades(),
    ]);
}

function acao_salvar_perfil(): void
{
    $u = exigir_login('profissional');
    $d = array_map(fn($v) => is_string($v) ? trim($v) : $v, $_POST);
    $presencial = empty($d['atende_presencial']) ? 0 : 1;
    $online = empty($d['atende_online']) ? 0 : 1;
    $valor = numero_br((string) ($d['valor_consulta'] ?? '0'));

    $erros = [];
    if (mb_strlen($d['nome'] ?? '') < 3) $erros[] = 'Escreva seu nome.';
    if (empty($d['registro'])) $erros[] = 'Informe o registro profissional.';
    if (empty($d['cidade']) || !preg_match('/^[A-Za-z]{2}$/', $d['uf'] ?? '')) $erros[] = 'Informe cidade e UF.';
    if (!$presencial && !$online) $erros[] = 'Marque pelo menos uma forma de atendimento.';
    if ($valor < 0) $erros[] = 'O valor não pode ser negativo.';
    if ($erros) {
        foreach ($erros as $erro) aviso($erro, 'erro');
        redirecionar('/painel/perfil');
    }

    sql('UPDATE usuarios SET nome = ?, telefone = ? WHERE id = ?', [$d['nome'], ($d['telefone'] ?? '') ?: null, $u['id']]);
    sql('UPDATE profissionais SET especialidade_id = ?, registro = ?, cidade = ?, uf = ?, endereco = ?, bio = ?,
         valor_consulta = ?, atende_presencial = ?, atende_online = ? WHERE usuario_id = ?', [
        (int) $d['especialidade_id'], $d['registro'], $d['cidade'], mb_strtoupper($d['uf']),
        ($d['endereco'] ?? '') ?: null, mb_substr($d['bio'] ?? '', 0, 2000) ?: null,
        $valor, $presencial, $online, $u['id'],
    ]);
    aviso('Perfil atualizado.');
    redirecionar('/painel/perfil');
}
