<?php
/** @var League[] $leagues */
/** @var League|null $activeLeague */
/** @var MatchGame[] $matches */
/** @var MatchGame|null $activeMatch */
/** @var array $matchPlayers */
/** @var MatchEvent[] $matchEvents */
/** @var MatchEvent|null $editEvent */
/** @var array{home: int, away: int} $goalCounts */
/** @var User|null $currentUser */
/** @var bool $isLeagueOrganizer */
/** @var bool $isLeagueReferee */
/** @var bool $canEditProtocol */
/** @var bool $isCoachForMatch */
/** @var array<string, MatchGame[]>|null $refereeSections */
/** @var array<string, MatchGame[]>|null $coachSections */
/** @var array{isHomeCoach: bool, isAwayCoach: bool, hasCurrentCoachVerified: bool, hasOtherCoachVerified: bool} $coachMatchState */
?>

<section class="page-header">
    <div>
        <h1>Protokół Meczowy</h1>
        <p class="subtitle">Wyniki spotkań, zdarzenia meczowe oraz weryfikacja protokołów.</p>
    </div>

    <?php
    $searchTargetPage = 'protocol';
    $leaguePickerLabel = 'Liga';
    require __DIR__ . '/partials/league_search.php';
    ?>
</section>

<?php if ($currentUser === null): ?>
    <div class="alert alert-info">
        Zaloguj się, aby korzystać z protokołu meczowego. <a href="index.php?page=login">Przejdź do logowania</a>.
    </div>
<?php elseif ($activeLeague === null || count($matches) === 0): ?>
    <div class="card">
        <p class="muted">Nie jesteś przypisany do żadnego spotkania ani ligi w protokole meczowym.</p>
    </div>
