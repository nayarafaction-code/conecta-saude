<?php /** @var array $prof @var array $por_dia @var array $previa */ ?>
<div class="pagina pagina-media">
  <h1 class="titulo-pagina">Meus horários</h1>
  <p class="texto-suave">Marque os dias em que você atende e o horário de cada um. Os pacientes só veem horários que caibam uma consulta inteira e que ainda estejam livres.</p>

  <form method="post" action="/painel/agenda" class="form agenda-form" data-agenda>
    <?= csrf_campo() ?>

    <label class="campo campo-duracao">
      <span>Duração de cada consulta</span>
      <select name="duracao">
        <?php foreach ([15, 20, 30, 40, 45, 50, 60, 90] as $min): ?>
          <option value="<?= $min ?>" <?= (int) $prof['duracao_min'] === $min ? 'selected' : '' ?>><?= $min ?> minutos</option>
        <?php endforeach; ?>
      </select>
    </label>

    <div class="dias-semana">
      <?php foreach ([1, 2, 3, 4, 5, 6, 0] as $dia): $faixas = $por_dia[$dia] ?: [['08:00', '12:00']]; $ativo = (bool) $por_dia[$dia]; ?>
        <fieldset class="dia-semana<?= $ativo ? '' : ' dia-desligado' ?>" data-dia-semana="<?= $dia ?>">
          <legend class="so-leitor"><?= e(DIAS_SEMANA[$dia]) ?></legend>
          <label class="interruptor">
            <input type="checkbox" name="ativo[<?= $dia ?>]" value="1" <?= $ativo ? 'checked' : '' ?> data-liga-dia>
            <span class="interruptor-trilho" aria-hidden="true"></span>
            <span class="interruptor-nome"><?= e(DIAS_SEMANA[$dia]) ?></span>
          </label>
          <div class="faixas" data-faixas>
            <?php foreach ($faixas as [$ini, $fim]): ?>
              <div class="faixa" data-faixa>
                <input type="time" name="inicio[<?= $dia ?>][]" value="<?= e($ini) ?>" aria-label="Início em <?= e(DIAS_SEMANA[$dia]) ?>" step="300">
                <span aria-hidden="true">até</span>
                <input type="time" name="fim[<?= $dia ?>][]" value="<?= e($fim) ?>" aria-label="Fim em <?= e(DIAS_SEMANA[$dia]) ?>" step="300">
                <button type="button" class="botao-icone" data-remover-faixa aria-label="Remover este horário">×</button>
              </div>
            <?php endforeach; ?>
            <button type="button" class="botao-link" data-adicionar-faixa>+ Outro horário neste dia</button>
          </div>
          <p class="dia-folga">Não atendo</p>
        </fieldset>
      <?php endforeach; ?>
    </div>

    <button class="botao botao-grande" type="submit">Salvar horários</button>
  </form>

  <section class="bloco">
    <h2 class="subtitulo">Como os pacientes estão vendo a sua agenda</h2>
    <div class="previa">
      <?php foreach ($previa as $d): ?>
        <div class="previa-dia">
          <p class="previa-data"><?= e(ucfirst(data_curta($d['data']))) ?></p>
          <p class="previa-qtd"><?= $d['horarios'] ? count($d['horarios']) . ' livres' : 'Sem horários' ?></p>
          <?php if ($d['horarios']): ?>
            <p class="previa-horas"><?= e(implode(' · ', array_slice($d['horarios'], 0, 4))) ?><?= count($d['horarios']) > 4 ? ' …' : '' ?></p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</div>
