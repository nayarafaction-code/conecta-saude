<?php
// Acesso aos dados: buscas e gravações no banco, usadas pelas telas e pela API.

// ---------------------------------------------------------------------------
// Profissionais e busca
// ---------------------------------------------------------------------------

function especialidades(): array
{
    return sql('
        SELECT e.id, e.nome, COUNT(p.usuario_id) AS profissionais
        FROM especialidades e
        LEFT JOIN profissionais p ON p.especialidade_id = e.id
        GROUP BY e.id, e.nome
        ORDER BY e.nome
    ')->fetchAll();
}

function cidades(): array
{
    return sql('SELECT DISTINCT cidade, uf FROM profissionais ORDER BY cidade')->fetchAll();
}

const SELECT_PROFISSIONAL = '
    SELECT u.id, u.nome, u.email, u.telefone, p.especialidade_id, e.nome AS especialidade,
           p.registro, p.cidade, p.uf, p.endereco, p.bio, p.valor_consulta, p.duracao_min,
           p.atende_presencial, p.atende_online,
           (SELECT ROUND(AVG(a.nota), 1) FROM avaliacoes a JOIN consultas c ON c.id = a.consulta_id
             WHERE c.profissional_id = u.id) AS nota_media,
           (SELECT COUNT(*) FROM avaliacoes a JOIN consultas c ON c.id = a.consulta_id
             WHERE c.profissional_id = u.id) AS avaliacoes
    FROM profissionais p
    JOIN usuarios u ON u.id = p.usuario_id
    JOIN especialidades e ON e.id = p.especialidade_id
';

/** filtros: especialidade (id), cidade (texto), modalidade ('presencial'|'online'), nome (texto) */
function buscar_profissionais(array $filtros = []): array
{
    $onde = [];
    $params = [];
    if (!empty($filtros['especialidade'])) {
        $onde[] = 'p.especialidade_id = ?';
        $params[] = (int) $filtros['especialidade'];
    }
    if (!empty($filtros['cidade'])) {
        $onde[] = 'p.cidade LIKE ?';
        $params[] = '%' . $filtros['cidade'] . '%';
    }
    if (($filtros['modalidade'] ?? '') === 'online') {
        $onde[] = 'p.atende_online = 1';
    } elseif (($filtros['modalidade'] ?? '') === 'presencial') {
        $onde[] = 'p.atende_presencial = 1';
    }
    if (!empty($filtros['nome'])) {
        $onde[] = '(u.nome LIKE ? OR e.nome LIKE ?)';
        $params[] = '%' . $filtros['nome'] . '%';
        $params[] = '%' . $filtros['nome'] . '%';
    }
    $where = $onde ? 'WHERE ' . implode(' AND ', $onde) : '';
    $lista = sql(SELECT_PROFISSIONAL . " $where ORDER BY nota_media IS NULL, nota_media DESC, u.nome", $params)->fetchAll();

    foreach ($lista as &$p) {
        $p['proximo_horario'] = proximo_horario((int) $p['id'], (int) $p['duracao_min']);
    }
    unset($p);
    // Quem tem horário mais cedo aparece primeiro
    usort($lista, fn($a, $b) => ($a['proximo_horario'] ?? '9999') <=> ($b['proximo_horario'] ?? '9999'));
    return $lista;
}

function profissional(int $id): ?array
{
    return sql(SELECT_PROFISSIONAL . ' WHERE u.id = ?', [$id])->fetch() ?: null;
}

function disponibilidades(int $profissionalId): array
{
    return sql('SELECT dia_semana, hora_inicio, hora_fim FROM disponibilidades
                WHERE profissional_id = ? ORDER BY dia_semana, hora_inicio', [$profissionalId])->fetchAll();
}

/** Inícios de consultas que ocupam a agenda, agrupados por dia: ['2026-03-10' => ['2026-03-10 09:00:00', ...]] */
function horarios_ocupados(int $profissionalId, string $de, string $ate): array
{
    $linhas = sql("SELECT inicio FROM consultas WHERE profissional_id = ? AND status <> 'cancelada'
                   AND inicio >= ? AND inicio < ?", [$profissionalId, "$de 00:00:00", "$ate 23:59:59"])->fetchAll();
    $dias = [];
    foreach ($linhas as $l) {
        $dias[substr($l['inicio'], 0, 10)][] = $l['inicio'];
    }
    return $dias;
}

/** Os próximos dias com os horários livres de cada um. */
function agenda_livre(int $profissionalId, int $duracao, ?int $dias = null): array
{
    $dias = $dias ?? config('dias_agenda');
    $hoje = agora();
    $ate = $hoje->modify('+' . ($dias - 1) . ' days')->format('Y-m-d');
    $disp = disponibilidades($profissionalId);
    $ocupados = horarios_ocupados($profissionalId, $hoje->format('Y-m-d'), $ate);

    $agenda = [];
    for ($i = 0; $i < $dias; $i++) {
        $data = $hoje->modify("+$i days")->format('Y-m-d');
        $agenda[] = [
            'data' => $data,
            'horarios' => horarios_livres(janelas_do_dia($disp, $data), $duracao,
                $ocupados[$data] ?? [], $data, $hoje, config('antecedencia_min')),
        ];
    }
    return $agenda;
}

function proximo_horario(int $profissionalId, int $duracao): ?string
{
    foreach (agenda_livre($profissionalId, $duracao) as $dia) {
        if ($dia['horarios']) {
            return $dia['data'] . ' ' . $dia['horarios'][0] . ':00';
        }
    }
    return null;
}

function avaliacoes_do_profissional(int $profissionalId, int $limite = 6): array
{
    return sql("SELECT a.nota, a.comentario, a.criado_em, u.nome AS paciente
                FROM avaliacoes a
                JOIN consultas c ON c.id = a.consulta_id
                JOIN usuarios u ON u.id = c.paciente_id
                WHERE c.profissional_id = ?
                ORDER BY a.criado_em DESC LIMIT $limite", [$profissionalId])->fetchAll();
}

// ---------------------------------------------------------------------------
// Consultas
// ---------------------------------------------------------------------------

/**
 * Agenda uma consulta. Devolve o id ou lança RuntimeException com a mensagem para o usuário.
 */
function agendar_consulta(int $pacienteId, int $profissionalId, string $inicio, string $modalidade, string $motivo): int
{
    $prof = profissional($profissionalId);
    if (!$prof) {
        throw new RuntimeException('Profissional não encontrado.');
    }
    if (!in_array($modalidade, ['presencial', 'online'], true)
        || ($modalidade === 'online' && !$prof['atende_online'])
        || ($modalidade === 'presencial' && !$prof['atende_presencial'])) {
        throw new RuntimeException('Esse profissional não atende nessa modalidade.');
    }
    $inicioDt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $inicio);
    if (!$inicioDt) {
        throw new RuntimeException('Horário inválido.');
    }
    $data = $inicioDt->format('Y-m-d');
    $duracao = (int) $prof['duracao_min'];
    $ocupados = horarios_ocupados($profissionalId, $data, $data)[$data] ?? [];
    if (!horario_valido(disponibilidades($profissionalId), $duracao, $ocupados, $inicio, agora(), config('antecedencia_min'))) {
        throw new RuntimeException('Esse horário não está mais disponível. Escolha outro.');
    }
    // O paciente não pode ter duas consultas no mesmo horário
    $choque = sql("SELECT 1 FROM consultas WHERE paciente_id = ? AND status <> 'cancelada'
                   AND inicio < ? AND fim > ?", [$pacienteId, $inicioDt->modify("+$duracao minutes")->format('Y-m-d H:i:s'), $inicio])->fetch();
    if ($choque) {
        throw new RuntimeException('Você já tem outra consulta nesse horário.');
    }

    try {
        sql('INSERT INTO consultas (profissional_id, paciente_id, inicio, fim, modalidade, motivo)
             VALUES (?, ?, ?, ?, ?, ?)', [
            $profissionalId, $pacienteId, $inicio,
            $inicioDt->modify("+$duracao minutes")->format('Y-m-d H:i:s'),
            $modalidade, mb_substr(trim($motivo), 0, 500) ?: null,
        ]);
    } catch (PDOException $ex) {
        // Duas pessoas clicaram no mesmo horário ao mesmo tempo: o índice único do banco segura
        if ($ex->getCode() === '23000') {
            throw new RuntimeException('Alguém acabou de reservar esse horário. Escolha outro.');
        }
        throw $ex;
    }
    return (int) db()->lastInsertId();
}

const SELECT_CONSULTA = '
    SELECT c.*, pu.nome AS profissional_nome, e.nome AS especialidade, p.endereco, p.cidade, p.uf,
           pa.nome AS paciente_nome, pa.telefone AS paciente_telefone, pa.email AS paciente_email,
           a.nota AS avaliacao_nota
    FROM consultas c
    JOIN usuarios pu ON pu.id = c.profissional_id
    JOIN profissionais p ON p.usuario_id = c.profissional_id
    JOIN especialidades e ON e.id = p.especialidade_id
    JOIN usuarios pa ON pa.id = c.paciente_id
    LEFT JOIN avaliacoes a ON a.consulta_id = c.id
';

function consulta(int $id): ?array
{
    return sql(SELECT_CONSULTA . ' WHERE c.id = ?', [$id])->fetch() ?: null;
}

/** Separa em próximas e anteriores. */
function consultas_do_paciente(int $pacienteId): array
{
    $todas = sql(SELECT_CONSULTA . ' WHERE c.paciente_id = ? ORDER BY c.inicio', [$pacienteId])->fetchAll();
    return separar_consultas($todas);
}

function consultas_do_profissional(int $profissionalId, ?string $de = null, ?string $ate = null): array
{
    $params = [$profissionalId];
    $periodo = '';
    if ($de) {
        $periodo .= ' AND c.inicio >= ?';
        $params[] = "$de 00:00:00";
    }
    if ($ate) {
        $periodo .= ' AND c.inicio <= ?';
        $params[] = "$ate 23:59:59";
    }
    return sql(SELECT_CONSULTA . " WHERE c.profissional_id = ? $periodo ORDER BY c.inicio", $params)->fetchAll();
}

function separar_consultas(array $consultas): array
{
    $agora = agora()->format('Y-m-d H:i:s');
    $proximas = $anteriores = [];
    foreach ($consultas as $c) {
        $passou = $c['fim'] < $agora || in_array($c['status'], ['cancelada', 'realizada'], true);
        if ($passou) {
            $anteriores[] = $c;
        } else {
            $proximas[] = $c;
        }
    }
    return ['proximas' => $proximas, 'anteriores' => array_reverse($anteriores)];
}

/** Muda a situação de uma consulta, conferindo quem pode fazer o quê. */
function mudar_status_consulta(int $consultaId, array $usuario, string $acao): string
{
    $c = consulta($consultaId);
    $ehProfissional = $c && $usuario['tipo'] === 'profissional' && (int) $c['profissional_id'] === (int) $usuario['id'];
    $ehPaciente = $c && $usuario['tipo'] === 'paciente' && (int) $c['paciente_id'] === (int) $usuario['id'];
    if (!$ehProfissional && !$ehPaciente) {
        throw new RuntimeException('Consulta não encontrada.');
    }
    $ativa = in_array($c['status'], ['agendada', 'confirmada'], true);

    if ($acao === 'cancelar' && $ativa) {
        sql("UPDATE consultas SET status = 'cancelada', cancelada_por = ? WHERE id = ?", [$usuario['tipo'], $consultaId]);
        return 'Consulta cancelada. O horário ficou livre de novo.';
    }
    if ($acao === 'confirmar' && $ehProfissional && $c['status'] === 'agendada') {
        sql("UPDATE consultas SET status = 'confirmada' WHERE id = ?", [$consultaId]);
        return 'Consulta confirmada.';
    }
    if ($acao === 'realizada' && $ehProfissional && $ativa && $c['inicio'] <= agora()->format('Y-m-d H:i:s')) {
        sql("UPDATE consultas SET status = 'realizada' WHERE id = ?", [$consultaId]);
        return 'Consulta marcada como realizada.';
    }
    throw new RuntimeException('Não é possível fazer isso com esta consulta.');
}

function avaliar_consulta(int $consultaId, int $pacienteId, int $nota, string $comentario): void
{
    $c = consulta($consultaId);
    if (!$c || (int) $c['paciente_id'] !== $pacienteId || $c['status'] !== 'realizada') {
        throw new RuntimeException('Só dá para avaliar consultas que já aconteceram.');
    }
    if ($c['avaliacao_nota'] !== null) {
        throw new RuntimeException('Você já avaliou esta consulta.');
    }
    if ($nota < 1 || $nota > 5) {
        throw new RuntimeException('Escolha uma nota de 1 a 5.');
    }
    sql('INSERT INTO avaliacoes (consulta_id, nota, comentario) VALUES (?, ?, ?)',
        [$consultaId, $nota, mb_substr(trim($comentario), 0, 600) ?: null]);
}

// ---------------------------------------------------------------------------
// Agenda do profissional
// ---------------------------------------------------------------------------

/** $janelas: [['dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fim' => '12:00'], ...] */
function salvar_disponibilidades(int $profissionalId, array $janelas, int $duracao): void
{
    if ($duracao < 10 || $duracao > 240) {
        throw new RuntimeException('A duração da consulta precisa ficar entre 10 e 240 minutos.');
    }
    foreach ($janelas as $j) {
        if (!preg_match('/^\d{2}:\d{2}$/', $j['hora_inicio']) || !preg_match('/^\d{2}:\d{2}$/', $j['hora_fim'])
            || $j['hora_inicio'] >= $j['hora_fim']) {
            throw new RuntimeException('Em ' . mb_strtolower(DIAS_SEMANA[$j['dia_semana']]) . ', o horário de início precisa ser antes do fim.');
        }
    }
    db()->beginTransaction();
    try {
        sql('DELETE FROM disponibilidades WHERE profissional_id = ?', [$profissionalId]);
        foreach ($janelas as $j) {
            sql('INSERT INTO disponibilidades (profissional_id, dia_semana, hora_inicio, hora_fim) VALUES (?, ?, ?, ?)',
                [$profissionalId, $j['dia_semana'], $j['hora_inicio'], $j['hora_fim']]);
        }
        sql('UPDATE profissionais SET duracao_min = ? WHERE usuario_id = ?', [$duracao, $profissionalId]);
        db()->commit();
    } catch (Throwable $ex) {
        db()->rollBack();
        throw $ex;
    }
}

// ---------------------------------------------------------------------------
// Mensagens
// ---------------------------------------------------------------------------

/** Paciente e profissional só conversam se já tiverem (ou tiveram) uma consulta juntos. */
function podem_conversar(int $a, int $b): bool
{
    return (bool) sql('SELECT 1 FROM consultas WHERE (paciente_id = ? AND profissional_id = ?)
                       OR (paciente_id = ? AND profissional_id = ?) LIMIT 1', [$a, $b, $b, $a])->fetch();
}

function conversas(int $usuarioId): array
{
    return sql('
        SELECT o.id, o.nome, o.tipo, ult.texto AS ultima, ult.criado_em AS quando,
               (SELECT COUNT(*) FROM mensagens n WHERE n.remetente_id = o.id AND n.destinatario_id = :eu1 AND n.lida = 0) AS nao_lidas
        FROM (
            SELECT IF(remetente_id = :eu2, destinatario_id, remetente_id) AS outro, MAX(id) AS ultima_id
            FROM mensagens WHERE remetente_id = :eu3 OR destinatario_id = :eu4
            GROUP BY outro
        ) c
        JOIN usuarios o ON o.id = c.outro
        JOIN mensagens ult ON ult.id = c.ultima_id
        ORDER BY ult.criado_em DESC
    ', ['eu1' => $usuarioId, 'eu2' => $usuarioId, 'eu3' => $usuarioId, 'eu4' => $usuarioId])->fetchAll();
}

/** Pessoas com quem dá para começar uma conversa (por causa de uma consulta). */
function contatos(array $usuario): array
{
    $campoEu = $usuario['tipo'] === 'paciente' ? 'paciente_id' : 'profissional_id';
    $campoOutro = $usuario['tipo'] === 'paciente' ? 'profissional_id' : 'paciente_id';
    return sql("SELECT DISTINCT u.id, u.nome FROM consultas c JOIN usuarios u ON u.id = c.$campoOutro
                WHERE c.$campoEu = ? ORDER BY u.nome", [$usuario['id']])->fetchAll();
}

function mensagens_entre(int $eu, int $outro): array
{
    sql('UPDATE mensagens SET lida = 1 WHERE remetente_id = ? AND destinatario_id = ?', [$outro, $eu]);
    return sql('SELECT * FROM mensagens WHERE (remetente_id = ? AND destinatario_id = ?)
                OR (remetente_id = ? AND destinatario_id = ?) ORDER BY criado_em, id', [$eu, $outro, $outro, $eu])->fetchAll();
}

function enviar_mensagem(int $de, int $para, string $texto): void
{
    $texto = trim($texto);
    if ($texto === '') {
        throw new RuntimeException('Escreva a mensagem antes de enviar.');
    }
    if (!podem_conversar($de, $para)) {
        throw new RuntimeException('Você só pode conversar com quem tem consulta com você.');
    }
    sql('INSERT INTO mensagens (remetente_id, destinatario_id, texto) VALUES (?, ?, ?)', [$de, $para, mb_substr($texto, 0, 2000)]);
}

function mensagens_nao_lidas(int $usuarioId): int
{
    return (int) sql('SELECT COUNT(*) FROM mensagens WHERE destinatario_id = ? AND lida = 0', [$usuarioId])->fetchColumn();
}
