<?php
/**
 * @var \App\Models\User $user
 * @var int $passwordMin
 * @var int $passwordMax
 */
?>
<?= $this->layout($appLayout ?? 'technician/app', [
    "title" => "Segurança - " . APP_NAME,
    "menuActive" => "conta",
    "submenuActive" => "seguranca",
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
                    <h3>Segurança</h3>
                    <p class="text-subtitle text-muted">Altere a sua senha de acesso</p>
                </div>
            </div>
        </div>

        <?= \App\Core\Message::render() ?>

        <section class="section">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><i class="bi bi-shield-lock-fill me-2"></i>Alterar senha</h4>
                        </div>
                        <div class="card-body">
                            <form action="<?= url('/conta/seguranca') ?>" method="post">
                                <?= csrf_input() ?>
                                <!-- Ajuda gerenciadores de senha a associar a conta -->
                                <input type="hidden" name="username" autocomplete="username"
                                       value="<?= $this->e($user->getEmail()) ?>">

                                <div class="form-group">
                                    <label for="current_password" class="form-label">Senha atual</label>
                                    <input type="password" name="current_password" id="current_password"
                                           class="form-control" required autocomplete="current-password">
                                </div>

                                <div class="form-group">
                                    <label for="password" class="form-label">Nova senha</label>
                                    <input type="password" name="password" id="password" class="form-control" required
                                           minlength="<?= $passwordMin ?>" maxlength="<?= $passwordMax ?>"
                                           autocomplete="new-password">
                                    <small class="text-muted">Entre <?= $passwordMin ?> e <?= $passwordMax ?> caracteres.</small>
                                </div>

                                <div class="form-group">
                                    <label for="password_confirm" class="form-label">Confirmar nova senha</label>
                                    <input type="password" name="password_confirm" id="password_confirm" class="form-control"
                                           required minlength="<?= $passwordMin ?>" maxlength="<?= $passwordMax ?>"
                                           autocomplete="new-password">
                                </div>

                                <div class="form-group mt-4">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle-fill me-1"></i> Alterar senha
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
