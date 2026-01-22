/**
 * Live-Polling Survey - Answer Page JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize answer page functionality
    initializeAnswerPage();
});

function initializeAnswerPage() {
    // Prevent zoom on double tap (iOS Safari)
    let lastTouchEnd = 0;
    document.addEventListener('touchend', function(event) {
        const now = (new Date()).getTime();
        if (now - lastTouchEnd <= 300) {
            event.preventDefault();
        }
        lastTouchEnd = now;
    }, false);
    
    // Add haptic feedback for option selection (if supported)
    const optionInputs = document.querySelectorAll('.option-input');
    optionInputs.forEach(input => {
        input.addEventListener('change', function() {
            // Haptic feedback for iOS
            if (window.navigator && window.navigator.vibrate) {
                window.navigator.vibrate(50);
            }
            
            // Visual feedback
            const label = this.nextElementSibling;
            if (label) {
                label.style.transform = 'scale(1.02)';
                setTimeout(() => {
                    label.style.transform = 'scale(1)';
                }, 150);
            }
        });
    });
    
    // Improve touch responsiveness
    const optionLabels = document.querySelectorAll('.option-label');
    optionLabels.forEach(label => {
        // Add touch start/end events for better mobile experience
        label.addEventListener('touchstart', function(e) {
            this.style.transform = 'scale(0.98)';
            this.style.transition = 'transform 0.1s ease';
        });
        
        label.addEventListener('touchend', function(e) {
            this.style.transform = 'scale(1)';
            setTimeout(() => {
                this.style.transition = 'all 0.3s ease';
            }, 100);
        });
        
        label.addEventListener('touchcancel', function(e) {
            this.style.transform = 'scale(1)';
            this.style.transition = 'all 0.3s ease';
        });
    });
    
    // Auto-focus and keyboard navigation
    const firstOption = document.querySelector('.option-input');
    if (firstOption) {
        // Focus first option for keyboard users
        setTimeout(() => {
            firstOption.focus();
        }, 500);
    }
    
    // Keyboard navigation
    document.addEventListener('keydown', function(e) {
        const currentFocus = document.activeElement;
        const options = Array.from(document.querySelectorAll('.option-input'));
        const currentIndex = options.indexOf(currentFocus);
        
        switch (e.key) {
            case 'ArrowDown':
            case 'ArrowRight':
                e.preventDefault();
                const nextIndex = (currentIndex + 1) % options.length;
                options[nextIndex].focus();
                break;
                
            case 'ArrowUp':
            case 'ArrowLeft':
                e.preventDefault();
                const prevIndex = currentIndex > 0 ? currentIndex - 1 : options.length - 1;
                options[prevIndex].focus();
                break;
                
            case 'Enter':
            case ' ':
                if (currentFocus && currentFocus.classList.contains('option-input')) {
                    e.preventDefault();
                    currentFocus.checked = true;
                    currentFocus.dispatchEvent(new Event('change'));
                    
                    // Auto-submit after selection (optional)
                    setTimeout(() => {
                        const submitBtn = document.getElementById('submit-btn');
                        if (submitBtn && !submitBtn.disabled) {
                            submitBtn.focus();
                        }
                    }, 300);
                }
                break;
        }
    });
    
    // Add loading states and better error handling
    const form = document.getElementById('vote-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            // Add additional client-side validation
            const selectedOption = document.querySelector('.option-input:checked');
            if (!selectedOption) {
                e.preventDefault();
                showNotification('Bitte wählen Sie eine Antwortoption aus.', 'warning');
                return;
            }
            
            // Show loading overlay
            showLoadingOverlay();
        });
    }
    
    // Add network status monitoring
    window.addEventListener('online', function() {
        hideNetworkWarning();
    });
    
    window.addEventListener('offline', function() {
        showNetworkWarning();
    });
    
    // Check initial network status
    if (!navigator.onLine) {
        showNetworkWarning();
    }
}

function showLoadingOverlay() {
    let overlay = document.getElementById('loading-overlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'loading-overlay';
        overlay.innerHTML = `
            <div class="loading-content">
                <div class="loading-spinner">
                    <i class="fas fa-spinner fa-spin"></i>
                </div>
                <p>Stimme wird übertragen...</p>
            </div>
        `;
        overlay.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            backdrop-filter: blur(5px);
        `;
        
        const loadingContent = overlay.querySelector('.loading-content');
        if (loadingContent) {
            loadingContent.style.cssText = `
                background: white;
                padding: 2rem;
                border-radius: 15px;
                text-align: center;
                box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
                color: #495057;
            `;
        }
        
        const spinner = overlay.querySelector('.loading-spinner i');
        if (spinner) {
            spinner.style.cssText = `
                font-size: 2rem;
                color: #667eea;
                margin-bottom: 1rem;
            `;
        }
        
        document.body.appendChild(overlay);
    }
    
    overlay.style.display = 'flex';
}

function hideLoadingOverlay() {
    const overlay = document.getElementById('loading-overlay');
    if (overlay) {
        overlay.style.display = 'none';
    }
}

function showNetworkWarning() {
    let warning = document.getElementById('network-warning');
    if (!warning) {
        warning = document.createElement('div');
        warning.id = 'network-warning';
        warning.className = 'status-message warning';
        warning.innerHTML = `
            <i class="fas fa-wifi"></i>
            <span>Keine Internetverbindung. Bitte prüfen Sie Ihre Verbindung.</span>
        `;
        warning.style.cssText = `
            position: fixed;
            top: 1rem;
            left: 1rem;
            right: 1rem;
            z-index: 9999;
            animation: slideDown 0.3s ease;
        `;
        
        document.body.appendChild(warning);
    }
    
    warning.style.display = 'flex';
}

function hideNetworkWarning() {
    const warning = document.getElementById('network-warning');
    if (warning) {
        warning.style.display = 'none';
    }
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    
    let icon = 'fas fa-info-circle';
    let bgColor = '#17a2b8';
    
    switch (type) {
        case 'success':
            icon = 'fas fa-check-circle';
            bgColor = '#28a745';
            break;
        case 'error':
            icon = 'fas fa-exclamation-triangle';
            bgColor = '#dc3545';
            break;
        case 'warning':
            icon = 'fas fa-exclamation-circle';
            bgColor = '#ffc107';
            break;
    }
    
    notification.innerHTML = `
        <i class="${icon}"></i>
        <span>${message}</span>
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 1rem;
        left: 1rem;
        right: 1rem;
        background: ${bgColor};
        color: white;
        padding: 1rem;
        border-radius: 8px;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        z-index: 10001;
        animation: slideDown 0.3s ease;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    `;
    
    document.body.appendChild(notification);
    
    // Auto-remove after 4 seconds
    setTimeout(() => {
        notification.style.animation = 'slideUp 0.3s ease';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 300);
    }, 4000);
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideDown {
        from {
            transform: translateY(-100%);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
    
    @keyframes slideUp {
        from {
            transform: translateY(0);
            opacity: 1;
        }
        to {
            transform: translateY(-100%);
            opacity: 0;
        }
    }
    
    .option-input:focus + .option-label {
        outline: 2px solid #667eea;
        outline-offset: 2px;
    }
    
    @media (prefers-reduced-motion: reduce) {
        * {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
        }
    }
`;
document.head.appendChild(style);