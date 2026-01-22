<div class="card">
    <div class="card-body text-center">
        <i class="fas fa-exclamation-triangle" style="font-size: 4rem; color: #dc3545; margin-bottom: 1rem;"></i>
        <h2>Fehler</h2>
        <p class="text-muted mb-3"><?= htmlspecialchars($message) ?></p>
        
        <div class="mt-3">
            <a href="/?route=surveys" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Zurück zur Übersicht
            </a>
        </div>
    </div>
</div>