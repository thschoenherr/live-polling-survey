<div class="card">
    <div class="card-header">
        <h2 class="text-danger">
            <i class="fas fa-exclamation-triangle"></i> Umfrage löschen
        </h2>
    </div>
    <div class="card-body">
        <div class="alert alert-danger">
            <i class="fas fa-warning"></i>
            <strong>Achtung:</strong> Diese Aktion kann nicht rückgängig gemacht werden!
        </div>

        <div class="survey-preview mb-4">
            <h4>Zu löschende Umfrage:</h4>
            <div class="survey-card">
                <div class="survey-question">
                    <i class="fas fa-question-circle"></i>
                    <?= htmlspecialchars($survey->question) ?>
                </div>
                <div class="survey-details">
                    <div class="detail-item">
                        <i class="fas fa-list-ul"></i>
                        <strong>Antwortoptionen:</strong>
                        <ul class="options-list">
                            <?php foreach ($survey->options as $index => $option): ?>
                                <li><?= $index + 1 ?>. <?= htmlspecialchars($option) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="detail-item">
                        <i class="fas fa-calendar"></i>
                        <strong>Erstellt:</strong> <?= $survey->createdAt->format('d.m.Y H:i') ?>
                    </div>
                    <?php 
                    // Get current vote count
                    $voteService = new \LivePollingSurvey\Services\VoteService();
                    $voteCount = $voteService->getVoteCount($survey->id);
                    ?>
                    <div class="detail-item">
                        <i class="fas fa-vote-yea"></i>
                        <strong>Aktuelle Stimmen:</strong> 
                        <span class="vote-count <?= $voteCount > 0 ? 'has-votes' : 'no-votes' ?>">
                            <?= $voteCount ?> Stimme<?= $voteCount !== 1 ? 'n' : '' ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($voteCount > 0): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-circle"></i>
                <strong>Wichtiger Hinweis:</strong> 
                Diese Umfrage hat bereits <strong><?= $voteCount ?> Stimme<?= $voteCount !== 1 ? 'n' : '' ?></strong>. 
                Alle Abstimmungsdaten gehen unwiderruflich verloren!
            </div>
        <?php endif; ?>

        <div class="confirmation-text">
            <p><strong>Was wird gelöscht:</strong></p>
            <ul class="deletion-list">
                <li><i class="fas fa-file-alt"></i> Die Umfrage-Konfiguration</li>
                <li><i class="fas fa-vote-yea"></i> Alle Abstimmungsdaten (<?= $voteCount ?> Stimmen)</li>
                <li><i class="fas fa-users"></i> Alle Teilnehmer-Informationen</li>
                <li><i class="fas fa-chart-bar"></i> Alle Ergebnisse und Statistiken</li>
            </ul>
        </div>

        <div class="confirmation-actions">
            <form method="POST" action="/?route=survey/delete&id=<?= urlencode($survey->id) ?>" class="delete-form">
                <div class="form-group">
                    <label for="confirm-text" class="form-label">
                        <strong>Bestätigung erforderlich:</strong><br>
                        Geben Sie "<code>LÖSCHEN</code>" ein, um zu bestätigen:
                    </label>
                    <input 
                        type="text" 
                        id="confirm-text" 
                        name="confirm_text" 
                        class="form-control" 
                        placeholder="LÖSCHEN eingeben..."
                        required
                        autocomplete="off"
                    >
                </div>

                <div class="button-group">
                    <button type="submit" class="btn btn-danger" id="delete-btn" disabled>
                        <i class="fas fa-trash"></i> Umfrage endgültig löschen
                    </button>
                    
                    <a href="/?route=surveys" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Abbrechen
                    </a>
                    
                    <a href="/?route=survey/edit&id=<?= urlencode($survey->id) ?>" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Stattdessen bearbeiten
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.survey-card {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 1.5rem;
    margin: 1rem 0;
}

.survey-question {
    font-size: 1.1rem;
    font-weight: 600;
    color: #495057;
    margin-bottom: 1rem;
    display: flex;
    align-items: flex-start;
    gap: 0.5rem;
}

.survey-details {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.detail-item {
    display: flex;
    align-items: flex-start;
    gap: 0.5rem;
    font-size: 0.9rem;
}

.detail-item i {
    color: #6c757d;
    margin-top: 0.2rem;
    width: 16px;
}

.options-list {
    margin: 0.5rem 0 0 1.5rem;
    padding: 0;
}

.options-list li {
    margin-bottom: 0.25rem;
}

.vote-count.has-votes {
    color: #dc3545;
    font-weight: bold;
}

.vote-count.no-votes {
    color: #6c757d;
}

.confirmation-text {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    border-radius: 8px;
    padding: 1rem;
    margin: 1.5rem 0;
}

.deletion-list {
    margin: 0.5rem 0 0 0;
    padding: 0;
    list-style: none;
}

.deletion-list li {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
    color: #495057;
}

.deletion-list i {
    color: #dc3545;
    width: 16px;
}

.confirmation-actions {
    border-top: 1px solid #e9ecef;
    padding-top: 1.5rem;
    margin-top: 1.5rem;
}

.delete-form .form-group {
    margin-bottom: 1.5rem;
}

.button-group {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

@media (max-width: 768px) {
    .button-group {
        flex-direction: column;
    }
    
    .button-group .btn {
        width: 100%;
        justify-content: center;
    }
    
    .survey-details {
        font-size: 0.85rem;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const confirmInput = document.getElementById('confirm-text');
    const deleteBtn = document.getElementById('delete-btn');
    const deleteForm = document.querySelector('.delete-form');
    
    // Enable/disable delete button based on confirmation text
    confirmInput.addEventListener('input', function() {
        const isValid = this.value.trim().toUpperCase() === 'LÖSCHEN';
        deleteBtn.disabled = !isValid;
        
        if (isValid) {
            deleteBtn.classList.remove('btn-secondary');
            deleteBtn.classList.add('btn-danger');
        } else {
            deleteBtn.classList.remove('btn-danger');
            deleteBtn.classList.add('btn-secondary');
        }
    });
    
    // Final confirmation on form submit
    deleteForm.addEventListener('submit', function(e) {
        const confirmText = confirmInput.value.trim().toUpperCase();
        
        if (confirmText !== 'LÖSCHEN') {
            e.preventDefault();
            alert('Bitte geben Sie "LÖSCHEN" ein, um zu bestätigen.');
            confirmInput.focus();
            return;
        }
        
        const finalConfirm = confirm(
            'Sind Sie absolut sicher, dass Sie diese Umfrage löschen möchten?\n\n' +
            'Diese Aktion kann NICHT rückgängig gemacht werden!\n\n' +
            '<?= $voteCount ?> Stimme<?= $voteCount !== 1 ? 'n' : '' ?> gehen verloren.'
        );
        
        if (!finalConfirm) {
            e.preventDefault();
        }
    });
    
    // Focus on confirmation input
    confirmInput.focus();
    
    // Prevent accidental form submission with Enter
    confirmInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (this.value.trim().toUpperCase() === 'LÖSCHEN') {
                deleteBtn.click();
            }
        }
    });
});
</script>