<?php
/** @var League[] $leagues */
/** @var League|null $activeLeague */
/** @var League|null $editLeague */
/** @var Team[] $teams */
/** @var MatchGame[] $matches */
/** @var MatchGame[] $disputedMatches */
/** @var User[] $referees */
/** @var array $leagueReferees */
/** @var array $leagueCoaches */
/** @var User[] $leagueCoachUsers */
/** @var User[] $availableUsers */
/** @var User[] $availableCoachCandidates */
/** @var array $pendingRefereeInvites */
/** @var array $pendingCoachInvites */
/** @var User[] $activeUsers */
/** @var array<int, Team> $coachTeamMap */
/** @var array<int, string> $coachRestrictionMap */
/** @var UserSubscription|null $activeSubscription */
/** @var int $ownedLeaguesCount */
/** @var bool $canCreateLeague */
/** @var UserSubscription|null $organizerSubscription */
/** @var User|null $currentUser */

$defaultStartDate = date('Y-m-d\T18:00', strtotime('next saturday'));
?>

<section class="page-header">
    <div>
        <h1>Moje Ligi</h1>
        <p class="subtitle">Tworzenie i konfiguracja lig, dodawanie drużyn, przypisywanie sędziów oraz generowanie terminarza.</p>
    </div>

    <?php
    if ($currentUser !== null) {
        $searchTargetPage = 'organizer';
        $leaguePickerLabel = 'Zarządzana liga';
        $showCreateLeagueAction = true;
        require __DIR__ . '/partials/league_search.php';
    }
    ?>
</section>

<?php if ($currentUser === null): ?>
    <div class="alert alert-info">
        Zaloguj się, aby zarządzać swoimi ligami lub wykupić abonament organizatora. <a href="index.php?page=login">Przejdź do logowania</a>.
    </div>
