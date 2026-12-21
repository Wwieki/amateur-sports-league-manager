<?php

declare(strict_types=1);

class TeamController
{
    private LeagueRepository $leagueRepository;
    private TeamRepository $teamRepository;
    private PlayerRepository $playerRepository;
    private UserRepository $userRepository;
    private LeagueRefereeRepository $leagueRefereeRepository;
    private LeagueCoachRepository $leagueCoachRepository;
    private SubscriptionRepository $subscriptionRepository;
    private AuthService $authService;

    public function __construct(
        LeagueRepository $leagueRepository,
        TeamRepository $teamRepository,
        PlayerRepository $playerRepository,
        UserRepository $userRepository,
        LeagueRefereeRepository $leagueRefereeRepository,
        LeagueCoachRepository $leagueCoachRepository,
        SubscriptionRepository $subscriptionRepository,
        AuthService $authService
    ) {
        $this->leagueRepository = $leagueRepository;
        $this->teamRepository = $teamRepository;
        $this->playerRepository = $playerRepository;
        $this->userRepository = $userRepository;
        $this->leagueRefereeRepository = $leagueRefereeRepository;
        $this->leagueCoachRepository = $leagueCoachRepository;
        $this->subscriptionRepository = $subscriptionRepository;
        $this->authService = $authService;
    }

