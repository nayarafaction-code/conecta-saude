<?php
// Dados fictícios para demonstração. Nomes, registros e telefones são inventados.

function criar_demonstracao(PDO $pdo): string
{
    mt_srand(7);
    $senha = password_hash('demo1234', PASSWORD_DEFAULT);
    $ins = fn(string $sql, array $p) => $pdo->prepare($sql)->execute($p);

    // Especialidades
    $esp = [];
    foreach (require __DIR__ . '/especialidades.php' as $nome) {
        $ins('INSERT INTO especialidades (nome) VALUES (?)', [$nome]);
        $esp[$nome] = (int) $pdo->lastInsertId();
    }

    // Profissionais: nome, e-mail, especialidade, registro, cidade, UF, valor, duração, presencial, online, bio, horários
    $manhaTarde = [[1, '08:00', '12:00'], [1, '14:00', '18:00'], [3, '08:00', '12:00'], [3, '14:00', '18:00'], [5, '08:00', '12:00']];
    $tardes = [[2, '13:00', '19:00'], [4, '13:00', '19:00'], [6, '08:00', '12:00']];
    $diaTodo = [[1, '09:00', '17:00'], [2, '09:00', '17:00'], [3, '09:00', '17:00'], [4, '09:00', '17:00'], [5, '09:00', '15:00']];
    $noites = [[1, '18:00', '21:00'], [2, '18:00', '21:00'], [3, '18:00', '21:00'], [4, '18:00', '21:00']];

    $profissionais = [
        ['Dra. Helena Duarte', 'profissional@demo.com', 'Clínica geral', 'CRM-SP 123456', 'Campinas', 'SP', 220, 30, 1, 1,
         'Clínica geral com foco em prevenção e acompanhamento de doenças crônicas. Atendo adultos e idosos, com consulta sem pressa e explicação clara de cada exame.', $manhaTarde],
        ['Dr. Rafael Moura', 'rafael@demo.com', 'Cardiologia', 'CRM-SP 234567', 'Campinas', 'SP', 380, 40, 1, 0,
         'Cardiologista. Check-up cardiológico, hipertensão, arritmias e liberação para atividade física.', $tardes],
        ['Marina Costa', 'marina@demo.com', 'Psicologia', 'CRP 06/112233', 'São Paulo', 'SP', 180, 50, 1, 1,
         'Psicóloga clínica com abordagem cognitivo-comportamental. Ansiedade, estresse no trabalho e orientação de carreira. Atendimento online para todo o Brasil.', $noites],
        ['Lucas Albuquerque', 'lucas@demo.com', 'Nutrição', 'CRN-3 44556', 'Valinhos', 'SP', 160, 45, 1, 1,
         'Nutricionista esportivo e clínico. Planos alimentares possíveis de seguir, sem dietas da moda.', $diaTodo],
        ['Dra. Beatriz Ramos', 'beatriz@demo.com', 'Pediatria', 'CRM-SP 345678', 'Jundiaí', 'SP', 260, 30, 1, 0,
         'Pediatra. Puericultura, vacinação e acompanhamento do crescimento do nascimento à adolescência.', $manhaTarde],
        ['Thiago Nunes', 'thiago@demo.com', 'Fisioterapia', 'CREFITO-3 98765-F', 'Campinas', 'SP', 140, 50, 1, 0,
         'Fisioterapeuta ortopédico. Dores na coluna, reabilitação pós-cirúrgica e lesões do esporte.', $diaTodo],
        ['Dra. Camila Torres', 'camila@demo.com', 'Dermatologia', 'CRM-SP 456789', 'São Paulo', 'SP', 340, 30, 1, 1,
         'Dermatologista. Acne, manchas, queda de cabelo e acompanhamento de pintas.', $tardes],
        ['Dr. André Lima', 'andre@demo.com', 'Odontologia', 'CRO-SP 77889', 'Sumaré', 'SP', 150, 60, 1, 0,
         'Cirurgião-dentista. Limpeza, restaurações e clareamento.', $manhaTarde],
        ['Juliana Prado', 'juliana@demo.com', 'Fonoaudiologia', 'CRFa 2-15151', 'Campinas', 'SP', 150, 45, 1, 1,
         'Fonoaudióloga. Atraso de fala na infância, voz e disfagia.', $tardes],
        ['Dr. Felipe Andrade', 'felipe@demo.com', 'Psiquiatria', 'CRM-SP 567890', 'São Paulo', 'SP', 420, 50, 0, 1,
         'Psiquiatra. Depressão, ansiedade e TDAH em adultos. Atendimento apenas online.', $noites],
    ];

    $ids = [];
    foreach ($profissionais as [$nome, $email, $especialidade, $registro, $cidade, $uf, $valor, $duracao, $pres, $online, $bio, $horarios]) {
        $ins('INSERT INTO usuarios (nome, email, senha_hash, tipo, telefone) VALUES (?, ?, ?, ?, ?)',
            [$nome, $email, $senha, 'profissional', '(19) 9' . mt_rand(1000, 9999) . '-' . mt_rand(1000, 9999)]);
        $id = (int) $pdo->lastInsertId();
        $ins('INSERT INTO profissionais (usuario_id, especialidade_id, registro, cidade, uf, endereco, bio, valor_consulta,
              duracao_min, atende_presencial, atende_online) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$id, $esp[$especialidade], $registro, $cidade, $uf,
             $pres ? 'Rua das Flores, ' . mt_rand(10, 999) . ' - sala ' . mt_rand(1, 30) : null,
             $bio, $valor, $duracao, $pres, $online]);
        foreach ($horarios as [$dia, $inicio, $fim]) {
            $ins('INSERT INTO disponibilidades (profissional_id, dia_semana, hora_inicio, hora_fim) VALUES (?, ?, ?, ?)',
                [$id, $dia, $inicio, $fim]);
        }
        $ids[] = ['id' => $id, 'duracao' => $duracao, 'horarios' => $horarios, 'online' => $online, 'pres' => $pres];
    }

    // Pacientes
    $pacientes = [];
    foreach ([['Ana Souza', 'paciente@demo.com'], ['Bruno Oliveira', 'bruno@demo.com'], ['Carla Mendes', 'carla@demo.com'],
              ['Diego Ferreira', 'diego@demo.com'], ['Elisa Martins', 'elisa@demo.com'], ['Fábio Rocha', 'fabio@demo.com']] as [$nome, $email]) {
        $ins('INSERT INTO usuarios (nome, email, senha_hash, tipo, telefone) VALUES (?, ?, ?, ?, ?)',
            [$nome, $email, $senha, 'paciente', '(19) 9' . mt_rand(1000, 9999) . '-' . mt_rand(1000, 9999)]);
        $pacientes[] = (int) $pdo->lastInsertId();
    }

    // Consultas: passadas (realizadas, algumas avaliadas) e futuras (agendadas e confirmadas)
    $comentarios = [
        5 => ['Atendimento excelente, explicou tudo com calma.', 'Muito atenciosa, recomendo.', 'Pontual e cuidadoso.', null],
        4 => ['Ótima consulta, só atrasou um pouco.', 'Gostei bastante.', null],
        3 => ['Bom atendimento, mas a consulta foi rápida.'],
    ];
    $motivos = ['Consulta de rotina', 'Retorno com exames', 'Dor que não passa há duas semanas', 'Primeira consulta', null];
    $hoje = new DateTimeImmutable('today');
    $consultas = 0;
    $usado = [];

    $marcar = function (array $prof, int $paciente, DateTimeImmutable $dia, string $status) use ($pdo, $ins, &$usado, &$consultas, $motivos) {
        $janelas = array_values(array_filter($prof['horarios'], fn($h) => $h[0] === (int) $dia->format('w')));
        if (!$janelas) {
            return null;
        }
        [, $ini, $fim] = $janelas[mt_rand(0, count($janelas) - 1)];
        $inicio = new DateTimeImmutable($dia->format('Y-m-d') . " $ini");
        $vagas = intdiv((int) ((strtotime($fim) - strtotime($ini)) / 60), $prof['duracao']);
        $inicio = $inicio->modify('+' . ($prof['duracao'] * mt_rand(0, max(0, $vagas - 1))) . ' minutes');
        $chave = $prof['id'] . $inicio->format('YmdHi');
        if (isset($usado[$chave])) {
            return null;
        }
        $usado[$chave] = true;
        $modalidade = $prof['pres'] && (!$prof['online'] || mt_rand(0, 1)) ? 'presencial' : 'online';
        $ins('INSERT INTO consultas (profissional_id, paciente_id, inicio, fim, modalidade, status, motivo, criado_em)
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [
            $prof['id'], $paciente, $inicio->format('Y-m-d H:i:s'),
            $inicio->modify("+{$prof['duracao']} minutes")->format('Y-m-d H:i:s'),
            $modalidade, $status, $motivos[mt_rand(0, count($motivos) - 1)],
            $inicio->modify('-' . mt_rand(2, 10) . ' days')->format('Y-m-d H:i:s'),
        ]);
        $consultas++;
        return (int) $pdo->lastInsertId();
    };

    foreach ($ids as $prof) {
        // Passado: 60 dias para trás
        for ($i = 0; $i < 9; $i++) {
            $dia = $hoje->modify('-' . mt_rand(3, 60) . ' days');
            $status = mt_rand(1, 10) <= 8 ? 'realizada' : 'cancelada';
            $cid = $marcar($prof, $pacientes[mt_rand(0, count($pacientes) - 1)], $dia, $status);
            if ($cid && $status === 'realizada' && mt_rand(1, 10) <= 7) {
                $nota = [5, 5, 5, 4, 4, 3][mt_rand(0, 5)];
                $lista = $comentarios[$nota];
                $ins('INSERT INTO avaliacoes (consulta_id, nota, comentario, criado_em) VALUES (?, ?, ?, ?)',
                    [$cid, $nota, $lista[mt_rand(0, count($lista) - 1)], $dia->modify('+1 day')->format('Y-m-d 12:00:00')]);
            }
        }
        // Futuro: próximos 10 dias
        for ($i = 0; $i < 6; $i++) {
            $dia = $hoje->modify('+' . mt_rand(1, 10) . ' days');
            $marcar($prof, $pacientes[mt_rand(0, count($pacientes) - 1)], $dia, mt_rand(0, 1) ? 'confirmada' : 'agendada');
        }
    }

    // A paciente de demonstração com a profissional de demonstração: passado, futuro e conversa
    $helena = $ids[0];
    $ana = $pacientes[0];
    for ($d = 1; $d <= 14; $d++) {
        $dia = $hoje->modify("+$d days");
        if ($marcar($helena, $ana, $dia, 'confirmada')) break;
    }
    for ($d = 5; $d <= 40; $d++) {
        $dia = $hoje->modify("-$d days");
        if ($marcar($helena, $ana, $dia, 'realizada')) break;
    }
    // Pedidos de consulta esperando a confirmação da profissional de demonstração
    $pendentes = 0;
    for ($d = 1; $d <= 7 && $pendentes < 3; $d++) {
        if ($marcar($helena, $pacientes[2 + $pendentes], $hoje->modify("+$d days"), 'agendada')) {
            $pendentes++;
        }
    }

    // Algumas avaliações garantidas para o perfil de demonstração
    $notas = [[5, 'Atendimento excelente, explicou tudo com calma.'], [5, 'Pontual e muito atenciosa.'], [4, 'Gostei bastante, recomendo.']];
    $n = 0;
    for ($d = 6; $d <= 60 && $n < count($notas); $d++) {
        $cid = $marcar($helena, $pacientes[1 + $n], $hoje->modify("-$d days"), 'realizada');
        if ($cid) {
            $ins('INSERT INTO avaliacoes (consulta_id, nota, comentario, criado_em) VALUES (?, ?, ?, ?)',
                [$cid, $notas[$n][0], $notas[$n][1], $hoje->modify('-' . ($d - 1) . ' days')->format('Y-m-d 12:00:00')]);
            $n++;
        }
    }

    $conversa = [
        [$ana, $helena['id'], 'Olá, doutora! Preciso levar os exames de sangue na consulta?', 50],
        [$helena['id'], $ana, 'Olá, Ana! Sim, traga os exames dos últimos 6 meses, se tiver.', 45],
        [$ana, $helena['id'], 'Combinado, obrigada!', 44],
    ];
    foreach ($conversa as [$de, $para, $texto, $horasAtras]) {
        $ins('INSERT INTO mensagens (remetente_id, destinatario_id, texto, lida, criado_em) VALUES (?, ?, ?, 1, ?)',
            [$de, $para, $texto, (new DateTimeImmutable("-$horasAtras hours"))->format('Y-m-d H:i:s')]);
    }

    return count($profissionais) . ' profissionais, ' . count($pacientes) . " pacientes, $consultas consultas";
}
