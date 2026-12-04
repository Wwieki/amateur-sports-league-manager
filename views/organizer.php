<?php
/** @var League[] $leagues */
/** @var League|null $activeLeague */
/** @var League|null $editLeague */
/** @var Team[] $teams */
/** @var MatchGame[] $matches */
/** @var MatchGame[] $disputedMatches */
/** @var User[] $referees */
/** @var User|null $currentUser */

$canOrganize = $currentUser !== null && in_array($currentUser->role, ['admin', 'organizer'], true);
?>

<section class="page-header">
    <div>
        <h1>Panel Organizatora Ligi</h1>
        <p class="subtitle">Konfiguracja rozgrywek, zatwierdzanie drużyn, generowanie terminarza, przydział sędziów i spory.</p>
    </div>

    <?php if (count($leagues) > 0): ?>
        <form method="get" action="index.php" class="league-selector">
            <input type="hidden" name="page" value="organizer">
            <label for="league_id">Zarządzana liga:</label>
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

<?php if (!$canOrganize): ?>
    <div class="alert alert-info">
        Dostęp do zarządzania rozgrywkami wymaga konta Organizatora Ligi lub Administratora. <a href="index.php?page=login">Przejdź do logowania</a>.
    </div>
<?php else: ?>
    <?php if (count($disputedMatches) > 0): ?>
        <div class="card dispute-alert-card">
            <h2>Protokoły Sporne Wymagające Rozstrzygnięcia (<?= count($disputedMatches) ?>)</h2>
            <div class="table-wrap">
                <table class="data-table compact">
                    <thead>
                        <tr>
                            <th>Mecz</th>
                            <th>Wynik</th>
                            <th>Uwagi trenera</th>
                            <th>Akcje</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($disputedMatches as $dm): ?>
                            <tr>
                                <td>Kolejka <?= $dm->roundNumber ?>: <strong><?= e($dm->homeTeamName) ?> - <?= e($dm->awayTeamName) ?></strong></td>
                                <td><?= (int) $dm->homeScore ?> : <?= (int) $dm->awayScore ?></td>
                                <td><?= e($dm->disputeNote ?? '') ?></td>
                                <td style="white-space: nowrap;">
                                    <a href="index.php?page=protocol&league_id=<?= $dm->leagueId ?>&match_id=<?= $dm->id ?>" class="btn btn-outline btn-sm">Popraw protokół</a>
                                    <form method="post" action="index.php?page=organizer" style="display:inline;">
                                        <?= CsrfService::inputField() ?>
                                        <input type="hidden" name="organizer_action" value="resolve_dispute">
                                        <input type="hidden" name="league_id" value="<?= $activeLeague ? $activeLeague->id : $dm->leagueId ?>">
                                        <input type="hidden" name="match_id" value="<?= $dm->id ?>">
                                        <button type="submit" class="btn btn-primary btn-sm">Zatwierdź mimo sporu</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <div class="grid-two-col">
        <div class="card">
            <?php if ($editLeague !== null): ?>
                <h2>Edytuj Rozgrywki: <?= e($editLeague->name) ?></h2>
                <form method="post" action="index.php?page=organizer" class="form-stack">
                    <?= CsrfService::inputField() ?>
                    <input type="hidden" name="organizer_action" value="update_league">
                    <input type="hidden" name="league_id" value="<?= $editLeague->id ?>">

                    <div class="form-group">
                        <label for="name">Nazwa ligi</label>
                        <input type="text" id="name" name="name" value="<?= e($editLeague->name) ?>" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="discipline">Dyscyplina</label>
                            <input type="text" id="discipline" name="discipline" value="<?= e($editLeague->discipline) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="season">Sezon</label>
                            <input type="text" id="season" name="season" value="<?= e($editLeague->season) ?>" required>
                        </div>
                    </div>

                    <div class="form-row-3">
                        <div class="form-group">
                            <label for="points_win">Pkt za wygraną</label>
                            <input type="number" id="points_win" name="points_win" value="<?= $editLeague->pointsWin ?>" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="points_draw">Pkt za remis</label>
                            <input type="number" id="points_draw" name="points_draw" value="<?= $editLeague->pointsDraw ?>" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="points_loss">Pkt za porażkę</label>
                            <input type="number" id="points_loss" name="points_loss" value="<?= $editLeague->pointsLoss ?>" min="0" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="status">Status rozgrywek</label>
                        <select id="status" name="status">
                            <option value="registration" <?= $editLeague->status === 'registration' ? 'selected' : '' ?>>Rejestracja drużyn</option>
                            <option value="active" <?= $editLeague->status === 'active' ? 'selected' : '' ?>>W trakcie rozgrywek</option>
                            <option value="finished" <?= $editLeague->status === 'finished' ? 'selected' : '' ?>>Zakończona</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="rules">Regulamin rozgrywek</label>
                        <textarea id="rules" name="rules" rows="3"><?= e($editLeague->rules ?? '') ?></textarea>
                    </div>

                    <div class="inline-form">
                        <button type="submit" class="btn btn-primary">Zapisz zmiany</button>
                        <a href="index.php?page=organizer&league_id=<?= $editLeague->id ?>" class="btn btn-outline btn-sm">Anuluj</a>
                    </div>
                </form>
            <?php else: ?>
                <h2>Utwórz Nowe Rozgrywki (Liga)</h2>
                <form method="post" action="index.php?page=organizer" class="form-stack">
                    <?= CsrfService::inputField() ?>
                    <input type="hidden" name="organizer_action" value="create_league">

                    <div class="form-group">
                        <label for="name">Nazwa ligi</label>
                        <input type="text" id="name" name="name" placeholder="np. Akademicka Liga Piłkarska" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="discipline">Dyscyplina</label>
                            <input type="text" id="discipline" name="discipline" value="Piłka nożna" required>
                        </div>
                        <div class="form-group">
                            <label for="season">Sezon</label>
                            <input type="text" id="season" name="season" placeholder="np. Wiosna 2027" required>
                        </div>
                    </div>

                    <div class="form-row-3">
                        <div class="form-group">
                            <label for="points_win">Pkt za wygraną</label>
                            <input type="number" id="points_win" name="points_win" value="3" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="points_draw">Pkt za remis</label>
                            <input type="number" id="points_draw" name="points_draw" value="1" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="points_loss">Pkt za porażkę</label>
                            <input type="number" id="points_loss" name="points_loss" value="0" min="0" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="rules">Regulamin rozgrywek (opcjonalnie)</label>
                        <textarea id="rules" name="rules" rows="3" placeholder="Zasady gry, czas trwania meczu, wymogi sprzętowe..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Utwórz ligę</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Automatyczny Generator Terminarza</h2>
            <p class="muted">Generuje kolejki systemem "każdy z każdym" wyłącznie dla zatwierdzonych drużyn. Uwaga: zastąpi obecne mecze wybranej ligi.</p>

            <?php if (count($leagues) === 0): ?>
                <p class="muted">Brak lig do wygenerowania terminarza.</p>
            <?php else: ?>
                <form method="post" action="index.php?page=organizer" class="form-stack">
                    <?= CsrfService::inputField() ?>
                    <input type="hidden" name="organizer_action" value="generate_schedule">

                    <div class="form-group">
                        <label for="gen_league_id">Wybierz ligę</label>
                        <select id="gen_league_id" name="league_id" required>
                            <?php foreach ($leagues as $league): ?>
                                <option value="<?= $league->id ?>" <?= $activeLeague && $activeLeague->id === $league->id ? 'selected' : '' ?>>
                                    <?= e($league->name) ?> (<?= e($league->season) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="schedule_format">Format rozgrywek</label>
                            <select id="schedule_format" name="schedule_format">
                                <option value="single">1 runda (każdy z każdym)</option>
                                <option value="double">2 rundy (mecz i rewanż)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="days_interval">Odstęp między kolejkami (dni)</label>
                            <input type="number" id="days_interval" name="days_interval" value="7" min="1" max="30">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="start_date">Data i godzina 1. kolejki</label>
                            <input type="datetime-local" id="start_date" name="start_date" value="2026-12-12T18:00">
                        </div>
                        <div class="form-group">
                            <label for="referee_id">Domyślny sędzia</label>
                            <select id="referee_id" name="referee_id">
                                <option value="">Brak (przydzielę później)</option>
                                <?php foreach ($referees as $ref): ?>
                                    <option value="<?= $ref->id ?>"><?= e($ref->fullName) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="venue">Obiekt sportowy (domyślny)</label>
                        <input type="text" id="venue" name="venue" value="Boisko Miejskie nr 1, Nowogród">
                    </div>

                    <button type="submit" class="btn btn-primary" onclick="return confirm('Wygenerować nowy terminarz dla wybranej ligi?');">
                        Generuj terminarz
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($activeLeague !== null): ?>
        <div class="card">
            <div class="card-head">
                <h2>Zarządzanie Ligą: <?= e($activeLeague->name) ?></h2>
                <div style="display:flex; gap:8px;">
                    <a href="index.php?page=organizer&league_id=<?= $activeLeague->id ?>&edit_league_id=<?= $activeLeague->id ?>" class="btn btn-outline btn-sm">Edytuj ligę</a>
                    <form method="post" action="index.php?page=organizer" style="display:inline;">
                        <?= CsrfService::inputField() ?>
                        <input type="hidden" name="organizer_action" value="delete_league">
                        <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Usunąć całą ligę wraz z drużynami i meczami?');">Usuń ligę</button>
                    </form>
                </div>
            </div>

            <h3>Zatwierdzanie Drużyn (<?= count($teams) ?>)</h3>
            <?php if (count($teams) === 0): ?>
                <p class="muted">Brak drużyn zgłoszonych do tej ligi.</p>
            <?php else: ?>
                <div class="table-wrap" style="margin-bottom: 24px;">
                    <table class="data-table compact">
                        <thead>
                            <tr>
                                <th>Drużyna</th>
                                <th>Trener</th>
                                <th>Status</th>
                                <th>Akcje</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teams as $t): ?>
                                <tr>
                                    <td><strong><?= e($t->name) ?></strong></td>
                                    <td><?= e($t->coachName ?? 'Brak') ?></td>
                                    <td>
                                        <?php if ($t->isApproved): ?>
                                            <span class="status-pill status-active">Zatwierdzona</span>
                                        <?php else: ?>
                                            <span class="status-pill status-pending">Oczekuje</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="white-space: nowrap;">
                                        <form method="post" action="index.php?page=organizer" style="display:inline;">
                                            <?= CsrfService::inputField() ?>
                                            <input type="hidden" name="organizer_action" value="<?= $t->isApproved ? 'unapprove_team' : 'approve_team' ?>">
                                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                            <input type="hidden" name="team_id" value="<?= $t->id ?>">
                                            <button type="submit" class="btn <?= $t->isApproved ? 'btn-outline' : 'btn-primary' ?> btn-sm">
                                                <?= $t->isApproved ? 'Cofnij akceptację' : 'Zatwierdź udział' ?>
                                            </button>
                                        </form>
                                        <form method="post" action="index.php?page=organizer" style="display:inline;">
                                            <?= CsrfService::inputField() ?>
                                            <input type="hidden" name="organizer_action" value="delete_team">
                                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                            <input type="hidden" name="team_id" value="<?= $t->id ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Usunąć drużynę?');">Usuń</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <h3>Harmonogram Spotkań i Przydział Sędziów (<?= count($matches) ?>)</h3>
            <?php if (count($matches) === 0): ?>
                <p class="muted">Brak wygenerowanych meczów w tej lidze.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table compact">
                        <thead>
                            <tr>
                                <th>Kol.</th>
                                <th>Spotkanie</th>
                                <th>Termin, Obiekt, Sędzia</th>
                                <th>Usuń</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($matches as $m): ?>
                                <tr>
                                    <td><?= $m->roundNumber ?></td>
                                    <td>
                                        <strong><?= e($m->homeTeamName) ?> - <?= e($m->awayTeamName) ?></strong><br>
                                        <small class="muted">
                                            <?= $m->status === 'finished' ? 'Wynik: ' . $m->homeScore . ':' . $m->awayScore : 'Zaplanowany' ?>
                                        </small>
                                    </td>
                                    <td>
                                        <form method="post" action="index.php?page=organizer" class="inline-form" style="gap: 6px;">
                                            <?= CsrfService::inputField() ?>
                                            <input type="hidden" name="organizer_action" value="update_match">
                                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                            <input type="hidden" name="match_id" value="<?= $m->id ?>">
                                            <input type="datetime-local" name="match_date"
                                                   value="<?= $m->matchDate ? e(date('Y-m-d\TH:i', strtotime($m->matchDate))) : '' ?>"
                                                   style="padding: 4px 6px; font-size: 0.82rem;">
                                            <input type="text" name="venue" value="<?= e($m->venue ?? '') ?>" placeholder="Obiekt"
                                                   style="padding: 4px 6px; font-size: 0.82rem; width: 150px;">
                                            <select name="referee_id" style="padding: 4px 6px; font-size: 0.82rem; min-width: 130px;">
                                                <option value="">Brak sędziego</option>
                                                <?php foreach ($referees as $ref): ?>
                                                    <option value="<?= $ref->id ?>" <?= $m->refereeId === $ref->id ? 'selected' : '' ?>>
                                                        <?= e($ref->fullName) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-outline btn-sm">Zapisz</button>
                                        </form>
                                    </td>
                                    <td>
                                        <form method="post" action="index.php?page=organizer" style="display:inline;">
                                            <?= CsrfService::inputField() ?>
                                            <input type="hidden" name="organizer_action" value="delete_match">
                                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                            <input type="hidden" name="match_id" value="<?= $m->id ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Usunąć mecz?');">Usuń</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
