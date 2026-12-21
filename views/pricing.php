<?php
/** @var SubscriptionPlan[] $plans */
/** @var UserSubscription|null $activeSubscription */
/** @var int $ownedLeaguesCount */
/** @var UserSubscription[] $subscriptionHistory */
/** @var User|null $currentUser */

$renderCheck = static function (bool $included): string {
    return $included
        ? '<span class="compare-icon compare-yes" aria-label="Tak" title="W pakiecie">&#10003;</span>'
        : '<span class="compare-icon compare-no" aria-label="Nie" title="Brak w pakiecie">&#10005;</span>';
};
?>

<section class="page-header">
    <div>
        <h1>Zarządzanie Subskrypcją</h1>
        <p class="subtitle">Przegląd aktywnego abonamentu, historia płatności oraz cennik dostępnych pakietów. Rejestracja konta i przeglądanie wyników są bezpłatne.</p>
    </div>

    <?php if ($currentUser !== null): ?>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="index.php?page=profile" class="btn btn-outline btn-sm">Mój Profil</a>
            <a href="index.php?page=organizer" class="btn btn-outline btn-sm">Moje Ligi</a>
        </div>
    <?php endif; ?>
</section>

<?php if ($currentUser !== null && $currentUser->isAdmin()): ?>
    <div class="alert alert-info">
        Konto Administratora posiada pełny dostęp do wszystkich funkcji bez konieczności wykupowania abonamentu.
    </div>
