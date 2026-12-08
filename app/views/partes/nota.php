<?php /** @var array $p  (nota_media, avaliacoes) */ ?>
<?php if ((int) $p['avaliacoes'] > 0): ?>
  <p class="nota" aria-label="Nota <?= e(number_format((float) $p['nota_media'], 1, ',', '')) ?> de 5, <?= (int) $p['avaliacoes'] ?> avaliações">
    <span class="estrela" aria-hidden="true">★</span>
    <strong><?= e(number_format((float) $p['nota_media'], 1, ',', '')) ?></strong>
    <span>(<?= (int) $p['avaliacoes'] ?> <?= (int) $p['avaliacoes'] === 1 ? 'avaliação' : 'avaliações' ?>)</span>
  </p>
<?php else: ?>
  <p class="nota nota-nova">Novo por aqui</p>
<?php endif; ?>
