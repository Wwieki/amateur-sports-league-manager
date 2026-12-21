<?php
/** @var League[] $leagues */
/** @var League|null $activeLeague */
/** @var array $teamsWithPlayers */
/** @var Team[] $manageableTeams */
/** @var Player|null $editPlayer */
/** @var User|null $currentUser */
/** @var bool $isLeagueManager */
/** @var Team|null $userCoachedTeam */
/** @var User[] $leagueCoachUsers */
/** @var array<int, Team> $coachTeamMap */
/** @var array<int, string> $coachRestrictionMap */
/** @var string|null $teamRegistrationRestriction */

$canRegisterTeam = $currentUser !== null && $activeLeague !== null && ($isLeagueManager || $activeLeague->status !== 'finished');
?>

<section class="page-header">
    <div>
        <h1>Drużyny i Kadry Zawodników</h1>
        <p class="subtitle">Przegląd zespołów, zgłaszanie drużyn oraz zarządzanie kadrą zawodników.</p>
    </div>

    <?php
    $searchTargetPage = 'teams';
    require __DIR__ . '/partials/league_search.php';
    ?>
</section>

<?php if ($activeLeague === null): ?>
    <div class="card">
        <p>Brak dostępnych lig.</p>
    </div>
<?php else: ?>
    <?php if ($canRegisterTeam): ?>
        <div class="grid-two-col">
            <div class="card">
                <h2><?= $isLeagueManager ? 'Dodaj Nową Drużynę' : 'Zgłoś Nową Drużynę' ?></h2>
                <?php if (!$isLeagueManager && !empty($teamRegistrationRestriction)): ?>
                    <div class="alert alert-info" style="margin-bottom: 0;">
                        <?= e($teamRegistrationRestriction) ?>
                    </div>
                <?php elseif (!$isLeagueManager && isset($userCoachedTeam) && $userCoachedTeam !== null): ?>
                    <div class="alert alert-info" style="margin-bottom: 0;">
                        Prowadzisz już drużynę <strong><?= e($userCoachedTeam->name) ?></strong> w tej lidze.
                        Ten sam trener nie może trenować więcej niż jednej drużyny w tej samej lidze.
                    </div>
                <?php else: ?>
                    <form method="post" action="index.php?page=teams" class="form-stack">
                        <?= CsrfService::inputField() ?>
                        <input type="hidden" name="team_action" value="create_team">
                        <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">

                        <div class="form-group">
                            <label for="team_name">Nazwa drużyny</label>
                            <input type="text" id="team_name" name="team_name" placeholder="np. KS Nowogród" required>
                        </div>

                        <?php if ($isLeagueManager): ?>
                            <div class="form-group">
                                <label for="team_coach_id">Trener drużyny</label>
                                <select id="team_coach_id" name="coach_id" data-picker-title="Wybierz trenera drużyny">
                                    <option value="">Brak przypisanego trenera</option>
                                    <?php foreach ($leagueCoachUsers ?? [] as $u): ?>
                                        <?php
                                        $occupiedTeam = $coachTeamMap[$u->id] ?? null;
                                        $roleRestriction = $coachRestrictionMap[$u->id] ?? null;
                                        $isDisabled = $occupiedTeam !== null || $roleRestriction !== null;
                                        $suffix = $occupiedTeam !== null
                                            ? ' - trenuje: ' . $occupiedTeam->name
                                            : ($roleRestriction !== null ? ' - ' . $roleRestriction : '');
                                        ?>
                                        <option value="<?= $u->id ?>" <?= $isDisabled ? 'disabled' : '' ?>>
                                            <?= e($u->getFullName()) ?> (<?= e($u->email) ?>)<?= e($suffix) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (count($leagueCoachUsers ?? []) === 0): ?>
                                    <small class="muted">Brak trenerów przypisanych do tej ligi. Zaproś trenerów w panelu Moje Ligi.</small>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-primary">Zgłoś drużynę do ligi</button>
                    </form>
                <?php endif; ?>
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
                        <?php if (!empty($teamRegistrationRestriction)): ?>
                            <p class="muted">Jako sędzia lub organizator nie prowadzisz własnej drużyny.</p>
                        <?php else: ?>
                            <p class="muted">Nie zarządzasz jeszcze żadną drużyną w tej lidze. Zgłoś swój zespół obok.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <form method="post" action="index.php?page=teams" class="form-stack">
                            <?= CsrfService::inputField() ?>
                            <input type="hidden" name="team_action" value="add_player">
                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">

                            <div class="form-group">
                                <label for="team_id">Drużyna</label>
                                <select id="team_id" name="team_id" data-picker-title="Wybierz drużynę" required>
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
                            <?php if ($isLeagueManager): ?>
                                <form method="post" action="index.php?page=teams" data-preserve-scroll="true" style="display:inline;">
                                    <?= CsrfService::inputField() ?>
                                    <input type="hidden" name="team_action" value="<?= $team->isApproved ? 'unapprove_team' : 'approve_team' ?>">
                                    <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                    <input type="hidden" name="team_id" value="<?= $team->id ?>">
                                    <button type="submit" class="btn <?= $team->isApproved ? 'btn-outline' : 'btn-primary' ?> btn-sm">
                                        <?= $team->isApproved ? 'Cofnij akceptację' : 'Zatwierdź drużynę' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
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
                        <div class="table-wrap">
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
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>
