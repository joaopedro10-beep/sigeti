<?php
/**
 * Formulário de departamento (cadastro e edição).
 *
 * @var \App\Models\Department\Department|null $department  null no cadastro
 */
$isEdit = isset($department);
$action = $isEdit ? '/admin/departamentos/editar/' . $department->getId() : '/admin/departamentos/cadastrar';
?>
<?= $this->layout($appLayout ?? 'admin/app', [
    "title" => ($isEdit ? "Editar" : "Novo") . " Departamento - " . APP_NAME,
    "menuActive" => "departamentos",
    "submenuActive" => $isEdit ? "todos" : "novo",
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
                    <h3><?= $isEdit ? "Editar Departamento" : "Novo Departamento" ?></h3>
                    <p class="text-subtitle text-muted">
                        <?= $isEdit ? "Altere as informações do departamento" : "Cadastre um novo departamento" ?>
                    </p>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= url('/admin/dashboard') ?>">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="<?= url('/admin/departamentos') ?>">Departamentos</a></li>
                            <li class="breadcrumb-item active" aria-current="page"><?= $isEdit ? "Editar" : "Novo" ?></li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>

        <?= \App\Core\Message::render() ?>

        <section class="section">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">
                                <i class="bi <?= $isEdit ? "bi-pencil-fill" : "bi-plus-circle-fill" ?> me-2"></i>
                                Dados do departamento
                            </h4>
                        </div>
                        <div class="card-body">
                            <form action="<?= url($action) ?>" method="post">
                                <?= csrf_input() ?>
                                <?php if ($isEdit): ?>
                                    <input type="hidden" name="_method" value="PUT">
                                <?php endif; ?>

                                <div class="row">
                                    <div class="col-12 col-md-8 form-group">
                                        <label for="name" class="form-label">Nome</label>
                                        <input type="text" name="name" id="name" class="form-control"
                                               maxlength="150" required
                                               placeholder="Ex.: Secretaria de Educação"
                                               value="<?= old('name', $isEdit ? $department->getName() : '') ?>">
                                    </div>
                                    <div class="col-12 col-md-4 form-group">
                                        <label for="code" class="form-label">Código</label>
                                        <input type="text" name="code" id="code" class="form-control"
                                               maxlength="20" required placeholder="Ex.: SEDUC"
                                               value="<?= old('code', $isEdit ? $department->getCode() : '') ?>">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="address" class="form-label">Endereço <small class="text-muted">(opcional)</small></label>
                                    <input type="text" name="address" id="address" class="form-control"
                                           maxlength="200"
                                           value="<?= old('address', $isEdit ? ($department->getAddress() ?? '') : '') ?>">
                                </div>

                                <div class="form-group">
                                    <label for="description" class="form-label">Descrição <small class="text-muted">(opcional)</small></label>
                                    <textarea name="description" id="description" class="form-control" rows="3"
                                              maxlength="255"><?= old('description', $isEdit ? ($department->getDescription() ?? '') : '') ?></textarea>
                                </div>

                                <div class="form-group mt-4 d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle-fill me-1"></i>
                                        <?= $isEdit ? "Atualizar" : "Cadastrar" ?>
                                    </button>
                                    <a href="<?= url('/admin/departamentos') ?>" class="btn btn-secondary">
                                        <i class="bi bi-arrow-left-circle-fill me-1"></i>
                                        Cancelar
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
