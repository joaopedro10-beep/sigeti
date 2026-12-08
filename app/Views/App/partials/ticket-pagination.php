<?php
/**
 * Rodapé da listagem de chamados: resumo + links de página (mantém a busca).
 *
 * @var \App\Core\Pagination $pagination
 * @var string $listPath
 * @var string $search
 */
?>
<?php if ($pagination->total() > 0): ?>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 mt-3">
        <small class="text-muted"><?= $this->e($pagination->summary('chamados')) ?></small>
        <?= $pagination->render($listPath, ['q' => $search]) ?>
    </div>
<?php endif; ?>
