<?php
/** @var array $prof @var array $dias @var array $pendentes @var bool $sem_agenda @var array $hoje @var ?string $proximo */
$visao = 'profissional';
$voltar = '/painel';
$totalSemana = array_sum(array_map(fn($l) => count(array_filter($l, fn($c) => $c['status'] !== 'cancelada')), $dias));
?>
<div class="pagina">
  <div class="pagina-topo">
    <div>
      <p class="saudacao">Olá, <?= e(explode(' ', nome_sem_titulo($prof['nome']))[0]) ?></p>
      <h1 class="titulo-pagina">Suas consultas</h1>
    </div>
    <a class="botao botao-secundario" href="/profissionais/<?= (int) $prof['id'] ?>">Ver meu perfil público</a>
  </div>

  <?php if ($sem_agenda): ?>
    <div class="alerta-caixa">
      <p><strong>Seus pacientes ainda não conseguem agendar.</strong> Escolha os dias e horários em que você atende.</p>
      <a class="botao" href="/painel/agenda">Definir meus horários</a>
    </div>
  <?php endif; ?>

  <dl class="numeros">
    <div><dt>Hoje</dt><dd><?= count($hoje) ?></dd></div>
    <div><dt>Próximos 7 dias</dt><dd><?= $totalSemana ?></dd></div>
    <div class="<?= $pendentes ? 'numero-alerta' : '' ?>"><dt>Para confirmar</dt><dd><?= count($pendentes) ?></dd></div>
    <div><dt>Próximo horário livre</dt><dd class="numero-texto"><?= $proximo ? e(data_curta($proximo)) . ', ' . e(substr($proximo, 11, 5)) : 'Nenhum' ?></dd></div>
  </dl>

  <?php if ($pendentes): ?>
    <section class="bloco">
      <h2 class="subtitulo">Aguardando sua confirmação</h2>
      <div class="lista-consultas">
        <?php foreach ($pendentes as $c): ?>
          <?php require __DIR__ . '/../partes/consulta.php'; ?>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <section class="bloco">
    <h2 class="subtitulo">Próximos 7 dias</h2>
    <div class="semana">
      <?php foreach ($dias as $data => $lista): $lista = array_values(array_filter($lista, fn($c) => $c['status'] !== 'cancelada')); ?>
        <div class="semana-dia<?= $data === agora()->format('Y-m-d') ? ' semana-hoje' : '' ?>">
          <h3><?= $data === agora()->format('Y-m-d') ? 'Hoje' : e(ucfirst(data_curta($data))) ?></h3>
          <?php if ($lista): ?>
            <ul>
              <?php foreach ($lista as $c): ?>
                <li class="semana-item status-borda-<?= e($c['status']) ?>">
                  <span class="semana-hora"><?= e(substr($c['inicio'], 11, 5)) ?></span>
                  <span class="semana-nome"><?= e($c['paciente_nome']) ?></span>
                  <span class="semana-info"><?= $c['modalidade'] === 'online' ? 'Online' : 'Presencial' ?> · <?= e(ROTULO_STATUS[$c['status']]) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p class="semana-vazio">Livre</p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if ($hoje): ?>
    <section class="bloco">
      <h2 class="subtitulo">Consultas de hoje</h2>
      <div class="lista-consultas">
        <?php foreach ($hoje as $c): ?>
          <?php require __DIR__ . '/../partes/consulta.php'; ?>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</div>
