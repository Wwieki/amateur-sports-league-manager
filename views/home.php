<?php
/** @var League[] $leagues */
/** @var League|null $activeLeague */
/** @var array $standings */
/** @var MatchGame[] $matches */
/** @var array $allWeeks */
/** @var Team[] $approvedTeams */
/** @var array $playerStats */
/** @var string|null $weekFilter */
/** @var int|null $teamFilter */
/** @var string $statsSort */
/** @var bool $hasActiveSubscription */
/** @var User|null $currentUser */
?>

<section class="page-header">
    <div>
        <h1>Centrum Rozgrywek</h1>
        <p class="subtitle">Tabela ligowa, terminarz spotkań oraz statystyki zawodników.</p>
    </div>

    <?php
    $searchTargetPage = 'home';
    require __DIR__ . '/partials/league_search.php';
    ?>
</section>

<?php if ($activeLeague === null): ?>
    <div class="card">
        <p>Brak utworzonych lig w systemie.</p>
    </div>
<?php else: ?>
    <div class="league-meta-bar card">
        <div><strong>Punktacja:</strong> Zwycięstwo <?= $activeLeague->pointsWin ?> pkt | Remis <?= $activeLeague->pointsDraw ?> pkt | Porażka <?= $activeLeague->pointsLoss ?> pkt</div>
        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
            <?php if ($activeLeague->isPrivate): ?>
                <span class="status-pill status-private">Prywatna</span>
            <?php endif; ?>
            <span class="status-pill status-<?= e($activeLeague->status) ?>"><?= e($activeLeague->getStatusLabel()) ?></span>
        </div>
    </div>

    <?php if ($activeLeague->rules): ?>
        <div class="card rules-box">
            <strong>Regulamin rozgrywek:</strong>
            <span class="muted"><?= nl2br(e($activeLeague->rules)) ?></span>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-head">
            <h2 style="margin-bottom: 0;">Tabela Ligowa</h2>
            <div class="info-tooltip-wrap" tabindex="0" aria-label="Zasady kolejności w tabeli">
                <span class="info-tooltip-icon">?</span>
                <div class="info-tooltip-popover" role="tooltip">
                    <strong>Kolejność w tabeli:</strong> decydują kolejno punkty, wyniki meczów bezpośrednich, bilans bramek oraz liczba zdobytych bramek.
                </div>
            </div>
        </div>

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
                            <th class="num">Bramki</th>
                            <th class="num">Bilans bramek</th>
                            <th class="num">Punkty</th>
                            <th>Ostatnie 5 meczów</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($standings as $index => $row): ?>
                            <tr>
                                <td class="pos-cell num"><?= $index + 1 ?></td>
                                <td class="team-cell">
                                    <a href="index.php?page=home&league_id=<?= $activeLeague->id ?>&team=<?= (int) $row['team_id'] ?>&stats_sort=<?= e($statsSort) ?>"
                                       data-preserve-scroll="true"
                                       title="Filtruj terminarz dla tej drużyny">
                                        <?= e($row['team_name']) ?>
                                    </a>
                                </td>
                                <td class="num"><?= $row['played'] ?></td>
                                <td class="num"><?= $row['won'] ?></td>
                                <td class="num"><?= $row['drawn'] ?></td>
                                <td class="num"><?= $row['lost'] ?></td>
                                <td class="num">
                                    <span class="goals-for" title="Bramki zdobyte"><?= (int) $row['goals_for'] ?></span><span class="goals-sep">/</span><span class="goals-against" title="Bramki stracone"><?= (int) $row['goals_against'] ?></span>
                                </td>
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
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head" style="flex-wrap: wrap; gap: 12px;">
            <h2 style="margin-bottom: 0;">Terminarz i Wyniki Spotkań</h2>
            <?php if (count($approvedTeams) > 0): ?>
                <form method="get" action="index.php" class="inline-form" data-preserve-scroll="true">
                    <input type="hidden" name="page" value="home">
                    <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                    <input type="hidden" name="stats_sort" value="<?= e($statsSort) ?>">

                    <select name="team" data-auto-submit="true" data-picker-title="Wybierz drużynę" style="min-width: 180px;">
                        <option value="">Wszystkie drużyny</option>
                        <?php foreach ($approvedTeams as $t): ?>
                            <option value="<?= $t->id ?>" <?= $teamFilter === $t->id ? 'selected' : '' ?>><?= e($t->name) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <?php if ($teamFilter): ?>
                        <a href="index.php?page=home&league_id=<?= $activeLeague->id ?>&stats_sort=<?= e($statsSort) ?>"
                           data-preserve-scroll="true"
                           class="btn btn-outline btn-sm">Wyczyść filtr</a>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>

        <?php
        $shortDays = [1 => 'Pon', 2 => 'Wt', 3 => 'Śr', 4 => 'Czw', 5 => 'Pt', 6 => 'Sob', 7 => 'Nd'];
        $fullDays = [1 => 'Poniedziałek', 2 => 'Wtorek', 3 => 'Środa', 4 => 'Czwartek', 5 => 'Piątek', 6 => 'Sobota', 7 => 'Niedziela'];
        $formatMatchCount = static function (int $n): string {
            if ($n === 1) {
                return '1 mecz';
            }
            $mod10 = $n % 10;
            $mod100 = $n % 100;
            if ($mod10 >= 2 && $mod10 <= 4 && !($mod100 >= 12 && $mod100 <= 14)) {
                return $n . ' mecze';
            }
            return $n . ' meczów';
        };

        $todayIso = date('Y-m-d');
        $todayMidnight = strtotime($todayIso);
        $todayDow = (int) date('N', $todayMidnight);
        $todayMonday = date('Y-m-d', strtotime('-' . ($todayDow - 1) . ' days', $todayMidnight));

        $weeksData = [];
        $unscheduledMatches = [];
        foreach ($matches as $match) {
            if (!$match->matchDate) {
                $unscheduledMatches[] = $match;
                continue;
            }
            $ts = strtotime($match->matchDate);
            if ($ts === false) {
                $unscheduledMatches[] = $match;
                continue;
            }
            $dayIso = date('Y-m-d', $ts);
            $dayMidnight = strtotime($dayIso);
            $dow = (int) date('N', $dayMidnight);
            $mondayIso = date('Y-m-d', strtotime('-' . ($dow - 1) . ' days', $dayMidnight));
            $weeksData[$mondayIso][$dayIso][] = $match;
        }

        if ($activeLeague->status === 'active' && !$teamFilter && !isset($weeksData[$todayMonday])) {
            $weeksData[$todayMonday] = [];
        }
        ksort($weeksData);

        $weekKeys = array_keys($weeksData);
        $defaultWeekIndex = 0;
        if (count($weekKeys) > 0) {
            if ($weekFilter !== null && isset($weeksData[$weekFilter])) {
                $defaultWeekIndex = (int) array_search($weekFilter, $weekKeys, true);
            } elseif (isset($weeksData[$todayMonday])) {
                $defaultWeekIndex = (int) array_search($todayMonday, $weekKeys, true);
            } else {
                $bestDiff = PHP_INT_MAX;
                foreach ($weekKeys as $idx => $wk) {
                    $diff = abs((int) strtotime($wk) - $todayMidnight);
                    if ($diff < $bestDiff) {
                        $bestDiff = $diff;
                        $defaultWeekIndex = $idx;
                    }
                }
            }
        }
        $currentWeekIndex = isset($weeksData[$todayMonday]) ? (int) array_search($todayMonday, $weekKeys, true) : -1;

        $renderMatchCard = static function (MatchGame $match) use ($currentUser): void {
            if ($match->status === 'scheduled') {
                $rowStateClass = 'match-state-scheduled';
                $scoreStateClass = 'score-scheduled';
                $pillClass = 'status-scheduled';
                $pillText = 'Zaplanowany';
            } elseif ($currentUser === null) {
                $rowStateClass = 'match-state-verified';
                $scoreStateClass = 'score-verified';
                $pillClass = 'status-finished';
                $pillText = 'Zakończony';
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
                $pillText = 'Zakończony';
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
                        <span><?= $match->matchDate ? e(date('H:i', strtotime($match->matchDate))) : 'Godzina do ustalenia' ?></span>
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
            <?php
        };
        ?>

        <?php if (count($weeksData) === 0 && count($unscheduledMatches) === 0): ?>
            <p class="muted">Brak spotkań spełniających wybrane kryteria lub terminarz nie został jeszcze wygenerowany.</p>
        <?php else: ?>
            <?php if (count($weeksData) > 0): ?>
                <div class="week-carousel"
                     data-week-carousel
                     data-initial-index="<?= $defaultWeekIndex ?>"
                     data-current-week-index="<?= $currentWeekIndex ?>">
                    <button type="button"
                            class="week-nav-btn"
                            data-week-prev
                            aria-label="Poprzedni tydzień"
                            title="Poprzedni tydzień"
                            <?= $defaultWeekIndex <= 0 ? 'disabled' : '' ?>>&#8592;</button>

                    <div class="week-carousel-viewport">
                        <?php $weekIdx = 0; ?>
                        <?php foreach ($weeksData as $mondayIso => $daysWithMatches): ?>
                            <?php
                            $mondayTs = strtotime($mondayIso);
                            $sundayTs = strtotime('+6 days', $mondayTs);
                            $isCurrentWeek = ($mondayIso === $todayMonday);
                            $isVisible = ($weekIdx === $defaultWeekIndex);
                            $weekMatchCount = 0;
                            foreach ($daysWithMatches as $dm) {
                                $weekMatchCount += count($dm);
                            }
                            ksort($daysWithMatches);
                            ?>
                            <div class="week-calendar <?= $isCurrentWeek ? 'week-calendar-current' : '' ?>"
                                 data-week-calendar
                                 data-week-pane="<?= $weekIdx ?>"
                                 <?= !$isVisible ? 'hidden' : '' ?>>
                                <div class="week-calendar-head">
                                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                        <h3><?= e(date('d.m.Y', $mondayTs)) ?> - <?= e(date('d.m.Y', $sundayTs)) ?></h3>
                                        <?php if ($isCurrentWeek): ?>
                                            <span class="status-pill status-active">Bieżący tydzień</span>
                                        <?php elseif ($currentWeekIndex >= 0): ?>
                                            <button type="button" class="btn btn-outline btn-sm" data-week-jump-current>Wróć do bieżącego tygodnia</button>
                                        <?php endif; ?>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span class="muted" style="font-size: 0.82rem;"><?= $weekIdx + 1 ?> / <?= count($weeksData) ?></span>
                                        <span class="badge"><?= $weekMatchCount > 0 ? e($formatMatchCount($weekMatchCount)) : 'Brak spotkań' ?></span>
                                    </div>
                                </div>

                                <div class="week-strip">
                                    <?php for ($offset = 0; $offset < 7; $offset++): ?>
                                        <?php
                                        $dayTs = strtotime('+' . $offset . ' days', $mondayTs);
                                        $dayIso = date('Y-m-d', $dayTs);
                                        $dow = $offset + 1;
                                        $isToday = ($dayIso === $todayIso);
                                        $dayCount = count($daysWithMatches[$dayIso] ?? []);
                                        $cellClasses = 'week-day-cell'
                                            . ($isToday ? ' week-day-today' : '')
                                            . ($dayCount > 0 ? ' week-day-has-matches' : '');
                                        ?>
                                        <?php if ($dayCount > 0): ?>
                                            <button type="button"
                                                    class="<?= $cellClasses ?>"
                                                    data-week-day-btn="<?= e($dayIso) ?>"
                                                    title="Pokaż spotkania z dnia <?= e(date('d.m.Y', $dayTs)) ?>">
                                                <span class="week-day-name"><?= e($shortDays[$dow]) ?></span>
                                                <strong class="week-day-date"><?= e(date('d.m', $dayTs)) ?></strong>
                                                <?php if ($isToday): ?>
                                                    <span class="today-pill">Dziś</span>
                                                <?php endif; ?>
                                                <span class="week-day-count"><?= e($formatMatchCount($dayCount)) ?></span>
                                            </button>
                                        <?php else: ?>
                                            <div class="<?= $cellClasses ?>">
                                                <span class="week-day-name"><?= e($shortDays[$dow]) ?></span>
                                                <strong class="week-day-date"><?= e(date('d.m', $dayTs)) ?></strong>
                                                <?php if ($isToday): ?>
                                                    <span class="today-pill">Dziś</span>
                                                <?php endif; ?>
                                                <span class="week-day-count muted">-</span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                </div>

                                <?php if ($weekMatchCount === 0): ?>
                                    <p class="muted">Brak zaplanowanych spotkań w tym tygodniu.</p>
                                <?php else: ?>
                                    <div class="week-days-matches">
                                        <?php foreach ($daysWithMatches as $dayIso => $dayMatches): ?>
                                            <?php
                                            $dayTs = strtotime($dayIso);
                                            $dow = (int) date('N', $dayTs);
                                            $isToday = ($dayIso === $todayIso);
                                            ?>
                                            <div class="week-day-group <?= $isToday ? 'week-day-group-today' : '' ?>"
                                                 data-week-day-group="<?= e($dayIso) ?>">
                                                <div class="week-day-group-title">
                                                    <span><?= e($fullDays[$dow] ?? '') ?>, <?= e(date('d.m.Y', $dayTs)) ?></span>
                                                    <?php if ($isToday): ?>
                                                        <span class="today-pill">Dziś</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="match-list">
                                                    <?php foreach ($dayMatches as $match): ?>
                                                        <?php $renderMatchCard($match); ?>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php $weekIdx++; ?>
                        <?php endforeach; ?>
                    </div>

                    <button type="button"
                            class="week-nav-btn"
                            data-week-next
                            aria-label="Następny tydzień"
                            title="Następny tydzień"
                            <?= $defaultWeekIndex >= (count($weeksData) - 1) ? 'disabled' : '' ?>>&#8594;</button>
                </div>
            <?php endif; ?>

            <?php if (count($unscheduledMatches) > 0): ?>
                <div class="week-calendar" style="margin-top: 16px;">
                    <div class="week-calendar-head">
                        <h3>Termin do ustalenia</h3>
                        <span class="badge"><?= e($formatMatchCount(count($unscheduledMatches))) ?></span>
                    </div>
                    <div class="match-list">
                        <?php foreach ($unscheduledMatches as $match): ?>
                            <?php $renderMatchCard($match); ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php
    $isPointSport = in_array($activeLeague->discipline, ['Koszykówka', 'Siatkówka', 'Tenis stołowy', 'Tenis ziemny', 'Badminton', 'Rugby'], true);
    $primaryStatTabLabel = $isPointSport ? 'Najlepsi punktujący' : 'Najlepsi strzelcy';
    $primaryStatColLabel = $isPointSport ? 'Punkty (zdobyte)' : 'Bramki';
    ?>
    <div class="card">
        <div class="card-head" style="flex-wrap: wrap; gap: 12px;">
            <div>
                <h2 style="margin-bottom: 2px;">Statystyki Indywidualne Zawodników</h2>
                <p class="muted" style="font-size: 0.88rem;">Ranking zawodników w bieżących rozgrywkach.</p>
            </div>
            <div class="stats-tabs">
                <a href="index.php?page=home&league_id=<?= $activeLeague->id ?>&stats_sort=goals<?= $teamFilter ? '&team=' . $teamFilter : '' ?>"
                   data-preserve-scroll="true"
                   class="tab-link <?= $statsSort === 'goals' ? 'active' : '' ?>"><?= e($primaryStatTabLabel) ?></a>
                <a href="index.php?page=home&league_id=<?= $activeLeague->id ?>&stats_sort=assists<?= $teamFilter ? '&team=' . $teamFilter : '' ?>"
                   data-preserve-scroll="true"
                   class="tab-link <?= $statsSort === 'assists' ? 'active' : '' ?>">Najwięcej asyst</a>
                <a href="index.php?page=home&league_id=<?= $activeLeague->id ?>&stats_sort=cards<?= $teamFilter ? '&team=' . $teamFilter : '' ?>"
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
                            <th class="num"><?= e($primaryStatColLabel) ?></th>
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
<?php endif; ?>

<div class="card organizer-cta-card">
    <div>
        <h2>Chcesz utworzyć własną ligę?</h2>
        <?php if ($currentUser === null): ?>
            <p class="muted">Aby utworzyć i prowadzić własne rozgrywki sportowe, załóż konto w serwisie oraz wykup subskrypcję organizatora.</p>
        <?php else: ?>
            <p class="muted">Aby utworzyć i prowadzić własne rozgrywki sportowe, wymagane jest konto oraz aktywna subskrypcja organizatora.</p>
        <?php endif; ?>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <?php if ($currentUser === null): ?>
            <a href="index.php?page=login" class="btn btn-primary btn-sm">Załóż konto / Zaloguj się</a>
            <a href="index.php?page=pricing" class="btn btn-outline btn-sm">Zobacz pakiety</a>
        <?php elseif ($currentUser->isAdmin() || !empty($hasActiveSubscription)): ?>
            <a href="index.php?page=organizer" class="btn btn-primary btn-sm">Przejdź do Moich Lig</a>
        <?php else: ?>
            <a href="index.php?page=pricing" class="btn btn-primary btn-sm">Wykup subskrypcję</a>
        <?php endif; ?>
    </div>
</div>
