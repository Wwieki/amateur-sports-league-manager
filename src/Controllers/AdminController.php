<?php

declare(strict_types=1);

class AdminController
{
    private PDO $db;
    private UserRepository $userRepository;
    private LeagueRepository $leagueRepository;
    private TeamRepository $teamRepository;
    private PlayerRepository $playerRepository;
    private MatchRepository $matchRepository;
    private AuthService $authService;

    public function __construct(
        PDO $db,
        UserRepository $userRepository,
        LeagueRepository $leagueRepository,
        TeamRepository $teamRepository,
        PlayerRepository $playerRepository,
        MatchRepository $matchRepository,
        AuthService $authService
    ) {
        $this->db = $db;
        $this->userRepository = $userRepository;
        $this->leagueRepository = $leagueRepository;
        $this->teamRepository = $teamRepository;
        $this->playerRepository = $playerRepository;
        $this->matchRepository = $matchRepository;
        $this->authService = $authService;
    }

    /**
     * @return array<string, mixed>
     */
    public function getAdminData(): array
    {
        $dbVersion = 'MySQL';
        try {
            $driver = (string) $this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'sqlite') {
                $dbVersion = 'SQLite ' . (string) $this->db->query('SELECT sqlite_version()')->fetchColumn();
            } else {
                $dbVersion = 'MySQL / MariaDB ' . (string) $this->db->query('SELECT VERSION()')->fetchColumn();
            }
        } catch (Throwable $e) {
            $dbVersion = 'Połączenie aktywne';
        }

        return [
            'users' => $this->userRepository->findAll(),
            'stats' => [
                'users' => $this->userRepository->countAll(),
                'leagues' => $this->leagueRepository->countAll(),
                'teams' => $this->teamRepository->countAll(),
                'pending_teams' => $this->teamRepository->countPendingApproval(),
                'players' => $this->playerRepository->countAll(),
                'matches' => $this->matchRepository->countAll(),
                'disputed_matches' => $this->matchRepository->countDisputed(),
                'php_version' => PHP_VERSION,
                'db_version' => $dbVersion,
            ],
        ];
    }

    public function handleAdminAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $currentUser = $this->authService->getCurrentUser();
        if ($currentUser === null || $currentUser->role !== 'admin') {
            $_SESSION['flash_error'] = 'Brak uprawnień. Dostęp wyłącznie dla Administratora Systemu.';
            header('Location: index.php?page=admin');
            exit;
        }

        $action = $_POST['admin_action'] ?? '';

        if ($action === 'create_user') {
            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $role = (string) ($_POST['role'] ?? 'organizer');

            if ($fullName === '' || $email === '' || strlen($password) < 6) {
                $_SESSION['flash_error'] = 'Podaj imię i nazwisko, e-mail oraz hasło (min. 6 znaków).';
                header('Location: index.php?page=admin');
                exit;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['flash_error'] = 'Podaj poprawny adres e-mail.';
                header('Location: index.php?page=admin');
                exit;
            }

            if (!in_array($role, ['admin', 'organizer', 'coach', 'referee'], true)) {
                $role = 'organizer';
            }

            if ($this->userRepository->findByEmail($email) !== null) {
                $_SESSION['flash_error'] = 'Konto z tym adresem e-mail już istnieje.';
                header('Location: index.php?page=admin');
                exit;
            }

            $hash = password_hash($password, PASSWORD_BCRYPT);
            $this->userRepository->create($email, $hash, $fullName, $role);
            $_SESSION['flash_success'] = 'Utworzono konto użytkownika ' . $fullName . '.';
            header('Location: index.php?page=admin');
            exit;
        }

        if ($action === 'update_user') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            $role = (string) ($_POST['role'] ?? 'coach');
            $isActive = isset($_POST['is_active']) && $_POST['is_active'] === '1';

            if (!in_array($role, ['admin', 'organizer', 'coach', 'referee'], true)) {
                $role = 'coach';
            }

            if ($userId === $currentUser->id && ($role !== 'admin' || !$isActive)) {
                $_SESSION['flash_error'] = 'Nie możesz odebrać sobie uprawnień administratora ani zablokować własnego konta.';
                header('Location: index.php?page=admin');
                exit;
            }

            $this->userRepository->updateRoleAndStatus($userId, $role, $isActive);
            $_SESSION['flash_success'] = 'Zaktualizowano rolę oraz status konta użytkownika.';
            header('Location: index.php?page=admin');
            exit;
        }

        if ($action === 'delete_user') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            if ($userId === $currentUser->id) {
                $_SESSION['flash_error'] = 'Nie możesz usunąć własnego konta administratora.';
                header('Location: index.php?page=admin');
                exit;
            }

            try {
                $this->userRepository->delete($userId);
                $_SESSION['flash_success'] = 'Usunięto konto użytkownika.';
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = 'Nie można usunąć użytkownika, ponieważ jest przypisany jako organizator istniejącej ligi. Możesz zablokować to konto.';
            }

            header('Location: index.php?page=admin');
            exit;
        }
    }
}
