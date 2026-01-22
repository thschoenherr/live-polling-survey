/**
 * Live-Polling Survey - Admin Interface JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide success alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert-success');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.remove();
            }, 300);
        }, 5000);
    });
    
    // Confirm delete actions
    const deleteLinks = document.querySelectorAll('a[href*="delete"]');
    deleteLinks.forEach(link => {
        if (!link.onclick) { // Only if no onclick handler already set
            link.addEventListener('click', function(e) {
                if (!confirm('Sind Sie sicher, dass Sie diese Umfrage löschen möchten? Alle Stimmen gehen verloren.')) {
                    e.preventDefault();
                }
            });
        }
    });
    
    // Form validation helpers
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    isValid = false;
                } else {
                    field.classList.remove('is-invalid');
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Bitte füllen Sie alle erforderlichen Felder aus.');
            }
        });
    });
    
    // Auto-focus first input field
    const firstInput = document.querySelector('input[type="text"], textarea');
    if (firstInput) {
        firstInput.focus();
    }
});