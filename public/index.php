<?php
// Porta de entrada: toda requisição passa por aqui e é enviada para a função certa.

// Com o servidor embutido do PHP (php -S), arquivos que existem (CSS, fontes) são servidos direto
if (PHP_SAPI === 'cli-server') {
    $arquivo = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($arquivo)) {
        return false;
    }
}

require __DIR__ . '/../app/nucleo.php';
require __DIR__ . '/../app/dados.php';
foreach (glob(__DIR__ . '/../app/controllers/*.php') as $controller) {
    require $controller;
}

// método, caminho (com {id} para números), função, só para quem
$ROTAS = [
    ['GET',  '/',                                 'pagina_inicial'],
    ['GET',  '/profissionais',                    'pagina_busca'],
    ['GET',  '/profissionais/{id}',               'pagina_profissional'],
    ['POST', '/profissionais/{id}/agendar',       'acao_agendar'],

    ['GET',  '/entrar',                           'pagina_entrar'],
    ['POST', '/entrar',                           'acao_entrar'],
    ['GET',  '/cadastro',                         'pagina_cadastro'],
    ['POST', '/cadastro',                         'acao_cadastro'],
    ['POST', '/sair',                             'acao_sair'],

    ['GET',  '/minhas-consultas',                 'pagina_minhas_consultas'],
    ['POST', '/consultas/{id}/status',            'acao_status_consulta'],
    ['POST', '/consultas/{id}/avaliar',           'acao_avaliar'],

    ['GET',  '/painel',                           'pagina_painel'],
    ['GET',  '/painel/agenda',                    'pagina_agenda'],
    ['POST', '/painel/agenda',                    'acao_salvar_agenda'],
    ['GET',  '/painel/perfil',                    'pagina_perfil'],
    ['POST', '/painel/perfil',                    'acao_salvar_perfil'],

    ['GET',  '/mensagens',                        'pagina_mensagens'],
    ['GET',  '/mensagens/{id}',                   'pagina_conversa'],
    ['POST', '/mensagens/{id}',                   'acao_enviar_mensagem'],

    ['GET',  '/api',                              'api_indice'],
    ['GET',  '/api/especialidades',               'api_especialidades'],
    ['GET',  '/api/profissionais',                'api_profissionais'],
    ['GET',  '/api/profissionais/{id}',           'api_profissional'],
    ['GET',  '/api/profissionais/{id}/horarios',  'api_horarios'],
];

$metodo = $_SERVER['REQUEST_METHOD'];
$caminho = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';
$ehApi = str_starts_with($caminho, '/api');

if (!$ehApi) {
    iniciar_sessao();
}

try {
    foreach ($ROTAS as [$m, $padrao, $funcao]) {
        $regex = '#^' . str_replace('{id}', '(\d+)', $padrao) . '$#';
        if ($m === $metodo && preg_match($regex, $caminho, $partes)) {
            if ($metodo === 'POST') {
                csrf_verificar();
            }
            $funcao(...array_map('intval', array_slice($partes, 1)));
            exit;
        }
    }
    $ehApi ? json(['erro' => 'Endereço não encontrado.'], 404) : nao_encontrado();
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $mensagem = 'Não foi possível acessar o banco de dados. Confira se o MySQL está ligado no XAMPP '
        . 'e se você rodou "php instalar.php".';
    if ($ehApi) {
        json(['erro' => $mensagem], 500);
    }
    http_response_code(500);
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Erro</title>'
        . '<p style="font-family:sans-serif;max-width:40em;margin:4em auto;line-height:1.5">' . e($mensagem) . '</p>';
}
