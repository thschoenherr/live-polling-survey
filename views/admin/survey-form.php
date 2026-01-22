<div class="card">
    <div class="card-header">
        <h2>
            <i class="fas fa-<?= $survey ? 'edit' : 'plus' ?>"></i>
            <?= $survey ? 'Umfrage bearbeiten' : 'Neue Umfrage erstellen' ?>
        </h2>
    </div>
    <div class="card-body">
        <?php if ($survey && $survey->options !== ($_POST['options'] ?? [])): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Hinweis:</strong> Änderungen an den Antwortoptionen setzen alle bisherigen Stimmen zurück.
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= htmlspecialchars($action) ?>" class="survey-form">
            <div class="form-group">
                <label for="question" class="form-label">
                    <i class="fas fa-question-circle"></i> Frage *
                </label>
                <textarea 
                    id="question" 
                    name="question" 
                    class="form-control <?= in_array('Die Frage darf nicht leer sein.', $errors ?? []) ? 'is-invalid' : '' ?>"
                    rows="3"
                    placeholder="Geben Sie hier Ihre Umfragefrage ein..."
                    required
                    maxlength="500"
                ><?= htmlspecialchars($survey->question ?? $_POST['question'] ?? '') ?></textarea>
                <small class="form-text text-muted">
                    Maximal 500 Zeichen. Formulieren Sie die Frage klar und verständlich.
                </small>
            </div>

            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-list-ul"></i> Antwortoptionen *
                </label>
                <small class="form-text text-muted mb-2">
                    Mindestens 1, maximal 10 Antwortoptionen. Leere Optionen werden automatisch entfernt.
                </small>
                
                <div id="options-container">
                    <?php 
                    $options = $survey->options ?? [];
                    if (isset($_POST['question'])) {
                        // Form was submitted, use POST data
                        $options = [];
                        for ($i = 1; $i <= 10; $i++) {
                            $option = $_POST["option_{$i}"] ?? '';
                            if (!empty(trim($option))) {
                                $options[] = $option;
                            }
                        }
                    }
                    
                    // Ensure at least 2 empty options for new surveys
                    if (empty($options)) {
                        $options = ['', ''];
                    }
                    
                    // Add empty slots up to 10
                    while (count($options) < 10) {
                        $options[] = '';
                    }
                    ?>
                    
                    <?php for ($i = 0; $i < 10; $i++): ?>
                        <div class="option-input-group mb-2">
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">
                                        <i class="fas fa-circle" style="font-size: 0.6rem;"></i>
                                    </span>
                                </div>
                                <input 
                                    type="text" 
                                    name="option_<?= $i + 1 ?>" 
                                    class="form-control option-input"
                                    placeholder="Option <?= $i + 1 ?><?= $i < 2 ? ' (erforderlich)' : ' (optional)' ?>"
                                    value="<?= htmlspecialchars($options[$i] ?? '') ?>"
                                    maxlength="200"
                                    <?= $i < 2 ? 'required' : '' ?>
                                >
                                <?php if ($i >= 2): ?>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary remove-option" title="Option entfernen">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
                
                <button type="button" id="add-option" class="btn btn-outline-primary btn-sm mt-2">
                    <i class="fas fa-plus"></i> Option hinzufügen
                </button>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    <?= $survey ? 'Umfrage aktualisieren' : 'Umfrage erstellen' ?>
                </button>
                
                <a href="/?route=surveys" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Zurück zur Liste
                </a>
                
                <?php if ($survey): ?>
                    <a href="/?route=survey/results&id=<?= urlencode($survey->id) ?>" class="btn btn-success">
                        <i class="fas fa-chart-bar"></i> Ergebnisse anzeigen
                    </a>
                    
                    <a href="/?route=survey/live&id=<?= urlencode($survey->id) ?>" class="btn btn-warning">
                        <i class="fas fa-tv"></i> Live View
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<style>
.survey-form .form-group {
    margin-bottom: 2rem;
}

.option-input-group {
    position: relative;
}

.input-group-prepend .input-group-text {
    background-color: #f8f9fa;
    border-color: #e9ecef;
    color: #6c757d;
}

.option-input {
    transition: all 0.2s;
}

.option-input:focus {
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.remove-option {
    border-left: none;
}

.form-actions {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    padding-top: 1rem;
    border-top: 1px solid #e9ecef;
    margin-top: 2rem;
}

.form-text {
    font-size: 0.875rem;
    color: #6c757d;
}

@media (max-width: 768px) {
    .form-actions {
        flex-direction: column;
    }
    
    .form-actions .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const optionsContainer = document.getElementById('options-container');
    const addOptionBtn = document.getElementById('add-option');
    
    // Add option functionality
    addOptionBtn.addEventListener('click', function() {
        const optionInputs = optionsContainer.querySelectorAll('.option-input');
        let nextEmptyIndex = -1;
        
        // Find first empty option
        for (let i = 0; i < optionInputs.length; i++) {
            if (!optionInputs[i].value.trim()) {
                nextEmptyIndex = i;
                break;
            }
        }
        
        if (nextEmptyIndex !== -1 && nextEmptyIndex < 9) {
            optionInputs[nextEmptyIndex].focus();
        } else if (nextEmptyIndex === -1) {
            // All filled, focus on last one
            optionInputs[Math.min(9, optionInputs.length - 1)].focus();
        }
    });
    
    // Remove option functionality
    optionsContainer.addEventListener('click', function(e) {
        if (e.target.closest('.remove-option')) {
            const input = e.target.closest('.option-input-group').querySelector('.option-input');
            input.value = '';
            input.focus();
        }
    });
    
    // Auto-expand options as user types
    optionsContainer.addEventListener('input', function(e) {
        if (e.target.classList.contains('option-input')) {
            const allInputs = optionsContainer.querySelectorAll('.option-input');
            const currentIndex = Array.from(allInputs).indexOf(e.target);
            
            // If user typed in the last visible non-empty option, show next option
            if (e.target.value.trim() && currentIndex < 9) {
                const nextInput = allInputs[currentIndex + 1];
                if (nextInput && !nextInput.value.trim()) {
                    nextInput.closest('.option-input-group').style.display = 'block';
                }
            }
        }
    });
    
    // Initially hide empty options beyond the first 2
    const allOptionGroups = optionsContainer.querySelectorAll('.option-input-group');
    allOptionGroups.forEach((group, index) => {
        const input = group.querySelector('.option-input');
        if (index >= 2 && !input.value.trim()) {
            group.style.display = 'none';
        }
    });
    
    // Show options that have values
    allOptionGroups.forEach((group, index) => {
        const input = group.querySelector('.option-input');
        if (input.value.trim()) {
            group.style.display = 'block';
        }
    });
    
    // Form validation
    const form = document.querySelector('.survey-form');
    form.addEventListener('submit', function(e) {
        const question = document.getElementById('question').value.trim();
        const optionInputs = optionsContainer.querySelectorAll('.option-input');
        
        let filledOptions = 0;
        optionInputs.forEach(input => {
            if (input.value.trim()) {
                filledOptions++;
            }
        });
        
        if (!question) {
            alert('Bitte geben Sie eine Frage ein.');
            e.preventDefault();
            return;
        }
        
        if (filledOptions < 1) {
            alert('Bitte geben Sie mindestens eine Antwortoption ein.');
            e.preventDefault();
            return;
        }
        
        if (filledOptions > 10) {
            alert('Maximal 10 Antwortoptionen sind erlaubt.');
            e.preventDefault();
            return;
        }
    });
});
</script>