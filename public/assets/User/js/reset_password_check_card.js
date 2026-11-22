const form = document.getElementById('resetForm');
const confirmation = document.getElementById('confirmation');

form.addEventListener('submit', function(e) {
    e.preventDefault();

    // Simular envío del formulario
    setTimeout(() => {
        form.style.display = 'none'; // Ocultar formulario
        confirmation.classList.add('active'); // Mostrar animación
    }, 500);
});