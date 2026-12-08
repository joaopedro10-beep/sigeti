<?php
/**
 * Rodapé de uma listagem paginada: resumo + links de página (mantém a busca).
 *
 * @var \App\Core\Pagination $pagination
 * @var string $listPath
 * @var string $search
 * @var string $noun  ex.: "chamados", "usuários"
 */
?>
<?php if ($pagination->total() > 0): ?>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 mt-3">
        <small class="text-muted"><?= $this->e($pagination->summary($noun ?? 'registros')) ?></small>
        <?= $pagination->render($listPath, ['q' => $search]) ?>
    </div>
<?php endif; ?>
