<?php
/** @var string $conteudo */
$u = usuario();
$naoLidas = $u ? mensagens_nao_lidas((int) $u['id']) : 0;
$caminhoAtual = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$ativo = fn(string $prefixo) => str_starts_with($caminhoAtual, $prefixo) ? ' aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(($titulo ?? null) ? "$titulo · " . config('nome_site') : config('nome_site') . ' · Agende consultas com profissionais de saúde') ?></title>
  <meta name="description" content="Encontre profissionais de saúde, veja os horários livres e agende sua consulta em poucos cliques.">
  <link rel="preload" href="/assets/fonts/figtree.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="/assets/style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='9' fill='%232d4ad3'/><path d='M16 9v14M9 16h14' stroke='white' stroke-width='4' stroke-linecap='round'/></svg>">
</head>
<body>
  <a class="pular" href="#principal">Pular para o conteúdo</a>

  <header class="topo">
    <div class="topo-dentro">
      <a class="marca" href="/">
        <span class="marca-simbolo" aria-hidden="true">
          <svg viewBox="0 0 32 32"><rect width="32" height="32" rx="9"/><path d="M16 9v14M9 16h14"/></svg>
        </span>
        <?= e(config('nome_site')) ?>
      </a>

      <nav class="menu" aria-label="Principal">
        <?php if (!$u || $u['tipo'] === 'paciente'): ?>
          <a href="/profissionais"<?= $ativo('/profissionais') ?>>Encontrar profissional</a>
        <?php endif; ?>
        <?php if ($u && $u['tipo'] === 'paciente'): ?>
          <a href="/minhas-consultas"<?= $ativo('/minhas-consultas') ?>>Minhas consultas</a>
        <?php elseif ($u): ?>
          <a href="/painel"<?= $caminhoAtual === '/painel' ? ' aria-current="page"' : '' ?>>Consultas</a>
          <a href="/painel/agenda"<?= $ativo('/painel/agenda') ?>>Meus horários</a>
          <a href="/painel/perfil"<?= $ativo('/painel/perfil') ?>>Perfil</a>
        <?php endif; ?>
        <?php if ($u): ?>
          <a href="/mensagens"<?= $ativo('/mensagens') ?>>
            Mensagens<?php if ($naoLidas): ?> <span class="contador" aria-label="<?= $naoLidas ?> não lidas"><?= $naoLidas ?></span><?php endif; ?>
          </a>
        <?php endif; ?>
      </nav>

      <div class="conta">
        <?php if ($u): ?>
          <span class="conta-nome" title="<?= e($u['email']) ?>">
            <span class="avatar avatar-p" aria-hidden="true"><?= e(iniciais(nome_sem_titulo($u['nome']))) ?></span>
            <span class="conta-texto"><?= e(explode(' ', nome_sem_titulo($u['nome']))[0]) ?></span>
          </span>
          <form method="post" action="/sair"><?= csrf_campo() ?><button class="botao-link" type="submit">Sair</button></form>
        <?php else: ?>
          <a class="botao-link" href="/entrar">Entrar</a>
          <a class="botao botao-pequeno" href="/cadastro">Criar conta</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main id="principal">
    <?php $avisos = pegar_avisos(); if ($avisos): ?>
      <div class="avisos" role="status">
        <?php foreach ($avisos as $a): ?>
          <p class="aviso aviso-<?= e($a['tipo']) ?>"><?= e($a['texto']) ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?= $conteudo ?>
  </main>

  <footer class="rodape">
    <div class="rodape-dentro">
      <p><strong><?= e(config('nome_site')) ?></strong> aproxima pacientes e profissionais de saúde.</p>
      <p>Projeto de portfólio com dados fictícios. <a href="/api">API pública</a></p>
    </div>
  </footer>

  <script src="/assets/app.js" defer></script>
</body>
</html>
