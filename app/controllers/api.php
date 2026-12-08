<?php
// API pública em JSON (somente leitura), para apps e outros sistemas.

function api_publico(array $p): array
{
    return [
        'id' => (int) $p['id'],
        'nome' => $p['nome'],
        'especialidade' => $p['especialidade'],
        'registro' => $p['registro'],
        'cidade' => $p['cidade'],
        'uf' => $p['uf'],
        'valor_consulta' => (float) $p['valor_consulta'],
        'duracao_min' => (int) $p['duracao_min'],
        'atende_presencial' => (bool) $p['atende_presencial'],
        'atende_online' => (bool) $p['atende_online'],
        'nota_media' => $p['nota_media'] !== null ? (float) $p['nota_media'] : null,
        'avaliacoes' => (int) $p['avaliacoes'],
        'proximo_horario' => $p['proximo_horario'] ?? null,
        'url' => '/profissionais/' . $p['id'],
    ];
}

function api_indice(): void
{
    json([
        'nome' => config('nome_site') . ' API',
        'rotas' => [
            'GET /api/especialidades' => 'Especialidades e quantos profissionais cada uma tem',
            'GET /api/profissionais?especialidade=&cidade=&modalidade=&nome=' => 'Busca de profissionais',
            'GET /api/profissionais/{id}' => 'Dados de um profissional, com horários de atendimento',
            'GET /api/profissionais/{id}/horarios?data=AAAA-MM-DD' => 'Horários livres (de um dia ou dos próximos dias)',
        ],
    ]);
}

function api_especialidades(): void
{
    json(array_map(fn($e) => ['id' => (int) $e['id'], 'nome' => $e['nome'],
        'profissionais' => (int) $e['profissionais']], especialidades()));
}

function api_profissionais(): void
{
    $lista = buscar_profissionais([
        'especialidade' => (int) ($_GET['especialidade'] ?? 0) ?: null,
        'cidade' => trim((string) ($_GET['cidade'] ?? '')),
        'modalidade' => (string) ($_GET['modalidade'] ?? ''),
        'nome' => trim((string) ($_GET['nome'] ?? '')),
    ]);
    json(['total' => count($lista), 'profissionais' => array_map('api_publico', $lista)]);
}

function api_profissional(int $id): void
{
    $p = profissional($id);
    if (!$p) {
        json(['erro' => 'Profissional não encontrado.'], 404);
    }
    $p['proximo_horario'] = proximo_horario($id, (int) $p['duracao_min']);
    $dados = api_publico($p);
    $dados['bio'] = $p['bio'];
    $dados['atendimento'] = array_map(fn($d) => [
        'dia' => DIAS_SEMANA[(int) $d['dia_semana']],
        'inicio' => substr($d['hora_inicio'], 0, 5),
        'fim' => substr($d['hora_fim'], 0, 5),
    ], disponibilidades($id));
    json($dados);
}

function api_horarios(int $id): void
{
    $p = profissional($id);
    if (!$p) {
        json(['erro' => 'Profissional não encontrado.'], 404);
    }
    $agenda = agenda_livre($id, (int) $p['duracao_min']);
    $data = (string) ($_GET['data'] ?? '');
    if ($data !== '') {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            json(['erro' => 'Use a data no formato AAAA-MM-DD.'], 422);
        }
        $agenda = array_values(array_filter($agenda, fn($d) => $d['data'] === $data));
    }
    json(['profissional_id' => $id, 'duracao_min' => (int) $p['duracao_min'], 'dias' => $agenda]);
}
