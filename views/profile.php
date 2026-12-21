<?php
/** @var User|null $currentUser */
/** @var UserSubscription|null $activeSubscription */
/** @var League[] $ownedLeagues */
/** @var League[] $refereeLeagues */
/** @var Team[] $coachedTeams */
?>

<section class="page-header">
    <div>
        <h1>Mój Profil</h1>
        <p class="subtitle">Zarządzanie danymi konta, zmiana hasła oraz przegląd aktywnego abonamentu i przypisań.</p>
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
            <form method="post" action="index.php?page=profile" class="form-stack">
                <?= CsrfService::inputField() ?>
                <input type="hidden" name="profile_action" value="update_profile">

                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">Imię</label>
                        <input type="text" id="first_name" name="first_name" value="<?= e($currentUser->firstName) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="last_name">Nazwisko</label>
                        <input type="text" id="last_name" name="last_name" value="<?= e($currentUser->lastName) ?>" required>
                    </div>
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
                    <label for="new_password">Nowe hasło (min. 8 znaków, litera i cyfra)</label>
                    <input type="password" id="new_password" name="new_password" minlength="8" data-password-strength="profile_strength" required>
                    <div class="password-strength" id="profile_strength">
                        <div class="password-strength-bar"><span></span></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Powtórz nowe hasło</label>
                    <input type="password" id="confirm_password" name="confirm_password" minlength="8" required>
                </div>

                <button type="submit" class="btn btn-primary">Zmień hasło</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>Abonament i Przypisania w Ligach</h2>
        <div class="grid-two-col">
            <div>
                <h3>Aktywny abonament</h3>
                <?php if ($currentUser->isAdmin()): ?>
                    <p class="muted" style="margin-bottom: 10px;">Konto Administratora - pełny dostęp bez limitów (abonament nie jest wymagany).</p>
                    <a href="index.php?page=organizer" class="btn btn-outline btn-sm">Zarządzaj ligami</a>
                <?php elseif (!empty($activeSubscription)): ?>
                    <p>
                        <strong><?= e($activeSubscription->planName) ?></strong><br>
                        <span class="muted">
                            Limit lig: <?= count($ownedLeagues ?? []) ?> / <?= e(UserSubscription::formatLimit($activeSubscription->maxLeagues)) ?>
                            &bull; Ważny do: <?= e(date('d.m.Y', strtotime($activeSubscription->expiresAt))) ?>
                        </span>
                    </p>
                    <div style="margin-top: 10px; display: flex; gap: 8px; flex-wrap: wrap;">
                        <a href="index.php?page=organizer" class="btn btn-outline btn-sm">Zarządzaj ligami</a>
                        <a href="index.php?page=pricing" class="btn btn-primary btn-sm">Zarządzaj subskrypcją</a>
                    </div>
                <?php else: ?>
                    <p class="muted" style="margin-bottom: 10px;">Nie posiadasz aktywnego abonamentu na organizację własnej ligi.</p>
                    <a href="index.php?page=pricing" class="btn btn-primary btn-sm">Zarządzaj subskrypcją / Wykup pakiet</a>
                <?php endif; ?>
            </div>

            <div>
                <h3>Ligi, w których jesteś sędzią</h3>
                <?php if (empty($refereeLeagues)): ?>
                    <p class="muted">Nie jesteś przypisany jako sędzia w żadnej lidze.</p>
                <?php else: ?>
                    <ul class="event-items">
                        <?php foreach ($refereeLeagues as $rl): ?>
                            <li>
                                <a href="index.php?page=protocol&league_id=<?= $rl->id ?>"><strong><?= e($rl->name) ?></strong></a>
                                <span class="muted">(<?= e($rl->season) ?>)</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <h3 style="margin-top: 16px;">Twoje drużyny</h3>
                <?php if (empty($coachedTeams)): ?>
                    <p class="muted">Nie prowadzisz jeszcze żadnej drużyny.</p>
                <?php else: ?>
                    <ul class="event-items">
                        <?php foreach ($coachedTeams as $ct): ?>
                            <li>
                                <a href="index.php?page=teams&league_id=<?= $ct->leagueId ?>"><strong><?= e($ct->name) ?></strong></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
