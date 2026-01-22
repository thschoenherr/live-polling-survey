<div class="answer-card">
    <div class="answer-header">
        <h1 class="answer-title">
            <i class="fas fa-vote-yea"></i>
            Live-Umfrage
        </h1>
        <p class="answer-subtitle">Ihre Stimme zählt!</p>
    </div>

    <div class="question-section">
        <div class="question-text">
            <?= htmlspecialchars($survey->question) ?>
        </div>
        <div class="question-meta">
            Wählen Sie eine Antwortoption aus
        </div>
    </div>

    <form id="vote-form" method="POST" action="/?route=vote&token=<?= urlencode($token) ?>">
        <div class="options-section">
            <ul class="options-list">
                <?php foreach ($survey->options as $index => $option): ?>
                    <li class="option-item">
                        <input 
                            type="radio" 
                            id="option-<?= $index ?>" 
                            name="option" 
                            value="<?= $index ?>" 
                            class="option-input"
                            required
                        >
                        <label for="option-<?= $index ?>" class="option-label">
                            <span class="option-number"><?= $index + 1 ?></span>
                            <span class="option-text"><?= htmlspecialchars($option) ?></span>
                            <i class="fas fa-check option-check"></i>
                        </label>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="submit-section">
            <button type="submit" class="submit-btn" id="submit-btn" disabled>
                <i class="fas fa-paper-plane"></i>
                <span class="submit-text">Stimme abgeben</span>
            </button>
        </div>
    </form>

    <div class="answer-footer">
        <p>
            <i class="fas fa-shield-alt"></i>
            Ihre Stimme wird anonym gespeichert
        </p>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('vote-form');
    const submitBtn = document.getElementById('submit-btn');
    const submitText = submitBtn.querySelector('.submit-text');
    const submitIcon = submitBtn.querySelector('i');
    const optionInputs = document.querySelectorAll('.option-input');
    
    // Enable submit button when option is selected
    optionInputs.forEach(input => {
        input.addEventListener('change', function() {
            submitBtn.disabled = false;
            
            // Add visual feedback
            submitBtn.style.transform = 'scale(1.05)';
            setTimeout(() => {
                submitBtn.style.transform = 'scale(1)';
            }, 150);
        });
    });
    
    // Handle form submission
    form.addEventListener('submit', function(e) {
        // Check if option is selected
        const selectedOption = document.querySelector('.option-input:checked');
        if (!selectedOption) {
            e.preventDefault();
            showMessage('Bitte wählen Sie eine Antwortoption aus.', 'error');
            return;
        }
        
        // Show loading state
        submitBtn.classList.add('loading');
        submitBtn.disabled = true;
        submitText.textContent = 'Wird gesendet...';
        submitIcon.className = 'fas fa-spinner';
        
        // Let the form submit normally (no preventDefault)
        // The server will handle the redirect
    });
    
    // Add touch feedback for options
    optionInputs.forEach(input => {
        const label = input.nextElementSibling;
        
        label.addEventListener('touchstart', function() {
            this.style.transform = 'scale(0.98)';
        });
        
        label.addEventListener('touchend', function() {
            this.style.transform = 'scale(1)';
        });
    });
    
    // Prevent double-tap zoom on labels
    let lastTouchEnd = 0;
    document.addEventListener('touchend', function(event) {
        const now = (new Date()).getTime();
        if (now - lastTouchEnd <= 300) {
            event.preventDefault();
        }
        lastTouchEnd = now;
    }, false);
});

function showMessage(text, type = 'info') {
    // Remove existing messages
    const existingMessages = document.querySelectorAll('.status-message');
    existingMessages.forEach(msg => msg.remove());
    
    // Create new message
    const message = document.createElement('div');
    message.className = `status-message ${type}`;
    
    let icon = 'fas fa-info-circle';
    if (type === 'error') icon = 'fas fa-exclamation-triangle';
    if (type === 'success') icon = 'fas fa-check-circle';
    if (type === 'warning') icon = 'fas fa-exclamation-circle';
    
    message.innerHTML = `
        <i class="${icon}"></i>
        <span>${text}</span>
    `;
    
    // Insert before form
    const form = document.getElementById('vote-form');
    form.parentNode.insertBefore(message, form);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (message.parentNode) {
            message.remove();
        }
    }, 5000);
}

// Add visual feedback for successful selection
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('option-input')) {
        // Add ripple effect
        const label = e.target.nextElementSibling;
        const ripple = document.createElement('div');
        ripple.style.cssText = `
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
            transform: scale(0);
            animation: ripple 0.6s linear;
            pointer-events: none;
            left: 50%;
            top: 50%;
            width: 20px;
            height: 20px;
            margin-left: -10px;
            margin-top: -10px;
        `;
        
        label.appendChild(ripple);
        
        setTimeout(() => {
            ripple.remove();
        }, 600);
    }
});

// Add CSS for ripple animation
const style = document.createElement('style');
style.textContent = `
    @keyframes ripple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
</script>