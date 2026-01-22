<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i> Umfragen verwalten</h2>
    </div>
    <div class="card-body">
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i>
                <?php
                $successMessage = $_GET['success'];
                if ($successMessage === 'created') {
                    echo 'Umfrage erfolgreich erstellt.';
                } elseif ($successMessage === 'deleted') {
                    echo 'Umfrage erfolgreich gelöscht.';
                } else {
                    echo htmlspecialchars(urldecode($successMessage));
                }
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <div class="mb-3">
            <a href="/?route=survey/create" class="btn btn-primary">
                <i class="fas fa-plus"></i> Neue Umfrage erstellen
            </a>
        </div>

        <?php if (empty($surveys)): ?>
            <div class="empty-state">
                <i class="fas fa-poll"></i>
                <h3>Noch keine Umfragen</h3>
                <p>Erstellen Sie Ihre erste Umfrage, um zu beginnen.</p>
                <a href="/?route=survey/create" class="btn btn-primary mt-2">
                    <i class="fas fa-plus"></i> Erste Umfrage erstellen
                </a>
            </div>
        <?php else: ?>
            <div class="survey-list">
                <?php foreach ($surveys as $survey): ?>
                    <div class="survey-item">
                        <div class="survey-info">
                            <div class="survey-question">
                                <?= htmlspecialchars($survey->question) ?>
                            </div>
                            <div class="survey-meta">
                                <i class="fas fa-vote-yea"></i> 
                                <?= $survey->voteCount ?> Stimme<?= $survey->voteCount !== 1 ? 'n' : '' ?>
                                
                                <span class="text-muted">•</span>
                                
                                <i class="fas fa-list-ul"></i>
                                <?= count($survey->options) ?> Option<?= count($survey->options) !== 1 ? 'en' : '' ?>
                                
                                <span class="text-muted">•</span>
                                
                                <i class="fas fa-calendar"></i>
                                <?= $survey->createdAt->format('d.m.Y H:i') ?>
                            </div>
                        </div>
                        
                        <div class="survey-actions">
                            <a href="/?route=survey/edit&id=<?= urlencode($survey->id) ?>" 
                               class="btn btn-secondary btn-sm" 
                               title="Bearbeiten">
                                <i class="fas fa-edit"></i> Bearbeiten
                            </a>
                            
                            <a href="/?route=survey/results&id=<?= urlencode($survey->id) ?>" 
                               class="btn btn-success btn-sm" 
                               title="Ergebnisse">
                                <i class="fas fa-chart-bar"></i> Ergebnisse
                            </a>
                            
                            <a href="/?route=survey/live&id=<?= urlencode($survey->id) ?>" 
                               class="btn btn-warning btn-sm" 
                               title="Live View">
                                <i class="fas fa-tv"></i> Live View
                            </a>
                            
                            <?php if ($survey->voteCount > 0): ?>
                            <a href="/?route=survey/clear-votes&id=<?= urlencode($survey->id) ?>" 
                               class="btn btn-info btn-sm" 
                               title="Votes löschen">
                                <i class="fas fa-eraser"></i> Votes löschen
                            </a>
                            <?php endif; ?>
                            
                            <a href="/?route=survey/delete&id=<?= urlencode($survey->id) ?>" 
                               class="btn btn-danger btn-sm" 
                               title="Löschen"
                               onclick="return confirm('Sind Sie sicher, dass Sie diese Umfrage löschen möchten? Alle Stimmen gehen verloren.')">
                                <i class="fas fa-trash"></i> Löschen
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>