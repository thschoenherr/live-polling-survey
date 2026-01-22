<div class="already-voted-card">
    <div class="already-voted-icon">
        <i class="fas fa-check-circle"></i>
    </div>
    
    <h1 class="already-voted-title">Bereits abgestimmt</h1>
    
    <div class="already-voted-message">
        <p>Sie haben bereits an dieser Umfrage teilgenommen.</p>
        <p>Pro Gerät ist nur eine Stimme möglich.</p>
    </div>
    
    <div class="survey-info">
        <div class="survey-question-display">
            <?= htmlspecialchars($survey->question) ?>
        </div>
        <div class="question-meta">
            <i class="fas fa-calendar"></i>
            Erstellt am <?= $survey->createdAt->format('d.m.Y H:i') ?>
        </div>
    </div>
    
    <div class="status-message warning">
        <i class="fas fa-info-circle"></i>
        <span>Ihre Stimme wurde bereits gezählt und fließt in die Live-Ergebnisse ein</span>
    </div>
    
    <div class="answer-footer">
        <p>
            <i class="fas fa-shield-alt"></i>
            Vielen Dank für Ihre Teilnahme!
        </p>
    </div>
</div>