<?php elseif ($currentUser !== null): ?>
    <div class="card">
        <div class="card-head">
            <h2 style="margin-bottom: 0;">Twoja Subskrypcja</h2>
            <?php if ($activeSubscription !== null): ?>
                <span class="status-pill status-active">Aktywna</span>
            <?php else: ?>
                <span class="status-pill status-pending">Brak aktywnej subskrypcji</span>
            <?php endif; ?>
        </div>
        <?php if ($activeSubscription !== null): ?>
            <p style="margin-bottom: 10px;">
                <strong><?= e($activeSubscription->planName) ?></strong>
                | Ważna od: <strong><?= e(date('d.m.Y', strtotime($activeSubscription->startsAt))) ?></strong>
                do: <strong><?= e(date('d.m.Y', strtotime($activeSubscription->expiresAt))) ?></strong>
            </p>
            <p class="muted" style="margin-bottom: 12px;">
                Ligi: <strong><?= $ownedLeaguesCount ?> / <?= e(UserSubscription::formatLimit($activeSubscription->maxLeagues)) ?></strong>
                &bull; Drużyny w lidze: <strong><?= e(UserSubscription::formatLimit($activeSubscription->maxTeamsPerLeague)) ?></strong>
                &bull; Sędziowie w lidze: <strong><?= e(UserSubscription::formatLimit($activeSubscription->maxRefereesPerLeague)) ?></strong>
            </p>
            <a href="index.php?page=organizer" class="btn btn-primary btn-sm">Przejdź do Moich Lig</a>
        <?php else: ?>
            <p class="muted">Nie posiadasz jeszcze aktywnej subskrypcji. Wybierz jeden z pakietów poniżej, aby móc tworzyć własne ligi i zarządzać rozgrywkami.</p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="pricing-grid">
    <div class="card pricing-card">
        <div class="pricing-header">
            <span class="badge">Bezpłatny</span>
            <h2>Konto Podstawowe</h2>
            <div class="pricing-price">0 zł <small>/ na zawsze</small></div>
            <p class="muted">Pełny dostęp do przeglądania lig, zgłaszania własnych drużyn oraz sędziowania w przypisanych ligach.</p>
        </div>

        <ul class="pricing-features">
            <li>Przeglądanie tabel i statystyk</li>
            <li>Zgłaszanie drużyn i kadr</li>
            <li>Sędziowanie w przypisanych ligach</li>
        </ul>

        <div class="pricing-action">
            <?php if ($currentUser === null): ?>
                <a href="index.php?page=login" class="btn btn-outline" style="width: 100%;">Załóż darmowe konto</a>
            <?php else: ?>
                <span class="status-pill status-active">Posiadasz darmowe konto</span>
            <?php endif; ?>
        </div>
    </div>

    <?php foreach ($plans as $plan): ?>
        <?php
        $isCurrentPlan = $activeSubscription !== null && $activeSubscription->planCode === $plan->code;
        $durationLabel = $plan->durationDays >= 365 ? 'rok' : ($plan->durationDays . ' dni');
        ?>
        <div class="card pricing-card <?= $plan->isPopular ? 'pricing-card-popular' : '' ?>">
            <div class="pricing-header">
                <?php if ($plan->isPopular): ?>
                    <span class="status-pill status-active">Najpopularniejszy</span>
                <?php else: ?>
                    <span class="badge">Abonament</span>
                <?php endif; ?>
                <h2><?= e($plan->name) ?></h2>
                <div class="pricing-price">
                    <?= number_format($plan->pricePln, 0, ',', ' ') ?> zł
                    <small>/ <?= e($durationLabel) ?></small>
                </div>
                <p class="muted"><?= e($plan->description) ?></p>
            </div>

            <ul class="pricing-features">
                <li><strong>Maks. liczba lig:</strong> <?= e(SubscriptionPlan::formatLimit($plan->maxLeagues)) ?></li>
                <li><strong>Drużyn w lidze:</strong> <?= e(SubscriptionPlan::formatLimit($plan->maxTeamsPerLeague)) ?></li>
                <li><strong>Sędziów w lidze:</strong> <?= e(SubscriptionPlan::formatLimit($plan->maxRefereesPerLeague)) ?></li>
                <li><strong>Ważność:</strong> <?= e($durationLabel) ?></li>
            </ul>

            <div class="pricing-action">
                <?php if ($currentUser === null): ?>
                    <a href="index.php?page=login" class="btn btn-primary" style="width: 100%;">Zaloguj się, aby kupić</a>
                <?php elseif ($currentUser->isAdmin()): ?>
                    <span class="status-pill status-active">Pełny dostęp (Admin)</span>
                <?php elseif ($isCurrentPlan): ?>
                    <button type="button"
                            class="btn btn-outline"
                            style="width: 100%;"
                            data-open-checkout
                            data-plan-id="<?= $plan->id ?>"
                            data-plan-name="<?= e($plan->name) ?>"
                            data-plan-price="<?= number_format($plan->pricePln, 2, ',', ' ') ?> zł">
                        Przedłuż pakiet
                    </button>
                <?php else: ?>
                    <button type="button"
                            class="btn btn-primary"
                            style="width: 100%;"
                            data-open-checkout
                            data-plan-id="<?= $plan->id ?>"
                            data-plan-name="<?= e($plan->name) ?>"
                            data-plan-price="<?= number_format($plan->pricePln, 2, ',', ' ') ?> zł">
                        Wybierz <?= e($plan->name) ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <h2>Porównanie pakietów</h2>
    <div class="table-wrap">
        <table class="data-table compare-table">
            <thead>
                <tr>
                    <th class="compare-feature-col">Funkcja</th>
                    <th>
                        <div>Konto Podstawowe</div>
                        <div class="compare-plan-price">0 zł / na zawsze</div>
                    </th>
                    <?php foreach ($plans as $plan): ?>
                        <?php $durationLabel = $plan->durationDays >= 365 ? 'rok' : ($plan->durationDays . ' dni'); ?>
                        <th class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>">
                            <?php if ($plan->isPopular): ?>
                                <div style="margin-bottom: 4px;"><span class="status-pill status-active">Najpopularniejszy</span></div>
                            <?php endif; ?>
                            <div><?= e($plan->name) ?></div>
                            <div class="compare-plan-price"><?= number_format($plan->pricePln, 0, ',', ' ') ?> zł / <?= e($durationLabel) ?></div>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="compare-feature-col">Przeglądanie tabel, wyników i statystyk</td>
                    <td><?= $renderCheck(true) ?></td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>"><?= $renderCheck(true) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="compare-feature-col">Zgłaszanie drużyn i zarządzanie kadrą</td>
                    <td><?= $renderCheck(true) ?></td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>"><?= $renderCheck(true) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="compare-feature-col">Sędziowanie w przypisanych ligach</td>
                    <td><?= $renderCheck(true) ?></td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>"><?= $renderCheck(true) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="compare-feature-col">Weryfikacja protokołów meczowych</td>
                    <td><?= $renderCheck(true) ?></td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>"><?= $renderCheck(true) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="compare-feature-col">Tworzenie własnych lig</td>
                    <td><?= $renderCheck(false) ?></td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>"><?= $renderCheck(true) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="compare-feature-col">Maksymalna liczba własnych lig</td>
                    <td><span class="compare-value">0</span></td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>">
                            <span class="compare-value"><?= e(SubscriptionPlan::formatLimit($plan->maxLeagues)) ?></span>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="compare-feature-col">Maksymalna liczba drużyn w lidze</td>
                    <td><span class="muted">-</span></td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>">
                            <span class="compare-value"><?= e(SubscriptionPlan::formatLimit($plan->maxTeamsPerLeague)) ?></span>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="compare-feature-col">Maksymalna liczba sędziów w lidze</td>
                    <td><span class="muted">-</span></td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>">
                            <span class="compare-value"><?= e(SubscriptionPlan::formatLimit($plan->maxRefereesPerLeague)) ?></span>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="compare-feature-col">Własna ikona ligi (PNG) i regulamin</td>
                    <td><?= $renderCheck(false) ?></td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>"><?= $renderCheck(true) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="compare-feature-col">Automatyczny generator terminarza</td>
                    <td><?= $renderCheck(false) ?></td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>"><?= $renderCheck(true) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="compare-feature-col">Obsługa wielu lig jednocześnie</td>
                    <td><?= $renderCheck(false) ?></td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>"><?= $renderCheck($plan->maxLeagues > 1) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="compare-feature-col">Obsługa sporów i zaawansowanych protokołów</td>
                    <td><?= $renderCheck(false) ?></td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>"><?= $renderCheck($plan->code === 'pro' || $plan->code === 'club' || $plan->maxLeagues > 1) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="compare-feature-col">Brak limitów lig, drużyn i sędziów</td>
                    <td><?= $renderCheck(false) ?></td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>"><?= $renderCheck($plan->maxLeagues >= 999) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="compare-feature-col">Rozgrywki wielosezonowe i związkowe</td>
                    <td><?= $renderCheck(false) ?></td>
                    <?php foreach ($plans as $plan): ?>
                        <td class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>"><?= $renderCheck($plan->code === 'club' || $plan->maxLeagues >= 999) ?></td>
                    <?php endforeach; ?>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td class="compare-feature-col"></td>
                    <td>
                        <?php if ($currentUser === null): ?>
                            <a href="index.php?page=login" class="btn btn-outline btn-sm">Załóż konto</a>
                        <?php else: ?>
                            <span class="muted">Aktywne</span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($plans as $plan): ?>
                        <?php $isCurrentPlan = $activeSubscription !== null && $activeSubscription->planCode === $plan->code; ?>
                        <td class="<?= $plan->isPopular ? 'compare-col-popular' : '' ?>">
                            <?php if ($currentUser === null): ?>
                                <a href="index.php?page=login" class="btn btn-primary btn-sm">Zaloguj się</a>
                            <?php elseif ($currentUser->isAdmin()): ?>
                                <span class="muted">Admin</span>
                            <?php else: ?>
                                <button type="button"
                                        class="btn <?= $isCurrentPlan ? 'btn-outline' : 'btn-primary' ?> btn-sm"
                                        data-open-checkout
                                        data-plan-id="<?= $plan->id ?>"
                                        data-plan-name="<?= e($plan->name) ?>"
                                        data-plan-price="<?= number_format($plan->pricePln, 2, ',', ' ') ?> zł">
                                    <?= $isCurrentPlan ? 'Przedłuż' : 'Wybierz' ?>
                                </button>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php if ($currentUser !== null && !$currentUser->isAdmin() && count($subscriptionHistory ?? []) > 0): ?>
    <div class="card">
        <h2>Historia Subskrypcji</h2>
        <div class="table-wrap">
            <table class="data-table compact">
                <thead>
                    <tr>
                        <th>Pakiet</th>
                        <th>Kwota</th>
                        <th>Metoda płatności</th>
                        <th>Okres ważności</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subscriptionHistory as $hist): ?>
                        <tr>
                            <td><strong><?= e($hist->planName) ?></strong></td>
                            <td><?= number_format($hist->pricePaid, 2, ',', ' ') ?> zł</td>
                            <td><?= e(strtoupper($hist->paymentMethod)) ?></td>
                            <td><?= e(date('d.m.Y', strtotime($hist->startsAt))) ?> - <?= e(date('d.m.Y', strtotime($hist->expiresAt))) ?></td>
                            <td>
                                <?php if ($hist->isCurrentlyActive()): ?>
                                    <span class="status-pill status-active">Aktywna</span>
                                <?php elseif ($hist->status === 'cancelled'): ?>
                                    <span class="status-pill protocol-none">Zakończona</span>
                                <?php else: ?>
                                    <span class="status-pill status-pending">Wygasła</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php if ($currentUser !== null && !$currentUser->isAdmin()): ?>
    <div class="modal-backdrop" id="checkout_modal" hidden>
        <div class="modal-card card">
            <div class="card-head">
                <h2>Potwierdzenie zakupu abonamentu</h2>
                <button type="button" class="btn btn-outline btn-sm" data-close-checkout>&times;</button>
            </div>
            <p class="muted" style="margin-bottom: 14px;">
                Wybrany pakiet: <strong id="checkout_plan_name">-</strong> &bull; Kwota: <strong id="checkout_plan_price">-</strong>
            </p>
            <form method="post" action="index.php?page=pricing" class="form-stack">
                <?= CsrfService::inputField() ?>
                <input type="hidden" name="pricing_action" value="purchase_plan">
                <input type="hidden" name="plan_id" id="checkout_plan_id" value="">

                <div class="form-group">
                    <label for="payment_method">Metoda płatności</label>
                    <select id="payment_method" name="payment_method" data-picker-title="Metoda płatności">
                        <option value="blik">BLIK (natychmiastowa aktywacja)</option>
                        <option value="card">Karta płatnicza</option>
                        <option value="transfer">Szybki przelew online</option>
                    </select>
                </div>

                <div class="inline-form">
                    <button type="submit" class="btn btn-primary">Potwierdź zakup abonamentu</button>
                    <button type="button" class="btn btn-outline" data-close-checkout>Anuluj</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
