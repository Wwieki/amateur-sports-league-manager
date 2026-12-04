<?php

declare(strict_types=1);

class LeagueController
{
    private LeagueRepository $leagueRepository;
    private TeamRepository $teamRepository;
    private MatchRepository $matchRepository;
    private UserRepository $userRepository;
    private StandingsService $standingsService;
    private ScheduleService $scheduleService;
    private AuthService $authService;

    public function __construct(
        LeagueRepository $leagueRepository,
        TeamRepository $teamRepository,
        MatchRepository $matchRepository,
        UserRepository $userRepository,
        StandingsService $standingsService,
        ScheduleService $scheduleService,
        AuthService $authService
    ) {
        $this->leagueRepository = $leagueRepository;
        $this->teamRepository = $teamRepository;
        $this->matchRepository = $matchRepository;
        $this->userRepository = $userRepository;
        $this->standingsService = $standingsService;
        $this->scheduleService = $scheduleService;
        $this->authService = $authService;
    }

    /**
     * @return array<string, mixed>
     */
    public function getHomeData(
        ?int $selectedLeagueId,
        ?int $roundFilter = null,
        ?int $teamFilter = null,
        string $statsSort = 'goals'
    ): array {
        $leagues = $this->leagueRepository->findAll();
        $activeLeague = null;

        if ($selectedLeagueId !== null) {
            $activeLeague = $this->leagueRepository->findById($selectedLeagueId);
        }
        if ($activeLeague === null && count($leagues) > 0) {
            $activeLeague = $leagues[0];
        }

        if (!in_array($statsSort, ['goals', 'assists', 'cards'], true)) {
            $statsSort = 'goals';
        }

        $standings = [];
        $matches = [];
        $allRounds = [];
        $approvedTeams = [];
        $playerStats = [];

        if ($activeLeague !== null) {
            $approvedTeams = $this->teamRepository->findByLeagueId($activeLeague->id, true);
            $allMatches = $this->matchRepository->findByLeagueId($activeLeague->id);

            $standings = $this->standingsService->calculateStandings($activeLeague, $approvedTeams, $allMatches);
            $playerStats = $this->standingsService->getPlayerStats($activeLeague->id, $statsSort, 15);

            foreach ($allMatches as $m) {
                $allRounds[$m->roundNumber] = $m->roundNumber;
            }
            ksort($allRounds);
            $allRounds = array_values($allRounds);

            if (($roundFilter !== null && $roundFilter > 0) || ($teamFilter !== null && $teamFilter > 0)) {
                $matches = $this->matchRepository->findByLeagueId($activeLeague->id, $roundFilter, $teamFilter);
            } else {
                $matches = $allMatches;
            }
        }

        return [
            'leagues' => $leagues,
            'activeLeague' => $activeLeague,
            'standings' => $standings,
            'matches' => $matches,
            'allRounds' => $allRounds,
            'approvedTeams' => $approvedTeams,
            'playerStats' => $playerStats,
            'roundFilter' => $roundFilter,
            'teamFilter' => $teamFilter,
            'statsSort' => $statsSort,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getMatchDetailData(int $matchId): array
    {
        $match = $matchId > 0 ? $this->matchRepository->findById($matchId) : null;
        $league = $match !== null ? $this->leagueRepository->findById($match->leagueId) : null;
        $events = $match !== null ? $this->matchRepository->getEventsByMatchId($match->id) : [];

        return [
            'match' => $match,
            'league' => $league,
            'events' => $events,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getOrganizerData(?int $selectedLeagueId, ?int $editLeagueId): array
    {
        $leagues = $this->leagueRepository->findAll();
        $activeLeague = null;

        if ($selectedLeagueId !== null) {
            $activeLeague = $this->leagueRepository->findById($selectedLeagueId);
        }
        if ($activeLeague === null && count($leagues) > 0) {
            $activeLeague = $leagues[0];
        }

        $editLeague = $editLeagueId !== null ? $this->leagueRepository->findById($editLeagueId) : null;
        $teams = [];
        $matches = [];
        $disputedMatches = $this->matchRepository->findDisputed();
        $referees = $this->userRepository->findByRole('referee');

        if ($activeLeague !== null) {
            $teams = $this->teamRepository->findByLeagueId($activeLeague->id, false);
            $matches = $this->matchRepository->findByLeagueId($activeLeague->id);
        }

        return [
            'leagues' => $leagues,
            'activeLeague' => $activeLeague,
            'editLeague' => $editLeague,
            'teams' => $teams,
            'matches' => $matches,
            'disputedMatches' => $disputedMatches,
            'referees' => $referees,
        ];
    }

    public function handleOrganizerAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $currentUser = $this->authService->getCurrentUser();
        if ($currentUser === null || !in_array($currentUser->role, ['admin', 'organizer'], true)) {
            $_SESSION['flash_error'] = 'Brak uprawnień. Zaloguj się jako Organizator Ligi lub Administrator.';
            header('Location: index.php?page=organizer');
            exit;
        }

        $action = $_POST['organizer_action'] ?? '';
        $redirectLeagueId = (int) ($_POST['league_id'] ?? 0);

        if ($action === 'create_league') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $discipline = trim((string) ($_POST['discipline'] ?? 'Piłka nożna'));
            $season = trim((string) ($_POST['season'] ?? ''));
            $pointsWin = (int) ($_POST['points_win'] ?? 3);
            $pointsDraw = (int) ($_POST['points_draw'] ?? 1);
            $pointsLoss = (int) ($_POST['points_loss'] ?? 0);
            $rules = trim((string) ($_POST['rules'] ?? ''));

            if ($name === '' || $season === '') {
                $_SESSION['flash_error'] = 'Nazwa ligi i sezon są wymagane.';
                header('Location: index.php?page=organizer');
                exit;
            }

            $newLeagueId = $this->leagueRepository->create(
                $currentUser->id,
                $name,
                $discipline !== '' ? $discipline : 'Piłka nożna',
                $season,
                $pointsWin,
                $pointsDraw,
                $pointsLoss,
                $rules !== '' ? $rules : null
            );

            $_SESSION['flash_success'] = 'Utworzono nowe rozgrywki: ' . $name . '.';
            header('Location: index.php?page=organizer&league_id=' . $newLeagueId);
            exit;
        }

        if ($action === 'update_league') {
            $leagueId = (int) ($_POST['league_id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $discipline = trim((string) ($_POST['discipline'] ?? 'Piłka nożna'));
            $season = trim((string) ($_POST['season'] ?? ''));
            $pointsWin = (int) ($_POST['points_win'] ?? 3);
            $pointsDraw = (int) ($_POST['points_draw'] ?? 1);
            $pointsLoss = (int) ($_POST['points_loss'] ?? 0);
            $rules = trim((string) ($_POST['rules'] ?? ''));
            $status = (string) ($_POST['status'] ?? 'registration');

            if (!in_array($status, ['registration', 'active', 'finished'], true)) {
                $status = 'registration';
            }

            if ($leagueId <= 0 || $name === '' || $season === '') {
                $_SESSION['flash_error'] = 'Nazwa ligi i sezon są wymagane.';
                header('Location: index.php?page=organizer&league_id=' . $leagueId);
                exit;
            }

            $this->leagueRepository->update(
                $leagueId,
                $name,
                $discipline !== '' ? $discipline : 'Piłka nożna',
                $season,
                $pointsWin,
                $pointsDraw,
                $pointsLoss,
                $rules !== '' ? $rules : null,
                $status
            );

            $_SESSION['flash_success'] = 'Zaktualizowano ustawienia ligi.';
            header('Location: index.php?page=organizer&league_id=' . $leagueId);
            exit;
        }

        if ($action === 'delete_league') {
            $leagueId = (int) ($_POST['league_id'] ?? 0);
            if ($leagueId > 0) {
                $this->leagueRepository->delete($leagueId);
                $_SESSION['flash_success'] = 'Usunięto rozgrywki wraz z drużynami i terminarzem.';
            }
            header('Location: index.php?page=organizer');
            exit;
        }

        if ($action === 'approve_team' || $action === 'unapprove_team') {
            $teamId = (int) ($_POST['team_id'] ?? 0);
            if ($teamId > 0) {
                $approve = ($action === 'approve_team');
                $this->teamRepository->setApproval($teamId, $approve);
                $_SESSION['flash_success'] = $approve
                    ? 'Zatwierdzono uczestnictwo drużyny w lidze.'
                    : 'Cofnięto zatwierdzenie drużyny.';
            }
            header('Location: index.php?page=organizer&league_id=' . $redirectLeagueId);
            exit;
        }

        if ($action === 'delete_team') {
            $teamId = (int) ($_POST['team_id'] ?? 0);
            if ($teamId > 0) {
                $this->teamRepository->delete($teamId);
                $_SESSION['flash_success'] = 'Usunięto drużynę z ligi.';
            }
            header('Location: index.php?page=organizer&league_id=' . $redirectLeagueId);
            exit;
        }

        if ($action === 'generate_schedule') {
            $leagueId = (int) ($_POST['league_id'] ?? 0);
            $startDate = trim((string) ($_POST['start_date'] ?? ''));
            $venue = trim((string) ($_POST['venue'] ?? 'Boisko główne'));
            $daysInterval = max(1, (int) ($_POST['days_interval'] ?? 7));
            $doubleRound = ($_POST['schedule_format'] ?? 'single') === 'double';
            $refereeIdRaw = (int) ($_POST['referee_id'] ?? 0);
            $refereeId = $refereeIdRaw > 0 ? $refereeIdRaw : null;

            $league = $this->leagueRepository->findById($leagueId);
            if ($league === null) {
                $_SESSION['flash_error'] = 'Wybrana liga nie istnieje.';
                header('Location: index.php?page=organizer');
                exit;
            }

            $teams = $this->teamRepository->findByLeagueId($league->id, true);
            if (count($teams) < 2) {
                $_SESSION['flash_error'] = 'Do wygenerowania terminarza potrzebne są co najmniej 2 zatwierdzone drużyny w lidze.';
                header('Location: index.php?page=organizer&league_id=' . $league->id);
                exit;
            }

            $formattedStart = $startDate !== ''
                ? str_replace('T', ' ', $startDate) . (strlen($startDate) === 16 ? ':00' : '')
                : date('Y-m-d 18:00:00', strtotime('+7 days'));

            $matchesCreated = $this->scheduleService->generateRoundRobin(
                $league,
                $teams,
                $formattedStart,
                $venue !== '' ? $venue : 'Boisko główne',
                $daysInterval,
                $doubleRound,
                $refereeId
            );

            $_SESSION['flash_success'] = 'Wygenerowano automatycznie terminarz: ' . $matchesCreated . ' meczów.';
            header('Location: index.php?page=organizer&league_id=' . $league->id);
            exit;
        }

        if ($action === 'update_match') {
            $matchId = (int) ($_POST['match_id'] ?? 0);
            $matchDateRaw = trim((string) ($_POST['match_date'] ?? ''));
            $venue = trim((string) ($_POST['venue'] ?? ''));
            $refereeIdRaw = (int) ($_POST['referee_id'] ?? 0);

            if ($matchId > 0) {
                $matchDate = $matchDateRaw !== ''
                    ? str_replace('T', ' ', $matchDateRaw) . (strlen($matchDateRaw) === 16 ? ':00' : '')
                    : null;
                $this->matchRepository->updateDetails(
                    $matchId,
                    $matchDate,
                    $venue !== '' ? $venue : null,
                    $refereeIdRaw > 0 ? $refereeIdRaw : null
                );
                $_SESSION['flash_success'] = 'Zaktualizowano termin, miejsce i sędziego spotkania.';
            }

            header('Location: index.php?page=organizer&league_id=' . $redirectLeagueId);
            exit;
        }

        if ($action === 'delete_match') {
            $matchId = (int) ($_POST['match_id'] ?? 0);
            if ($matchId > 0) {
                $this->matchRepository->delete($matchId);
                $_SESSION['flash_success'] = 'Usunięto mecz z terminarza.';
            }
            header('Location: index.php?page=organizer&league_id=' . $redirectLeagueId);
            exit;
        }

        if ($action === 'resolve_dispute') {
            $matchId = (int) ($_POST['match_id'] ?? 0);
            if ($matchId > 0) {
                $this->matchRepository->resolveDispute($matchId);
                $_SESSION['flash_success'] = 'Spór został rozstrzygnięty i protokół zatwierdzono.';
            }
            header('Location: index.php?page=organizer&league_id=' . $redirectLeagueId);
            exit;
        }
    }
}
