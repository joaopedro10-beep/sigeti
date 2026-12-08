<?php /** @var \App\Models\User $user */ ?>
<?= $this->layout($appLayout ?? 'technician/app', [
    "title" => "Meu Perfil - " . APP_NAME,
    "menuActive" => "conta",
    "submenuActive" => "perfil",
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
                    <h3>Meu Perfil</h3>
                    <p class="text-subtitle text-muted">Seus dados de acesso ao sistema</p>
                </div>
            </div>
        </div>

        <?= \App\Core\Message::render() ?>

        <section class="section">
            <div class="row">
                <div class="col-12 col-lg-4">
                    <div class="card">
                        <div class="card-body text-center py-4">
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-bold mb-3"
                                 style="width: 80px; height: 80px; font-size: 32px; background: #435ebe;">
                                <?= $this->e(mb_strtoupper(mb_substr($user->getName() ?? '?', 0, 1))) ?>
                            </div>
                            <h5 class="mb-1"><?= $this->e($user->getName()) ?></h5>
                            <p class="text-muted mb-2"><?= $this->e($user->getEmail()) ?></p>
                            <span class="badge bg-light-primary"><?= $this->e($user->role()?->getName() ?? 'Sem perfil') ?></span>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><i class="bi bi-person-fill me-2"></i>Dados pessoais</h4>
                        </div>
                        <div class="card-body">
                            <form action="<?= url('/conta/perfil') ?>" method="post">
                                <?= csrf_input() ?>

                                <div class="form-group">
                                    <label for="name" class="form-label">Nome</label>
                                    <input type="text" name="name" id="name" class="form-control" required
                                           value="<?= old('name', $user->getName()) ?>">
                                </div>

                                <div class="form-group">
                                    <label for="email" class="form-label">E-mail</label>
                                    <input type="email" name="email" id="email" class="form-control" required
                                           value="<?= old('email', $user->getEmail()) ?>">
                                </div>

                                <div class="form-group">
                                    <label for="current_password" class="form-label">
                                        Senha atual <small class="text-muted">(obrigatória apenas para alterar o e-mail)</small>
                                    </label>
                                    <input type="password" name="current_password" id="current_password"
                                           class="form-control" autocomplete="current-password">
                                </div>

                                <div class="form-group mt-4">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle-fill me-1"></i> Salvar
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
