<?php
/** @var User[] $users */
/** @var array $stats */
/** @var User|null $currentUser */

$isAdmin = $currentUser !== null && $currentUser->role === 'admin';
?>

<section class="page-header">
    <div>
        <h1>Panel Administratora Systemu</h1>
        <p class="subtitle">Zarządzanie kontami użytkowników oraz monitorowanie stanu aplikacji.</p>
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
            <span class="stat-value"><?= (int) $stats['players'] ?></span>
            <span class="stat-label">Zawodników</span>
        </div>
        <div class="stat-card">
            <span class="stat-value"><?= (int) $stats['matches'] ?></span>
            <span class="stat-label">Meczów (<?= (int) $stats['disputed_matches'] ?> spornych)</span>
        </div>
    </div>

    <div class="card">
        <h2>Środowisko i Baza Danych</h2>
        <p class="muted">
            <strong>Silnik PHP:</strong> <?= e($stats['php_version']) ?> |
            <strong>Baza danych:</strong> <?= e($stats['db_version']) ?> |
            <strong>Status połączenia:</strong> Aktywne (PDO)
        </p>
    </div>

    <div class="grid-two-col">
        <div class="card">
            <h2>Utwórz Nowe Konto (np. Organizator / Sędzia)</h2>
            <form method="post" action="index.php?page=admin" class="form-stack">
                <?= CsrfService::inputField() ?>
                <input type="hidden" name="admin_action" value="create_user">

                <div class="form-group">
                    <label for="admin_full_name">Imię i nazwisko</label>
                    <input type="text" id="admin_full_name" name="full_name" required>
                </div>

                <div class="form-group">
                    <label for="admin_email">Adres e-mail</label>
                    <input type="email" id="admin_email" name="email" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="admin_password">Hasło (min. 6 znaków)</label>
                        <input type="password" id="admin_password" name="password" minlength="6" required>
                    </div>
                    <div class="form-group">
                        <label for="admin_role">Rola</label>
                        <select id="admin_role" name="role">
                            <option value="organizer">Organizator Ligi</option>
                            <option value="referee">Sędzia</option>
                            <option value="coach">Trener Drużyny</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Utwórz konto</button>
            </form>
        </div>

        <div class="card">
            <h2>Lista Użytkowników Systemu</h2>
            <div class="table-wrap">
                <table class="data-table compact">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Użytkownik</th>
                            <th>Rola</th>
                            <th>Status</th>
                            <th>Akcje</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?= $u->id ?></td>
                                <td>
                                    <strong><?= e($u->fullName) ?></strong><br>
                                    <small class="muted"><?= e($u->email) ?></small>
                                </td>
                                <td colspan="2">
                                    <form method="post" action="index.php?page=admin" class="inline-form" style="gap: 6px;">
                                        <?= CsrfService::inputField() ?>
                                        <input type="hidden" name="admin_action" value="update_user">
                                        <input type="hidden" name="user_id" value="<?= $u->id ?>">
                                        <select name="role" style="padding: 4px 6px; font-size: 0.82rem; min-width: 110px;">
                                            <option value="admin" <?= $u->role === 'admin' ? 'selected' : '' ?>>Administrator</option>
                                            <option value="organizer" <?= $u->role === 'organizer' ? 'selected' : '' ?>>Organizator</option>
                                            <option value="coach" <?= $u->role === 'coach' ? 'selected' : '' ?>>Trener</option>
                                            <option value="referee" <?= $u->role === 'referee' ? 'selected' : '' ?>>Sędzia</option>
                                        </select>
                                        <select name="is_active" style="padding: 4px 6px; font-size: 0.82rem; min-width: 90px;">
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
    </div>
<?php endif; ?>
