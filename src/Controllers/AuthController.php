<?php

declare(strict_types=1);

class AuthController
{
    private AuthService $authService;
    private SubscriptionRepository $subscriptionRepository;
    private LeagueRepository $leagueRepository;
    private LeagueRefereeRepository $leagueRefereeRepository;
    private TeamRepository $teamRepository;

    public function __construct(
        AuthService $authService,
        SubscriptionRepository $subscriptionRepository,
        LeagueRepository $leagueRepository,
        LeagueRefereeRepository $leagueRefereeRepository,
        TeamRepository $teamRepository
    ) {
        $this->authService = $authService;
        $this->subscriptionRepository = $subscriptionRepository;
        $this->leagueRepository = $leagueRepository;
        $this->leagueRefereeRepository = $leagueRefereeRepository;
        $this->teamRepository = $teamRepository;
    }

    /**
     * @return array<string, mixed>
     */
    public function getProfileData(int $userId): array
    {
        return [
            'activeSubscription' => $this->subscriptionRepository->findActiveByUserId($userId),
            'subscriptionHistory' => $this->subscriptionRepository->findHistoryByUserId($userId),
            'ownedLeagues' => $this->leagueRepository->findByOrganizerId($userId),
            'refereeLeagues' => $this->leagueRefereeRepository->findLeaguesByRefereeId($userId),
            'coachedTeams' => $this->teamRepository->findByCoachId($userId),
        ];
    }

    public function handleLogin(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $action = $_POST['auth_action'] ?? 'login';

        if ($action === 'register') {
            $result = $this->authService->register(
                (string) ($_POST['email'] ?? ''),
                (string) ($_POST['password'] ?? ''),
                (string) ($_POST['first_name'] ?? ''),
                (string) ($_POST['last_name'] ?? ''),
                (string) ($_POST['password_confirm'] ?? '')
            );

            if ($result['success']) {
                $_SESSION['flash_success'] = 'Konto zostało utworzone i zalogowano pomyślnie. Możesz teraz zarządzać drużynami lub wykupić subskrypcję w sekcji zarządzania subskrypcją.';
                header('Location: index.php?page=home');
                exit;
            }

            $_SESSION['flash_error'] = $result['error'] ?? 'Nie udało się utworzyć konta.';
            header('Location: index.php?page=login');
            exit;
        }

        $email = (string) ($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $result = $this->authService->login($email, $password);

        if ($result['success'] && isset($result['user'])) {
            $user = $result['user'];
            $_SESSION['flash_success'] = 'Zalogowano pomyślnie. Witaj, ' . $user->getFullName() . '!';
            header('Location: index.php?page=home');
            exit;
        }

        $_SESSION['flash_error'] = $result['error'] ?? 'Nieprawidłowy adres e-mail lub hasło.';
        header('Location: index.php?page=login');
        exit;
    }

    public function handleProfile(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $currentUser = $this->authService->getCurrentUser();
        if ($currentUser === null) {
            $_SESSION['flash_error'] = 'Zaloguj się, aby zarządzać profilem.';
            header('Location: index.php?page=login');
            exit;
        }

        $action = $_POST['profile_action'] ?? '';

        if ($action === 'update_profile') {
            $result = $this->authService->updateProfile(
                $currentUser->id,
                (string) ($_POST['first_name'] ?? ''),
                (string) ($_POST['last_name'] ?? ''),
                (string) ($_POST['email'] ?? '')
            );

            if ($result['success']) {
                $_SESSION['flash_success'] = 'Dane profilu zostały zaktualizowane.';
            } else {
                $_SESSION['flash_error'] = $result['error'] ?? 'Nie udało się zaktualizować profilu.';
            }

            header('Location: index.php?page=profile');
            exit;
        }

        if ($action === 'change_password') {
            $result = $this->authService->changePassword(
                $currentUser->id,
                (string) ($_POST['current_password'] ?? ''),
                (string) ($_POST['new_password'] ?? ''),
                (string) ($_POST['confirm_password'] ?? '')
            );

            if ($result['success']) {
                $_SESSION['flash_success'] = 'Hasło zostało zmienione.';
            } else {
                $_SESSION['flash_error'] = $result['error'] ?? 'Nie udało się zmienić hasła.';
            }

            header('Location: index.php?page=profile');
            exit;
        }
    }

    public function logout(): void
    {
        $this->authService->logout();
        $_SESSION['flash_success'] = 'Wylogowano z systemu.';
        header('Location: index.php?page=home');
        exit;
    }
}
