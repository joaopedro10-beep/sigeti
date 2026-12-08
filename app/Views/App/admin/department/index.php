<?php
/** @var \App\Models\Department\Department[] $departments */

use App\Core\Auth;
use App\Core\Permission;

$canCreate = Auth::hasPermission(Permission::CREATE_DEPARTMENT);
$canEdit = Auth::hasPermission(Permission::EDIT_DEPARTMENT);
$canDelete = Auth::hasPermission(Permission::DELETE_DEPARTMENT);
?>
<?= $this->layout($appLayout ?? 'admin/app', [
    "title" => "Departamentos - " . APP_NAME,
    "menuActive" => "departamentos",
    "submenuActive" => "todos",
]) ?>

<div id="main">
    <header class="mb-3">
        <a href="#" class="burger-btn d-block d-xl-none">
            <i class="bi bi-justify fs-3"></i>
        </a>
    </header>
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>Departamentos</h3>
                    <p class="text-subtitle text-muted">Lista de todos os departamentos cadastrados</p>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= url('/admin/dashboard') ?>">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Departamentos</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>

        <?= \App\Core\Message::render() ?>

        <section class="section">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-diagram-3-fill me-2"></i>
                        Todos os Departamentos
                    </h5>
                    <?php if ($canCreate): ?>
                        <a href="<?= url('/admin/departamentos/cadastrar') ?>" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle-fill me-1"></i>
                            Novo Departamento
                        </a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Nome</th>
                                <th>Código</th>
                                <th>Endereço</th>
                                <th>Ações</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (!empty($departments)): ?>
                                <?php foreach ($departments as $department): ?>
                                    <tr>
                                        <td><?= $department->getId() ?></td>
                                        <td>
                                            <?= $this->e($department->getName()) ?>
                                            <?php if ($department->getDescription()): ?>
                                                <br><small class="text-muted"><?= $this->e($department->getDescription()) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-light-secondary"><?= $this->e($department->getCode()) ?></span></td>
                                        <td><?= $this->e($department->getAddress() ?? '—') ?></td>
                                        <td class="text-nowrap">
                                            <?php if ($canEdit): ?>
                                                <a href="<?= url('/admin/departamentos/editar/' . $department->getId()) ?>"
                                                   class="btn btn-sm btn-warning">
                                                    <i class="bi bi-pencil-fill"></i> Editar
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($canDelete): ?>
                                                <button type="button" class="btn btn-sm btn-danger"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalExcluir<?= $department->getId() ?>">
                                                    <i class="bi bi-trash-fill"></i> Excluir
                                                </button>
                                                <div class="modal fade text-left" id="modalExcluir<?= $department->getId() ?>"
                                                     tabindex="-1" role="dialog" aria-hidden="true">
                                                    <div class="modal-dialog modal-dialog-centered" role="document">
                                                        <div class="modal-content">
                                                            <div class="modal-header bg-danger">
                                                                <h5 class="modal-title white">
                                                                    <i class="bi bi-trash-fill me-2"></i>
                                                                    Excluir Departamento
                                                                </h5>
                                                            </div>
                                                            <div class="modal-body text-wrap">
                                                                Tem certeza que deseja excluir o departamento
                                                                <strong><?= $this->e($department->getName()) ?></strong>?
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-light-secondary"
                                                                        data-bs-dismiss="modal">Cancelar</button>
                                                                <form action="<?= url('/admin/departamentos/excluir/' . $department->getId()) ?>"
                                                                      method="POST" class="d-inline">
                                                                    <?= csrf_input() ?>
                                                                    <input type="hidden" name="_method" value="DELETE">
                                                                    <button type="submit" class="btn btn-danger ms-1">Confirmar</button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted fst-italic py-4">
                                        <i class="bi bi-inbox-fill me-2"></i>
                                        Nenhum departamento cadastrado ainda.
                                    </td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
