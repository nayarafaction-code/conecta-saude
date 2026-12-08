<?php /** @var array $prof @var array $especialidades */ $p = $prof; ?>
<div class="pagina pagina-media">
  <div class="pagina-topo">
    <h1 class="titulo-pagina">Meu perfil</h1>
    <a class="botao botao-secundario" href="/profissionais/<?= (int) $p['id'] ?>">Ver como os pacientes veem</a>
  </div>

  <form method="post" action="/painel/perfil" class="form form-perfil">
    <?= csrf_campo() ?>

    <div class="campos-linha">
      <label class="campo">
        <span>Nome que aparece para os pacientes</span>
        <input type="text" name="nome" value="<?= e($p['nome']) ?>" required>
      </label>
      <label class="campo">
        <span>Celular</span>
        <input type="tel" name="telefone" value="<?= e($p['telefone']) ?>">
      </label>
    </div>

    <div class="campos-linha">
      <label class="campo">
        <span>Especialidade</span>
        <select name="especialidade_id">
          <?php foreach ($especialidades as $esp): ?>
            <option value="<?= (int) $esp['id'] ?>" <?= (int) $p['especialidade_id'] === (int) $esp['id'] ? 'selected' : '' ?>><?= e($esp['nome']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="campo">
        <span>Registro profissional</span>
        <input type="text" name="registro" value="<?= e($p['registro']) ?>" required>
      </label>
    </div>

    <label class="campo">
      <span>Sobre você</span>
      <textarea name="bio" rows="4" maxlength="2000" placeholder="Sua formação, como você atende e para quem."><?= e($p['bio']) ?></textarea>
    </label>

    <fieldset class="campo">
      <legend>Atendimento</legend>
      <label class="campo-check"><input type="checkbox" name="atende_presencial" value="1" <?= $p['atende_presencial'] ? 'checked' : '' ?>> <span>Presencial</span></label>
      <label class="campo-check"><input type="checkbox" name="atende_online" value="1" <?= $p['atende_online'] ? 'checked' : '' ?>> <span>Online</span></label>
    </fieldset>

    <label class="campo">
      <span>Endereço do consultório</span>
      <input type="text" name="endereco" value="<?= e($p['endereco']) ?>" placeholder="Rua, número, sala">
    </label>
    <div class="campos-linha">
      <label class="campo">
        <span>Cidade</span>
        <input type="text" name="cidade" value="<?= e($p['cidade']) ?>" required>
      </label>
      <label class="campo campo-uf">
        <span>UF</span>
        <input type="text" name="uf" value="<?= e($p['uf']) ?>" maxlength="2" required>
      </label>
      <label class="campo">
        <span>Valor da consulta (R$)</span>
        <input type="text" name="valor_consulta" inputmode="decimal" value="<?= e(number_format((float) $p['valor_consulta'], 2, ',', '.')) ?>">
      </label>
    </div>

    <button class="botao botao-grande" type="submit">Salvar perfil</button>
  </form>
</div>
