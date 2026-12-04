<?php
/** @var League[] $leagues */
/** @var League|null $activeLeague */
/** @var MatchGame[] $matches */
/** @var MatchGame|null $activeMatch */
/** @var array $matchPlayers */
/** @var MatchEvent[] $matchEvents */
/** @var User|null $currentUser */

$isOrganizerOrAdmin = $currentUser !== null && in_array($currentUser->role, ['admin', 'organizer'], true);
$isRefereeForMatch = $currentUser !== null
    && $currentUser->role === 'referee'
    && $activeMatch !== null
    && ($activeMatch->refereeId === null || $activeMatch->refereeId === $currentUser->id);
$canEditProtocol = $isOrganizerOrAdmin || $isRefereeForMatch;

$isCoachForMatch = $currentUser !== null
    && $activeMatch !== null
    && ($activeMatch->homeCoachId === $currentUser->id || $activeMatch->awayCoachId === $currentUser->id);
?>

<section class="page-header">
    <div>
        <h1>Protokół Meczowy</h1>
        <p class="subtitle">Wprowadzanie wyników i zdarzeń przez Sędziego oraz weryfikacja protokołu przez Trenerów.</p>
    </div>

    <?php if (count($leagues) > 0): ?>
        <form method="get" action="index.php" class="league-selector">
            <input type="hidden" name="page" value="protocol">
            <label for="league_id">Liga:</label>
            <select name="league_id" id="league_id" onchange="this.form.submit()">
                <?php foreach ($leagues as $league): ?>
                    <option value="<?= $league->id ?>" <?= $activeLeague && $activeLeague->id === $league->id ? 'selected' : '' ?>>
                        <?= e($league->name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    <?php endif; ?>
</section>

<?php if ($currentUser === null): ?>
    <div class="alert alert-info">
        Zaloguj się jako Sędzia, Trener Drużyny lub Organizator, aby korzystać z protokołu meczowego. <a href="index.php?page=login">Przejdź do logowania</a>.
    </div>
<?php elseif ($activeLeague === null || count($matches) === 0): ?>
    <div class="card">
        <p class="muted">Brak spotkań przypisanych do podglądu w wybranej lidze.</p>
    </div>
<?php else: ?>
    <div class="card">
        <form method="get" action="index.php" class="inline-form" data-preserve-scroll="true">
            <input type="hidden" name="page" value="protocol">
            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
            <label for="match_id"><strong>Wybierz spotkanie:</strong></label>
            <select name="match_id" id="match_id" data-auto-submit="true">
                <?php foreach ($matches as $m): ?>
                    <option value="<?= $m->id ?>" <?= $activeMatch && $activeMatch->id === $m->id ? 'selected' : '' ?>>
                        Kolejka <?= $m->roundNumber ?>: <?= e($m->homeTeamName) ?> vs <?= e($m->awayTeamName) ?>
                        <?= $m->status === 'finished' ? ' (' . $m->homeScore . ':' . $m->awayScore . ' - ' . $m->getProtocolStatusLabel() . ')' : ' (Zaplanowany)' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if ($activeMatch !== null): ?>
        <?php if ($activeMatch->protocolStatus === 'disputed'): ?>
            <div class="alert alert-error">
                <strong>Protokół oznaczony jako SPORNY:</strong> <?= e($activeMatch->disputeNote ?? 'Zgłoszono zastrzeżenia.') ?>
            </div>
        <?php endif; ?>

        <div class="card league-meta-bar">
            <div><strong>Sędzia:</strong> <?= e($activeMatch->refereeName ?? 'Nieprzypisany') ?></div>
            <div><strong>Status protokołu:</strong> <span class="status-pill protocol-<?= e($activeMatch->protocolStatus) ?>"><?= e($activeMatch->getProtocolStatusLabel()) ?></span></div>
            <div>
                <strong>Weryfikacja trenerów:</strong>
                Gospodarz: <?= $activeMatch->verifiedByHome ? 'TAK' : 'NIE' ?> |
                Gość: <?= $activeMatch->verifiedByAway ? 'TAK' : 'NIE' ?>
            </div>
        </div>

        <div class="grid-two-col">
            <div class="card">
                <h2>Wynik Spotkania</h2>
                <p class="muted">
                    Kolejka <?= $activeMatch->roundNumber ?> |
                    <?= $activeMatch->matchDate ? e(date('d.m.Y H:i', strtotime($activeMatch->matchDate))) : 'Brak daty' ?>
                </p>

                <form method="post" action="index.php?page=protocol" class="form-stack">
                    <?= CsrfService::inputField() ?>
                    <input type="hidden" name="protocol_action" value="save_score">
                    <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                    <input type="hidden" name="match_id" value="<?= $activeMatch->id ?>">

                    <div class="scoreboard-inputs">
                        <div class="form-group">
                            <label for="home_score"><?= e($activeMatch->homeTeamName) ?></label>
                            <input type="number" id="home_score" name="home_score" min="0"
                                   value="<?= $activeMatch->homeScore !== null ? $activeMatch->homeScore : 0 ?>"
                                   <?= !$canEditProtocol ? 'disabled' : '' ?> required>
                        </div>
                        <span class="score-colon">:</span>
                        <div class="form-group">
                            <label for="away_score"><?= e($activeMatch->awayTeamName) ?></label>
                            <input type="number" id="away_score" name="away_score" min="0"
                                   value="<?= $activeMatch->awayScore !== null ? $activeMatch->awayScore : 0 ?>"
                                   <?= !$canEditProtocol ? 'disabled' : '' ?> required>
                        </div>
                    </div>

                    <?php if ($canEditProtocol): ?>
                        <button type="submit" class="btn btn-primary">Zatwierdź wynik i przelicz tabelę</button>
                    <?php endif; ?>
                </form>

                <?php if ($isCoachForMatch && $activeMatch->status === 'finished'): ?>
                    <div class="coach-verify-box">
                        <h3>Weryfikacja Protokołu przez Trenera</h3>
                        <form method="post" action="index.php?page=protocol" style="margin-bottom: 12px;">
                            <?= CsrfService::inputField() ?>
                            <input type="hidden" name="protocol_action" value="verify_protocol">
                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                            <input type="hidden" name="match_id" value="<?= $activeMatch->id ?>">
                            <button type="submit" class="btn btn-primary btn-sm">Potwierdź poprawność protokołu</button>
                        </form>

                        <form method="post" action="index.php?page=protocol" class="form-stack">
                            <?= CsrfService::inputField() ?>
                            <input type="hidden" name="protocol_action" value="dispute_protocol">
                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                            <input type="hidden" name="match_id" value="<?= $activeMatch->id ?>">
                            <div class="form-group">
                                <label for="dispute_note">Zgłoś błąd w protokole (spór)</label>
                                <textarea id="dispute_note" name="dispute_note" rows="2" placeholder="Opisz co wymaga korekty..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-danger btn-sm">Zgłoś spór do Organizatora</button>
                        </form>
                    </div>
                <?php endif; ?>

                <?php if ($isOrganizerOrAdmin && $activeMatch->protocolStatus === 'disputed'): ?>
                    <div class="coach-verify-box">
                        <form method="post" action="index.php?page=protocol">
                            <?= CsrfService::inputField() ?>
                            <input type="hidden" name="protocol_action" value="resolve_dispute">
                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                            <input type="hidden" name="match_id" value="<?= $activeMatch->id ?>">
                            <button type="submit" class="btn btn-primary btn-sm">Rozstrzygnij spór i zatwierdź protokół</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>Zdarzenia Meczowe (Bramki, Asysty, Kartki)</h2>
                <?php if ($canEditProtocol): ?>
                    <?php
                    $homePlayers = $matchPlayers['home'] ?? [];
                    $awayPlayers = $matchPlayers['away'] ?? [];
                    ?>
                    <?php if (count($homePlayers) === 0 && count($awayPlayers) === 0): ?>
                        <p class="muted">Brak zawodników w kadrach tych drużyn.</p>
                    <?php else: ?>
                        <form method="post" action="index.php?page=protocol" class="form-stack">
                            <?= CsrfService::inputField() ?>
                            <input type="hidden" name="protocol_action" value="add_event">
                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                            <input type="hidden" name="match_id" value="<?= $activeMatch->id ?>">

                            <div class="form-group">
                                <label for="player_id">Zawodnik</label>
                                <select id="player_id" name="player_id" required>
                                    <?php if (count($homePlayers) > 0): ?>
                                        <optgroup label="<?= e($activeMatch->homeTeamName) ?>">
                                            <?php foreach ($homePlayers as $p): ?>
                                                <option value="<?= $p->id ?>">
                                                    <?= $p->jerseyNumber ? '#' . $p->jerseyNumber . ' ' : '' ?><?= e($p->getFullName()) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                    <?php if (count($awayPlayers) > 0): ?>
                                        <optgroup label="<?= e($activeMatch->awayTeamName) ?>">
                                            <?php foreach ($awayPlayers as $p): ?>
                                                <option value="<?= $p->id ?>">
                                                    <?= $p->jerseyNumber ? '#' . $p->jerseyNumber . ' ' : '' ?><?= e($p->getFullName()) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="event_type">Typ zdarzenia</label>
                                    <select id="event_type" name="event_type">
                                        <option value="goal">Bramka</option>
                                        <option value="assist">Asysta</option>
                                        <option value="yellow_card">Żółta kartka</option>
                                        <option value="red_card">Czerwona kartka</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="minute">Minuta</label>
                                    <input type="number" id="minute" name="minute" min="1" max="120" placeholder="np. 24">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">Dodaj zdarzenie</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>

                <div class="events-list">
                    <h3>Zarejestrowane zdarzenia</h3>
                    <?php if (count($matchEvents) === 0): ?>
                        <p class="muted">Brak wpisów w protokole dla tego meczu.</p>
                    <?php else: ?>
                        <ul class="event-items">
                            <?php foreach ($matchEvents as $ev): ?>
                                <li style="justify-content: space-between;">
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <span class="event-min"><?= $ev->minute !== null ? $ev->minute . "'" : '-' ?></span>
                                        <span class="event-type event-<?= e($ev->eventType) ?>"><?= e($ev->getEventLabel()) ?></span>
                                        <strong><?= e($ev->playerName ?? '') ?></strong>
                                        <span class="muted">(<?= e($ev->teamName ?? '') ?>)</span>
                                    </div>
                                    <?php if ($canEditProtocol): ?>
                                        <form method="post" action="index.php?page=protocol" style="display:inline;">
                                            <?= CsrfService::inputField() ?>
                                            <input type="hidden" name="protocol_action" value="delete_event">
                                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                            <input type="hidden" name="match_id" value="<?= $activeMatch->id ?>">
                                            <input type="hidden" name="event_id" value="<?= $ev->id ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Usunąć zdarzenie?');">Usuń</button>
                                        </form>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>
