<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-chart-bar"></i> Umfrageergebnisse</h2>
    </div>
    <div class="card-body">
        <div class="survey-question-display mb-4">
            <h3 class="question-text">
                <i class="fas fa-question-circle text-primary"></i>
                <?= htmlspecialchars($survey->question) ?>
            </h3>
            <div class="survey-meta text-muted">
                <i class="fas fa-calendar"></i> Erstellt am <?= $survey->createdAt->format('d.m.Y H:i') ?>
                <?php if ($survey->updatedAt > $survey->createdAt): ?>
                    • <i class="fas fa-edit"></i> Zuletzt bearbeitet am <?= $survey->updatedAt->format('d.m.Y H:i') ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($results['totalVotes'] === 0): ?>
            <div class="empty-state">
                <i class="fas fa-vote-yea"></i>
                <h4>Noch keine Stimmen</h4>
                <p>Teilen Sie den Link zur Antwortseite, damit Teilnehmer abstimmen können.</p>
                <div class="mt-3">
                    <a href="/?route=survey/live&id=<?= urlencode($survey->id) ?>" class="btn btn-warning">
                        <i class="fas fa-tv"></i> Live View starten
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="results-summary mb-4">
                <div class="row">
                    <div class="col-md-6">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-number"><?= $results['totalVotes'] ?></div>
                                <div class="stat-label">Gesamtstimmen</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-percentage"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-number"><?= $results['totalPercentage'] ?>%</div>
                                <div class="stat-label">Beteiligung</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="results-table-container">
                <table class="table results-table">
                    <thead>
                        <tr>
                            <th>Antwortoption</th>
                            <th class="text-center">Stimmen</th>
                            <th class="text-center">Prozent</th>
                            <th class="text-center">Balken</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results['results'] as $index => $result): ?>
                            <tr class="result-row">
                                <td class="option-text">
                                    <div class="option-label">
                                        <span class="option-number"><?= $index + 1 ?>.</span>
                                        <?= htmlspecialchars($result['option']) ?>
                                    </div>
                                </td>
                                <td class="text-center vote-count">
                                    <span class="badge badge-primary"><?= $result['count'] ?></span>
                                </td>
                                <td class="text-center percentage">
                                    <strong><?= $result['percentage'] ?>%</strong>
                                </td>
                                <td class="progress-cell">
                                    <div class="progress">
                                        <div 
                                            class="progress-bar" 
                                            role="progressbar" 
                                            style="width: <?= $result['percentage'] ?>%"
                                            aria-valuenow="<?= $result['percentage'] ?>" 
                                            aria-valuemin="0" 
                                            aria-valuemax="100"
                                        >
                                            <?php if ($result['percentage'] > 10): ?>
                                                <?= $result['percentage'] ?>%
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="results-actions mt-4">
                <div class="row">
                    <div class="col-md-6">
                        <h5><i class="fas fa-share-alt"></i> Teilen</h5>
                        <div class="share-links">
                            <a href="/?route=survey/live&id=<?= urlencode($survey->id) ?>" class="btn btn-warning btn-sm">
                                <i class="fas fa-tv"></i> Live View
                            </a>
                            <button type="button" class="btn btn-info btn-sm" onclick="copyAnswerLink()">
                                <i class="fas fa-link"></i> Antwort-Link kopieren
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h5><i class="fas fa-tools"></i> Aktionen</h5>
                        <div class="action-links">
                            <a href="/?route=survey/edit&id=<?= urlencode($survey->id) ?>" class="btn btn-secondary btn-sm">
                                <i class="fas fa-edit"></i> Bearbeiten
                            </a>
                            <button type="button" class="btn btn-success btn-sm" onclick="refreshResults()">
                                <i class="fas fa-sync-alt"></i> Aktualisieren
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="navigation-actions mt-4">
            <a href="/?route=surveys" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Zurück zur Liste
            </a>
        </div>
    </div>
</div>

<style>
.survey-question-display {
    background: #f8f9fa;
    padding: 1.5rem;
    border-radius: 8px;
    border-left: 4px solid #667eea;
}

.question-text {
    margin-bottom: 0.5rem;
    color: #495057;
    font-size: 1.2rem;
}

.stat-card {
    background: white;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.stat-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
}

.stat-content {
    flex: 1;
}

.stat-number {
    font-size: 2rem;
    font-weight: bold;
    color: #495057;
    line-height: 1;
}

.stat-label {
    color: #6c757d;
    font-size: 0.9rem;
    margin-top: 0.25rem;
}

.results-table {
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.results-table th {
    background: #f8f9fa;
    font-weight: 600;
    border-bottom: 2px solid #e9ecef;
    padding: 1rem;
}

.results-table td {
    padding: 1rem;
    vertical-align: middle;
}

.option-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.option-number {
    background: #667eea;
    color: white;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
    font-weight: bold;
    flex-shrink: 0;
}

.badge {
    padding: 0.5rem 0.75rem;
    border-radius: 6px;
    font-size: 0.9rem;
}

.badge-primary {
    background: #667eea;
    color: white;
}

.progress {
    height: 30px;
    background-color: #e9ecef;
    border-radius: 15px;
    overflow: hidden;
}

.progress-bar {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 500;
    font-size: 0.8rem;
    transition: width 0.6s ease;
}

.progress-cell {
    width: 200px;
    min-width: 200px;
}

.share-links,
.action-links {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.results-actions h5 {
    color: #495057;
    font-size: 1rem;
    margin-bottom: 0.75rem;
}

@media (max-width: 768px) {
    .results-table-container {
        overflow-x: auto;
    }
    
    .progress-cell {
        width: 150px;
        min-width: 150px;
    }
    
    .share-links,
    .action-links {
        flex-direction: column;
    }
    
    .stat-card {
        text-align: center;
        flex-direction: column;
    }
    
    .stat-icon {
        margin: 0 auto;
    }
}
</style>

<script>
function copyAnswerLink() {
    const protocol = window.location.protocol;
    const host = window.location.host;
    const path = window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/') + 1);
    const answerUrl = protocol + '//' + host + path + '?route=answer&token=<?= urlencode($survey->publicToken) ?>';
    
    if (navigator.clipboard) {
        navigator.clipboard.writeText(answerUrl).then(function() {
            alert('Antwort-Link wurde in die Zwischenablage kopiert!');
        }).catch(function() {
            fallbackCopyTextToClipboard(answerUrl);
        });
    } else {
        fallbackCopyTextToClipboard(answerUrl);
    }
}

function fallbackCopyTextToClipboard(text) {
    const textArea = document.createElement("textarea");
    textArea.value = text;
    textArea.style.position = "fixed";
    textArea.style.left = "-999999px";
    textArea.style.top = "-999999px";
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    
    try {
        document.execCommand('copy');
        alert('Antwort-Link wurde in die Zwischenablage kopiert!');
    } catch (err) {
        prompt('Kopieren Sie diesen Link:', text);
    }
    
    document.body.removeChild(textArea);
}

function refreshResults() {
    window.location.reload();
}

// Auto-refresh every 30 seconds if there are votes
<?php if ($results['totalVotes'] > 0): ?>
let autoRefreshInterval = setInterval(function() {
    // Only refresh if page is visible
    if (!document.hidden) {
        window.location.reload();
    }
}, 30000);

// Stop auto-refresh when page becomes hidden
document.addEventListener('visibilitychange', function() {
    if (document.hidden) {
        clearInterval(autoRefreshInterval);
    } else {
        autoRefreshInterval = setInterval(function() {
            if (!document.hidden) {
                window.location.reload();
            }
        }, 30000);
    }
});
<?php endif; ?>
</script>