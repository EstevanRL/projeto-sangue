<section class="card center-card">
    <h1>Criar cadastro</h1>
    <p class="muted">Escolha como você vai utilizar o quiz: como aluno ou como professor.</p>
    <form data-ajax-form data-api="<?= htmlspecialchars(app_url('api/auth/register.php'), ENT_QUOTES, 'UTF-8') ?>" data-form-kind="redirect" autocomplete="on" id="registerForm">
        <div><label for="nome">Nome</label><input id="nome" name="nome" type="text" maxlength="100" autocomplete="name" required></div>
        <div><label for="email">E-mail</label><input id="email" name="email" type="email" maxlength="150" autocomplete="email" required></div>
        <div><label for="senha">Senha</label><input id="senha" name="senha" type="password" minlength="8" maxlength="256" autocomplete="new-password" required></div>
        <div><label for="perfil">Tipo de cadastro</label><select id="perfil" name="perfil" required><option value="aluno" selected>Aluno</option><option value="professor">Professor</option></select></div>
        <div id="bloodTypeField"><label for="tipo_sanguineo">Seu tipo sanguíneo</label><select id="tipo_sanguineo" name="tipo_sanguineo" required>
            <option value="">Selecione</option><option>A+</option><option>A-</option><option>B+</option><option>B-</option><option>AB+</option><option>AB-</option><option>O+</option><option>O-</option>
        </select><small class="muted">Essa informação é usada nas consultas de compatibilidade.</small></div>
        <div class="form-message" data-form-message role="status" aria-live="polite"></div>
        <button type="submit">Cadastrar</button>
    </form>
    <p class="muted">Já tem uma conta? <a href="<?= htmlspecialchars(app_url('auth/login.php'), ENT_QUOTES, 'UTF-8') ?>">Entrar</a></p>
</section>
<script src="<?= htmlspecialchars(app_url('assets/js/registration.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
