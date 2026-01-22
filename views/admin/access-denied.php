<div class="card">
    <div class="card-body text-center">
        <i class="fas fa-lock" style="font-size: 4rem; color: #dc3545; margin-bottom: 1rem;"></i>
        <h2>Zugriff verweigert</h2>
        <p class="text-muted mb-3">Sie benötigen einen gültigen Admin-Key, um auf diesen Bereich zuzugreifen.</p>
        
        <div class="alert alert-error">
            <i class="fas fa-info-circle"></i>
            Fügen Sie den Admin-Key als Query-Parameter hinzu: <code>?key=IHR_ADMIN_KEY</code>
        </div>
        
        <p class="text-muted">
            <small>
                Beispiel: <code><?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>?key=demo-admin-key-123</code>
            </small>
        </p>
    </div>
</div>