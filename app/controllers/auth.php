<?php
// Entrar, criar conta e sair.

function destino_depois_de_entrar(array $u): string
{
    $voltar = (string) ($_POST['voltar'] ?? $_GET['voltar'] ?? '');
    if ($voltar !== '' && str_starts_with($voltar, '/') && !str_starts_with($voltar, '//')) {
        return $voltar;
    }
    return $u['tipo'] === 'profissional' ? '/painel' : '/minhas-consultas';
}

function pagina_entrar(): void
{
    if (usuario()) {
        redirecionar(destino_depois_de_entrar(usuario()));
    }
    tela('auth/entrar', ['titulo' => 'Entrar', 'voltar' => (string) ($_GET['voltar'] ?? '')]);
}

function acao_entrar(): void
{
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $senha = (string) ($_POST['senha'] ?? '');
    $u = sql('SELECT id, senha_hash, tipo FROM usuarios WHERE email = ?', [$email])->fetch();

    if (!$u || !password_verify($senha, $u['senha_hash'])) {
        lembrar_formulario($_POST);
        aviso('E-mail ou senha não conferem.', 'erro');
        redirecionar('/entrar' . (!empty($_POST['voltar']) ? '?voltar=' . urlencode($_POST['voltar']) : ''));
    }
    entrar_como((int) $u['id']);
    redirecionar(destino_depois_de_entrar($u));
}

function pagina_cadastro(): void
{
    tela('auth/cadastro', [
        'titulo' => 'Criar conta',
        'especialidades' => especialidades(),
        'tipo' => ($_GET['tipo'] ?? '') === 'profissional' ? 'profissional' : antigo('tipo', 'paciente'),
    ]);
}

function acao_cadastro(): void
{
    $d = array_map(fn($v) => is_string($v) ? trim($v) : $v, $_POST);
    $tipo = ($d['tipo'] ?? '') === 'profissional' ? 'profissional' : 'paciente';
    $email = mb_strtolower($d['email'] ?? '');

    $erros = [];
    if (mb_strlen($d['nome'] ?? '') < 3) {
        $erros[] = 'Escreva seu nome completo.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'O e-mail não parece válido.';
    }
    if (strlen($d['senha'] ?? '') < 8) {
        $erros[] = 'A senha precisa ter pelo menos 8 caracteres.';
    }
    if (($d['senha'] ?? '') !== ($d['senha2'] ?? '')) {
        $erros[] = 'As duas senhas estão diferentes.';
    }
    if ($tipo === 'profissional') {
        if (empty($d['especialidade_id']) || empty($d['registro']) || empty($d['cidade'])
            || !preg_match('/^[A-Za-z]{2}$/', $d['uf'] ?? '')) {
            $erros[] = 'Preencha especialidade, registro profissional, cidade e UF.';
        }
    }
    if (!$erros && sql('SELECT 1 FROM usuarios WHERE email = ?', [$email])->fetch()) {
        $erros[] = 'Já existe uma conta com esse e-mail. Tente entrar.';
    }
    if ($erros) {
        lembrar_formulario($d);
        foreach ($erros as $erro) {
            aviso($erro, 'erro');
        }
        redirecionar('/cadastro');
    }

    db()->beginTransaction();
    try {
        sql('INSERT INTO usuarios (nome, email, senha_hash, tipo, telefone) VALUES (?, ?, ?, ?, ?)',
            [$d['nome'], $email, password_hash($d['senha'], PASSWORD_DEFAULT), $tipo, ($d['telefone'] ?? '') ?: null]);
        $id = (int) db()->lastInsertId();
        if ($tipo === 'profissional') {
            sql('INSERT INTO profissionais (usuario_id, especialidade_id, registro, cidade, uf, atende_presencial, atende_online)
                 VALUES (?, ?, ?, ?, ?, 1, ?)',
                [$id, (int) $d['especialidade_id'], $d['registro'], $d['cidade'], mb_strtoupper($d['uf']),
                 empty($d['atende_online']) ? 0 : 1]);
        }
        db()->commit();
    } catch (Throwable $ex) {
        db()->rollBack();
        throw $ex;
    }

    entrar_como($id);
    if ($tipo === 'profissional') {
        aviso('Conta criada! Agora escolha os dias e horários em que você atende.');
        redirecionar('/painel/agenda');
    }
    aviso('Conta criada! Agora é só escolher um profissional e agendar.');
    redirecionar('/profissionais');
}

function acao_sair(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    aviso('Você saiu da sua conta.');
    redirecionar('/');
}
