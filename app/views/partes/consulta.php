<?php
/** @var array $c  consulta  @var string $visao 'paciente' | 'profissional'  @var string $voltar */
$ativa = in_array($c['status'], ['agendada', 'confirmada'], true);
$jaComecou = $c['inicio'] <= agora()->format('Y-m-d H:i:s');
$outroNome = $visao === 'paciente' ? $c['profissional_nome'] : $c['paciente_nome'];
$outroId = $visao === 'paciente' ? $c['profissional_id'] : $c['paciente_id'];
?>
<article class="consulta consulta-<?= e($c['status']) ?>">
  <div class="consulta-quando">
    <span class="consulta-dia"><?= e(date('d', strtotime($c['inicio']))) ?></span>
    <span class="consulta-mes"><?= e(MESES[(int) date('n', strtotime($c['inicio'])) - 1]) ?></span>
    <span class="consulta-hora"><?= e(substr($c['inicio'], 11, 5)) ?></span>
  </div>

  <div class="consulta-corpo">
    <p class="consulta-status status-<?= e($c['status']) ?>"><?= e(ROTULO_STATUS[$c['status']]) ?>
      <?php if ($c['status'] === 'cancelada' && $c['cancelada_por']): ?>
        <span>pelo <?= $c['cancelada_por'] === 'paciente' ? 'paciente' : 'profissional' ?></span>
      <?php endif; ?>
    </p>
    <h3><?= e($outroNome) ?></h3>
    <p class="consulta-detalhe">
      <?php if ($visao === 'paciente'): ?><?= e($c['especialidade']) ?> · <?php endif; ?>
      <?= e(ucfirst(data_hora_extenso($c['inicio']))) ?> ·
      <?= $c['modalidade'] === 'online' ? 'Online' : 'Presencial' ?>
    </p>
    <?php if ($visao === 'paciente' && $c['modalidade'] === 'presencial' && $c['endereco'] && $ativa): ?>
      <p class="consulta-detalhe"><?= e($c['endereco']) ?>, <?= e($c['cidade']) ?>/<?= e($c['uf']) ?></p>
    <?php endif; ?>
    <?php if ($visao === 'profissional' && $c['paciente_telefone']): ?>
      <p class="consulta-detalhe">Telefone: <?= e($c['paciente_telefone']) ?></p>
    <?php endif; ?>
    <?php if ($c['motivo']): ?>
      <p class="consulta-motivo">"<?= e($c['motivo']) ?>"</p>
    <?php endif; ?>
  </div>

  <div class="consulta-acoes">
    <?php if ($visao === 'profissional' && $c['status'] === 'agendada'): ?>
      <form method="post" action="/consultas/<?= (int) $c['id'] ?>/status">
        <?= csrf_campo() ?><input type="hidden" name="acao" value="confirmar"><input type="hidden" name="voltar" value="<?= e($voltar ?? '/painel') ?>">
        <button class="botao botao-pequeno" type="submit">Confirmar</button>
      </form>
    <?php endif; ?>
    <?php if ($visao === 'profissional' && $ativa && $jaComecou): ?>
      <form method="post" action="/consultas/<?= (int) $c['id'] ?>/status">
        <?= csrf_campo() ?><input type="hidden" name="acao" value="realizada"><input type="hidden" name="voltar" value="<?= e($voltar ?? '/painel') ?>">
        <button class="botao botao-pequeno" type="submit">Marcar como realizada</button>
      </form>
    <?php endif; ?>
    <?php if ($ativa && !$jaComecou): ?>
      <form method="post" action="/consultas/<?= (int) $c['id'] ?>/status" data-confirmar="Cancelar a consulta de <?= e(data_hora_extenso($c['inicio'])) ?>?">
        <?= csrf_campo() ?><input type="hidden" name="acao" value="cancelar"><input type="hidden" name="voltar" value="<?= e($voltar ?? '/painel') ?>">
        <button class="botao-link botao-perigo" type="submit">Cancelar</button>
      </form>
    <?php endif; ?>
    <a class="botao-link" href="/mensagens/<?= (int) $outroId ?>">Mensagem</a>

    <?php if ($visao === 'paciente' && $c['status'] === 'realizada' && $c['avaliacao_nota'] === null): ?>
      <details class="avaliar">
        <summary class="botao botao-pequeno botao-secundario">Avaliar</summary>
        <form method="post" action="/consultas/<?= (int) $c['id'] ?>/avaliar" class="form-avaliar">
          <?= csrf_campo() ?>
          <fieldset class="estrelas-escolha">
            <legend>Sua nota</legend>
            <?php for ($n = 5; $n >= 1; $n--): ?>
              <input type="radio" id="nota-<?= (int) $c['id'] ?>-<?= $n ?>" name="nota" value="<?= $n ?>" required>
              <label for="nota-<?= (int) $c['id'] ?>-<?= $n ?>" title="<?= $n ?> de 5">★</label>
            <?php endfor; ?>
          </fieldset>
          <textarea name="comentario" rows="2" maxlength="600" placeholder="Conte como foi (opcional)"></textarea>
          <button class="botao botao-pequeno" type="submit">Enviar avaliação</button>
        </form>
      </details>
    <?php elseif ($visao === 'paciente' && $c['avaliacao_nota'] !== null): ?>
      <span class="avaliado">Você deu <?= (int) $c['avaliacao_nota'] ?> ★</span>
    <?php endif; ?>
  </div>
</article>
