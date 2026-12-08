<?php
// Mensagens entre paciente e profissional.

function pagina_mensagens(): void
{
    $u = exigir_login();
    tela('mensagens/lista', [
        'titulo' => 'Mensagens',
        'conversas' => conversas((int) $u['id']),
        'contatos' => contatos($u),
    ]);
}

function pagina_conversa(int $outroId): void
{
    $u = exigir_login();
    $outro = sql('SELECT id, nome, tipo FROM usuarios WHERE id = ?', [$outroId])->fetch();
    if (!$outro || !podem_conversar((int) $u['id'], $outroId)) {
        aviso('Você só pode conversar com quem tem consulta com você.', 'erro');
        redirecionar('/mensagens');
    }
    tela('mensagens/conversa', [
        'titulo' => 'Conversa com ' . $outro['nome'],
        'outro' => $outro,
        'mensagens' => mensagens_entre((int) $u['id'], $outroId),
        'conversas' => conversas((int) $u['id']),
    ]);
}

function acao_enviar_mensagem(int $outroId): void
{
    $u = exigir_login();
    try {
        enviar_mensagem((int) $u['id'], $outroId, (string) ($_POST['texto'] ?? ''));
    } catch (RuntimeException $ex) {
        aviso($ex->getMessage(), 'erro');
    }
    redirecionar("/mensagens/$outroId#fim");
}
