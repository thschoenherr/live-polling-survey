<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title><?= htmlspecialchars($title ?? 'Live-Polling Survey') ?></title>
    <link rel="stylesheet" href="/assets/css/answer.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <meta name="theme-color" content="#667eea">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
</head>
<body class="answer-body">
    <div class="answer-container">
        <?php include $templatePath; ?>
    </div>
    
    <script src="/assets/js/answer.js"></script>
</body>
</html>