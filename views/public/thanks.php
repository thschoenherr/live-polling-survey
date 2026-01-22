<div class="thanks-card">
    <div class="thanks-icon">
        <i class="fas fa-check-circle"></i>
    </div>
    
    <h1 class="thanks-title">Vielen Dank!</h1>
    
    <div class="thanks-message">
        <p>Ihre Stimme wurde erfolgreich gespeichert.</p>
        <p>Die Ergebnisse werden in Echtzeit aktualisiert.</p>
    </div>
    
    <div class="thanks-actions">
        <div class="status-message success">
            <i class="fas fa-shield-alt"></i>
            <span>Ihre Stimme wurde anonym und sicher gespeichert</span>
        </div>
    </div>
    
    <div class="answer-footer">
        <p>
            <i class="fas fa-heart"></i>
            Danke für Ihre Teilnahme an dieser Live-Umfrage!
        </p>
    </div>
</div>

<script>
// Add confetti effect
document.addEventListener('DOMContentLoaded', function() {
    // Simple confetti effect
    createConfetti();
    
    // Auto-close after 10 seconds (optional)
    setTimeout(() => {
        if (window.history.length > 1) {
            // Go back if there's history
            window.history.back();
        } else {
            // Close window if opened in new tab/window
            window.close();
        }
    }, 10000);
});

function createConfetti() {
    const colors = ['#667eea', '#764ba2', '#f093fb', '#f5576c', '#4facfe', '#00f2fe', '#43e97b', '#38f9d7'];
    const confettiCount = 50;
    
    for (let i = 0; i < confettiCount; i++) {
        setTimeout(() => {
            const confetti = document.createElement('div');
            confetti.style.cssText = `
                position: fixed;
                width: 10px;
                height: 10px;
                background: ${colors[Math.floor(Math.random() * colors.length)]};
                left: ${Math.random() * 100}vw;
                top: -10px;
                border-radius: 50%;
                pointer-events: none;
                z-index: 10000;
                animation: confetti-fall 3s linear forwards;
            `;
            
            document.body.appendChild(confetti);
            
            setTimeout(() => {
                confetti.remove();
            }, 3000);
        }, i * 100);
    }
}

// Add CSS for confetti animation
const style = document.createElement('style');
style.textContent = `
    @keyframes confetti-fall {
        0% {
            transform: translateY(-10px) rotate(0deg);
            opacity: 1;
        }
        100% {
            transform: translateY(100vh) rotate(360deg);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
</script>