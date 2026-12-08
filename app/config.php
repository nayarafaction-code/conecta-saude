<?php
// Configurações. Os valores padrão servem para o XAMPP (usuário root, sem senha).
// Para mudar sem mexer aqui, crie app/config.local.php retornando um array
// com as chaves que quer trocar (veja config.local.exemplo.php).

$config = [
    'db_host'    => '127.0.0.1',
    'db_porta'   => 3306,
    'db_nome'    => 'conecta_saude',
    'db_usuario' => 'root',
    'db_senha'   => '',
    'fuso'       => 'America/Sao_Paulo',
    'nome_site'  => 'Conecta Saúde',
    // Quantos dias à frente o paciente pode agendar
    'dias_agenda' => 14,
    // Antecedência mínima para agendar, em minutos
    'antecedencia_min' => 60,
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_merge($config, require $local);
}

date_default_timezone_set($config['fuso']);

return $config;
