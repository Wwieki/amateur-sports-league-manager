<section class="page-header">
    <div>
        <h1>Logowanie i Rejestracja</h1>
        <p class="subtitle">Dostęp do funkcji Organizatora, Trenera Drużyny, Sędziego oraz Administratora.</p>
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
                <input type="email" id="login_email" name="email" placeholder="np. organizator@liga.local" required>
            </div>

            <div class="form-group">
                <label for="login_password">Hasło</label>
                <input type="password" id="login_password" name="password" required>
            </div>

            <button type="submit" class="btn btn-primary">Zaloguj się</button>
        </form>

        <div class="demo-accounts">
            <h3>Konta testowe (hasło: <code>password</code>)</h3>
            <table class="data-table compact">
                <thead>
                    <tr>
                        <th>Rola</th>
                        <th>E-mail</th>
                        <th>Akcja</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Organizator Ligi</td>
                        <td><code>organizator@liga.local</code></td>
                        <td><button type="button" class="btn btn-outline btn-sm fill-login" data-email="organizator@liga.local">Użyj</button></td>
                    </tr>
                    <tr>
                        <td>Trener Drużyny</td>
                        <td><code>trener@liga.local</code></td>
                        <td><button type="button" class="btn btn-outline btn-sm fill-login" data-email="trener@liga.local">Użyj</button></td>
                    </tr>
                    <tr>
                        <td>Sędzia</td>
                        <td><code>sedzia@liga.local</code></td>
                        <td><button type="button" class="btn btn-outline btn-sm fill-login" data-email="sedzia@liga.local">Użyj</button></td>
                    </tr>
                    <tr>
                        <td>Administrator</td>
                        <td><code>admin@liga.local</code></td>
                        <td><button type="button" class="btn btn-outline btn-sm fill-login" data-email="admin@liga.local">Użyj</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>Rejestracja Nowego Konta</h2>
        <form method="post" action="index.php?page=login" class="form-stack">
            <?= CsrfService::inputField() ?>
            <input type="hidden" name="auth_action" value="register">

            <div class="form-group">
                <label for="reg_name">Imię i nazwisko</label>
                <input type="text" id="reg_name" name="full_name" placeholder="np. Jan Kowalski" required>
            </div>

            <div class="form-group">
                <label for="reg_email">Adres e-mail</label>
                <input type="email" id="reg_email" name="email" placeholder="jan@example.com" required>
            </div>

            <div class="form-group">
                <label for="reg_password">Hasło (min. 6 znaków)</label>
                <input type="password" id="reg_password" name="password" minlength="6" required>
            </div>

            <div class="form-group">
                <label for="reg_role">Rola w systemie</label>
                <select id="reg_role" name="role">
                    <option value="coach">Trener Drużyny</option>
                    <option value="organizer">Organizator Ligi</option>
                    <option value="referee">Sędzia</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Utwórz konto</button>
        </form>
    </div>
</div>