    public function getTeamRegistrationRestriction(User $user): ?string
    {
        if ($user->isAdmin()) {
            return null;
        }

        if ($this->leagueRefereeRepository->isRefereeInAnyLeague($user->id)) {
            return 'Sędziowie nie mogą zgłaszać własnych drużyn.';
        }

        if (
            $this->leagueRepository->countByOrganizerId($user->id) > 0
            || $this->subscriptionRepository->findActiveByUserId($user->id) !== null
        ) {
            return 'Organizatorzy nie mogą zgłaszać własnych drużyn.';
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getTeamsPageData(?int $selectedLeagueId, ?int $editPlayerId = null, ?string $leagueSearch = null): array
    {
        $currentUser = $this->authService->getCurrentUser();
        $leagues = $this->leagueRepository->findVisibleForUser($currentUser);
        $activeLeague = null;

        if ($selectedLeagueId !== null) {
            $candidate = $this->leagueRepository->findById($selectedLeagueId);
            if ($candidate !== null && $this->leagueRepository->canUserViewLeague($candidate, $currentUser)) {
                $activeLeague = $candidate;
            }
        } elseif ($leagueSearch !== null && trim($leagueSearch) !== '') {
            $matched = $this->leagueRepository->searchVisibleForUser($leagueSearch, $currentUser);
            if (count($matched) > 0) {
                $activeLeague = $matched[0];
            }
        }

        if ($activeLeague === null && count($leagues) > 0) {
            $activeLeague = $leagues[0];
        }

        $isLeagueManager = $currentUser !== null
            && $activeLeague !== null
            && ($currentUser->isAdmin() || $activeLeague->organizerId === $currentUser->id);

        $teamsWithPlayers = [];
        $manageableTeams = [];

        $userCoachedTeam = null;
        $leagueCoachUsers = [];
        $coachTeamMap = [];
        $coachRestrictionMap = [];
        $teamRegistrationRestriction = $currentUser !== null
            ? $this->getTeamRegistrationRestriction($currentUser)
            : null;

        if ($activeLeague !== null) {
            $teams = $this->teamRepository->findByLeagueId($activeLeague->id, false);
            foreach ($teams as $team) {
                if ($team->coachId !== null) {
                    $coachTeamMap[$team->coachId] = $team;
                }
                $isOwner = $currentUser !== null && $team->coachId === $currentUser->id;
                if ($isOwner) {
                    $userCoachedTeam = $team;
                }
                if (!$team->isApproved && !$isLeagueManager && !$isOwner) {
                    continue;
                }

                $players = $this->playerRepository->findByTeamId($team->id);
                $canManage = $isLeagueManager || $isOwner;
                $teamsWithPlayers[] = [
                    'team' => $team,
                    'players' => $players,
                    'canManage' => $canManage,
                ];

                if ($canManage) {
                    $manageableTeams[] = $team;
                }
            }

            if ($isLeagueManager) {
                $leagueCoachUsers = $this->leagueCoachRepository->findCoachUsersByLeagueId($activeLeague->id);
                foreach ($this->leagueRefereeRepository->findAllRefereeUserIds() as $refUid) {
                    $coachRestrictionMap[$refUid] = 'sędzia';
                }
                foreach ($this->leagueRepository->findAllOrganizerUserIds() as $orgUid) {
                    $coachRestrictionMap[$orgUid] = $coachRestrictionMap[$orgUid] ?? 'organizator';
                }
                foreach ($this->subscriptionRepository->findActiveSubscriptionsMap() as $subUid => $sub) {
                    $coachRestrictionMap[$subUid] = $coachRestrictionMap[$subUid] ?? 'organizator';
                }
            }
        }

        $editPlayer = null;
        if ($editPlayerId !== null && $currentUser !== null) {
            $candidate = $this->playerRepository->findById($editPlayerId);
            if ($candidate !== null) {
                $team = $this->teamRepository->findById($candidate->teamId);
                if ($team !== null && ($isLeagueManager || $team->coachId === $currentUser->id)) {
                    $editPlayer = $candidate;
                }
            }
        }

        return [
            'leagues' => $leagues,
            'activeLeague' => $activeLeague,
            'teamsWithPlayers' => $teamsWithPlayers,
            'manageableTeams' => $manageableTeams,
            'editPlayer' => $editPlayer,
            'isLeagueManager' => $isLeagueManager,
            'leagueSearch' => $leagueSearch,
            'userCoachedTeam' => $userCoachedTeam,
            'leagueCoachUsers' => $leagueCoachUsers,
            'coachTeamMap' => $coachTeamMap,
            'coachRestrictionMap' => $coachRestrictionMap,
            'teamRegistrationRestriction' => $teamRegistrationRestriction,
        ];
    }

    public function handleTeamAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $currentUser = $this->authService->getCurrentUser();
        if ($currentUser === null) {
            $_SESSION['flash_error'] = 'Zaloguj się, aby zgłaszać drużyny i zarządzać kadrą.';
            header('Location: index.php?page=login');
            exit;
        }

        $action = $_POST['team_action'] ?? '';
        $leagueId = (int) ($_POST['league_id'] ?? 0);

        if ($action === 'create_team') {
            $name = trim((string) ($_POST['team_name'] ?? ''));
            $league = $leagueId > 0 ? $this->leagueRepository->findById($leagueId) : null;
            if ($league === null || $name === '') {
                $_SESSION['flash_error'] = 'Wybierz ligę i podaj nazwę drużyny.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            $isLeagueManager = $currentUser->isAdmin() || $league->organizerId === $currentUser->id;
            if ($league->isPrivate && !$this->leagueRepository->canUserViewLeague($league, $currentUser)) {
                $_SESSION['flash_error'] = 'Brak dostępu do tej prywatnej ligi.';
                header('Location: index.php?page=teams');
                exit;
            }
            if (!$isLeagueManager) {
                $restriction = $this->getTeamRegistrationRestriction($currentUser);
                if ($restriction !== null) {
                    $_SESSION['flash_error'] = $restriction;
                    header('Location: index.php?page=teams&league_id=' . $leagueId);
                    exit;
                }
            }
            if (!$isLeagueManager && $league->status === 'finished') {
                $_SESSION['flash_error'] = 'Ta liga jest już zakończona i nie przyjmuje nowych drużyn.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            if ($this->teamRepository->findByLeagueIdAndName($leagueId, $name) !== null) {
                $_SESSION['flash_error'] = 'Drużyna o tej nazwie jest już zgłoszona w wybranej lidze.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            if (!$currentUser->isAdmin()) {
                $orgSub = $this->subscriptionRepository->findActiveByUserId($league->organizerId);
                $teamCount = $this->teamRepository->countByLeagueId($leagueId);
                if ($orgSub !== null && $teamCount >= $orgSub->maxTeamsPerLeague) {
                    $_SESSION['flash_error'] = 'Osiągnięto maksymalną liczbę drużyn (' . $orgSub->maxTeamsPerLeague . ') przewidzianą dla tej ligi.';
                    header('Location: index.php?page=teams&league_id=' . $leagueId);
                    exit;
                }
            }

            $coachId = $currentUser->id;
            if ($isLeagueManager) {
                if (array_key_exists('coach_id', $_POST)) {
                    $rawCoachId = trim((string) ($_POST['coach_id'] ?? ''));
                    if ($rawCoachId === '') {
                        $coachId = null;
                    } else {
                        $coachId = (int) $rawCoachId;
                        $coachUser = $coachId > 0 ? $this->userRepository->findById($coachId) : null;
                        if ($coachUser === null || !$coachUser->isActive) {
                            $_SESSION['flash_error'] = 'Wybrany trener nie istnieje lub konto jest nieaktywne.';
                            header('Location: index.php?page=teams&league_id=' . $leagueId);
                            exit;
                        }
                        if (!$this->leagueCoachRepository->isCoachForLeague($leagueId, $coachId)) {
                            $_SESSION['flash_error'] = 'Wybrany użytkownik nie jest przypisany jako trener do tej ligi.';
                            header('Location: index.php?page=teams&league_id=' . $leagueId);
                            exit;
                        }
                        if ($this->getTeamRegistrationRestriction($coachUser) !== null) {
                            $_SESSION['flash_error'] = 'Sędziowie oraz organizatorzy nie mogą prowadzić drużyn.';
                            header('Location: index.php?page=teams&league_id=' . $leagueId);
                            exit;
                        }
                    }
                } elseif (!$currentUser->isAdmin() || $this->teamRepository->findByLeagueIdAndCoachId($leagueId, $currentUser->id) !== null) {
                    $coachId = null;
                }
            }

            if ($coachId !== null) {
                $existingCoachTeam = $this->teamRepository->findByLeagueIdAndCoachId($leagueId, $coachId);
                if ($existingCoachTeam !== null) {
                    $_SESSION['flash_error'] = $coachId === $currentUser->id
                        ? 'Prowadzisz już drużynę "' . $existingCoachTeam->name . '" w tej lidze. Ten sam trener nie może trenować dwóch drużyn w jednej lidze.'
                        : 'Wybrany trener prowadzi już drużynę "' . $existingCoachTeam->name . '" w tej lidze. Ten sam trener nie może trenować dwóch drużyn w jednej lidze.';
                    header('Location: index.php?page=teams&league_id=' . $leagueId);
                    exit;
                }
            }

            $autoApprove = $isLeagueManager;
            try {
                $this->teamRepository->create($leagueId, $coachId, $name, $autoApprove);
                if (!$isLeagueManager && $coachId !== null) {
                    $this->leagueCoachRepository->assign($leagueId, $coachId, $league->organizerId);
                }
            } catch (PDOException $exception) {
                $_SESSION['flash_error'] = 'Nie można dodać drużyny - wybrany trener prowadzi już drużynę w tej lidze.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            $_SESSION['flash_success'] = $autoApprove
                ? 'Dodano i zatwierdzono drużynę "' . $name . '".'
                : 'Zgłoszono drużynę "' . $name . '". Oczekuje na zatwierdzenie przez organizatora ligi.';
            header('Location: index.php?page=teams&league_id=' . $leagueId);
            exit;
        }

        if ($action === 'update_team') {
            $teamId = (int) ($_POST['team_id'] ?? 0);
            $name = trim((string) ($_POST['team_name'] ?? ''));
            $team = $teamId > 0 ? $this->teamRepository->findById($teamId) : null;
            $league = $team !== null ? $this->leagueRepository->findById($team->leagueId) : null;

            if ($team === null || $league === null || $name === '') {
                $_SESSION['flash_error'] = 'Podaj poprawną nazwę drużyny.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            $isLeagueManager = $currentUser->isAdmin() || $league->organizerId === $currentUser->id;
            if ($league->isPrivate && !$this->leagueRepository->canUserViewLeague($league, $currentUser)) {
                $_SESSION['flash_error'] = 'Brak dostępu do tej prywatnej ligi.';
                header('Location: index.php?page=teams');
                exit;
            }
            if (!$isLeagueManager && $team->coachId !== $currentUser->id) {
                $_SESSION['flash_error'] = 'Możesz edytować wyłącznie własną drużynę.';
                header('Location: index.php?page=teams&league_id=' . $league->id);
                exit;
            }

            $this->teamRepository->updateName($team->id, $name);
            $_SESSION['flash_success'] = 'Zaktualizowano nazwę drużyny.';
            header('Location: index.php?page=teams&league_id=' . $league->id);
            exit;
        }

        if ($action === 'approve_team' || $action === 'unapprove_team') {
            $teamId = (int) ($_POST['team_id'] ?? 0);
            $team = $teamId > 0 ? $this->teamRepository->findById($teamId) : null;
            $league = $team !== null ? $this->leagueRepository->findById($team->leagueId) : null;

            if ($team === null || $league === null) {
                $_SESSION['flash_error'] = 'Drużyna nie istnieje.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            $isLeagueManager = $currentUser->isAdmin() || $league->organizerId === $currentUser->id;
            if ($league->isPrivate && !$this->leagueRepository->canUserViewLeague($league, $currentUser)) {
                $_SESSION['flash_error'] = 'Brak dostępu do tej prywatnej ligi.';
                header('Location: index.php?page=teams');
                exit;
            }
            if (!$isLeagueManager) {
                $_SESSION['flash_error'] = 'Brak uprawnień do akceptacji tej drużyny.';
                header('Location: index.php?page=teams&league_id=' . $league->id);
                exit;
            }

            $approve = ($action === 'approve_team');
            $this->teamRepository->setApproval($team->id, $approve);
            if ($approve && $team->coachId !== null) {
                $this->leagueCoachRepository->assign($league->id, $team->coachId, $currentUser->id);
            }

            $_SESSION['flash_success'] = $approve
                ? 'Zatwierdzono uczestnictwo drużyny "' . $team->name . '" w lidze.'
                : 'Cofnięto zatwierdzenie drużyny "' . $team->name . '".';
            header('Location: index.php?page=teams&league_id=' . $league->id);
            exit;
        }

        if ($action === 'delete_team') {
            $teamId = (int) ($_POST['team_id'] ?? 0);
            $team = $teamId > 0 ? $this->teamRepository->findById($teamId) : null;
            $league = $team !== null ? $this->leagueRepository->findById($team->leagueId) : null;

            if ($team === null || $league === null) {
                $_SESSION['flash_error'] = 'Drużyna nie istnieje.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            $isLeagueManager = $currentUser->isAdmin() || $league->organizerId === $currentUser->id;
            if ($league->isPrivate && !$this->leagueRepository->canUserViewLeague($league, $currentUser)) {
                $_SESSION['flash_error'] = 'Brak dostępu do tej prywatnej ligi.';
                header('Location: index.php?page=teams');
                exit;
            }
            if (!$isLeagueManager && $team->coachId !== $currentUser->id) {
                $_SESSION['flash_error'] = 'Możesz usunąć wyłącznie własną drużynę.';
                header('Location: index.php?page=teams&league_id=' . $league->id);
                exit;
            }

            $this->teamRepository->delete($team->id);
            $_SESSION['flash_success'] = 'Usunięto drużynę z rozgrywek.';
            header('Location: index.php?page=teams&league_id=' . $league->id);
            exit;
        }

        if ($action === 'add_player') {
            $teamId = (int) ($_POST['team_id'] ?? 0);
            $firstName = trim((string) ($_POST['first_name'] ?? ''));
            $lastName = trim((string) ($_POST['last_name'] ?? ''));
            $jerseyRaw = trim((string) ($_POST['jersey_number'] ?? ''));
            $position = trim((string) ($_POST['position'] ?? ''));

            $team = $teamId > 0 ? $this->teamRepository->findById($teamId) : null;
            $league = $team !== null ? $this->leagueRepository->findById($team->leagueId) : null;
            if ($team === null || $league === null || $firstName === '' || $lastName === '') {
                $_SESSION['flash_error'] = 'Wybierz drużynę oraz podaj imię i nazwisko zawodnika.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            $isLeagueManager = $currentUser->isAdmin() || $league->organizerId === $currentUser->id;
            if ($league->isPrivate && !$this->leagueRepository->canUserViewLeague($league, $currentUser)) {
                $_SESSION['flash_error'] = 'Brak dostępu do tej prywatnej ligi.';
                header('Location: index.php?page=teams');
                exit;
            }
            if (!$isLeagueManager && $team->coachId !== $currentUser->id) {
                $_SESSION['flash_error'] = 'Możesz dodawać zawodników wyłącznie do własnej drużyny.';
                header('Location: index.php?page=teams&league_id=' . $league->id);
                exit;
            }

            $jerseyNumber = $jerseyRaw !== '' ? (int) $jerseyRaw : null;
            $this->playerRepository->create(
                $teamId,
                $firstName,
                $lastName,
                $jerseyNumber,
                $position !== '' ? $position : null
            );

            $_SESSION['flash_success'] = 'Dodano zawodnika ' . $firstName . ' ' . $lastName . ' do kadry.';
            header('Location: index.php?page=teams&league_id=' . $league->id);
            exit;
        }

        if ($action === 'update_player') {
            $playerId = (int) ($_POST['player_id'] ?? 0);
            $firstName = trim((string) ($_POST['first_name'] ?? ''));
            $lastName = trim((string) ($_POST['last_name'] ?? ''));
            $jerseyRaw = trim((string) ($_POST['jersey_number'] ?? ''));
            $position = trim((string) ($_POST['position'] ?? ''));

            $player = $playerId > 0 ? $this->playerRepository->findById($playerId) : null;
            $team = $player !== null ? $this->teamRepository->findById($player->teamId) : null;
            $league = $team !== null ? $this->leagueRepository->findById($team->leagueId) : null;

            if ($player === null || $team === null || $league === null || $firstName === '' || $lastName === '') {
                $_SESSION['flash_error'] = 'Nieprawidłowe dane zawodnika.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            $isLeagueManager = $currentUser->isAdmin() || $league->organizerId === $currentUser->id;
            if ($league->isPrivate && !$this->leagueRepository->canUserViewLeague($league, $currentUser)) {
                $_SESSION['flash_error'] = 'Brak dostępu do tej prywatnej ligi.';
                header('Location: index.php?page=teams');
                exit;
            }
            if (!$isLeagueManager && $team->coachId !== $currentUser->id) {
                $_SESSION['flash_error'] = 'Możesz edytować zawodników wyłącznie we własnej drużynie.';
                header('Location: index.php?page=teams&league_id=' . $league->id);
                exit;
            }

            $jerseyNumber = $jerseyRaw !== '' ? (int) $jerseyRaw : null;
            $this->playerRepository->update(
                $player->id,
                $firstName,
                $lastName,
                $jerseyNumber,
                $position !== '' ? $position : null
            );

            $_SESSION['flash_success'] = 'Zaktualizowano dane zawodnika.';
            header('Location: index.php?page=teams&league_id=' . $league->id);
            exit;
        }

        if ($action === 'delete_player') {
            $playerId = (int) ($_POST['player_id'] ?? 0);
            $player = $playerId > 0 ? $this->playerRepository->findById($playerId) : null;
            $team = $player !== null ? $this->teamRepository->findById($player->teamId) : null;
            $league = $team !== null ? $this->leagueRepository->findById($team->leagueId) : null;

            if ($player === null || $team === null || $league === null) {
                $_SESSION['flash_error'] = 'Zawodnik nie istnieje.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            $isLeagueManager = $currentUser->isAdmin() || $league->organizerId === $currentUser->id;
            if ($league->isPrivate && !$this->leagueRepository->canUserViewLeague($league, $currentUser)) {
                $_SESSION['flash_error'] = 'Brak dostępu do tej prywatnej ligi.';
                header('Location: index.php?page=teams');
                exit;
            }
            if (!$isLeagueManager && $team->coachId !== $currentUser->id) {
                $_SESSION['flash_error'] = 'Możesz usuwać zawodników wyłącznie z własnej drużyny.';
                header('Location: index.php?page=teams&league_id=' . $league->id);
                exit;
            }

            $this->playerRepository->delete($player->id);
            $_SESSION['flash_success'] = 'Usunięto zawodnika z kadry.';
            header('Location: index.php?page=teams&league_id=' . $league->id);
            exit;
        }
    }
}
