document.addEventListener('DOMContentLoaded', function () {
    const passwordInput = document.getElementById('passwordInput');
    
    // Crear contenedor para las recomendaciones
    const recommendationsContainer = document.createElement('div');
    recommendationsContainer.id = 'passwordRecommendations';
    recommendationsContainer.classList.add('password-recommendations');
    passwordInput.parentNode.insertBefore(recommendationsContainer, passwordInput.nextSibling);

    // Evaluar la contraseña a medida que se escribe
    passwordInput.addEventListener('input', function () {
        const password = passwordInput.value;
        let recommendations = [];

        // Requisito: Longitud mínima de 8 caracteres
        if (password.length < 8) {
            recommendations.push('Utilisez au moins 8 caractères');
        }
        // Requisito: Al menos un número
        if (!/\d/.test(password)) {
            recommendations.push('Comprend au moins un numéro');
        }
        // Requisito: Al menos un carácter especial
        if (!/[^A-Za-z0-9]/.test(password)) {
            recommendations.push('Ajouter un caractère spécial');
        }
        // Requisito: Al menos una letra mayúscula
        if (!/[A-Z]/.test(password)) {
            recommendations.push('Utilisez au moins une lettre majuscule');
        }
        // Requisito: Al menos una letra minúscula
        if (!/[a-z]/.test(password)) {
            recommendations.push('Utilisez au moins une lettre minuscule');
        }

        // Actualizar la interfaz con las recomendaciones
        recommendationsContainer.innerHTML = '';
        if (recommendations.length === 0) {
            recommendationsContainer.innerHTML = '<p class="pass-strong">¡Votre mot de passe a l\'air fort!</p>';
        } else {
            let list = document.createElement('ul');
            recommendations.forEach(rec => {
                let item = document.createElement('li');
                item.textContent = rec;
                list.appendChild(item);
            });
            recommendationsContainer.appendChild(list);
        }
    });
});

function togglePassword(inputId, toggleElement) {
    const passwordField = document.getElementById(inputId);
    if (passwordField.type === "password") {
        passwordField.type = "text";
        toggleElement.innerHTML = '<i class="fa fa-eye-slash"></i>';
    } else {
        passwordField.type = "password";
        toggleElement.innerHTML = '<i class="fa fa-eye"></i>';
    }
}
