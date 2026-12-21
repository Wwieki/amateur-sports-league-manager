<?php
/** @var MatchGame|null $match */
/** @var League|null $league */
/** @var MatchEvent[] $events */
?>

<section class="page-header">
    <div>
        <h1>Szczegóły Spotkania</h1>
        <p class="subtitle">Wynik spotkania oraz przebieg zdarzeń meczowych.</p>
    </div>
    <div>
        <a href="index.php?page=home<?= $league ? '&league_id=' . $league->id : '' ?>" class="btn btn-outline btn-sm">Powrót do terminarza</a>
    </div>
</section>

<?php if ($match === null): ?>
    <div class="card">
        <p class="muted">Nie znaleziono wybranego spotkania.</p>
    </div>
<?php else: ?>
    <div class="card match-hero">
        <div class="muted" style="margin-bottom: 10px; display: flex; align-items: center; justify-content: center; gap: 10px; flex-wrap: wrap;">
            <?php if ($league !== null): ?>
                <?= LeagueIconService::renderIconHtml($league, 'league-icon-sm') ?>
                <span><?= e($league->name) ?> (<?= e($league->season) ?>) |</span>
            <?php endif; ?>
            <span>Kolejka <?= (int) $match->roundNumber ?> |
            <?= $match->matchDate ? e(date('d.m.Y H:i', strtotime($match->matchDate))) : 'Termin do ustalenia' ?>
            <?= $match->venue ? ' | ' . e($match->venue) : '' ?></span>
        </div>

        <div class="match-hero-score">
            <span class="hero-team"><?= e($match->homeTeamName ?? 'Gospodarz') ?></span>
            <span class="hero-result">
                <?php if ($match->status === 'finished'): ?>
                    <?= (int) $match->homeScore ?> : <?= (int) $match->awayScore ?>
                <?php else: ?>
                    vs
                <?php endif; ?>
            </span>
            <span class="hero-team"><?= e($match->awayTeamName ?? 'Gość') ?></span>
        </div>

        <div class="match-hero-meta">
            <span><strong>Sędzia:</strong> <?= e($match->refereeName ?? 'Nieprzypisany') ?></span>
            <span><strong>Status meczu:</strong> <span class="status-pill status-<?= e($match->status) ?>"><?= $match->status === 'finished' ? 'Zakończony' : 'Zaplanowany' ?></span></span>
            <?php if (!empty($currentUser) && $match->status === 'finished'): ?>
                <span><strong>Status protokołu:</strong> <span class="status-pill protocol-<?= e($match->protocolStatus) ?>"><?= e($match->getProtocolStatusLabel()) ?></span></span>
                <?php if ($match->protocolUpdatedByName !== null): ?>
                    <?php $roleLabel = $match->getProtocolUpdatedRoleLabel(); ?>
                    <span>
                        <strong>Ostatnia edycja protokołu:</strong>
                        <?= e($match->protocolUpdatedByName) ?><?= $roleLabel ? ' (' . e($roleLabel) . ')' : '' ?>
                    </span>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <h2>Przebieg i Zdarzenia Meczowe</h2>
        <?php if (count($events) === 0): ?>
            <p class="muted">Brak zarejestrowanych zdarzeń w protokole dla tego spotkania.</p>
        <?php else: ?>
            <ul class="event-items">
                <?php foreach ($events as $ev): ?>
                    <li>
                        <span class="event-min"><?= $ev->minute !== null ? $ev->minute . "'" : '-' ?></span>
                        <span class="event-type event-<?= e($ev->eventType) ?>"><?= e($ev->getEventLabel()) ?></span>
                        <strong><?= e($ev->playerName ?? '') ?></strong>
                        <span class="muted">(<?= e($ev->teamName ?? '') ?>)</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php endif; ?>