<?php else: ?>
    <?php
    $renderTabbedPanel = static function (string $panelTitle, array $tabs) use ($activeLeague, $activeMatch): void {
        $activeTabKey = null;
        if ($activeMatch !== null) {
            foreach ($tabs as $key => $tab) {
                foreach ($tab['matches'] as $m) {
                    if ($m->id === $activeMatch->id) {
                        $activeTabKey = $key;
                        break 2;
                    }
                }
            }
        }
        if ($activeTabKey === null) {
            foreach ($tabs as $key => $tab) {
                if (count($tab['matches']) > 0) {
                    $activeTabKey = $key;
                    break;
                }
            }
        }
        if ($activeTabKey === null) {
            $keys = array_keys($tabs);
            $activeTabKey = $keys[0] ?? '';
        }
        ?>
        <div class="card protocol-sidebar-card" data-protocol-tabs>
            <h2><?= e($panelTitle) ?></h2>
            <div class="protocol-cat-tabs" role="tablist">
                <?php foreach ($tabs as $key => $tab): ?>
                    <?php $isTabActive = ($key === $activeTabKey); ?>
                    <button type="button"
                            role="tab"
                            aria-selected="<?= $isTabActive ? 'true' : 'false' ?>"
                            class="protocol-cat-tab protocol-cat-tab-<?= e($tab['variant']) ?> <?= $isTabActive ? 'active' : '' ?>"
                            data-protocol-tab="<?= e($key) ?>">
                        <span><?= e($tab['label']) ?></span>
                        <span class="protocol-cat-count"><?= count($tab['matches']) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="protocol-cat-panels">
                <?php foreach ($tabs as $key => $tab): ?>
                    <?php $isTabActive = ($key === $activeTabKey); ?>
                    <div class="protocol-section protocol-section-<?= e($tab['variant']) ?>"
                         role="tabpanel"
                         data-protocol-panel="<?= e($key) ?>"
                         <?= !$isTabActive ? 'hidden' : '' ?>>
                        <?php if (count($tab['matches']) === 0): ?>
                            <p class="muted protocol-section-empty"><?= e($tab['empty']) ?></p>
                        <?php else: ?>
                            <div class="protocol-match-list">
                                <?php foreach ($tab['matches'] as $m): ?>
                                    <?php
                                    $isSelected = $activeMatch !== null && $activeMatch->id === $m->id;
                                    $badgeInfo = $tab['badge']($m);
                                    ?>
                                    <a href="index.php?page=protocol&league_id=<?= $activeLeague->id ?>&match_id=<?= $m->id ?>"
                                       data-preserve-scroll="true"
                                       class="protocol-match-link <?= $isSelected ? 'active' : '' ?>">
                                        <div class="protocol-match-main">
                                            <span class="protocol-match-round">Kol. <?= (int) $m->roundNumber ?></span>
                                            <strong><?= e($m->homeTeamName ?? 'Gospodarz') ?></strong>
                                            <?php if ($m->status === 'finished'): ?>
                                                <span class="protocol-match-score"><?= (int) $m->homeScore ?> : <?= (int) $m->awayScore ?></span>
                                            <?php else: ?>
                                                <span class="muted">vs</span>
                                            <?php endif; ?>
                                            <strong><?= e($m->awayTeamName ?? 'Gość') ?></strong>
                                            <?php if ($m->matchDate): ?>
                                                <small class="muted">&bull; <?= e(date('d.m.Y H:i', strtotime($m->matchDate))) ?></small>
                                            <?php endif; ?>
                                        </div>
                                        <span class="status-pill <?= e($badgeInfo['class']) ?>"><?= e($badgeInfo['text']) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    };
    ?>

    <div class="protocol-workspace">
        <div class="protocol-sidebar">
            <?php if ($refereeSections !== null): ?>
                <?php
                $refTabs = [
                    'pending_fill' => [
                        'label' => 'Do wypełnienia',
                        'variant' => 'scheduled',
                        'matches' => $refereeSections['pending_fill'] ?? [],
                        'empty' => 'Brak zaplanowanych spotkań do wypełnienia.',
                        'badge' => static fn(MatchGame $m): array => ['class' => 'status-scheduled', 'text' => 'Do wypełnienia'],
                    ],
                    'waiting_coaches' => [
                        'label' => 'Oczekujące na trenerów',
                        'variant' => 'waiting-other',
                        'matches' => $refereeSections['waiting_coaches'] ?? [],
                        'empty' => 'Brak protokołów oczekujących na potwierdzenie przez trenerów.',
                        'badge' => static function (MatchGame $m): array {
                            $homeTxt = $m->verifiedByHome ? 'Gosp.: OK' : 'Gosp.: czeka';
                            $awayTxt = $m->verifiedByAway ? 'Gość: OK' : 'Gość: czeka';
                            return ['class' => 'protocol-waiting-other', 'text' => $homeTxt . ' | ' . $awayTxt];
                        },
                    ],
                ];
                if (count($refereeSections['disputed'] ?? []) > 0) {
                    $refTabs['disputed'] = [
                        'label' => 'Sporne',
                        'variant' => 'disputed',
                        'matches' => $refereeSections['disputed'],
                        'empty' => '',
                        'badge' => static fn(MatchGame $m): array => ['class' => 'protocol-disputed', 'text' => 'Sporny'],
                    ];
                }
                $refTabs['verified'] = [
                    'label' => 'Zatwierdzone',
                    'variant' => 'verified',
                    'matches' => $refereeSections['verified'] ?? [],
                    'empty' => 'Brak w pełni zatwierdzonych protokołów.',
                    'badge' => static fn(MatchGame $m): array => ['class' => 'protocol-verified', 'text' => 'Zatwierdzony'],
                ];

                $renderTabbedPanel('Protokoły meczowe - Panel sędziego', $refTabs);
                ?>
            <?php endif; ?>

            <?php if ($coachSections !== null): ?>
                <?php
                $coachTabs = [
                    'to_approve' => [
                        'label' => 'Do zatwierdzenia',
                        'variant' => 'pending',
                        'matches' => $coachSections['to_approve'] ?? [],
                        'empty' => 'Brak protokołów oczekujących na Twoje zatwierdzenie.',
                        'badge' => static function (MatchGame $m) use ($currentUser): array {
                            $isHome = $m->homeCoachId === $currentUser->id;
                            $otherDone = $isHome ? $m->verifiedByAway : $m->verifiedByHome;
                            return [
                                'class' => 'status-pending',
                                'text' => $otherDone ? 'Drugi trener zatwierdził - czeka na Ciebie' : 'Oczekuje na Twoje zatwierdzenie',
                            ];
                        },
                    ],
                    'waiting_other_coach' => [
                        'label' => 'Zatwierdzone - czeka na 2. trenera',
                        'variant' => 'waiting-other',
                        'matches' => $coachSections['waiting_other_coach'] ?? [],
                        'empty' => 'Brak protokołów oczekujących na drugiego trenera.',
                        'badge' => static fn(MatchGame $m): array => ['class' => 'protocol-waiting-other', 'text' => 'Czeka na 2. trenera'],
                    ],
                    'referee_filling' => [
                        'label' => 'Wypełniane przez sędziego',
                        'variant' => 'scheduled',
                        'matches' => $coachSections['referee_filling'] ?? [],
                        'empty' => 'Brak spotkań w trakcie wypełniania przez sędziego.',
                        'badge' => static fn(MatchGame $m): array => ['class' => 'status-scheduled', 'text' => 'Sędzia wypełnia protokół'],
                    ],
                ];
                if (count($coachSections['disputed'] ?? []) > 0) {
                    $coachTabs['disputed'] = [
                        'label' => 'Sporne',
                        'variant' => 'disputed',
                        'matches' => $coachSections['disputed'],
                        'empty' => '',
                        'badge' => static fn(MatchGame $m): array => ['class' => 'protocol-disputed', 'text' => 'Sporny'],
                    ];
                }
                $coachTabs['verified'] = [
                    'label' => 'Zatwierdzone przez obie drużyny',
                    'variant' => 'verified',
                    'matches' => $coachSections['verified'] ?? [],
                    'empty' => 'Brak w pełni zatwierdzonych protokołów.',
                    'badge' => static fn(MatchGame $m): array => ['class' => 'protocol-verified', 'text' => 'Zatwierdzony'],
                ];

                $renderTabbedPanel('Twoje spotkania - Panel trenera', $coachTabs);
                ?>
            <?php endif; ?>
        </div>

        <div class="protocol-detail-pane">
            <?php if ($activeMatch === null): ?>
                <div class="card">
                    <p class="muted">Wybierz spotkanie z listy po lewej stronie, aby wyświetlić protokół.</p>
                </div>
            <?php else: ?>
                <?php
                $homeGoalsCount = (int) ($goalCounts['home'] ?? 0);
                $awayGoalsCount = (int) ($goalCounts['away'] ?? 0);
                $displayHomeScore = $activeMatch->homeScore !== null ? $activeMatch->homeScore : $homeGoalsCount;
                $displayAwayScore = $activeMatch->awayScore !== null ? $activeMatch->awayScore : $awayGoalsCount;
                $hasInitialMismatch = $canEditProtocol && ($displayHomeScore !== $homeGoalsCount || $displayAwayScore !== $awayGoalsCount);
                $isFullyVerified = $activeMatch->protocolStatus === 'verified';
                $isPartiallyVerified = !$isFullyVerified && ($activeMatch->verifiedByHome || $activeMatch->verifiedByAway);
                $requiresVerifiedUnlock = $canEditProtocol
                    && $activeMatch->status === 'finished'
                    && ($isFullyVerified || $isPartiallyVerified)
                    && $editEvent === null;
                ?>

                <div class="card protocol-detail-card">
                    <div class="protocol-detail-header">
                        <div>
                            <h2><?= e($activeMatch->homeTeamName ?? 'Gospodarz') ?> vs <?= e($activeMatch->awayTeamName ?? 'Gość') ?></h2>
                            <p class="muted">
                                Kolejka <?= (int) $activeMatch->roundNumber ?> |
                                <?= $activeMatch->matchDate ? e(date('d.m.Y H:i', strtotime($activeMatch->matchDate))) : 'Termin do ustalenia' ?>
                                <?= $activeMatch->venue ? ' | ' . e($activeMatch->venue) : '' ?>
                            </p>
                        </div>
                        <span class="status-pill protocol-<?= e($activeMatch->protocolStatus) ?>"><?= e($activeMatch->getProtocolStatusLabel()) ?></span>
                    </div>

                    <?php if ($activeMatch->protocolStatus === 'disputed'): ?>
                        <div class="alert alert-error" style="margin-bottom: 14px;">
                            <strong>Protokół oznaczony jako SPORNY:</strong> <?= e($activeMatch->disputeNote ?? 'Zgłoszono zastrzeżenia.') ?>
                        </div>
                    <?php endif; ?>

                    <div class="protocol-meta-summary">
                        <div><strong>Sędzia:</strong> <?= e($activeMatch->refereeName ?? 'Nieprzypisany') ?></div>
                        <div>
                            <strong>Potwierdzenie drużyn:</strong>
                            Gospodarz: <?= $activeMatch->verifiedByHome ? 'TAK' : 'NIE' ?> |
                            Gość: <?= $activeMatch->verifiedByAway ? 'TAK' : 'NIE' ?>
                        </div>
                        <?php if ($activeMatch->protocolUpdatedByName !== null): ?>
                            <?php $editorRoleLabel = $activeMatch->getProtocolUpdatedRoleLabel(); ?>
                            <div>
                                <strong>Ostatnia edycja protokołu:</strong>
                                <?= e($activeMatch->protocolUpdatedByName) ?><?= $editorRoleLabel ? ' (' . e($editorRoleLabel) . ')' : '' ?>
                                <?php if ($activeMatch->protocolUpdatedAt): ?>
                                    <small class="muted"> - <?= e(date('d.m.Y H:i', strtotime($activeMatch->protocolUpdatedAt))) ?></small>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($requiresVerifiedUnlock): ?>
                        <div class="verified-warning-box" data-verified-edit-gate>
                            <?php if ($isFullyVerified): ?>
                                <p><strong>UWAGA! Czy na pewno chcesz edytować protokół meczowy zatwierdzony przez trenerów? Sprawi to, że będą musieli go zatwierdzić ponownie!</strong></p>
                            <?php else: ?>
                                <p><strong>UWAGA! Czy na pewno chcesz edytować protokół meczowy zatwierdzony już przez jednego z trenerów? Sprawi to, że będzie musiał go zatwierdzić ponownie!</strong></p>
                            <?php endif; ?>
                            <button type="button" class="btn btn-danger btn-sm" data-unlock-verified-edit>Tak, chcę edytować protokół</button>
                        </div>
                    <?php endif; ?>

                    <div class="protocol-subcards">
                        <div class="protocol-subcard">
                            <h3>Wynik Spotkania</h3>

                            <?php if ($requiresVerifiedUnlock): ?>
                                <div class="protocol-readonly-score" data-verified-readonly-score>
                                    <div class="scoreboard-readonly">
                                        <span><?= e($activeMatch->homeTeamName) ?></span>
                                        <strong><?= $displayHomeScore ?> : <?= $displayAwayScore ?></strong>
                                        <span><?= e($activeMatch->awayTeamName) ?></span>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div <?= $requiresVerifiedUnlock ? 'data-verified-edit-panel hidden' : '' ?>>
                                <form method="post"
                                      action="index.php?page=protocol"
                                      class="form-stack"
                                      <?php if ($canEditProtocol): ?>
                                          data-score-form="true"
                                          data-home-team="<?= e($activeMatch->homeTeamName ?? 'Gospodarz') ?>"
                                          data-away-team="<?= e($activeMatch->awayTeamName ?? 'Gość') ?>"
                                          data-home-goals="<?= $homeGoalsCount ?>"
                                          data-away-goals="<?= $awayGoalsCount ?>"
                                      <?php endif; ?>>
                                    <?= CsrfService::inputField() ?>
                                    <input type="hidden" name="protocol_action" value="save_score">
                                    <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                    <input type="hidden" name="match_id" value="<?= $activeMatch->id ?>">

                                    <div class="scoreboard-inputs">
                                        <div class="form-group">
                                            <label for="home_score"><?= e($activeMatch->homeTeamName) ?></label>
                                            <input type="number" id="home_score" name="home_score" min="0"
                                                   value="<?= $displayHomeScore ?>"
                                                   <?= !$canEditProtocol ? 'disabled' : '' ?> required>
                                        </div>
                                        <span class="score-colon">:</span>
                                        <div class="form-group">
                                            <label for="away_score"><?= e($activeMatch->awayTeamName) ?></label>
                                            <input type="number" id="away_score" name="away_score" min="0"
                                                   value="<?= $displayAwayScore ?>"
                                                   <?= !$canEditProtocol ? 'disabled' : '' ?> required>
                                        </div>
                                    </div>

                                    <div class="protocol-goal-summary muted">
                                        Zdarzenia "Bramka" w protokole:
                                        <strong><?= e($activeMatch->homeTeamName) ?>: <?= $homeGoalsCount ?></strong>
                                        &bull;
                                        <strong><?= e($activeMatch->awayTeamName) ?>: <?= $awayGoalsCount ?></strong>
                                    </div>

                                    <?php if ($canEditProtocol): ?>
                                        <div id="score_validation_error"
                                             class="alert alert-error protocol-score-error"
                                             role="alert"
                                             <?= !$hasInitialMismatch ? 'hidden' : '' ?>>
                                            <?php if ($hasInitialMismatch): ?>
                                                Nie można zaakceptować wyniku - liczba bramek nie zgadza się ze zdarzeniami "Bramka" w protokole (<?= $homeGoalsCount ?>:<?= $awayGoalsCount ?>). Dodaj lub usuń zdarzenia "Bramka" albo popraw wynik.
                                            <?php endif; ?>
                                        </div>
                                        <button type="submit" class="btn btn-primary">Zatwierdź protokół</button>
                                    <?php endif; ?>
                                </form>
                            </div>

                            <?php if ($canEditProtocol && $activeMatch->status === 'finished'): ?>
                                <?php if ($activeMatch->protocolStatus === 'submitted'): ?>
                                    <div class="alert alert-info" style="margin-top: 14px; margin-bottom: 0;">
                                        <strong>Oczekuje na zatwierdzenie przez trenerów.</strong>
                                        Gospodarz: <?= $activeMatch->verifiedByHome ? 'Zatwierdzono' : 'Oczekuje' ?> |
                                        Gość: <?= $activeMatch->verifiedByAway ? 'Zatwierdzono' : 'Oczekuje' ?>.
                                    </div>
                                <?php elseif ($activeMatch->protocolStatus === 'verified'): ?>
                                    <div class="alert alert-success" style="margin-top: 14px; margin-bottom: 0;">
                                        <strong>Protokół zatwierdzony</strong> przez trenerów obu drużyn.
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if ($isCoachForMatch): ?>
                                <div class="coach-verify-box">
                                    <h3>Weryfikacja protokołu</h3>
                                    <?php if ($activeMatch->status !== 'finished' || $activeMatch->protocolStatus === 'none'): ?>
                                        <div class="alert alert-info" style="margin-bottom: 0;">
                                            <strong>Sędzia wypełnia protokół meczowy.</strong>
                                            Po zatwierdzeniu wyniku przez sędziego będziesz mógł potwierdzić poprawność protokołu lub zgłosić zastrzeżenia.
                                        </div>
                                    <?php elseif ($activeMatch->protocolStatus === 'verified'): ?>
                                        <div class="alert alert-success" style="margin-bottom: 0;">
                                            <strong>Protokół zatwierdzony.</strong> Obaj trenerzy potwierdzili poprawność tego protokołu meczowego.
                                        </div>
                                    <?php elseif ($activeMatch->protocolStatus === 'disputed'): ?>
                                        <div class="alert alert-error" style="margin-bottom: 0;">
                                            <strong>Protokół sporny.</strong> Zgłoszono zastrzeżenia - sprawę rozpatruje organizator ligi.
                                        </div>
                                    <?php elseif ($coachMatchState['hasCurrentCoachVerified'] && !$coachMatchState['hasOtherCoachVerified']): ?>
                                        <div class="alert alert-info" style="margin-bottom: 12px;">
                                            <strong>Zatwierdziłeś ten protokół.</strong> Oczekuje na zatwierdzenie drugiego trenera.
                                        </div>
                                        <details class="dispute-details">
                                            <summary>Zgłoś błąd lub zastrzeżenie do protokołu</summary>
                                            <form method="post" action="index.php?page=protocol" class="form-stack" style="margin-top: 10px;">
                                                <?= CsrfService::inputField() ?>
                                                <input type="hidden" name="protocol_action" value="dispute_protocol">
                                                <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                                <input type="hidden" name="match_id" value="<?= $activeMatch->id ?>">
                                                <div class="form-group">
                                                    <label for="dispute_note">Opis błędu w protokole</label>
                                                    <textarea id="dispute_note" name="dispute_note" rows="2" placeholder="Opisz co wymaga korekty..." required></textarea>
                                                </div>
                                                <button type="submit" class="btn btn-outline btn-sm">Wyślij zastrzeżenie</button>
                                            </form>
                                        </details>
                                    <?php else: ?>
                                        <?php if ($coachMatchState['hasOtherCoachVerified']): ?>
                                            <div class="alert alert-info" style="margin-bottom: 12px;">
                                                Drugi trener zatwierdził już ten protokół - <strong>oczekuje na Twoje zatwierdzenie</strong>.
                                            </div>
                                        <?php endif; ?>
                                        <form method="post" action="index.php?page=protocol" style="margin-bottom: 12px;">
                                            <?= CsrfService::inputField() ?>
                                            <input type="hidden" name="protocol_action" value="verify_protocol">
                                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                            <input type="hidden" name="match_id" value="<?= $activeMatch->id ?>">
                                            <button type="submit" class="btn btn-primary btn-lg">Potwierdź poprawność protokołu</button>
                                        </form>

                                        <details class="dispute-details">
                                            <summary>Zgłoś błąd lub zastrzeżenie do protokołu</summary>
                                            <form method="post" action="index.php?page=protocol" class="form-stack" style="margin-top: 10px;">
                                                <?= CsrfService::inputField() ?>
                                                <input type="hidden" name="protocol_action" value="dispute_protocol">
                                                <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                                <input type="hidden" name="match_id" value="<?= $activeMatch->id ?>">
                                                <div class="form-group">
                                                    <label for="dispute_note">Opis błędu w protokole</label>
                                                    <textarea id="dispute_note" name="dispute_note" rows="2" placeholder="Opisz co wymaga korekty..." required></textarea>
                                                </div>
                                                <button type="submit" class="btn btn-outline btn-sm">Wyślij zastrzeżenie</button>
                                            </form>
                                        </details>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($isLeagueOrganizer && $activeMatch->protocolStatus === 'disputed'): ?>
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

                        <div class="protocol-subcard">
                            <h3>Zdarzenia Meczowe (Bramki, Asysty, Kartki)</h3>
                            <?php if ($canEditProtocol): ?>
                                <?php
                                $homePlayers = $matchPlayers['home'] ?? [];
                                $awayPlayers = $matchPlayers['away'] ?? [];
                                $isEditingEvent = ($editEvent ?? null) !== null;
                                ?>
                                <div <?= $requiresVerifiedUnlock ? 'data-verified-edit-panel hidden' : '' ?>>
                                    <?php if (count($homePlayers) === 0 && count($awayPlayers) === 0): ?>
                                        <p class="muted">Brak zawodników w kadrach tych drużyn.</p>
                                    <?php else: ?>
                                        <?php if ($isEditingEvent): ?>
                                            <div class="alert alert-info event-editing-banner">
                                                <span><strong>Edycja zdarzenia:</strong> <?= $editEvent->minute !== null ? $editEvent->minute . "'" : '-' ?> &bull; <?= e($editEvent->getEventLabel()) ?> &bull; <?= e($editEvent->playerName ?? '') ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <form method="post" action="index.php?page=protocol" class="form-stack" data-preserve-scroll="true">
                                            <?= CsrfService::inputField() ?>
                                            <input type="hidden" name="protocol_action" value="<?= $isEditingEvent ? 'update_event' : 'add_event' ?>">
                                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                            <input type="hidden" name="match_id" value="<?= $activeMatch->id ?>">
                                            <?php if ($isEditingEvent): ?>
                                                <input type="hidden" name="event_id" value="<?= $editEvent->id ?>">
                                            <?php endif; ?>

                                            <div class="form-group">
                                                <label for="player_id">Zawodnik</label>
                                                <select id="player_id"
                                                        name="player_id"
                                                        data-picker-title="Wybierz zawodnika"
                                                        data-picker-layout="two-columns"
                                                        required>
                                                    <optgroup label="<?= e($activeMatch->homeTeamName ?? 'Gospodarz') ?>" data-team-role="Gospodarz">
                                                        <?php foreach ($homePlayers as $p): ?>
                                                            <option value="<?= $p->id ?>"
                                                                    <?= $isEditingEvent && $editEvent->playerId === $p->id ? 'selected' : '' ?>
                                                                    data-team-name="<?= e($activeMatch->homeTeamName ?? 'Gospodarz') ?>"
                                                                    data-meta="<?= e($p->position ?? '') ?>"
                                                                    data-search="<?= e(($p->jerseyNumber ? '#' . $p->jerseyNumber . ' ' . $p->jerseyNumber . ' ' : '') . $p->getFullName() . ' ' . ($p->position ?? '')) ?>">
                                                                <?= $p->jerseyNumber ? '#' . $p->jerseyNumber . ' ' : '' ?><?= e($p->getFullName()) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </optgroup>
                                                    <optgroup label="<?= e($activeMatch->awayTeamName ?? 'Gość') ?>" data-team-role="Gość">
                                                        <?php foreach ($awayPlayers as $p): ?>
                                                            <option value="<?= $p->id ?>"
                                                                    <?= $isEditingEvent && $editEvent->playerId === $p->id ? 'selected' : '' ?>
                                                                    data-team-name="<?= e($activeMatch->awayTeamName ?? 'Gość') ?>"
                                                                    data-meta="<?= e($p->position ?? '') ?>"
                                                                    data-search="<?= e(($p->jerseyNumber ? '#' . $p->jerseyNumber . ' ' . $p->jerseyNumber . ' ' : '') . $p->getFullName() . ' ' . ($p->position ?? '')) ?>">
                                                                <?= $p->jerseyNumber ? '#' . $p->jerseyNumber . ' ' : '' ?><?= e($p->getFullName()) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </optgroup>
                                                </select>
                                            </div>

                                            <div class="form-row">
                                                <div class="form-group">
                                                    <label for="event_type">Typ zdarzenia</label>
                                                    <select id="event_type" name="event_type" data-picker-title="Typ zdarzenia">
                                                        <?php $selectedType = $isEditingEvent ? $editEvent->eventType : 'goal'; ?>
                                                        <option value="goal" <?= $selectedType === 'goal' ? 'selected' : '' ?>>Bramka</option>
                                                        <option value="assist" <?= $selectedType === 'assist' ? 'selected' : '' ?>>Asysta</option>
                                                        <option value="yellow_card" <?= $selectedType === 'yellow_card' ? 'selected' : '' ?>>Żółta kartka</option>
                                                        <option value="red_card" <?= $selectedType === 'red_card' ? 'selected' : '' ?>>Czerwona kartka</option>
                                                    </select>
                                                </div>
                                                <div class="form-group">
                                                    <label for="minute">Minuta</label>
                                                    <input type="number" id="minute" name="minute" min="1" max="130" placeholder="np. 24"
                                                           value="<?= $isEditingEvent && $editEvent->minute !== null ? $editEvent->minute : '' ?>">
                                                </div>
                                            </div>

                                            <div class="inline-form">
                                                <button type="submit" class="btn btn-primary"><?= $isEditingEvent ? 'Zapisz zmiany' : 'Dodaj zdarzenie' ?></button>
                                                <?php if ($isEditingEvent): ?>
                                                    <a href="index.php?page=protocol&league_id=<?= $activeLeague->id ?>&match_id=<?= $activeMatch->id ?>"
                                                       data-preserve-scroll="true"
                                                       class="btn btn-outline btn-sm">Anuluj</a>
                                                <?php endif; ?>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <div class="events-list" <?= !$canEditProtocol ? 'style="margin-top: 0; padding-top: 0; border-top: none;"' : '' ?>>
                                <h4>Zarejestrowane zdarzenia</h4>
                                <?php if ($canEditProtocol && count($matchEvents) > 0): ?>
                                    <p class="muted" style="font-size: 0.84rem; margin-bottom: 10px;" <?= $requiresVerifiedUnlock ? 'data-verified-edit-panel hidden' : '' ?>>Kliknij na zdarzenie, aby je edytować.</p>
                                <?php endif; ?>
                                <?php if (count($matchEvents) === 0): ?>
                                    <p class="muted">Brak wpisów w protokole dla tego meczu.</p>
                                <?php else: ?>
                                    <ul class="event-items">
                                        <?php foreach ($matchEvents as $ev): ?>
                                            <?php $isCurrentlyEdited = $canEditProtocol && ($editEvent ?? null) !== null && $editEvent->id === $ev->id; ?>
                                            <li class="event-item-row <?= $isCurrentlyEdited ? 'event-item-editing' : '' ?>">
                                                <?php if ($canEditProtocol): ?>
                                                    <?php if ($requiresVerifiedUnlock): ?>
                                                        <div data-verified-readonly-events style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                                            <span class="event-min"><?= $ev->minute !== null ? $ev->minute . "'" : '-' ?></span>
                                                            <span class="event-type event-<?= e($ev->eventType) ?>"><?= e($ev->getEventLabel()) ?></span>
                                                            <strong><?= e($ev->playerName ?? '') ?></strong>
                                                            <span class="muted">(<?= e($ev->teamName ?? '') ?>)</span>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div <?= $requiresVerifiedUnlock ? 'data-verified-edit-panel hidden' : '' ?> style="display:flex; align-items:center; gap:8px; width:100%;">
                                                        <a href="index.php?page=protocol&league_id=<?= $activeLeague->id ?>&match_id=<?= $activeMatch->id ?>&edit_event_id=<?= $ev->id ?>"
                                                           data-preserve-scroll="true"
                                                           class="event-edit-link"
                                                           title="Kliknij, aby edytować zdarzenie">
                                                            <span class="event-min"><?= $ev->minute !== null ? $ev->minute . "'" : '-' ?></span>
                                                            <span class="event-type event-<?= e($ev->eventType) ?>"><?= e($ev->getEventLabel()) ?></span>
                                                            <strong><?= e($ev->playerName ?? '') ?></strong>
                                                            <span class="muted">(<?= e($ev->teamName ?? '') ?>)</span>
                                                            <span class="event-edit-hint">Edytuj</span>
                                                        </a>
                                                        <form method="post" action="index.php?page=protocol" data-preserve-scroll="true" style="display:inline;">
                                                            <?= CsrfService::inputField() ?>
                                                            <input type="hidden" name="protocol_action" value="delete_event">
                                                            <input type="hidden" name="league_id" value="<?= $activeLeague->id ?>">
                                                            <input type="hidden" name="match_id" value="<?= $activeMatch->id ?>">
                                                            <input type="hidden" name="event_id" value="<?= $ev->id ?>">
                                                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Usunąć zdarzenie?');">Usuń</button>
                                                        </form>
                                                    </div>
                                                <?php else: ?>
                                                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                                        <span class="event-min"><?= $ev->minute !== null ? $ev->minute . "'" : '-' ?></span>
                                                        <span class="event-type event-<?= e($ev->eventType) ?>"><?= e($ev->getEventLabel()) ?></span>
                                                        <strong><?= e($ev->playerName ?? '') ?></strong>
                                                        <span class="muted">(<?= e($ev->teamName ?? '') ?>)</span>
                                                    </div>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
