<?php

declare(strict_types=1);

class SubscriptionController
{
    private SubscriptionRepository $subscriptionRepository;
    private LeagueRepository $leagueRepository;
    private AuthService $authService;

    public function __construct(
        SubscriptionRepository $subscriptionRepository,
        LeagueRepository $leagueRepository,
        AuthService $authService
    ) {
        $this->subscriptionRepository = $subscriptionRepository;
        $this->leagueRepository = $leagueRepository;
        $this->authService = $authService;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPricingData(): array
    {
        $plans = $this->subscriptionRepository->findAllPlans();
        $currentUser = $this->authService->getCurrentUser();

        $activeSubscription = null;
        $ownedLeaguesCount = 0;
        $subscriptionHistory = [];
        if ($currentUser !== null) {
            $activeSubscription = $this->subscriptionRepository->findActiveByUserId($currentUser->id);
            $ownedLeaguesCount = $this->leagueRepository->countByOrganizerId($currentUser->id);
            $subscriptionHistory = $this->subscriptionRepository->findHistoryByUserId($currentUser->id);
        }

        return [
            'plans' => $plans,
            'activeSubscription' => $activeSubscription,
            'ownedLeaguesCount' => $ownedLeaguesCount,
            'subscriptionHistory' => $subscriptionHistory,
        ];
    }

    public function handlePricingAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $currentUser = $this->authService->getCurrentUser();
        if ($currentUser === null) {
            $_SESSION['flash_error'] = 'Zaloguj się lub utwórz konto, aby wykupić abonament.';
            header('Location: index.php?page=login');
            exit;
        }

        if ($currentUser->isAdmin()) {
            $_SESSION['flash_error'] = 'Administrator nie może kupować abonamentu - posiada już pełny dostęp do systemu.';
            header('Location: index.php?page=pricing');
            exit;
        }

        $action = $_POST['pricing_action'] ?? '';
        if ($action !== 'purchase_plan') {
            return;
        }

        $planId = (int) ($_POST['plan_id'] ?? 0);
        $paymentMethod = (string) ($_POST['payment_method'] ?? 'blik');
        if (!in_array($paymentMethod, ['blik', 'card', 'transfer'], true)) {
            $paymentMethod = 'card';
        }

        $plan = $planId > 0 ? $this->subscriptionRepository->findPlanById($planId) : null;
        if ($plan === null) {
            $_SESSION['flash_error'] = 'Wybrany pakiet abonamentowy nie istnieje.';
            header('Location: index.php?page=pricing');
            exit;
        }

        $this->subscriptionRepository->createSubscription($currentUser->id, $plan, $paymentMethod);
        $_SESSION['flash_success'] = 'Aktywowano abonament "' . $plan->name . '". Możesz teraz utworzyć własną ligę i przypisywać sędziów.';
        header('Location: index.php?page=organizer');
        exit;
    }
}
