<?php
// Cria o banco, as tabelas e (se quiser) os dados de demonstração.
//
// Uso:
//   php instalar.php           cria tudo com dados de demonstração
//   php instalar.php --vazio   cria só a estrutura, sem dados
//
// ATENÇÃO: apaga e recria as tabelas do banco configurado em app/config.php.

if (PHP_SAPI !== 'cli') {
    exit('Rode pelo terminal: php instalar.php');
}

$config = require __DIR__ . '/app/config.php';
$vazio = in_array('--vazio', $argv, true);

echo "Conectando ao MySQL em {$config['db_host']}:{$config['db_porta']} como '{$config['db_usuario']}'...\n";
try {
    $pdo = new PDO("mysql:host={$config['db_host']};port={$config['db_porta']};charset=utf8mb4",
        $config['db_usuario'], $config['db_senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $ex) {
    fwrite(STDERR, "\nNão consegui conectar ao MySQL.\n"
        . "- No XAMPP Control Panel, clique em Start na linha do MySQL.\n"
        . "- Se o seu MySQL tem senha, crie app/config.local.php (veja config.local.exemplo.php).\n\n"
        . "Detalhe: {$ex->getMessage()}\n");
    exit(1);
}

$nome = $config['db_nome'];
if (!preg_match('/^\w+$/', $nome)) {
    exit("Nome de banco inválido: $nome\n");
}
$pdo->exec("CREATE DATABASE IF NOT EXISTS `$nome` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$nome`");
$pdo->exec(file_get_contents(__DIR__ . '/database/schema.sql'));
echo "Banco '$nome' criado.\n";

if ($vazio) {
    $valores = array_map(fn($e) => '(' . $pdo->quote($e) . ')', require __DIR__ . '/database/especialidades.php');
    $pdo->exec('INSERT INTO especialidades (nome) VALUES ' . implode(', ', $valores));
    echo "Pronto, sem dados de demonstração.\n";
    exit;
}

require __DIR__ . '/database/demo.php';
$resumo = criar_demonstracao($pdo);
echo "Dados de demonstração criados: {$resumo}.\n\n";
echo "Contas para testar (senha de todas: demo1234):\n";
echo "  Paciente:      paciente@demo.com\n";
echo "  Profissional:  profissional@demo.com\n\n";
echo "Para abrir o site:  php -S localhost:8000 -t public\n";
