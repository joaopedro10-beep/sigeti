<?php
/**
 * Menu "Conta", comum a todos os perfis.
 *
 * @var string $menuActive
 * @var string $submenuActive
 */
?>
<li class="sidebar-title">Conta</li>

<li class="sidebar-item has-sub <?= $menuActive === 'conta' ? 'active' : '' ?>">
    <a href="#" class="sidebar-link">
        <i class="bi bi-person-fill"></i>
        <span>Conta</span>
    </a>
    <ul class="submenu">
        <li class="submenu-item <?= $menuActive === 'conta' && $submenuActive === 'perfil' ? 'active' : '' ?>">
            <a href="<?= url('/conta/perfil') ?>" class="submenu-link">Perfil</a>
        </li>
        <li class="submenu-item <?= $menuActive === 'conta' && $submenuActive === 'seguranca' ? 'active' : '' ?>">
            <a href="<?= url('/conta/seguranca') ?>" class="submenu-link">Segurança</a>
        </li>
    </ul>
</li>
