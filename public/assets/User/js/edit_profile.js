class PasswordManager {
    constructor() {
        this.passwordInput = document.getElementById('password');
        this.toggleButton = document.querySelector('.password-toggle');
        this.strengthBar = document.querySelector('.strength-progress');
        this.strengthLabel = document.querySelector('.strength-label');
        this.criteriaItems = document.querySelectorAll('.criteria-item');

        this.setupEventListeners();
    }

    setupEventListeners() {
        // Toggle password visibility
        this.toggleButton.addEventListener('click', () => this.togglePasswordVisibility());
        
        // Password input analysis
        this.passwordInput.addEventListener('input', () => this.analyzePassword());
    }

    togglePasswordVisibility() {
        const type = this.passwordInput.type === 'password' ? 'text' : 'password';
        this.passwordInput.type = type;
        this.toggleButton.innerHTML = type === 'password' ? 
            '<i class="bi bi-eye"></i>' : 
            '<i class="bi bi-eye-slash"></i>';
    }

    analyzePassword() {
        const password = this.passwordInput.value;
        const strength = this.calculateStrength(password);
        
        this.updateStrengthIndicator(strength);
        this.updateCriteriaChecklist(password);
    }

    calculateStrength(password) {
        let strength = 0;
        
        // Criteria checks
        const hasMinLength = password.length >= 8;
        const hasUpperCase = /[A-Z]/.test(password);
        const hasLowerCase = /[a-z]/.test(password);
        const hasNumber = /\d/.test(password);
        const hasSpecialChar = /[!@#$%^&*(),.?":{}|<>]/.test(password);

        strength += hasMinLength ? 1 : 0;
        strength += hasUpperCase ? 1 : 0;
        strength += hasLowerCase ? 1 : 0;
        strength += hasNumber ? 1 : 0;
        strength += hasSpecialChar ? 1 : 0;

        return strength;
    }

    updateStrengthIndicator(strength) {
        const width = (strength / 5) * 100;
        this.strengthBar.style.width = `${width}%`;
        
        // Update color and label
        const strengthLevels = {
            0: { color: '#dc3545', label: 'Très faible' },
            1: { color: '#dc3545', label: 'Faible' },
            2: { color: '#ffc107', label: 'Moyen' },
            3: { color: '#17a2b8', label: 'Bon' },
            4: { color: '#28a745', label: 'Fort' },
            5: { color: '#28a745', label: 'Très fort' }
        };
        
        const level = Math.min(Math.floor(strength), 5);
        this.strengthBar.style.backgroundColor = strengthLevels[level].color;
        this.strengthLabel.textContent = strengthLevels[level].label;
    }

    updateCriteriaChecklist(password) {
        this.criteriaItems.forEach(item => {
            const criterion = item.dataset.criterion;
            let isValid = false;

            switch(criterion) {
                case 'length':
                    isValid = password.length >= 8;
                    break;
                case 'uppercase':
                    isValid = /[A-Z]/.test(password);
                    break;
                case 'lowercase':
                    isValid = /[a-z]/.test(password);
                    break;
                case 'number':
                    isValid = /\d/.test(password);
                    break;
                case 'special':
                    isValid = /[!@#$%^&*(),.?":{}|<>]/.test(password);
                    break;
            }

            const icon = item.querySelector('i');
            icon.className = isValid ? 'bi bi-check-circle-fill text-success' : 'bi bi-circle';
        });
    }
}

class ProfileManager {
    constructor() {
        this.form = document.getElementById('profileForm');
        this.deleteBtn = document.getElementById('deleteAccountBtn');
        this.deleteConfirmation = document.getElementById('deleteConfirmation');
        this.cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
        this.confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
        this.passwordManager = new PasswordManager();

        this.setupEventListeners();
    }

    setupEventListeners() {
        this.form.addEventListener('submit', (e) => this.handleSubmit(e));
        this.deleteBtn.addEventListener('click', () => this.toggleDeleteConfirmation(true));
        this.cancelDeleteBtn.addEventListener('click', () => this.toggleDeleteConfirmation(false));
        this.confirmDeleteBtn.addEventListener('click', () => this.handleDelete());

        // Reinitialize password manager when modal opens
        const profileModal = document.getElementById('profileModal');
        profileModal.addEventListener('shown.bs.modal', () => {
            this.passwordManager = new PasswordManager();
        });
    }

    handleSubmit(e) {
        e.preventDefault();

        const formData = new FormData(this.form);

        fetch(this.form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.showNotification('successAlert');
                bootstrap.Modal.getInstance(document.getElementById('profileModal')).hide();
            } else {
                console.error('Errores:', data.errors);
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }

    toggleDeleteConfirmation(show) {
        this.deleteConfirmation.classList.toggle('show', show);
    }

    handleDelete() {
        const csrfToken = document.getElementById('deleteCsrf').value;
        const formData = new FormData();
        formData.append('_csrf_token', csrfToken);
    
        // Obtener la URL desde el atributo de datos
        const deleteUrl = document.getElementById('profileModal').dataset.deleteUrl;
    
        fetch(deleteUrl, {  // Usar la URL obtenida
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (response.redirected) {
                window.location.href = response.url;
                return;
            }
            return response.json();
        })
        .then(data => {
            if (data && data.success) {
                window.location.href = data.redirect;
            } else if (data && data.error) {
                console.error('Error al eliminar la cuenta:', data.error);
            }
        })
        .catch(error => {
            console.error('Error en la eliminación:', error);
        });
    }

    showNotification(alertId) {
        const alert = document.getElementById(alertId);
        alert.classList.add('show');
        setTimeout(() => alert.classList.remove('show'), 3000);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    new ProfileManager();
});