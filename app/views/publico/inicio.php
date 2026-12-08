<?php /** @var array $especialidades @var array $cidades @var array $destaques */ ?>
<section class="hero">
  <div class="hero-dentro">
    <div class="hero-texto">
      <h1>Sua consulta marcada em poucos cliques.</h1>
      <p class="hero-sub">Encontre o profissional de saúde certo, veja os horários livres de verdade e agende na hora, presencial ou online.</p>
    </div>

    <form class="busca-grande" action="/profissionais" method="get" role="search">
      <label class="campo">
        <span>Do que você precisa?</span>
        <select name="especialidade">
          <option value="">Qualquer especialidade</option>
          <?php foreach ($especialidades as $esp): if (!$esp['profissionais']) continue; ?>
            <option value="<?= (int) $esp['id'] ?>"><?= e($esp['nome']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="campo">
        <span>Onde?</span>
        <input type="text" name="cidade" list="lista-cidades" placeholder="Cidade" autocomplete="address-level2">
        <datalist id="lista-cidades">
          <?php foreach ($cidades as $c): ?><option value="<?= e($c['cidade']) ?>"><?php endforeach; ?>
        </datalist>
      </label>
      <label class="campo campo-check">
        <input type="checkbox" name="modalidade" value="online">
        <span>Só atendimento online</span>
      </label>
      <button class="botao botao-grande" type="submit">Buscar horários</button>
    </form>

    <div class="atalhos-especialidade" aria-label="Especialidades mais procuradas">
      <?php foreach ($especialidades as $esp): if (!$esp['profissionais']) continue; ?>
        <a href="/profissionais?especialidade=<?= (int) $esp['id'] ?>"><?= e($esp['nome']) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="secao">
  <div class="secao-topo">
    <h2>Com horário livre agora</h2>
    <a class="link-seta" href="/profissionais">Ver todos os profissionais</a>
  </div>
  <div class="grade-cartoes">
    <?php foreach ($destaques as $p): ?>
      <?php require __DIR__ . '/../partes/cartao_profissional.php'; ?>
    <?php endforeach; ?>
  </div>
</section>

<section class="secao como-funciona">
  <h2>Como funciona</h2>
  <ol class="passos">
    <li>
      <h3>Busque</h3>
      <p>Filtre por especialidade, cidade ou atendimento online e compare valor, avaliações e próximo horário.</p>
    </li>
    <li>
      <h3>Escolha o horário</h3>
      <p>A agenda mostra só os horários realmente livres. Escolha o dia e a hora que cabem na sua rotina.</p>
    </li>
    <li>
      <h3>Pronto</h3>
      <p>O profissional confirma, e você acompanha tudo em "Minhas consultas" e pode mandar mensagem antes.</p>
    </li>
  </ol>
</section>

<section class="secao chamada-profissional">
  <div>
    <h2>É profissional de saúde?</h2>
    <p>Cadastre seus horários de atendimento e receba agendamentos sem precisar trocar mensagens para combinar dia e hora.</p>
  </div>
  <a class="botao botao-claro" href="/cadastro?tipo=profissional">Quero atender pelo <?= e(config('nome_site')) ?></a>
</section>
