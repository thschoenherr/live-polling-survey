<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Live-Polling Survey') ?></title>
    <link rel="stylesheet" href="/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <header class="admin-header">
        <div class="container">
            <h1><i class="fas fa-poll"></i> Live-Polling Survey</h1>
            <nav class="admin-nav">
                <a href="/?route=surveys" class="nav-link">
                    <i class="fas fa-list"></i> Umfragen
                </a>
                <a href="/?route=survey/create" class="nav-link">
                    <i class="fas fa-plus"></i> Neue Umfrage
                </a>
            </nav>
        </div>
    </header>

    <main class="admin-main">
        <div class="container">
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php
                    switch ($_GET['success']) {
                        case 'created':
                            echo 'Umfrage erfolgreich erstellt.';
                            break;
                        case 'deleted':
                            echo 'Umfrage erfolgreich gelöscht.';
                            break;
                        default:
                            echo htmlspecialchars(urldecode($_GET['success']));
                    }
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($errors) && !empty($errors)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php include $templatePath; ?>
        </div>
    </main>

    <footer class="admin-footer">
        <div class="container">
            <p>&copy; 2024 Live-Polling Survey Tool</p>
        </div>
    </footer>

    <script src="/assets/js/admin.js"></script>
</body>
</html>