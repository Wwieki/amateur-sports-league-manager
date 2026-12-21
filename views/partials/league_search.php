<?php
/** @var League[] $leagues */
/** @var League|null $activeLeague */
/** @var string $searchTargetPage */
/** @var string|null $leaguePickerLabel */
/** @var bool|null $showCreateLeagueAction */
/** @var bool|null $canCreateLeague */

$disciplines = [];
foreach ($leagues as $l) {
    $d = trim($l->discipline);
    if ($d !== '' && !in_array($d, $disciplines, true)) {
        $disciplines[] = $d;
    }
}
$pickerLabel = $leaguePickerLabel ?? 'Wybierz ligę';
$hasCreateAction = !empty($showCreateLeagueAction);
?>
<?php if (count($leagues) > 0 || $hasCreateAction): ?>
    <div class="league-picker" data-league-picker>
        <button type="button" class="league-picker-trigger" data-league-picker-open aria-haspopup="dialog">
            <?php if ($activeLeague !== null): ?>
                <?= LeagueIconService::renderIconHtml($activeLeague, 'league-icon-sm') ?>
                <div class="league-picker-trigger-text">
                    <span class="league-picker-label"><?= e($pickerLabel) ?></span>
                    <strong><?= e($activeLeague->name) ?></strong>
                    <small>
                        <?= e($activeLeague->discipline) ?> &bull; <?= e($activeLeague->season) ?>
                        <?php if ($activeLeague->isPrivate): ?>
                            &bull; Prywatna
                        <?php endif; ?>
                    </small>
                </div>
            <?php else: ?>
                <div class="league-picker-trigger-text">
                    <span class="league-picker-label"><?= e($pickerLabel) ?></span>
                    <strong><?= $hasCreateAction ? 'Utwórz lub wybierz ligę' : e($pickerLabel) ?></strong>
                </div>
            <?php endif; ?>
            <span class="league-picker-action"><?= $hasCreateAction ? 'Zmień / Nowa' : 'Zmień' ?></span>
        </button>

        <div class="picker-modal-backdrop" data-league-picker-modal hidden>
            <div class="picker-modal card" role="dialog" aria-modal="true" aria-label="<?= e($pickerLabel) ?>">
                <div class="picker-modal-head">
                    <h2><?= e($pickerLabel) ?></h2>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <?php if ($hasCreateAction): ?>
                            <?php if (!empty($canCreateLeague)): ?>
                                <button type="button" class="btn btn-primary btn-sm" data-open-create-league>+ Utwórz nową ligę</button>
                            <?php else: ?>
                                <a href="index.php?page=pricing" class="btn btn-outline btn-sm">Rozszerz pakiet</a>
                            <?php endif; ?>
                        <?php endif; ?>
                        <button type="button" class="btn btn-outline btn-sm" data-league-picker-close aria-label="Zamknij">&times;</button>
                    </div>
                </div>

                <?php if (count($leagues) > 0): ?>
                    <div class="picker-modal-search">
                        <input type="text"
                               class="picker-search-input"
                               placeholder="Szukaj po nazwie, dyscyplinie lub sezonie..."
                               autocomplete="off"
                               data-league-picker-search>
                    </div>

                    <?php if (count($disciplines) > 1): ?>
                        <div class="picker-chips">
                            <button type="button" class="picker-chip active" data-discipline-filter="">Wszystkie</button>
                            <?php foreach ($disciplines as $disc): ?>
                                <button type="button" class="picker-chip" data-discipline-filter="<?= e(mb_strtolower($disc)) ?>">
                                    <?= e($disc) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="picker-options-list" data-league-picker-list>
                        <?php foreach ($leagues as $league): ?>
                            <?php
                            $searchText = mb_strtolower($league->name . ' ' . $league->discipline . ' ' . $league->season);
                            $isActive = $activeLeague !== null && $activeLeague->id === $league->id;
                            $targetUrl = 'index.php?page=' . urlencode($searchTargetPage) . '&league_id=' . $league->id;
                            ?>
                            <a href="<?= e($targetUrl) ?>"
                               class="picker-option-card <?= $isActive ? 'active' : '' ?>"
                               data-search="<?= e($searchText) ?>"
                               data-discipline="<?= e(mb_strtolower(trim($league->discipline))) ?>">
                                <div class="picker-option-main">
                                    <?= LeagueIconService::renderIconHtml($league, 'league-icon-md') ?>
                                    <div>
                                        <strong><?= e($league->name) ?></strong>
                                        <div class="picker-option-meta"><?= e($league->discipline) ?> &bull; <?= e($league->season) ?></div>
                                    </div>
                                </div>
                                <div class="picker-option-right">
                                    <?php if ($league->isPrivate): ?>
                                        <span class="status-pill status-private">Prywatna</span>
                                    <?php endif; ?>
                                    <span class="status-pill status-<?= e($league->status) ?>"><?= e($league->getStatusLabel()) ?></span>
                                    <?php if ($isActive): ?>
                                        <span class="picker-check" aria-hidden="true">&#10003;</span>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                        <div class="picker-empty" data-league-picker-empty hidden>
                            Brak lig pasujących do wyszukiwania.
                        </div>
                    </div>
                <?php else: ?>
                    <p class="muted">Nie masz jeszcze żadnych lig. Kliknij "+ Utwórz nową ligę" powyżej, aby rozpocząć.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
