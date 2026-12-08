<?php /** @var array $outro @var array $mensagens */ $eu = (int) usuario()['id']; ?>
<div class="pagina pagina-media">
  <a class="link-voltar" href="/mensagens">← Todas as conversas</a>

  <section class="chat" aria-label="Conversa com <?= e($outro['nome']) ?>">
    <header class="chat-topo">
      <span class="avatar" aria-hidden="true"><?= e(iniciais(nome_sem_titulo($outro['nome']))) ?></span>
      <div>
        <h1><?= e($outro['nome']) ?></h1>
        <p class="texto-suave"><?= $outro['tipo'] === 'profissional' ? 'Profissional' : 'Paciente' ?></p>
      </div>
      <?php if ($outro['tipo'] === 'profissional'): ?>
        <a class="botao botao-pequeno botao-secundario" href="/profissionais/<?= (int) $outro['id'] ?>">Ver perfil</a>
      <?php endif; ?>
    </header>

    <ol class="chat-mensagens">
      <?php if (!$mensagens): ?>
        <li class="chat-vazio">Escreva a primeira mensagem. Combine detalhes da consulta, tire dúvidas ou envie informações importantes.</li>
      <?php endif; ?>
      <?php $diaAnterior = null; foreach ($mensagens as $m): $dia = substr($m['criado_em'], 0, 10); ?>
        <?php if ($dia !== $diaAnterior): $diaAnterior = $dia; ?>
          <li class="chat-dia"><?= e(ucfirst(data_curta($dia))) ?></li>
        <?php endif; ?>
        <li class="chat-msg <?= (int) $m['remetente_id'] === $eu ? 'chat-minha' : 'chat-dele' ?>">
          <p><?= nl2br(e($m['texto'])) ?></p>
          <time datetime="<?= e($m['criado_em']) ?>"><?= e(substr($m['criado_em'], 11, 5)) ?></time>
        </li>
      <?php endforeach; ?>
    </ol>

    <form method="post" action="/mensagens/<?= (int) $outro['id'] ?>" class="chat-form" id="fim">
      <?= csrf_campo() ?>
      <label class="so-leitor" for="texto">Mensagem</label>
      <textarea id="texto" name="texto" rows="2" maxlength="2000" required placeholder="Escreva sua mensagem…"></textarea>
      <button class="botao" type="submit">Enviar</button>
    </form>
  </section>
</div>
