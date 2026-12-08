<?php
/**
 * Campo de busca de uma listagem paginada (GET ?q=).
 * Filtros que fazem parte do caminho (ex.: status do chamado) são mantidos via $listPath.
 *
 * @var string $listPath
 * @var string $search
 * @var string $placeholder ex.: "Buscar por nome, e-mail ou documento"
 * @var string $label       rótulo acessível, ex.: "Buscar usuários"
 */
?>
<form action="<?= $this->e(url($listPath)) ?>" method="get" class="row g-2 mb-3" role="search">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" name="q" class="form-control" maxlength="100"
                   placeholder="<?= $this->e($placeholder ?? 'Buscar') ?>"
                   aria-label="<?= $this->e($label ?? 'Buscar') ?>"
                   value="<?= $this->e($search) ?>">
            <button type="submit" class="btn btn-primary">Buscar</button>
        </div>
    </div>
    <?php if ($search !== ''): ?>
        <div class="col-auto">
            <a href="<?= $this->e(url($listPath)) ?>" class="btn btn-light-secondary">
                <i class="bi bi-x-lg me-1"></i>Limpar busca
            </a>
        </div>
    <?php endif; ?>
</form>
