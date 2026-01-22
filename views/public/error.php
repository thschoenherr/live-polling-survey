<div class="error-card">
    <div class="error-icon">
        <i class="fas fa-exclamation-triangle"></i>
    </div>
    
    <h1 class="error-title">Fehler</h1>
    
    <div class="error-message">
        <p><?= htmlspecialchars($message) ?></p>
    </div>
    
    <div class="status-message error">
        <i class="fas fa-exclamation-circle"></i>
        <span>Bitte versuchen Sie es erneut oder wenden Sie sich an den Veranstalter</span>
    </div>
    
    <div class="error-actions">
        <a href="javascript:history.back()" class="retry-btn">
            <i class="fas fa-arrow-left"></i>
            Zurück
        </a>
        
        <button type="button" class="retry-btn" onclick="window.location.reload()">
            <i class="fas fa-sync-alt"></i>
            Seite neu laden
        </button>
    </div>
    
    <div class="answer-footer">
        <p>
            <i class="fas fa-life-ring"></i>
            Bei anhaltenden Problemen wenden Sie sich an den Support
        </p>
    </div>
</div>

<style>
.error-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin: 1.5rem 0;
    flex-wrap: wrap;
}

@media (max-width: 480px) {
    .error-actions {
        flex-direction: column;
    }
    
    .retry-btn {
        width: 100%;
        justify-content: center;
    }
}
</style>