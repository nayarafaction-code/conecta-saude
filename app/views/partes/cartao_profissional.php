<?php /** @var array $p */ ?>
<article class="cartao-prof">
  <div class="cartao-prof-topo">
    <span class="avatar" aria-hidden="true"><?= e(iniciais(nome_sem_titulo($p['nome']))) ?></span>
    <div>
      <h3><a href="/profissionais/<?= (int) $p['id'] ?>"><?= e($p['nome']) ?></a></h3>
      <p class="especialidade"><?= e($p['especialidade']) ?> · <?= e($p['registro']) ?></p>
      <?php require __DIR__ . '/nota.php'; ?>
    </div>
  </div>

  <ul class="fatos">
    <li><?= e($p['cidade']) ?>/<?= e($p['uf']) ?></li>
    <li>
      <?= $p['atende_presencial'] && $p['atende_online'] ? 'Presencial e online' : ($p['atende_online'] ? 'Só online' : 'Presencial') ?>
    </li>
    <li><?= dinheiro($p['valor_consulta']) ?> · <?= (int) $p['duracao_min'] ?> min</li>
  </ul>

  <div class="cartao-prof-pe">
    <?php if (!empty($p['proximo_horario'])): ?>
      <p class="proximo">
        <span class="proximo-rotulo">Próximo horário</span>
        <span class="proximo-valor"><?= e(data_curta($p['proximo_horario'])) ?>, <?= e(substr($p['proximo_horario'], 11, 5)) ?></span>
      </p>
      <a class="botao" href="/profissionais/<?= (int) $p['id'] ?>#agendar">Ver horários</a>
    <?php else: ?>
      <p class="proximo proximo-sem">Sem horários livres nos próximos dias</p>
      <a class="botao botao-secundario" href="/profissionais/<?= (int) $p['id'] ?>">Ver perfil</a>
    <?php endif; ?>
  </div>
</article>
