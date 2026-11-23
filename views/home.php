<h1>Terminarz meczów</h1>

<?php if (count($leagues) > 1): ?>
    <form method="get" action="index.php" class="filter-box">
        <input type="hidden" name="page" value="home">
        <label for="league_id">Liga:</label>
        <select name="league_id" id="league_id" onchange="this.form.submit()">
            <?php foreach ($leagues as $league): ?>
                <option value="<?= $league->id ?>" <?= $activeLeague && $activeLeague->id === $league->id ? 'selected' : '' ?>>
                    <?= htmlspecialchars($league->name) ?> (<?= htmlspecialchars($league->season) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </form>
<?php endif; ?>

<?php if ($activeLeague === null): ?>
    <div class="box">
        <p>Brak lig w bazie danych.</p>
    </div>
<?php else: ?>
    <div class="box">
        <p><strong>Liga:</strong> <?= htmlspecialchars($activeLeague->name) ?> (<?= htmlspecialchars($activeLeague->season) ?>)</p>
        <p><strong>Dyscyplina:</strong> <?= htmlspecialchars($activeLeague->discipline) ?></p>
        <p><strong>Tryb podglądu:</strong> Tylko do odczytu (widok gościa)</p>
    </div>

    <div class="box">
        <h2>Lista spotkań</h2>
        <?php if (count($matches) === 0): ?>
            <p>Brak zaplanowanych meczów w tej lidze.</p>
        <?php else: ?>
            <table class="simple-table">
                <thead>
                    <tr>
                        <th>Kolejka</th>
                        <th>Data i godzina</th>
                        <th>Gospodarz</th>
                        <th>Gość</th>
                        <th>Wynik</th>
                        <th>Miejsce</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($matches as $match): ?>
                        <tr>
                            <td><?= (int) $match->roundNumber ?></td>
                            <td><?= $match->matchDate ? htmlspecialchars(date('d.m.Y H:i', strtotime($match->matchDate))) : '-' ?></td>
                            <td><?= htmlspecialchars($match->homeTeamName ? $match->homeTeamName : 'Gospodarz') ?></td>
                            <td><?= htmlspecialchars($match->awayTeamName ? $match->awayTeamName : 'Gość') ?></td>
                            <td>
                                <?php if ($match->status === 'finished'): ?>
                                    <strong><?= (int) $match->homeScore ?> : <?= (int) $match->awayScore ?></strong>
                                <?php else: ?>
                                    - : -
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($match->venue ? $match->venue : '-') ?></td>
                            <td><?= $match->status === 'finished' ? 'Zakończony' : 'Zaplanowany' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php endif; ?>
