<?php
/** @var array $prof @var array $agenda @var array $avaliacoes @var array $disponibilidades */
$p = $prof;
$u = usuario();
$diasComHorario = array_values(array_filter($agenda, fn($d) => $d['horarios']));
$primeiroDia = $diasComHorario[0]['data'] ?? null;
// Volta do login com o horário que a pessoa tinha escolhido
$diaEscolhido = in_array($escolha['data'] ?? '', array_column($diasComHorario, 'data'), true) ? $escolha['data'] : $primeiroDia;
$horaEscolhida = $escolha['hora'] ?? '';
// Resumo dos dias de atendimento: "Seg 08:00–12:00, 14:00–18:00"
$grade = [];
foreach ($disponibilidades as $d) {
    $grade[(int) $d['dia_semana']][] = substr($d['hora_inicio'], 0, 5) . '–' . substr($d['hora_fim'], 0, 5);
}
?>
<div class="pagina pagina-perfil">
  <nav class="migalhas" aria-label="Você está em">
    <a href="/profissionais">Profissionais</a>
    <span aria-hidden="true">/</span>
    <a href="/profissionais?especialidade=<?= (int) $p['especialidade_id'] ?>"><?= e($p['especialidade']) ?></a>
  </nav>

  <div class="perfil-cabeca">
    <span class="avatar avatar-g" aria-hidden="true"><?= e(iniciais(nome_sem_titulo($p['nome']))) ?></span>
    <div>
      <h1><?= e($p['nome']) ?></h1>
      <p class="especialidade"><?= e($p['especialidade']) ?> · <?= e($p['registro']) ?></p>
      <?php require __DIR__ . '/../partes/nota.php'; ?>
    </div>
  </div>

  <div class="perfil-grade">
    <section class="perfil-info">
      <?php if ($p['bio']): ?>
        <p class="bio"><?= nl2br(e($p['bio'])) ?></p>
      <?php endif; ?>

      <dl class="ficha">
        <div><dt>Valor da consulta</dt><dd><?= dinheiro($p['valor_consulta']) ?></dd></div>
        <div><dt>Duração</dt><dd><?= (int) $p['duracao_min'] ?> minutos</dd></div>
        <div>
          <dt>Atendimento</dt>
          <dd><?= $p['atende_presencial'] && $p['atende_online'] ? 'Presencial e online' : ($p['atende_online'] ? 'Só online' : 'Presencial') ?></dd>
        </div>
        <div>
          <dt>Onde</dt>
          <dd><?= $p['atende_presencial'] && $p['endereco'] ? e($p['endereco']) . '<br>' : '' ?><?= e($p['cidade']) ?>/<?= e($p['uf']) ?></dd>
        </div>
      </dl>

      <?php if ($grade): ?>
        <h2 class="subtitulo">Dias de atendimento</h2>
        <ul class="grade-semana">
          <?php foreach ($grade as $dia => $faixas): ?>
            <li><strong><?= e(DIAS_SEMANA[$dia]) ?></strong> <?= e(implode(', ', $faixas)) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <h2 class="subtitulo">O que os pacientes dizem</h2>
      <?php if ($avaliacoes): ?>
        <ul class="avaliacoes">
          <?php foreach ($avaliacoes as $a): ?>
            <li>
              <p class="avaliacao-nota" aria-label="Nota <?= (int) $a['nota'] ?> de 5">
                <?= str_repeat('★', (int) $a['nota']) ?><span class="estrela-vazia"><?= str_repeat('★', 5 - (int) $a['nota']) ?></span>
              </p>
              <?php if ($a['comentario']): ?><p><?= e($a['comentario']) ?></p><?php endif; ?>
              <p class="avaliacao-autor"><?= e(explode(' ', $a['paciente'])[0]) ?> · <?= e(data_curta($a['criado_em'])) ?></p>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="texto-suave">Ainda sem avaliações. As avaliações aparecem depois das primeiras consultas.</p>
      <?php endif; ?>
    </section>

    <section class="agendar" id="agendar" aria-labelledby="titulo-agendar">
      <h2 id="titulo-agendar">Agendar consulta</h2>

      <?php if (!$diasComHorario): ?>
        <p class="texto-suave">Nenhum horário livre nos próximos <?= (int) config('dias_agenda') ?> dias. Volte em breve ou procure outro profissional da mesma especialidade.</p>
      <?php elseif ($u && $u['tipo'] === 'profissional'): ?>
        <p class="texto-suave">Você está com uma conta de profissional. Para agendar, entre com uma conta de paciente.</p>
      <?php else: ?>
        <form method="post" action="/profissionais/<?= (int) $p['id'] ?>/agendar" class="form-agendar" data-agendar>
          <?= csrf_campo() ?>

          <fieldset>
            <legend class="passo-rotulo">1. Escolha o dia</legend>
            <div class="dias" role="radiogroup">
              <?php foreach ($agenda as $dia): $livres = count($dia['horarios']); ?>
                <label class="dia<?= $livres ? '' : ' dia-sem' ?>">
                  <input type="radio" name="data" value="<?= e($dia['data']) ?>" <?= $livres ? '' : 'disabled' ?>
                         <?= $dia['data'] === $diaEscolhido ? 'checked' : '' ?>>
                  <span class="dia-nome"><?= e(DIAS_CURTOS[(int) date('w', strtotime($dia['data']))]) ?></span>
                  <span class="dia-numero"><?= e(date('d', strtotime($dia['data']))) ?></span>
                  <span class="dia-vagas"><?= $livres ? ($livres === 1 ? '1 horário' : "$livres horários") : '—' ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </fieldset>

          <fieldset>
            <legend class="passo-rotulo">2. Escolha o horário</legend>
            <?php foreach ($diasComHorario as $dia): ?>
              <div class="horarios" data-dia="<?= e($dia['data']) ?>" <?= $dia['data'] === $diaEscolhido ? '' : 'hidden' ?>>
                <p class="horarios-titulo"><?= e(ucfirst(data_curta($dia['data']))) ?></p>
                <div class="horarios-lista">
                  <?php foreach ($dia['horarios'] as $hora): ?>
                    <label class="horario">
                      <input type="radio" name="hora" value="<?= e($hora) ?>" data-dia="<?= e($dia['data']) ?>" required
                             <?= $dia['data'] === $diaEscolhido && $hora === $horaEscolhida ? 'checked' : '' ?>>
                      <span><?= e($hora) ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </fieldset>

          <fieldset>
            <legend class="passo-rotulo">3. Como vai ser</legend>
            <div class="segmentado">
              <?php if ($p['atende_presencial']): ?>
                <label><input type="radio" name="modalidade" value="presencial" checked><span>Presencial</span></label>
              <?php endif; ?>
              <?php if ($p['atende_online']): ?>
                <label><input type="radio" name="modalidade" value="online" <?= $p['atende_presencial'] ? '' : 'checked' ?>><span>Online</span></label>
              <?php endif; ?>
            </div>
            <label class="campo">
              <span>Motivo da consulta <small>(opcional)</small></span>
              <textarea name="motivo" rows="2" maxlength="500" placeholder="Ex.: retorno com exames, dor nas costas…"></textarea>
            </label>
          </fieldset>

          <div class="resumo-agendamento" data-resumo aria-live="polite">
            <p data-resumo-texto>Escolha um horário acima.</p>
            <p class="resumo-valor"><?= dinheiro($p['valor_consulta']) ?></p>
          </div>

          <?php if ($u): ?>
            <button class="botao botao-grande botao-bloco" type="submit" data-confirmar-agendamento>Agendar consulta</button>
          <?php else: ?>
            <button class="botao botao-grande botao-bloco" type="submit" data-confirmar-agendamento>Entrar e agendar</button>
            <p class="texto-suave texto-centro">Você vai entrar na sua conta (ou criar uma) e voltar para cá.</p>
          <?php endif; ?>
        </form>
      <?php endif; ?>
    </section>
  </div>
</div>
