<?php
// Páginas abertas: início, busca, perfil do profissional e agendamento.

function pagina_inicial(): void
{
    tela('publico/inicio', [
        'especialidades' => especialidades(),
        'cidades' => cidades(),
        'destaques' => array_slice(buscar_profissionais(), 0, 3),
    ]);
}

function pagina_busca(): void
{
    $filtros = [
        'especialidade' => (int) ($_GET['especialidade'] ?? 0) ?: null,
        'cidade' => trim((string) ($_GET['cidade'] ?? '')),
        'modalidade' => in_array($_GET['modalidade'] ?? '', ['presencial', 'online'], true) ? $_GET['modalidade'] : '',
        'nome' => trim((string) ($_GET['nome'] ?? '')),
    ];
    tela('publico/busca', [
        'titulo' => 'Encontrar profissional',
        'filtros' => $filtros,
        'especialidades' => especialidades(),
        'cidades' => cidades(),
        'profissionais' => buscar_profissionais($filtros),
    ]);
}

function pagina_profissional(int $id): void
{
    $prof = profissional($id);
    if (!$prof) {
        nao_encontrado();
    }
    tela('publico/profissional', [
        'titulo' => $prof['nome'],
        'prof' => $prof,
        'agenda' => agenda_livre($id, (int) $prof['duracao_min']),
        'avaliacoes' => avaliacoes_do_profissional($id),
        'disponibilidades' => disponibilidades($id),
        'escolha' => ['data' => (string) ($_GET['data'] ?? ''), 'hora' => (string) ($_GET['hora'] ?? '')],
    ]);
}

function acao_agendar(int $id): void
{
    $data = (string) ($_POST['data'] ?? '');
    $hora = (string) ($_POST['hora'] ?? '');
    if (!usuario()) {
        // Guarda o horário escolhido para voltar com ele marcado depois de entrar
        $volta = "/profissionais/$id?" . http_build_query(['data' => $data, 'hora' => $hora]) . '#agendar';
        aviso('Entre na sua conta (ou crie uma) para confirmar o agendamento.');
        redirecionar('/entrar?voltar=' . urlencode($volta));
    }
    $u = exigir_login('paciente');
    try {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) || !preg_match('/^\d{2}:\d{2}$/', $hora)) {
            throw new RuntimeException('Escolha um dia e um horário.');
        }
        $consultaId = agendar_consulta((int) $u['id'], $id, "$data $hora:00",
            (string) ($_POST['modalidade'] ?? ''), (string) ($_POST['motivo'] ?? ''));
    } catch (RuntimeException $ex) {
        aviso($ex->getMessage(), 'erro');
        redirecionar("/profissionais/$id");
    }
    $c = consulta($consultaId);
    aviso('Consulta agendada para ' . data_hora_extenso($c['inicio']) . '. O profissional vai confirmar em breve.');
    redirecionar('/minhas-consultas');
}
