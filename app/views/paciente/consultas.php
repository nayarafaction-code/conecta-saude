<?php /** @var array $consultas */ $visao = 'paciente'; ?>
<div class="pagina pagina-media">
  <div class="pagina-topo">
    <h1 class="titulo-pagina">Minhas consultas</h1>
    <a class="botao" href="/profissionais">Agendar nova consulta</a>
  </div>

  <h2 class="subtitulo">Próximas</h2>
  <?php if ($consultas['proximas']): ?>
    <div class="lista-consultas">
      <?php foreach ($consultas['proximas'] as $c): ?>
        <?php require __DIR__ . '/../partes/consulta.php'; ?>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="vazio vazio-pequeno">
      <p>Você não tem consultas marcadas.</p>
      <a class="botao" href="/profissionais">Encontrar um profissional</a>
    </div>
  <?php endif; ?>

  <?php if ($consultas['anteriores']): ?>
    <h2 class="subtitulo">Anteriores</h2>
    <div class="lista-consultas">
      <?php foreach ($consultas['anteriores'] as $c): ?>
        <?php require __DIR__ . '/../partes/consulta.php'; ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
