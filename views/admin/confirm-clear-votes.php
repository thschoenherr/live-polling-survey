<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-eraser"></i> Stimmen löschen</h2>
    </div>
    <div class="card-body">
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Achtung!</strong> Diese Aktion kann nicht rückgängig gemacht werden.
        </div>
        
        <div class="confirmation-content">
            <h4>Umfrage:</h4>
            <p class="survey-question"><?= htmlspecialchars($survey->question) ?></p>
            
            <h4>Aktuelle Stimmen:</h4>
            <p><strong><?= $voteCount ?></strong> Stimme<?= $voteCount !== 1 ? 'n' : '' ?> werden gelöscht</p>
            
            <div class="confirmation-message">
                <p>Möchten Sie wirklich alle Stimmen für diese Umfrage löschen?</p>
                <p><strong>Die Umfrage selbst bleibt erhalten</strong> und kann mit neuen Teilnehmern wiederverwendet werden.</p>
            </div>
        </div>
        
        <div class="form-actions">
            <form method="POST" style="display: inline;">
                <input type="hidden" name="id" value="<?= htmlspecialchars($survey->id) ?>">
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-eraser"></i> Ja, alle Stimmen löschen
                </button>
            </form>
            
            <a href="/?route=surveys" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Abbrechen
            </a>
        </div>
    </div>
</div>

<style>
.confirmation-content {
    margin: 20px 0;
}

.survey-question {
    font-size: 1.1em;
    font-weight: 500;
    color: #333;
    background: #f8f9fa;
    padding: 10px;
    border-radius: 4px;
    border-left: 4px solid #007bff;
}

.confirmation-message {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    border-radius: 4px;
    padding: 15px;
    margin: 15px 0;
}

.confirmation-message p {
    margin: 5px 0;
}

.form-actions {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #dee2e6;
}

.form-actions .btn {
    margin-right: 10px;
}
</style>