<?php /** @var array $filtros @var array $especialidades @var array $cidades @var array $profissionais */ ?>
<div class="pagina">
  <h1 class="titulo-pagina">Encontrar profissional</h1>

  <form class="filtros-busca" action="/profissionais" method="get" role="search">
    <label class="campo">
      <span>Especialidade</span>
      <select name="especialidade" data-auto-enviar>
        <option value="">Todas</option>
        <?php foreach ($especialidades as $esp): if (!$esp['profissionais']) continue; ?>
          <option value="<?= (int) $esp['id'] ?>" <?= $filtros['especialidade'] == $esp['id'] ? 'selected' : '' ?>><?= e($esp['nome']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="campo">
      <span>Cidade</span>
      <input type="text" name="cidade" value="<?= e($filtros['cidade']) ?>" list="lista-cidades" placeholder="Todas">
      <datalist id="lista-cidades">
        <?php foreach ($cidades as $c): ?><option value="<?= e($c['cidade']) ?>"><?php endforeach; ?>
      </datalist>
    </label>
    <fieldset class="campo">
      <legend>Atendimento</legend>
      <div class="segmentado">
        <?php foreach (['' => 'Todos', 'presencial' => 'Presencial', 'online' => 'Online'] as $valor => $rotulo): ?>
          <label>
            <input type="radio" name="modalidade" value="<?= e($valor) ?>" <?= $filtros['modalidade'] === $valor ? 'checked' : '' ?> data-auto-enviar>
            <span><?= e($rotulo) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <label class="campo campo-largo">
      <span>Nome</span>
      <input type="search" name="nome" value="<?= e($filtros['nome']) ?>" placeholder="Nome do profissional">
    </label>
    <button class="botao" type="submit">Buscar</button>
  </form>

  <p class="resultado-contagem">
    <?php $n = count($profissionais); ?>
    <?= $n ? ($n === 1 ? '1 profissional encontrado' : "$n profissionais encontrados") . ', quem tem horário mais cedo aparece primeiro.' : '' ?>
  </p>

  <?php if ($profissionais): ?>
    <div class="grade-cartoes">
      <?php foreach ($profissionais as $p): ?>
        <?php require __DIR__ . '/../partes/cartao_profissional.php'; ?>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="vazio">
      <h2>Nenhum profissional com esses filtros</h2>
      <p>Tente outra cidade ou escolha "Online" para ver quem atende à distância.</p>
      <a class="botao botao-secundario" href="/profissionais">Ver todos</a>
    </div>
  <?php endif; ?>
</div>