<?php else: ?>
    <div class="card league-meta-bar">
        <?php if ($currentUser->isAdmin()): ?>
            <div><strong>Zarządzane ligi:</strong> <?= count($leagues) ?></div>
            <button type="button" class="btn btn-primary btn-sm" data-open-create-league>+ Utwórz nową ligę</button>
        <?php elseif ($activeSubscription !== null): ?>
            <div>
                <strong>Aktywny pakiet:</strong> <?= e($activeSubscription->planName) ?>
                | <strong>Ligi:</strong> <?= $ownedLeaguesCount ?> / <?= e(UserSubscription::formatLimit($activeSubscription->maxLeagues)) ?>
                | <strong>Ważny do:</strong> <?= e(date('d.m.Y', strtotime($activeSubscription->expiresAt))) ?>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <?php if ($canCreateLeague): ?>
                    <button type="button" class="btn btn-primary btn-sm" data-open-create-league>+ Utwórz nową ligę</button>
                <?php endif; ?>
                <a href="index.php?page=pricing" class="btn btn-outline btn-sm">Zarządzaj subskrypcją</a>
            </div>
        <?php else: ?>
            <div>
                <strong>Brak aktywnego abonamentu.</strong> Wykup subskrypcję, aby utworzyć własną ligę.
            </div>
            <a href="index.php?page=pricing" class="btn btn-primary btn-sm">Wykup subskrypcję</a>
        <?php endif; ?>
    </div>

    <?php if (!$canCreateLeague && count($leagues) === 0): ?>
        <div class="card">
            <h2>Rozpocznij organizację własnej ligi</h2>
            <p class="muted" style="margin-bottom: 14px;">
                Nie posiadasz jeszcze aktywnego abonamentu ani własnej ligi. Wybierz jeden z pakietów subskrypcji, aby uruchomić rozgrywki, zarządzać drużynami i nadawać uprawnienia sędziom.
            </p>
            <a href="index.php?page=pricing" class="btn btn-primary">Wykup subskrypcję</a>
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
                                <th>Uwagi</th>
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

        <?php if ($editLeague !== null): ?>
            <div class="card">
                <h2>Edytuj Rozgrywki: <?= e($editLeague->name) ?></h2>
                <form method="post" action="index.php?page=organizer" enctype="multipart/form-data" class="form-stack">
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
                            <select id="discipline" name="discipline" data-picker-title="Wybierz dyscyplinę" required>
                                <?php if (!in_array($editLeague->discipline, League::DISCIPLINES, true)): ?>
                                    <option value="<?= e($editLeague->discipline) ?>" selected><?= e($editLeague->discipline) ?></option>
                                <?php endif; ?>
                                <?php foreach (League::DISCIPLINES as $disc): ?>
                                    <option value="<?= e($disc) ?>" <?= $editLeague->discipline === $disc ? 'selected' : '' ?>>
                                        <?= e($disc) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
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
                        <select id="status" name="status" data-picker-title="Status rozgrywek">
                            <option value="registration" <?= $editLeague->status === 'registration' ? 'selected' : '' ?>>Rejestracja drużyn</option>
                            <option value="active" <?= $editLeague->status === 'active' ? 'selected' : '' ?>>W trakcie rozgrywek</option>
                            <option value="finished" <?= $editLeague->status === 'finished' ? 'selected' : '' ?>>Zakończona</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_private" value="1" <?= $editLeague->isPrivate ? 'checked' : '' ?>>
                            <span>
                                <strong>Liga prywatna</strong><br>
                                <small class="muted">Widoczna wyłącznie dla organizatora, przypisanych sędziów, trenerów oraz administratorów.</small>
                            </span>
                        </label>
                    </div>

                    <div class="form-group">
                        <label for="edit_league_icon">Ikona ligi (PNG, maks. 2 MB)</label>
                        <div class="icon-upload-box">
                            <div class="icon-upload-preview" id="edit_icon_preview">
                                <?= LeagueIconService::renderIconHtml($editLeague, 'league-icon-md') ?>
                            </div>
                            <div style="flex: 1;">
                                <input type="file" id="edit_league_icon" name="league_icon" accept="image/png,.png" data-icon-preview="edit_icon_preview">
                                <?php if ($editLeague->iconPath): ?>
                                    <label style="display: flex; align-items: center; gap: 6px; margin-top: 6px; font-weight: 400; font-size: 0.84rem;">
                                        <input type="checkbox" name="remove_icon" value="1"> Usuń obecną ikonę
                                    </label>
                                <?php endif; ?>
                            </div>
                        </div>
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
            </div>
        <?php endif; ?>

        <?php if ($activeLeague !== null): ?>
            <div class="card">
                <div class="card-head" style="margin-bottom: 0;">
                    <div class="league-meta-title">
                        <?= LeagueIconService::renderIconHtml($activeLeague, 'league-icon-md') ?>
                        <div>
                            <h2 style="margin-bottom: 2px;"><?= e($activeLeague->name) ?></h2>
                            <p class="muted" style="font-size: 0.86rem;">
                                <?= e($activeLeague->discipline) ?> &bull; <?= e($activeLeague->season) ?>
                                &bull; <span class="status-pill status-<?= e($activeLeague->status) ?>"><?= e($activeLeague->getStatusLabel()) ?></span>
                                <?php if ($activeLeague->isPrivate): ?>
                                    <span class="status-pill status-private">Prywatna</span>
                                <?php endif; ?>
                                &bull; Wygrana: <strong><?= $activeLeague->pointsWin ?> pkt</strong>
                                | Remis: <strong><?= $activeLeague->pointsDraw ?> pkt</strong>
                                | Porażka: <strong><?= $activeLeague->pointsLoss ?> pkt</strong>
                            </p>
                        </div>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <a href="index.php?page=organizer&league_id=<?= $activeLeague->id ?>&edit_league_id=<?= $activeLeague->id ?>" class="btn btn-outline btn-sm">Edytuj ligę</a>
                        <form method="post" action="index.php?page=organizer" style="display:inline;">
                            <?= CsrfService::inputField() ?>
                            <input type="hidden" name="organizer_action" value="delete_league">
                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Usunąć całą ligę wraz z drużynami i meczami?');">Usuń ligę</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="card">
                <h2>
                    Sędziowie przypisani do ligi (<?= count($leagueReferees) ?><?= $organizerSubscription ? ' / ' . UserSubscription::formatLimit($organizerSubscription->maxRefereesPerLeague) : '' ?>)
                </h2>
                <p class="muted" style="margin-bottom: 12px;">
                    Wyślij użytkownikowi prośbę o dołączenie jako sędzia w tej lidze. Po zaakceptowaniu prośby pojawi się na liście poniżej.
                </p>

                <form method="post" action="index.php?page=organizer" class="form-stack" style="margin-bottom: 16px;">
                    <?= CsrfService::inputField() ?>
                    <input type="hidden" name="organizer_action" value="invite_referee">
                    <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">

                    <div class="form-row">
                        <div class="form-group user-picker" data-user-picker>
                            <label for="referee_user_search">Wyszukaj użytkownika</label>
                            <input type="text"
                                   id="referee_user_search"
                                   placeholder="Wpisz imię, nazwisko lub e-mail..."
                                   autocomplete="off"
                                   data-user-picker-input>
                            <input type="hidden" name="referee_user_id" value="" data-user-picker-id>
                            <div class="user-picker-dropdown" data-user-picker-dropdown hidden>
                                <?php foreach ($availableUsers as $u): ?>
                                    <?php $uSearch = mb_strtolower($u->getFullName() . ' ' . $u->email); ?>
                                    <button type="button"
                                            class="user-picker-option"
                                            data-user-id="<?= $u->id ?>"
                                            data-user-label="<?= e($u->getFullName() . ' (' . $u->email . ')') ?>"
                                            data-search="<?= e($uSearch) ?>">
                                        <strong><?= e($u->getFullName()) ?></strong>
                                        <small class="muted"><?= e($u->email) ?></small>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="referee_email">Lub podaj bezpośrednio e-mail użytkownika</label>
                            <div class="inline-form">
                                <input type="email" id="referee_email" name="referee_email" placeholder="np. jan@example.com" style="flex: 1;">
                                <button type="submit" class="btn btn-primary">Wyślij zaproszenie</button>
                            </div>
                        </div>
                    </div>
                </form>

                <?php if (count($pendingRefereeInvites ?? []) > 0): ?>
                    <div class="pending-invites-box">
                        <div class="pending-invites-title">Oczekujące zaproszenia dla sędziów (<?= count($pendingRefereeInvites) ?>)</div>
                        <div class="pending-invites-list">
                            <?php foreach ($pendingRefereeInvites as $inv): ?>
                                <div class="pending-invite-item">
                                    <div>
                                        <strong><?= e((string) $inv['invited_user_name']) ?></strong>
                                        <small class="muted">(<?= e((string) $inv['invited_user_email']) ?>)</small>
                                    </div>
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <span class="status-pill status-pending">Oczekuje na odpowiedź</span>
                                        <form method="post" action="index.php?page=organizer" style="display:inline;">
                                            <?= CsrfService::inputField() ?>
                                            <input type="hidden" name="organizer_action" value="cancel_invitation">
                                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                            <input type="hidden" name="invitation_id" value="<?= (int) $inv['id'] ?>">
                                            <button type="submit" class="btn btn-outline btn-sm">Anuluj</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (count($leagueReferees) === 0): ?>
                    <p class="muted">Brak przypisanych sędziów do tej ligi.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table compact">
                            <thead>
                                <tr>
                                    <th>Sędzia</th>
                                    <th>E-mail</th>
                                    <th>Przypisano</th>
                                    <th>Akcje</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($leagueReferees as $refEntry): ?>
                                    <?php /** @var User $refUser */ $refUser = $refEntry['user']; ?>
                                    <tr>
                                        <td><strong><?= e($refUser->getFullName()) ?></strong></td>
                                        <td><?= e($refUser->email) ?></td>
                                        <td><?= $refEntry['assigned_at'] ? e(date('d.m.Y', strtotime($refEntry['assigned_at']))) : '-' ?></td>
                                        <td>
                                            <form method="post" action="index.php?page=organizer" style="display:inline;">
                                                <?= CsrfService::inputField() ?>
                                                <input type="hidden" name="organizer_action" value="remove_referee">
                                                <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                                <input type="hidden" name="referee_user_id" value="<?= $refUser->id ?>">
                                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Odebrać uprawnienia sędziego w tej lidze?');">Odbierz uprawnienia</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>
                    Trenerzy przypisani do ligi (<?= count($leagueCoaches ?? []) ?>)
                </h2>
                <p class="muted" style="margin-bottom: 12px;">
                    Wyślij użytkownikowi prośbę o dołączenie jako trener w tej lidze. Po zaakceptowaniu prośby będzie można przypisać go do drużyny.
                </p>

                <form method="post" action="index.php?page=organizer" class="form-stack" style="margin-bottom: 16px;">
                    <?= CsrfService::inputField() ?>
                    <input type="hidden" name="organizer_action" value="invite_coach">
                    <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">

                    <div class="form-row">
                        <div class="form-group user-picker" data-user-picker>
                            <label for="coach_user_search">Wyszukaj użytkownika</label>
                            <input type="text"
                                   id="coach_user_search"
                                   placeholder="Wpisz imię, nazwisko lub e-mail..."
                                   autocomplete="off"
                                   data-user-picker-input>
                            <input type="hidden" name="coach_user_id" value="" data-user-picker-id>
                            <div class="user-picker-dropdown" data-user-picker-dropdown hidden>
                                <?php foreach ($availableCoachCandidates ?? [] as $u): ?>
                                    <?php $uSearch = mb_strtolower($u->getFullName() . ' ' . $u->email); ?>
                                    <button type="button"
                                            class="user-picker-option"
                                            data-user-id="<?= $u->id ?>"
                                            data-user-label="<?= e($u->getFullName() . ' (' . $u->email . ')') ?>"
                                            data-search="<?= e($uSearch) ?>">
                                        <strong><?= e($u->getFullName()) ?></strong>
                                        <small class="muted"><?= e($u->email) ?></small>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="coach_email">Lub podaj bezpośrednio e-mail użytkownika</label>
                            <div class="inline-form">
                                <input type="email" id="coach_email" name="coach_email" placeholder="np. trener@example.com" style="flex: 1;">
                                <button type="submit" class="btn btn-primary">Wyślij zaproszenie</button>
                            </div>
                        </div>
                    </div>
                </form>

                <?php if (count($pendingCoachInvites ?? []) > 0): ?>
                    <div class="pending-invites-box">
                        <div class="pending-invites-title">Oczekujące zaproszenia dla trenerów (<?= count($pendingCoachInvites) ?>)</div>
                        <div class="pending-invites-list">
                            <?php foreach ($pendingCoachInvites as $inv): ?>
                                <div class="pending-invite-item">
                                    <div>
                                        <strong><?= e((string) $inv['invited_user_name']) ?></strong>
                                        <small class="muted">(<?= e((string) $inv['invited_user_email']) ?>)</small>
                                    </div>
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <span class="status-pill status-pending">Oczekuje na odpowiedź</span>
                                        <form method="post" action="index.php?page=organizer" style="display:inline;">
                                            <?= CsrfService::inputField() ?>
                                            <input type="hidden" name="organizer_action" value="cancel_invitation">
                                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                            <input type="hidden" name="invitation_id" value="<?= (int) $inv['id'] ?>">
                                            <button type="submit" class="btn btn-outline btn-sm">Anuluj</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (count($leagueCoaches ?? []) === 0): ?>
                    <p class="muted">Brak przypisanych trenerów do tej ligi.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table compact">
                            <thead>
                                <tr>
                                    <th>Trener</th>
                                    <th>E-mail</th>
                                    <th>Prowadzona drużyna</th>
                                    <th>Przypisano</th>
                                    <th>Akcje</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($leagueCoaches as $coachEntry): ?>
                                    <?php
                                    /** @var User $coachUser */
                                    $coachUser = $coachEntry['user'];
                                    $coachedTeam = $coachTeamMap[$coachUser->id] ?? null;
                                    ?>
                                    <tr>
                                        <td><strong><?= e($coachUser->getFullName()) ?></strong></td>
                                        <td><?= e($coachUser->email) ?></td>
                                        <td><?= $coachedTeam !== null ? e($coachedTeam->name) : '<span class="muted">Brak</span>' ?></td>
                                        <td><?= $coachEntry['assigned_at'] ? e(date('d.m.Y', strtotime($coachEntry['assigned_at']))) : '-' ?></td>
                                        <td>
                                            <form method="post" action="index.php?page=organizer" style="display:inline;">
                                                <?= CsrfService::inputField() ?>
                                                <input type="hidden" name="organizer_action" value="remove_coach">
                                                <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                                <input type="hidden" name="coach_user_id" value="<?= $coachUser->id ?>">
                                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Odebrać uprawnienia trenera w tej lidze? Jeśli prowadzi drużynę, zostanie z niej odpięty.');">Odbierz uprawnienia</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>Dodaj Drużynę i Przypisz Trenera</h2>
                <form method="post" action="index.php?page=organizer" class="form-stack">
                    <?= CsrfService::inputField() ?>
                    <input type="hidden" name="organizer_action" value="create_team">
                    <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">

                    <div class="form-row">
                        <div class="form-group">
                            <label for="org_team_name">Nazwa nowej drużyny</label>
                            <input type="text" id="org_team_name" name="team_name" placeholder="np. KS Nowogród" required>
                        </div>
                        <div class="form-group">
                            <label for="org_team_coach_id">Przypisz trenera (opcjonalnie)</label>
                            <select id="org_team_coach_id" name="coach_id" data-picker-title="Wybierz trenera drużyny">
                                <option value="">Brak przypisanego trenera</option>
                                <?php foreach ($leagueCoachUsers ?? [] as $u): ?>
                                    <?php
                                    $occupiedTeam = $coachTeamMap[$u->id] ?? null;
                                    $roleRestriction = $coachRestrictionMap[$u->id] ?? null;
                                    $isDisabled = $occupiedTeam !== null || $roleRestriction !== null;
                                    $suffix = $occupiedTeam !== null
                                        ? ' (trenuje: ' . $occupiedTeam->name . ')'
                                        : ($roleRestriction !== null ? ' (' . $roleRestriction . ')' : '');
                                    ?>
                                    <option value="<?= $u->id ?>" <?= $isDisabled ? 'disabled' : '' ?>>
                                        <?= e($u->getFullName()) ?> (<?= e($u->email) ?>)<?= e($suffix) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary btn-sm">Dodaj i zatwierdź drużynę</button>
                    </div>
                </form>
            </div>

            <div class="card">
                <h2>Drużyny w Lidze (<?= count($teams) ?>)</h2>
                <?php if (count($teams) === 0): ?>
                    <p class="muted">Brak drużyn zgłoszonych do tej ligi.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table compact">
                            <thead>
                                <tr>
                                    <th>Drużyna</th>
                                    <th>Opiekun / Trener</th>
                                    <th>Status</th>
                                    <th>Akcje</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($teams as $t): ?>
                                    <tr>
                                        <td><strong><?= e($t->name) ?></strong></td>
                                        <td>
                                            <form method="post" action="index.php?page=organizer" class="inline-form" style="gap: 6px;">
                                                <?= CsrfService::inputField() ?>
                                                <input type="hidden" name="organizer_action" value="update_team_coach">
                                                <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                                <input type="hidden" name="team_id" value="<?= $t->id ?>">
                                                <select name="coach_id" data-picker-title="Wybierz trenera dla: <?= e($t->name) ?>">
                                                    <option value="">Brak trenera</option>
                                                    <?php foreach ($leagueCoachUsers ?? [] as $u): ?>
                                                        <?php
                                                        $occupiedTeam = $coachTeamMap[$u->id] ?? null;
                                                        $isOtherTeamCoach = $occupiedTeam !== null && $occupiedTeam->id !== $t->id;
                                                        $roleRestriction = ($t->coachId !== $u->id) ? ($coachRestrictionMap[$u->id] ?? null) : null;
                                                        $isDisabled = $isOtherTeamCoach || $roleRestriction !== null;
                                                        $suffix = $isOtherTeamCoach
                                                            ? ' (trenuje: ' . $occupiedTeam->name . ')'
                                                            : ($roleRestriction !== null ? ' (' . $roleRestriction . ')' : '');
                                                        ?>
                                                        <option value="<?= $u->id ?>"
                                                                <?= $t->coachId === $u->id ? 'selected' : '' ?>
                                                                <?= $isDisabled ? 'disabled' : '' ?>>
                                                            <?= e($u->getFullName()) ?><?= e($suffix) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-outline btn-sm">Zapisz</button>
                                            </form>
                                        </td>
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
            </div>

            <div class="card">
                <h2>Automatyczny Generator Terminarza</h2>
                <p class="muted" style="margin-bottom: 12px;">
                    Generuje kolejki systemem "każdy z każdym" wyłącznie dla zatwierdzonych drużyn. Uwaga: zastąpi obecne mecze wybranej ligi.
                </p>
                <form method="post" action="index.php?page=organizer" class="form-stack">
                    <?= CsrfService::inputField() ?>
                    <input type="hidden" name="organizer_action" value="generate_schedule">
                    <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">

                    <div class="form-row">
                        <div class="form-group">
                            <label for="schedule_format">Format rozgrywek</label>
                            <select id="schedule_format" name="schedule_format" data-picker-title="Format rozgrywek">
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
                            <input type="datetime-local" id="start_date" name="start_date" value="<?= e($defaultStartDate) ?>">
                        </div>
                        <div class="form-group">
                            <label for="referee_id">Domyślny sędzia ligi</label>
                            <select id="referee_id" name="referee_id" data-picker-title="Domyślny sędzia ligi">
                                <option value="">Brak (przydzielę później)</option>
                                <?php foreach ($referees as $ref): ?>
                                    <option value="<?= $ref->id ?>"><?= e($ref->getFullName()) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="venue">Obiekt sportowy (domyślny)</label>
                        <input type="text" id="venue" name="venue" value="Boisko Miejskie nr 1">
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Wygenerować nowy terminarz dla wybranej ligi?');">
                            Generuj terminarz
                        </button>
                    </div>
                </form>
            </div>

            <div class="card">
                <h2>Harmonogram Spotkań i Przydział Sędziów (<?= count($matches) ?>)</h2>
                <?php if (count($matches) === 0): ?>
                    <p class="muted">Brak wygenerowanych meczów w tej lidze.</p>
                <?php else: ?>
                    <?php if (count($referees) === 0): ?>
                        <p class="muted" style="margin-bottom: 10px;">Aby przydzielić sędziego do konkretnego meczu, przypisz najpierw sędziów do tej ligi powyżej.</p>
                    <?php endif; ?>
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
                                                <select name="referee_id" data-picker-title="Wybierz sędziego spotkania" style="padding: 4px 6px; font-size: 0.82rem;">
                                                    <option value="">Brak sędziego</option>
                                                    <?php foreach ($referees as $ref): ?>
                                                        <option value="<?= $ref->id ?>" <?= $m->refereeId === $ref->id ? 'selected' : '' ?>>
                                                            <?= e($ref->getFullName()) ?>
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

    <?php if ($canCreateLeague): ?>
        <div class="modal-backdrop" id="create_league_modal" hidden>
            <div class="modal-card modal-card-lg card" role="dialog" aria-modal="true" aria-label="Utwórz Nowe Rozgrywki">
                <div class="card-head">
                    <h2 style="margin-bottom: 0;">Utwórz Nowe Rozgrywki (Liga)</h2>
                    <button type="button" class="btn btn-outline btn-sm" data-close-create-league aria-label="Zamknij">&times;</button>
                </div>

                <form method="post" action="index.php?page=organizer" enctype="multipart/form-data" class="form-stack">
                    <?= CsrfService::inputField() ?>
                    <input type="hidden" name="organizer_action" value="create_league">

                    <div class="form-group">
                        <label for="create_name">Nazwa ligi</label>
                        <input type="text" id="create_name" name="name" placeholder="np. Akademicka Liga Piłkarska" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="create_discipline">Dyscyplina</label>
                            <select id="create_discipline" name="discipline" data-picker-title="Wybierz dyscyplinę" required>
                                <?php foreach (League::DISCIPLINES as $disc): ?>
                                    <option value="<?= e($disc) ?>" <?= $disc === 'Piłka nożna' ? 'selected' : '' ?>>
                                        <?= e($disc) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="create_season">Sezon</label>
                            <input type="text" id="create_season" name="season" placeholder="np. Wiosna 2027" required>
                        </div>
                    </div>

                    <div class="form-row-3">
                        <div class="form-group">
                            <label for="create_points_win">Pkt za wygraną</label>
                            <input type="number" id="create_points_win" name="points_win" value="3" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="create_points_draw">Pkt za remis</label>
                            <input type="number" id="create_points_draw" name="points_draw" value="1" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="create_points_loss">Pkt za porażkę</label>
                            <input type="number" id="create_points_loss" name="points_loss" value="0" min="0" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="create_league_icon">Ikona ligi (opcjonalnie, plik PNG maks. 2 MB)</label>
                        <div class="icon-upload-box">
                            <div class="icon-upload-preview" id="create_icon_preview">
                                <span class="league-icon league-icon-fallback league-icon-md" aria-hidden="true">PNG</span>
                            </div>
                            <input type="file" id="create_league_icon" name="league_icon" accept="image/png,.png" data-icon-preview="create_icon_preview" style="flex: 1;">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="create_rules">Regulamin rozgrywek (opcjonalnie)</label>
                        <textarea id="create_rules" name="rules" rows="3" placeholder="Zasady gry, czas trwania meczu, wymogi sprzętowe..."></textarea>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_private" value="1">
                            <span>
                                <strong>Liga prywatna</strong><br>
                                <small class="muted">Widoczna wyłącznie dla organizatora, przypisanych sędziów, trenerów oraz administratorów.</small>
                            </span>
                        </label>
                    </div>

                    <div class="inline-form">
                        <button type="submit" class="btn btn-primary">Utwórz ligę</button>
                        <button type="button" class="btn btn-outline" data-close-create-league>Anuluj</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>
