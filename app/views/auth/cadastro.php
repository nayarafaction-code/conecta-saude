<?php /** @var array $especialidades @var string $tipo */ ?>
<div class="pagina pagina-estreita">
  <div class="caixa-form">
    <h1>Criar conta</h1>

    <form method="post" action="/cadastro" class="form" data-cadastro>
      <?= csrf_campo() ?>

      <fieldset class="campo">
        <legend>Eu sou</legend>
        <div class="escolha-tipo">
          <label>
            <input type="radio" name="tipo" value="paciente" <?= $tipo === 'paciente' ? 'checked' : '' ?>>
            <span><strong>Paciente</strong> Quero agendar consultas</span>
          </label>
          <label>
            <input type="radio" name="tipo" value="profissional" <?= $tipo === 'profissional' ? 'checked' : '' ?>>
            <span><strong>Profissional de saúde</strong> Quero receber agendamentos</span>
          </label>
        </div>
      </fieldset>

      <label class="campo">
        <span>Nome completo</span>
        <input type="text" name="nome" value="<?= e(antigo('nome')) ?>" required minlength="3" autocomplete="name">
      </label>
      <label class="campo">
        <span>E-mail</span>
        <input type="email" name="email" value="<?= e(antigo('email')) ?>" required autocomplete="email">
      </label>
      <label class="campo">
        <span>Celular <small>(opcional)</small></span>
        <input type="tel" name="telefone" value="<?= e(antigo('telefone')) ?>" autocomplete="tel" placeholder="(19) 99999-9999">
      </label>

      <div class="so-profissional" data-so-profissional <?= $tipo === 'profissional' ? '' : 'hidden' ?>>
        <label class="campo">
          <span>Especialidade</span>
          <select name="especialidade_id">
            <option value="">Escolha</option>
            <?php foreach ($especialidades as $esp): ?>
              <option value="<?= (int) $esp['id'] ?>" <?= antigo('especialidade_id') == $esp['id'] ? 'selected' : '' ?>><?= e($esp['nome']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="campo">
          <span>Registro profissional</span>
          <input type="text" name="registro" value="<?= e(antigo('registro')) ?>" placeholder="Ex.: CRM-SP 123456, CRP 06/12345">
        </label>
        <div class="campos-linha">
          <label class="campo">
            <span>Cidade</span>
            <input type="text" name="cidade" value="<?= e(antigo('cidade')) ?>" autocomplete="address-level2">
          </label>
          <label class="campo campo-uf">
            <span>UF</span>
            <input type="text" name="uf" value="<?= e(antigo('uf')) ?>" maxlength="2" autocomplete="address-level1">
          </label>
        </div>
        <label class="campo campo-check">
          <input type="checkbox" name="atende_online" value="1" <?= antigo('atende_online') ? 'checked' : '' ?>>
          <span>Também atendo online</span>
        </label>
      </div>

      <label class="campo">
        <span>Senha <small>(mínimo 8 caracteres)</small></span>
        <input type="password" name="senha" required minlength="8" autocomplete="new-password">
      </label>
      <label class="campo">
        <span>Repita a senha</span>
        <input type="password" name="senha2" required minlength="8" autocomplete="new-password">
      </label>

      <button class="botao botao-grande botao-bloco" type="submit">Criar conta</button>
    </form>

    <p class="texto-centro">Já tem conta? <a href="/entrar">Entrar</a></p>
  </div>
</div>
