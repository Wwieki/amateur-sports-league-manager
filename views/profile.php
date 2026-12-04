<?php
/** @var User|null $currentUser */
?>

<section class="page-header">
    <div>
        <h1>Mój Profil</h1>
        <p class="subtitle">Zarządzanie danymi konta oraz zmiana hasła.</p>
    </div>
</section>

<?php if ($currentUser === null): ?>
    <div class="alert alert-info">
        Zaloguj się, aby uzyskać dostęp do swojego profilu. <a href="index.php?page=login">Przejdź do logowania</a>.
    </div>
<?php else: ?>
    <div class="grid-two-col">
        <div class="card">
            <h2>Dane Użytkownika</h2>
            <p class="muted" style="margin-bottom: 14px;">
                Rola w systemie: <strong><?= e($currentUser->getRoleLabel()) ?></strong>
            </p>
            <form method="post" action="index.php?page=profile" class="form-stack">
                <?= CsrfService::inputField() ?>
                <input type="hidden" name="profile_action" value="update_profile">

                <div class="form-group">
                    <label for="full_name">Imię i nazwisko</label>
                    <input type="text" id="full_name" name="full_name" value="<?= e($currentUser->fullName) ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Adres e-mail</label>
                    <input type="email" id="email" name="email" value="<?= e($currentUser->email) ?>" required>
                </div>

                <button type="submit" class="btn btn-primary">Zapisz zmiany</button>
            </form>
        </div>

        <div class="card">
            <h2>Zmiana Hasła</h2>
            <form method="post" action="index.php?page=profile" class="form-stack">
                <?= CsrfService::inputField() ?>
                <input type="hidden" name="profile_action" value="change_password">

                <div class="form-group">
                    <label for="current_password">Obecne hasło</label>
                    <input type="password" id="current_password" name="current_password" required>
                </div>

                <div class="form-group">
                    <label for="new_password">Nowe hasło (min. 6 znaków)</label>
                    <input type="password" id="new_password" name="new_password" minlength="6" required>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Powtórz nowe hasło</label>
                    <input type="password" id="confirm_password" name="confirm_password" minlength="6" required>
                </div>

                <button type="submit" class="btn btn-primary">Zmień hasło</button>
            </form>
        </div>
    </div>
<?php endif; ?>
