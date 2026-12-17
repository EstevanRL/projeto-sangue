<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="app-base-url" content="<?= htmlspecialchars(APP_BASE_URL, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="description" content="Site educativo sobre tipos sanguíneos, compatibilidade, genética, gestação e doação de sangue.">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <script nonce="<?= htmlspecialchars(\App\Core\SecurityHeaders::nonce(), ENT_QUOTES, 'UTF-8') ?>">
        (function () {
            try {
                const theme = localStorage.getItem('site-theme') || 'light';
                document.documentElement.dataset.theme = theme === 'dark' ? 'dark' : 'light';
            } catch (error) {
                document.documentElement.dataset.theme = 'light';
            }
        })();
    </script>
    <?php
        $mainCssPath = dirname(__DIR__, 2) . '/assets/css/style.css';
        $mainCssVersion = is_file($mainCssPath) ? (string) filemtime($mainCssPath) : '1';
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(app_url('assets/css/style.css?v=' . rawurlencode($mainCssVersion)), ENT_QUOTES, 'UTF-8') ?>">
    <?php if (($pageView ?? '') === 'projeto'): ?>
        <?php
            $projectCssPath = dirname(__DIR__, 2) . '/assets/css/projeto.css';
            $projectCssVersion = is_file($projectCssPath) ? (string) filemtime($projectCssPath) : '1';
        ?>
        <link rel="stylesheet" href="<?= htmlspecialchars(app_url('assets/css/projeto.css?v=' . rawurlencode($projectCssVersion)), ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <script src="<?= htmlspecialchars(app_url('assets/js/path-helper.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="<?= htmlspecialchars(app_url('index.php'), ENT_QUOTES, 'UTF-8') ?>">Compatibilidade Sanguínea</a>
        <nav class="nav" aria-label="Navegação principal">
            <a href="<?= htmlspecialchars(app_url('quiz.php'), ENT_QUOTES, 'UTF-8') ?>">Quiz de genética</a>
            <?php if ($isLoggedIn): ?>
                <a href="<?= htmlspecialchars(app_url('dashboard.php'), ENT_QUOTES, 'UTF-8') ?>">Início</a>
                <?php if (($currentUser['perfil'] ?? '') === 'aluno'): ?>
                    <a href="<?= htmlspecialchars(app_url('consulta.php'), ENT_QUOTES, 'UTF-8') ?>">Consulta</a>
                    <a href="<?= htmlspecialchars(app_url('explorar.php'), ENT_QUOTES, 'UTF-8') ?>">Explorar</a>
                    <a href="<?= htmlspecialchars(app_url('historico.php'), ENT_QUOTES, 'UTF-8') ?>">Histórico</a>
                <?php endif; ?>
                <a href="<?= htmlspecialchars(app_url('info.php'), ENT_QUOTES, 'UTF-8') ?>">Entenda</a>
                <a href="<?= htmlspecialchars(app_url('projeto.php'), ENT_QUOTES, 'UTF-8') ?>">Projeto</a>
                <form class="nav-logout-form" data-ajax-logout action="<?= htmlspecialchars(app_url('api/auth/logout.php'), ENT_QUOTES, 'UTF-8') ?>" method="post">
                    <button class="nav-link-button" type="submit">Sair</button>
                </form>
            <?php else: ?>
                <a href="<?= htmlspecialchars(app_url('info.php'), ENT_QUOTES, 'UTF-8') ?>">Entenda</a>
                <a href="<?= htmlspecialchars(app_url('projeto.php'), ENT_QUOTES, 'UTF-8') ?>">Projeto</a>
                <a href="<?= htmlspecialchars(app_url('auth/login.php'), ENT_QUOTES, 'UTF-8') ?>">Entrar</a>
                <a class="nav-button" href="<?= htmlspecialchars(app_url('auth/cadastro.php'), ENT_QUOTES, 'UTF-8') ?>">Cadastrar</a>
            <?php endif; ?>
            <button type="button" class="theme-toggle" id="themeToggle" aria-label="Trocar tema" title="Trocar tema">
                <span id="themeIcon" aria-hidden="true">☾</span>
                <span id="themeLabel">Tema escuro</span>
            </button>
        </nav>
    </div>
</header>
<main class="container">
