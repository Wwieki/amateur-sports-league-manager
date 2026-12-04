<?php
/** @var League[] $leagues */
/** @var League|null $activeLeague */
/** @var array $standings */
/** @var MatchGame[] $matches */
/** @var int[] $allRounds */
/** @var Team[] $approvedTeams */
/** @var array $playerStats */
/** @var int|null $roundFilter */
/** @var int|null $teamFilter */
/** @var string $statsSort */
?>

<section class="page-header">
    <div>
        <h1>Centrum Rozgrywek</h1>
        <p class="subtitle">Publiczny widok tabeli ligowej, terminarza, historii spotkań oraz statystyk indywidualnych.</p>
    </div>

    <?php if (count($leagues) > 0): ?>
        <form method="get" action="index.php" class="league-selector">
            <input type="hidden" name="page" value="home">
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
        <p>Brak utworzonych lig w systemie.</p>
    </div>
<?php else: ?>
    <div class="league-meta-bar card">
        <div><strong>Dyscyplina:</strong> <?= e($activeLeague->discipline) ?></div>
        <div><strong>Sezon:</strong> <?= e($activeLeague->season) ?></div>
        <div><strong>Punktacja:</strong> Zwycięstwo <?= $activeLeague->pointsWin ?> pkt | Remis <?= $activeLeague->pointsDraw ?> pkt | Porażka <?= $activeLeague->pointsLoss ?> pkt</div>
        <div><span class="status-pill status-<?= e($activeLeague->status) ?>"><?= e($activeLeague->getStatusLabel()) ?></span></div>
    </div>

    <?php if ($activeLeague->rules): ?>
        <div class="card rules-box">
            <strong>Regulamin rozgrywek:</strong>
            <span class="muted"><?= nl2br(e($activeLeague->rules)) ?></span>
        </div>
    <?php endif; ?>

    <div class="card">
        <h2>Tabela Ligowa</h2>
        <?php if (count($standings) === 0): ?>
            <p class="muted">Brak zatwierdzonych drużyn w tej lidze.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="num">Miejsce</th>
                            <th>Drużyna</th>
                            <th class="num">Mecze</th>
                            <th class="num">Wygrane</th>
                            <th class="num">Remisy</th>
                            <th class="num">Porażki</th>
                            <th class="num">Bramki (zdobyte:stracone)</th>
                            <th class="num">Bilans bramek</th>
                            <th class="num">Punkty</th>
                            <th>Ostatnie 5 meczów</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($standings as $index => $row): ?>
                            <tr>
                                <td class="pos-cell num"><?= $index + 1 ?></td>
                                <td class="team-cell"><?= e($row['team_name']) ?></td>
                                <td class="num"><?= $row['played'] ?></td>
                                <td class="num"><?= $row['won'] ?></td>
                                <td class="num"><?= $row['drawn'] ?></td>
                                <td class="num"><?= $row['lost'] ?></td>
                                <td class="num"><?= $row['goals_for'] ?> : <?= $row['goals_against'] ?></td>
                                <td class="num"><?= $row['goal_diff'] > 0 ? '+' . $row['goal_diff'] : $row['goal_diff'] ?></td>
                                <td class="pts-cell num"><?= $row['points'] ?></td>
                                <td>
                                    <?php if (count($row['form']) === 0): ?>
                                        <span class="muted">Brak meczów</span>
                                    <?php else: ?>
                                        <div class="form-badges">
                                            <?php foreach ($row['form'] as $f): ?>
                                                <?php
                                                $formLetter = $f === 'W' ? 'Z' : ($f === 'D' ? 'R' : 'P');
                                                $formTitle = $f === 'W' ? 'Zwycięstwo' : ($f === 'D' ? 'Remis' : 'Porażka');
                                                ?>
                                                <span class="form-badge form-<?= e($f) ?>" title="<?= $formTitle ?>"><?= $formLetter ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-legend">
                <strong>Jak czytać tabelę:</strong>
                <span><strong>Bramki (zdobyte:stracone)</strong> - łączna liczba bramek strzelonych i straconych przez drużynę.</span>
                <span><strong>Bilans bramek</strong> - różnica między bramkami zdobytymi a straconymi.</span>
                <span><strong>Ostatnie 5 meczów:</strong> <span class="form-badge form-W">Z</span> Zwycięstwo, <span class="form-badge form-D">R</span> Remis, <span class="form-badge form-L">P</span> Porażka (od najstarszego do najnowszego spotkania).</span>
                <span><strong>Kolejność w tabeli:</strong> decydują kolejno punkty, wyniki meczów bezpośrednich, bilans bramek oraz liczba zdobytych bramek.</span>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head" style="flex-wrap: wrap; gap: 12px;">
            <div>
                <h2 style="margin-bottom: 2px;">Statystyki Indywidualne Zawodników</h2>
                <p class="muted" style="font-size: 0.88rem;">Ranking wyliczany automatycznie na podstawie zatwierdzonych protokołów meczowych.</p>
            </div>
            <div class="stats-tabs">
                <a href="index.php?page=home&league_id=<?= $activeLeague->id ?>&stats_sort=goals<?= $roundFilter ? '&round=' . $roundFilter : '' ?><?= $teamFilter ? '&team=' . $teamFilter : '' ?>"
                   data-preserve-scroll="true"
                   class="tab-link <?= $statsSort === 'goals' ? 'active' : '' ?>">Najlepsi strzelcy</a>
                <a href="index.php?page=home&league_id=<?= $activeLeague->id ?>&stats_sort=assists<?= $roundFilter ? '&round=' . $roundFilter : '' ?><?= $teamFilter ? '&team=' . $teamFilter : '' ?>"
                   data-preserve-scroll="true"
                   class="tab-link <?= $statsSort === 'assists' ? 'active' : '' ?>">Najwięcej asyst</a>
                <a href="index.php?page=home&league_id=<?= $activeLeague->id ?>&stats_sort=cards<?= $roundFilter ? '&round=' . $roundFilter : '' ?><?= $teamFilter ? '&team=' . $teamFilter : '' ?>"
                   data-preserve-scroll="true"
                   class="tab-link <?= $statsSort === 'cards' ? 'active' : '' ?>">Najwięcej kartek</a>
            </div>
        </div>

        <?php if (count($playerStats) === 0): ?>
            <p class="muted">Brak zarejestrowanych statystyk w protokołach meczowych dla tej ligi.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="num">Miejsce</th>
                            <th>Zawodnik</th>
                            <th>Drużyna</th>
                            <th class="num">Rozegrane mecze</th>
                            <th class="num">Bramki</th>
                            <th class="num">Asysty</th>
                            <th class="num">Żółte kartki</th>
                            <th class="num">Czerwone kartki</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($playerStats as $idx => $st): ?>
                            <tr>
                                <td class="pos-cell num"><?= $idx + 1 ?></td>
                                <td><strong><?= e($st['player_name']) ?></strong></td>
                                <td><?= e($st['team_name']) ?></td>
                                <td class="num"><?= (int) $st['matches_played'] ?></td>
                                <td class="pts-cell num"><?= (int) $st['goals'] ?></td>
                                <td class="num"><?= (int) $st['assists'] ?></td>
                                <td class="num"><?= (int) $st['yellow_cards'] ?></td>
                                <td class="num"><?= (int) $st['red_cards'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head" style="flex-wrap: wrap; gap: 12px;">
            <h2>Terminarz i Wyniki Spotkań</h2>
            <?php if (count($allRounds) > 0 || count($approvedTeams) > 0): ?>
                <form method="get" action="index.php" class="inline-form" data-preserve-scroll="true">
                    <input type="hidden" name="page" value="home">
                    <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                    <input type="hidden" name="stats_sort" value="<?= e($statsSort) ?>">

                    <select name="round" data-auto-submit="true" style="min-width: 140px;">
                        <option value="">Wszystkie kolejki</option>
                        <?php foreach ($allRounds as $r): ?>
                            <option value="<?= $r ?>" <?= $roundFilter === $r ? 'selected' : '' ?>>Kolejka <?= $r ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select name="team" data-auto-submit="true" style="min-width: 180px;">
                        <option value="">Wszystkie drużyny</option>
                        <?php foreach ($approvedTeams as $t): ?>
                            <option value="<?= $t->id ?>" <?= $teamFilter === $t->id ? 'selected' : '' ?>><?= e($t->name) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <?php if ($roundFilter || $teamFilter): ?>
                        <a href="index.php?page=home&league_id=<?= $activeLeague->id ?>&stats_sort=<?= e($statsSort) ?>"
                           data-preserve-scroll="true"
                           class="btn btn-outline btn-sm">Wyczyść filtry</a>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>

        <div class="schedule-legend">
            <span class="legend-item"><span class="status-pill status-finished">Zakończony (zatwierdzony)</span></span>
            <span class="legend-item"><span class="status-pill protocol-submitted">Oczekuje na zatwierdzenie</span></span>
            <span class="legend-item"><span class="status-pill protocol-disputed">Protokół sporny</span></span>
            <span class="legend-item"><span class="status-pill status-scheduled">Oczekuje na odbycie</span></span>
            <span class="legend-item muted">| Zwycięzca wyróżniony na <strong style="color: var(--primary);">zielono</strong>, przegrany przygaszony.</span>
        </div>

        <?php if (count($matches) === 0): ?>
            <p class="muted">Brak spotkań spełniających wybrane kryteria lub terminarz nie został jeszcze wygenerowany.</p>
        <?php else: ?>
            <?php
            $rounds = [];
            foreach ($matches as $match) {
                $rounds[$match->roundNumber][] = $match;
            }
            ?>
            <div class="rounds-grid">
                <?php foreach ($rounds as $roundNum => $roundMatches): ?>
                    <div class="round-block">
                        <h3>Kolejka <?= (int) $roundNum ?></h3>
                        <div class="match-list">
                            <?php foreach ($roundMatches as $match): ?>
                                <?php
                                if ($match->status === 'scheduled') {
                                    $rowStateClass = 'match-state-scheduled';
                                    $scoreStateClass = 'score-scheduled';
                                    $pillClass = 'status-scheduled';
                                    $pillText = 'Oczekuje na odbycie';
                                } elseif ($match->protocolStatus === 'disputed') {
                                    $rowStateClass = 'match-state-disputed';
                                    $scoreStateClass = 'score-disputed';
                                    $pillClass = 'protocol-disputed';
                                    $pillText = 'Protokół sporny';
                                } elseif ($match->protocolStatus === 'submitted') {
                                    $rowStateClass = 'match-state-pending';
                                    $scoreStateClass = 'score-pending';
                                    $pillClass = 'protocol-submitted';
                                    $pillText = 'Oczekuje na zatwierdzenie';
                                } else {
                                    $rowStateClass = 'match-state-verified';
                                    $scoreStateClass = 'score-verified';
                                    $pillClass = 'status-finished';
                                    $pillText = 'Zakończony (zatwierdzony)';
                                }

                                $homeClass = '';
                                $awayClass = '';
                                if ($match->status === 'finished' && $match->homeScore !== null && $match->awayScore !== null) {
                                    if ($match->homeScore > $match->awayScore) {
                                        $homeClass = 'team-winner';
                                        $awayClass = 'team-loser';
                                    } elseif ($match->awayScore > $match->homeScore) {
                                        $homeClass = 'team-loser';
                                        $awayClass = 'team-winner';
                                    } else {
                                        $homeClass = 'team-draw';
                                        $awayClass = 'team-draw';
                                    }
                                }
                                ?>
                                <div class="match-row <?= $rowStateClass ?>">
                                    <div class="match-teams">
                                        <span class="home-team <?= $homeClass ?>"><?= e($match->homeTeamName ?? 'Gospodarz') ?></span>
                                        <span class="match-score <?= $scoreStateClass ?>">
                                            <?php if ($match->status === 'finished'): ?>
                                                <strong><?= (int) $match->homeScore ?> : <?= (int) $match->awayScore ?></strong>
                                            <?php else: ?>
                                                <span class="vs-badge">vs</span>
                                            <?php endif; ?>
                                        </span>
                                        <span class="away-team <?= $awayClass ?>"><?= e($match->awayTeamName ?? 'Gość') ?></span>
                                    </div>
                                    <div class="match-meta">
                                        <div>
                                            <span><?= $match->matchDate ? e(date('d.m.Y H:i', strtotime($match->matchDate))) : 'Termin do ustalenia' ?></span>
                                            <?php if ($match->venue): ?>
                                                <span>| <?= e($match->venue) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <span class="status-pill <?= $pillClass ?>"><?= $pillText ?></span>
                                            <a href="index.php?page=match&match_id=<?= $match->id ?>" class="match-detail-link">Szczegóły</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
