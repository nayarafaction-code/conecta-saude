<?php
// Peças usadas em todo o sistema: banco, sessão, segurança, telas e respostas.

$CONFIG = require __DIR__ . '/config.php';
require __DIR__ . '/agenda.php';

function config(string $chave)
{
    global $CONFIG;
    return $CONFIG[$chave] ?? null;
}

// ---------------------------------------------------------------------------
// Banco de dados (PDO)
// ---------------------------------------------------------------------------

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            config('db_host'), config('db_porta'), config('db_nome'));
        $pdo = new PDO($dsn, config('db_usuario'), config('db_senha'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '" . (new DateTimeImmutable())->format('P') . "'");
    }
    return $pdo;
}

/** Executa uma consulta com parâmetros (sempre preparada: protege contra SQL injection). */
function sql(string $consulta, array $params = []): PDOStatement
{
    $stmt = db()->prepare($consulta);
    $stmt->execute($params);
    return $stmt;
}

function agora(): DateTimeImmutable
{
    return new DateTimeImmutable();
}

// ---------------------------------------------------------------------------
// Sessão e usuário logado
// ---------------------------------------------------------------------------

function iniciar_sessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']),
    ]);
    session_name('conecta_saude');
    session_start();
}

function usuario(): ?array
{
    static $cache = false;
    if ($cache === false) {
        $cache = null;
        if (!empty($_SESSION['usuario_id'])) {
            $cache = sql('SELECT id, nome, email, tipo, telefone FROM usuarios WHERE id = ?',
                [$_SESSION['usuario_id']])->fetch() ?: null;
        }
    }
    return $cache;
}

function entrar_como(int $id): void
{
    session_regenerate_id(true); // evita roubo de sessão
    $_SESSION['usuario_id'] = $id;
}

function exigir_login(?string $tipo = null): array
{
    $u = usuario();
    if (!$u) {
        aviso('Entre na sua conta para continuar.');
        redirecionar('/entrar?voltar=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
    }
    if ($tipo && $u['tipo'] !== $tipo) {
        aviso($tipo === 'profissional' ? 'Essa área é para profissionais.' : 'Essa área é para pacientes.', 'erro');
        redirecionar('/');
    }
    return $u;
}

// ---------------------------------------------------------------------------
// Segurança
// ---------------------------------------------------------------------------

/** Escapa texto para HTML (protege contra XSS). Use em tudo que vem do usuário. */
function e($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Campo escondido que todo formulário POST precisa ter. */
function csrf_campo(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verificar(): void
{
    $enviado = $_POST['_csrf'] ?? '';
    if (!is_string($enviado) || !hash_equals(csrf_token(), $enviado)) {
        http_response_code(419);
        aviso('O formulário expirou. Tente de novo.', 'erro');
        redirecionar($_SERVER['HTTP_REFERER'] ?? '/');
    }
}

// ---------------------------------------------------------------------------
// Respostas
// ---------------------------------------------------------------------------

function redirecionar(string $para): void
{
    // Só redireciona para dentro do próprio site
    if (!str_starts_with($para, '/') || str_starts_with($para, '//')) {
        $caminho = parse_url($para, PHP_URL_PATH);
        $para = is_string($caminho) && str_starts_with($caminho, '/') ? $caminho : '/';
    }
    header('Location: ' . $para, true, 303);
    exit;
}

/** Mensagem para mostrar na próxima página ("Consulta agendada!"). */
function aviso(string $texto, string $tipo = 'ok'): void
{
    $_SESSION['avisos'][] = ['texto' => $texto, 'tipo' => $tipo];
}

function pegar_avisos(): array
{
    $avisos = $_SESSION['avisos'] ?? [];
    unset($_SESSION['avisos']);
    return $avisos;
}

/** Guarda o que foi digitado para preencher o formulário de novo depois de um erro. */
function lembrar_formulario(array $dados): void
{
    unset($dados['_csrf'], $dados['senha'], $dados['senha2']);
    $_SESSION['antigo'] = $dados;
}

function antigo(string $campo, $padrao = '')
{
    return $_SESSION['antigo_atual'][$campo] ?? $padrao;
}

/** Desenha uma tela dentro do layout. */
function tela(string $nome, array $dados = [], int $status = 200): void
{
    http_response_code($status);
    $_SESSION['antigo_atual'] = $_SESSION['antigo'] ?? [];
    unset($_SESSION['antigo']);
    extract($dados);
    ob_start();
    require __DIR__ . "/views/{$nome}.php";
    $conteudo = ob_get_clean();
    $titulo = $dados['titulo'] ?? null;
    require __DIR__ . '/views/layout.php';
    exit;
}

function json($dados, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

function nao_encontrado(): void
{
    tela('publico/nao_encontrado', ['titulo' => 'Página não encontrada'], 404);
}

// ---------------------------------------------------------------------------
// Formatação
// ---------------------------------------------------------------------------

function dinheiro($valor): string
{
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

/** Aceita "1.250,50", "1250,50" e "1250.50". */
function numero_br(string $texto): float
{
    $texto = trim($texto);
    if (str_contains($texto, ',')) {
        $texto = str_replace(['.', ','], ['', '.'], $texto);
    }
    return (float) $texto;
}

function iniciais(string $nome): string
{
    $partes = array_values(array_filter(preg_split('/\s+/', trim($nome)), fn($p) => mb_strlen($p) > 2));
    if (!$partes) {
        return mb_strtoupper(mb_substr($nome, 0, 1));
    }
    $primeira = $partes[0];
    $ultima = count($partes) > 1 ? end($partes) : '';
    return mb_strtoupper(mb_substr($primeira, 0, 1) . mb_substr($ultima, 0, 1));
}

/** Tira "Dr." e "Dra." para as iniciais do avatar ficarem certas. */
function nome_sem_titulo(string $nome): string
{
    return preg_replace('/^(dra?\.?|dr\.)\s+/iu', '', $nome);
}

const ROTULO_STATUS = [
    'agendada' => 'Aguardando confirmação',
    'confirmada' => 'Confirmada',
    'cancelada' => 'Cancelada',
    'realizada' => 'Realizada',
];
