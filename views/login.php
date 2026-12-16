<section class="page-header">
    <div>
        <h1>Logowanie i Rejestracja</h1>
        <p class="subtitle">Zaloguj się lub utwórz bezpłatne konto, aby zgłaszać drużyny, zarządzać kadrą lub uruchomić własną ligę.</p>
    </div>
</section>

<div class="grid-two-col">
    <div class="card">
        <h2>Logowanie</h2>
        <form method="post" action="index.php?page=login" class="form-stack">
            <?= CsrfService::inputField() ?>
            <input type="hidden" name="auth_action" value="login">

            <div class="form-group">
                <label for="login_email">Adres e-mail</label>
                <input type="email" id="login_email" name="email" placeholder="twoj@email.pl" required>
            </div>

            <div class="form-group">
                <label for="login_password">Hasło</label>
                <input type="password" id="login_password" name="password" required>
            </div>

            <button type="submit" class="btn btn-primary">Zaloguj się</button>
        </form>
    </div>

    <div class="card">
        <h2>Rejestracja Nowego Konta</h2>
        <form method="post" action="index.php?page=login" class="form-stack">
            <?= CsrfService::inputField() ?>
            <input type="hidden" name="auth_action" value="register">

            <div class="form-row">
                <div class="form-group">
                    <label for="reg_first_name">Imię</label>
                    <input type="text" id="reg_first_name" name="first_name" placeholder="np. Jan" required>
                </div>
                <div class="form-group">
                    <label for="reg_last_name">Nazwisko</label>
                    <input type="text" id="reg_last_name" name="last_name" placeholder="np. Kowalski" required>
                </div>
            </div>

            <div class="form-group">
                <label for="reg_email">Adres e-mail</label>
                <input type="email" id="reg_email" name="email" placeholder="jan@example.com" required>
            </div>

            <div class="form-group">
                <label for="reg_password">Hasło (min. 8 znaków, litera i cyfra)</label>
                <input type="password" id="reg_password" name="password" minlength="8" data-password-strength="reg_strength" required>
                <div class="password-strength" id="reg_strength">
                    <div class="password-strength-bar"><span></span></div>
                    <small class="muted">Użyj co najmniej 8 znaków, w tym litery i cyfry.</small>
                </div>
            </div>

            <div class="form-group">
                <label for="reg_password_confirm">Powtórz hasło</label>
                <input type="password" id="reg_password_confirm" name="password_confirm" minlength="8" required>
            </div>

            <button type="submit" class="btn btn-primary">Utwórz konto i zaloguj</button>
        </form>
    </div>
</div>
