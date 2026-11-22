 // Toggle Password Visibility
 document.querySelector('.password-toggle').addEventListener('click', function() {
    const passwordInput = document.getElementById('passwordInput');
    const isPassword = passwordInput.type === 'password';
    
    passwordInput.type = isPassword ? 'text' : 'password';
    this.classList.toggle('active');
});

// Form Submission Handler
document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const button = this.querySelector('.submit-button');
    
    button.classList.add('loading');
    button.disabled = true;

    // Simular carga
    setTimeout(() => {
        button.classList.remove('loading');
        button.disabled = false;
    }, 2000);
});