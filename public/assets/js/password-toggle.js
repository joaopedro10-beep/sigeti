document.addEventListener('DOMContentLoaded', function () {
    // Liga o botão de mostrar/ocultar a um campo de senha.
    // Ignora o par quando algum elemento não existe na página
    // (ex.: o login não tem o campo "confirmar senha").
    function bindToggle(toggleId, inputId, iconId) {
        const toggle = document.getElementById(toggleId);
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);

        if (!toggle || !input || !icon) return;

        toggle.addEventListener('click', function () {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.className = show ? 'bi bi-eye' : 'bi bi-eye-slash';
        });
    }

    bindToggle('togglePassword', 'password', 'eyeIcon');
    bindToggle('toggleConfirmPassword', 'passwordConfirm', 'eyeIconConfirmPassword');
});
