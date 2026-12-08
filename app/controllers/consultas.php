<?php
// Consultas do paciente e ações sobre uma consulta (cancelar, confirmar, avaliar).

function pagina_minhas_consultas(): void
{
    $u = exigir_login('paciente');
    tela('paciente/consultas', [
        'titulo' => 'Minhas consultas',
        'consultas' => consultas_do_paciente((int) $u['id']),
    ]);
}

function acao_status_consulta(int $id): void
{
    $u = exigir_login();
    try {
        aviso(mudar_status_consulta($id, $u, (string) ($_POST['acao'] ?? '')));
    } catch (RuntimeException $ex) {
        aviso($ex->getMessage(), 'erro');
    }
    redirecionar($u['tipo'] === 'profissional' ? ($_POST['voltar'] ?? '/painel') : '/minhas-consultas');
}

function acao_avaliar(int $id): void
{
    $u = exigir_login('paciente');
    try {
        avaliar_consulta($id, (int) $u['id'], (int) ($_POST['nota'] ?? 0), (string) ($_POST['comentario'] ?? ''));
        aviso('Obrigado pela avaliação! Ela ajuda outros pacientes.');
    } catch (RuntimeException $ex) {
        aviso($ex->getMessage(), 'erro');
    }
    redirecionar('/minhas-consultas');
}
