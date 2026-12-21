<?php
/** @var User[] $users */
/** @var SubscriptionPlan[] $plans */
/** @var array<int, UserSubscription> $subscriptionsMap */
/** @var array $stats */
/** @var User|null $currentUser */

$isAdmin = $currentUser !== null && $currentUser->isAdmin();
?>

<section class="page-header">
    <div>
        <h1>Panel Administratora Systemu</h1>
        <p class="subtitle">Zarządzanie kontami użytkowników, abonamentami oraz monitoring stanu aplikacji.</p>
    </div>
</section>

<?php if (!$isAdmin): ?>
    <div class="alert alert-error">
        Brak dostępu. Ta sekcja jest dostępna wyłącznie dla Administratora Systemu.
    </div>
<?php else: ?>
    <div class="stats-cards">
        <div class="stat-card">
            <span class="stat-value"><?= (int) $stats['users'] ?></span>
            <span class="stat-label">Użytkowników</span>
        </div>
        <div class="stat-card">
            <span class="stat-value"><?= (int) $stats['leagues'] ?></span>
            <span class="stat-label">Lig</span>
        </div>
        <div class="stat-card">
            <span class="stat-value"><?= (int) $stats['teams'] ?></span>
            <span class="stat-label">Drużyn (<?= (int) $stats['pending_teams'] ?> oczek.)</span>
        </div>
        <div class="stat-card">
            <span class="stat-value"><?= (int) $stats['matches'] ?></span>
            <span class="stat-label">Meczów (<?= (int) $stats['disputed_matches'] ?> spornych)</span>
        </div>
        <div class="stat-card">
            <span class="stat-value"><?= (int) $stats['active_subscriptions'] ?></span>
            <span class="stat-label">Aktywnych abonamentów</span>
        </div>
    </div>

    <div class="card">
        <h2>Środowisko i Bezpieczeństwo</h2>
        <p class="muted">
            <strong>Silnik PHP:</strong> <?= e($stats['php_version']) ?> |
            <strong>Szyfrowanie haseł:</strong> <?= e($stats['password_algo']) ?> |
            <strong>Baza danych:</strong> <?= e($stats['db_version']) ?> |
            <strong>Przychód z abonamentów:</strong> <?= number_format((float) $stats['total_revenue'], 2, ',', ' ') ?> zł
        </p>
    </div>

    <div class="grid-two-col">
        <div class="card">
            <h2>Utwórz Nowe Konto</h2>
            <form method="post" action="index.php?page=admin" class="form-stack">
                <?= CsrfService::inputField() ?>
                <input type="hidden" name="admin_action" value="create_user">

                <div class="form-row">
                    <div class="form-group">
                        <label for="admin_first_name">Imię</label>
                        <input type="text" id="admin_first_name" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="admin_last_name">Nazwisko</label>
                        <input type="text" id="admin_last_name" name="last_name" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="admin_email">Adres e-mail</label>
                    <input type="email" id="admin_email" name="email" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="admin_password">Hasło (min. 8 znaków, litera i cyfra)</label>
                        <input type="password" id="admin_password" name="password" minlength="8" required>
                    </div>
                    <div class="form-group">
                        <label for="admin_role">Uprawnienia</label>
                        <select id="admin_role" name="role" data-picker-title="Uprawnienia">
                            <option value="user">Użytkownik</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Utwórz konto</button>
            </form>
        </div>

        <div class="card">
            <h2>Nadaj Abonament Użytkownikowi</h2>
            <form method="post" action="index.php?page=admin" class="form-stack">
                <?= CsrfService::inputField() ?>
                <input type="hidden" name="admin_action" value="grant_subscription">

                <div class="form-group">
                    <label for="sub_user_id">Użytkownik</label>
                    <select id="sub_user_id" name="user_id" data-picker-title="Wybierz użytkownika" required>
                        <?php foreach ($users as $u): ?>
                            <?php if ($u->isAdmin()) { continue; } ?>
                            <option value="<?= $u->id ?>"><?= e($u->getFullName()) ?> (<?= e($u->email) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="sub_plan_id">Pakiet abonamentowy</label>
                    <select id="sub_plan_id" name="plan_id" data-picker-title="Wybierz pakiet" required>
                        <?php foreach ($plans as $plan): ?>
                            <option value="<?= $plan->id ?>"><?= e($plan->name) ?> (<?= number_format($plan->pricePln, 0, ',', ' ') ?> zł)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">Aktywuj pakiet</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>Lista Użytkowników Systemu</h2>
        <div class="table-wrap">
            <table class="data-table compact">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Użytkownik</th>
                        <th>Abonament</th>
                        <th>Uprawnienia i Status</th>
                        <th>Akcje</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php $uSub = $subscriptionsMap[$u->id] ?? null; ?>
                        <tr>
                            <td><?= $u->id ?></td>
                            <td>
                                <strong><?= e($u->getFullName()) ?></strong><br>
                                <small class="muted"><?= e($u->email) ?></small>
                            </td>
                            <td>
                                <?php if ($uSub !== null): ?>
                                    <span class="status-pill status-active"><?= e($uSub->planName) ?></span><br>
                                    <small class="muted">do <?= e(date('d.m.Y', strtotime($uSub->expiresAt))) ?></small>
                                <?php else: ?>
                                    <span class="muted">Brak</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="post" action="index.php?page=admin" class="inline-form" style="gap: 6px;">
                                    <?= CsrfService::inputField() ?>
                                    <input type="hidden" name="admin_action" value="update_user">
                                    <input type="hidden" name="user_id" value="<?= $u->id ?>">
                                    <select name="role" data-picker-title="Uprawnienia użytkownika" style="padding: 4px 6px; font-size: 0.82rem; min-width: 115px;">
                                        <option value="user" <?= !$u->isAdmin() ? 'selected' : '' ?>>Użytkownik</option>
                                        <option value="admin" <?= $u->isAdmin() ? 'selected' : '' ?>>Administrator</option>
                                    </select>
                                    <select name="is_active" data-picker-title="Status konta" style="padding: 4px 6px; font-size: 0.82rem; min-width: 90px;">
                                        <option value="1" <?= $u->isActive ? 'selected' : '' ?>>Aktywne</option>
                                        <option value="0" <?= !$u->isActive ? 'selected' : '' ?>>Zablokowane</option>
                                    </select>
                                    <button type="submit" class="btn btn-outline btn-sm">Zapisz</button>
                                </form>
                            </td>
                            <td>
                                <?php if ($u->id !== $currentUser->id): ?>
                                    <form method="post" action="index.php?page=admin" style="display:inline;">
                                        <?= CsrfService::inputField() ?>
                                        <input type="hidden" name="admin_action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?= $u->id ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Usunąć użytkownika?');">Usuń</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
