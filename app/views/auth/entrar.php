<?php /** @var string $voltar */ ?>
<div class="pagina pagina-estreita">
  <div class="caixa-form">
    <h1>Entrar</h1>
    <p class="texto-suave">Use o e-mail e a senha da sua conta.</p>

    <form method="post" action="/entrar" class="form">
      <?= csrf_campo() ?>
      <input type="hidden" name="voltar" value="<?= e($voltar) ?>">
      <label class="campo">
        <span>E-mail</span>
        <input type="email" name="email" value="<?= e(antigo('email')) ?>" required autocomplete="email" autofocus>
      </label>
      <label class="campo">
        <span>Senha</span>
        <input type="password" name="senha" required autocomplete="current-password">
      </label>
      <button class="botao botao-grande botao-bloco" type="submit">Entrar</button>
    </form>

    <p class="texto-centro">Ainda não tem conta? <a href="/cadastro">Criar conta grátis</a></p>

    <aside class="dica-demo">
      <p><strong>Para testar</strong> (senha <code>demo1234</code>):</p>
      <p>Paciente: <code>paciente@demo.com</code><br>Profissional: <code>profissional@demo.com</code></p>
    </aside>
  </div>
</div>
