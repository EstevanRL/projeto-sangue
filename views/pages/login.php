<section class="card center-card">
    <h1>Entrar</h1>
    <p class="muted">Acesse sua conta para consultar combinações e acompanhar seu histórico.</p>
    <form data-ajax-form data-api="<?= htmlspecialchars(app_url('api/auth/login.php'), ENT_QUOTES, 'UTF-8') ?>" data-form-kind="redirect" autocomplete="on">
        <div><label for="email">E-mail</label><input id="email" name="email" type="email" maxlength="150" autocomplete="username" required></div>
        <div><label for="senha">Senha</label><input id="senha" name="senha" type="password" maxlength="256" autocomplete="current-password" required></div>
        <div class="form-message" data-form-message role="status" aria-live="polite"></div>
        <button type="submit">Entrar</button>
    </form>
    <p class="muted">Ainda não tem cadastro? <a href="<?= htmlspecialchars(app_url('auth/cadastro.php'), ENT_QUOTES, 'UTF-8') ?>">Criar cadastro</a></p>
</section>
