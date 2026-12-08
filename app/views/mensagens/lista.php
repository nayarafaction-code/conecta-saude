<?php /** @var array $conversas @var array $contatos */ ?>
<div class="pagina pagina-media">
  <h1 class="titulo-pagina">Mensagens</h1>

  <?php if ($conversas): ?>
    <ul class="conversas">
      <?php foreach ($conversas as $c): ?>
        <li>
          <a href="/mensagens/<?= (int) $c['id'] ?>" class="conversa-item<?= $c['nao_lidas'] ? ' conversa-nova' : '' ?>">
            <span class="avatar" aria-hidden="true"><?= e(iniciais(nome_sem_titulo($c['nome']))) ?></span>
            <span class="conversa-texto">
              <strong><?= e($c['nome']) ?></strong>
              <span class="conversa-ultima"><?= e(mb_strimwidth($c['ultima'], 0, 90, '…')) ?></span>
            </span>
            <span class="conversa-quando"><?= e(data_curta($c['quando'])) ?></span>
            <?php if ($c['nao_lidas']): ?><span class="contador"><?= (int) $c['nao_lidas'] ?></span><?php endif; ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <div class="vazio vazio-pequeno"><p>Nenhuma conversa ainda.</p></div>
  <?php endif; ?>

  <?php
  $comConversa = array_column($conversas, 'id');
  $novos = array_values(array_filter($contatos, fn($c) => !in_array($c['id'], $comConversa)));
  ?>
  <?php if ($novos): ?>
    <h2 class="subtitulo">Começar uma conversa</h2>
    <p class="texto-suave">Você pode mandar mensagem para quem tem ou já teve consulta com você.</p>
    <ul class="contatos">
      <?php foreach ($novos as $c): ?>
        <li><a class="botao botao-secundario botao-pequeno" href="/mensagens/<?= (int) $c['id'] ?>"><?= e($c['nome']) ?></a></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>
