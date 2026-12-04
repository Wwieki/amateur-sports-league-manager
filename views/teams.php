<?php
/** @var League[] $leagues */
/** @var League|null $activeLeague */
/** @var array $teamsWithPlayers */
/** @var Team[] $manageableTeams */
/** @var Player|null $editPlayer */
/** @var User|null $currentUser */

$canRegisterTeam = $currentUser !== null && in_array($currentUser->role, ['admin', 'organizer', 'coach'], true);
?>

<section class="page-header">
    <div>
        <h1>Drużyny i Kadry Zawodników</h1>
        <p class="subtitle">Przegląd zespołów oraz pełne zarządzanie kadrą (Trener / Organizator).</p>
    </div>

    <?php if (count($leagues) > 0): ?>
        <form method="get" action="index.php" class="league-selector">
            <input type="hidden" name="page" value="teams">
            <label for="league_id">Wybierz ligę:</label>
            <select name="league_id" id="league_id" onchange="this.form.submit()">
                <?php foreach ($leagues as $league): ?>
                    <option value="<?= $league->id ?>" <?= $activeLeague && $activeLeague->id === $league->id ? 'selected' : '' ?>>
                        <?= e($league->name) ?> (<?= e($league->season) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    <?php endif; ?>
</section>

<?php if ($activeLeague === null): ?>
    <div class="card">
        <p>Brak lig w systemie. Najpierw utwórz ligę w Panelu Organizatora.</p>
    </div>
<?php else: ?>
    <?php if ($canRegisterTeam): ?>
        <div class="grid-two-col">
            <div class="card">
                <h2>Zgłoś Nową Drużynę</h2>
                <form method="post" action="index.php?page=teams" class="form-stack">
                    <?= CsrfService::inputField() ?>
                    <input type="hidden" name="team_action" value="create_team">
                    <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">

                    <div class="form-group">
                        <label for="team_name">Nazwa drużyny</label>
                        <input type="text" id="team_name" name="team_name" placeholder="np. KS Nowogród" required>
                    </div>

                    <button type="submit" class="btn btn-primary">Zgłoś drużynę do ligi</button>
                </form>
            </div>

            <div class="card">
                <?php if ($editPlayer !== null): ?>
                    <h2>Edytuj Zawodnika</h2>
                    <form method="post" action="index.php?page=teams" class="form-stack">
                        <?= CsrfService::inputField() ?>
                        <input type="hidden" name="team_action" value="update_player">
                        <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                        <input type="hidden" name="player_id" value="<?= $editPlayer->id ?>">

                        <div class="form-row">
                            <div class="form-group">
                                <label for="edit_first_name">Imię</label>
                                <input type="text" id="edit_first_name" name="first_name" value="<?= e($editPlayer->firstName) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_last_name">Nazwisko</label>
                                <input type="text" id="edit_last_name" name="last_name" value="<?= e($editPlayer->lastName) ?>" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="edit_jersey_number">Numer na koszulce</label>
                                <input type="number" id="edit_jersey_number" name="jersey_number" min="1" max="99" value="<?= $editPlayer->jerseyNumber !== null ? $editPlayer->jerseyNumber : '' ?>">
                            </div>
                            <div class="form-group">
                                <label for="edit_position">Pozycja</label>
                                <input type="text" id="edit_position" name="position" value="<?= e($editPlayer->position ?? '') ?>">
                            </div>
                        </div>

                        <div class="inline-form">
                            <button type="submit" class="btn btn-primary">Zapisz zmiany</button>
                            <a href="index.php?page=teams&league_id=<?= $activeLeague->id ?>" class="btn btn-outline btn-sm">Anuluj</a>
                        </div>
                    </form>
                <?php else: ?>
                    <h2>Dodaj Zawodnika do Kadry</h2>
                    <?php if (count($manageableTeams) === 0): ?>
                        <p class="muted">Nie zarządzasz jeszcze żadną drużyną w tej lidze. Zgłoś swój zespół obok.</p>
                    <?php else: ?>
                        <form method="post" action="index.php?page=teams" class="form-stack">
                            <?= CsrfService::inputField() ?>
                            <input type="hidden" name="team_action" value="add_player">
                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">

                            <div class="form-group">
                                <label for="team_id">Drużyna</label>
                                <select id="team_id" name="team_id" required>
                                    <?php foreach ($manageableTeams as $mt): ?>
                                        <option value="<?= $mt->id ?>"><?= e($mt->name) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="first_name">Imię</label>
                                    <input type="text" id="first_name" name="first_name" required>
                                </div>
                                <div class="form-group">
                                    <label for="last_name">Nazwisko</label>
                                    <input type="text" id="last_name" name="last_name" required>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="jersey_number">Numer na koszulce</label>
                                    <input type="number" id="jersey_number" name="jersey_number" min="1" max="99" placeholder="np. 10">
                                </div>
                                <div class="form-group">
                                    <label for="position">Pozycja</label>
                                    <input type="text" id="position" name="position" placeholder="np. Napastnik">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">Dodaj zawodnika</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            Przeglądasz kadry w trybie tylko do odczytu. Aby zgłosić drużynę lub zarządzać kadrą, <a href="index.php?page=login">zaloguj się jako Trener lub Organizator</a>.
        </div>
    <?php endif; ?>

    <div class="teams-grid">
        <?php if (count($teamsWithPlayers) === 0): ?>
            <div class="card">
                <p class="muted">Brak zatwierdzonych drużyn w tej lidze.</p>
            </div>
        <?php else: ?>
            <?php foreach ($teamsWithPlayers as $entry): ?>
                <?php /** @var Team $team */ $team = $entry['team']; ?>
                <?php /** @var Player[] $players */ $players = $entry['players']; ?>
                <?php $canManage = (bool) $entry['canManage']; ?>
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h3><?= e($team->name) ?></h3>
                            <?php if ($team->coachName): ?>
                                <small class="muted">Trener: <?= e($team->coachName) ?></small>
                            <?php endif; ?>
                        </div>
                        <div style="display:flex; gap: 6px; align-items: center;">
                            <?php if (!$team->isApproved): ?>
                                <span class="status-pill status-pending">Oczekuje na akceptację</span>
                            <?php endif; ?>
                            <span class="badge"><?= count($players) ?> zawodników</span>
                        </div>
                    </div>

                    <?php if ($canManage): ?>
                        <div class="team-manage-bar">
                            <form method="post" action="index.php?page=teams" class="inline-form" style="gap: 6px; flex: 1;">
                                <?= CsrfService::inputField() ?>
                                <input type="hidden" name="team_action" value="update_team">
                                <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                <input type="hidden" name="team_id" value="<?= $team->id ?>">
                                <input type="text" name="team_name" value="<?= e($team->name) ?>" style="padding: 4px 8px; font-size: 0.85rem; flex: 1;" required>
                                <button type="submit" class="btn btn-outline btn-sm">Zmień nazwę</button>
                            </form>
                            <form method="post" action="index.php?page=teams" style="display:inline;">
                                <?= CsrfService::inputField() ?>
                                <input type="hidden" name="team_action" value="delete_team">
                                <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                <input type="hidden" name="team_id" value="<?= $team->id ?>">
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Usunąć drużynę i jej zawodników?');">Usuń</button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <?php if (count($players) === 0): ?>
                        <p class="muted">Brak zawodników w kadrze.</p>
                    <?php else: ?>
                        <table class="data-table compact">
                            <thead>
                                <tr>
                                    <th>Numer</th>
                                    <th>Zawodnik</th>
                                    <th>Pozycja</th>
                                    <?php if ($canManage): ?>
                                        <th>Akcje</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($players as $player): ?>
                                    <tr>
                                        <td><?= $player->jerseyNumber !== null ? '#' . $player->jerseyNumber : '-' ?></td>
                                        <td><?= e($player->getFullName()) ?></td>
                                        <td><?= e($player->position ?? '-') ?></td>
                                        <?php if ($canManage): ?>
                                            <td style="white-space: nowrap;">
                                                <a href="index.php?page=teams&league_id=<?= $activeLeague->id ?>&edit_player_id=<?= $player->id ?>" class="btn btn-outline btn-sm">Edytuj</a>
                                                <form method="post" action="index.php?page=teams" style="display:inline;">
                                                    <?= CsrfService::inputField() ?>
                                                    <input type="hidden" name="team_action" value="delete_player">
                                                    <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                                    <input type="hidden" name="player_id" value="<?= $player->id ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Usunąć zawodnika?');">Usuń</button>
                                                </form>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>
