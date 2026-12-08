<?php
/**
 * Itens de gerenciamento do menu lateral, exibidos conforme as permissões do perfil.
 *
 * @var string $menuActive
 * @var string $submenuActive
 * @var bool   $showTickets  exibe o item "Chamados" (o layout do técnico já tem o seu próprio)
 */

use App\Core\Auth;
use App\Core\Permission;

$showTickets = $showTickets ?? true;

$items = [
    [
        'key' => 'chamados', 'label' => 'Chamados', 'icon' => 'bi-ticket-detailed-fill',
        'visible' => $showTickets && Auth::hasPermission(Permission::VIEW_ALL_TICKETS),
        'links' => [
            ['novo', 'Novo', '/tecnico/chamados/cadastrar', Auth::hasPermission(Permission::OPEN_TICKET)],
            ['todos', 'Todos', '/tecnico/chamados', true],
        ],
    ],
    [
        'key' => 'usuarios', 'label' => 'Usuários', 'icon' => 'bi-people-fill',
        'visible' => Auth::hasPermission(Permission::VIEW_USERS),
        'links' => [
            ['novo', 'Novo', '/tecnico/usuarios/cadastrar', Auth::hasPermission(Permission::CREATE_USER)],
            ['todos', 'Todos', '/tecnico/usuarios', true],
        ],
    ],
    [
        'key' => 'perfis', 'label' => 'Perfis de acesso', 'icon' => 'bi-shield-fill',
        'visible' => Auth::hasPermission(Permission::VIEW_ROLES),
        'links' => [
            ['novo', 'Novo', '/admin/perfis/cadastrar', Auth::hasPermission(Permission::CREATE_ROLE)],
            ['todos', 'Todos', '/admin/perfis', true],
        ],
    ],
    [
        'key' => 'departamentos', 'label' => 'Departamentos', 'icon' => 'bi-diagram-3-fill',
        'visible' => Auth::hasPermission(Permission::VIEW_DEPARTMENTS),
        'links' => [
            ['novo', 'Novo', '/admin/departamentos/cadastrar', Auth::hasPermission(Permission::CREATE_DEPARTMENT)],
            ['todos', 'Todos', '/admin/departamentos', true],
        ],
    ],
    [
        'key' => 'escolas', 'label' => 'Escolas', 'icon' => 'bi-building',
        'visible' => Auth::hasPermission(Permission::VIEW_SCHOOLS),
        'links' => [
            ['nova', 'Nova', '/tecnico/escolas/cadastrar', Auth::hasPermission(Permission::CREATE_SCHOOL)],
            ['todos', 'Todas', '/tecnico/escolas', true],
        ],
    ],
    [
        'key' => 'categorias', 'label' => 'Categorias', 'icon' => 'bi-tag-fill',
        'visible' => Auth::hasPermission(Permission::VIEW_CATEGORIES),
        'links' => [
            ['nova', 'Nova', '/tecnico/categorias/cadastrar', Auth::hasPermission(Permission::CREATE_CATEGORY)],
            ['todos', 'Todas', '/tecnico/categorias', true],
        ],
    ],
];

$items = array_filter($items, fn($item) => $item['visible']);
?>

<?php if ($items): ?>
    <li class="sidebar-title">Gerenciamento</li>

    <?php foreach ($items as $item): ?>
        <li class="sidebar-item has-sub <?= $menuActive === $item['key'] ? 'active' : '' ?>">
            <a href="#" class="sidebar-link">
                <i class="bi <?= $item['icon'] ?>"></i>
                <span><?= $item['label'] ?></span>
            </a>
            <ul class="submenu">
                <?php foreach ($item['links'] as [$sub, $label, $path, $allowed]): ?>
                    <?php if ($allowed): ?>
                        <li class="submenu-item <?= $menuActive === $item['key'] && $submenuActive === $sub ? 'active' : '' ?>">
                            <a href="<?= url($path) ?>" class="submenu-link"><?= $label ?></a>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </li>
    <?php endforeach; ?>
<?php endif; ?>
