<?php

declare(strict_types=1);

class LeagueController
{
    private LeagueRepository $leagueRepository;
    private TeamRepository $teamRepository;
    private MatchRepository $matchRepository;
    private UserRepository $userRepository;
    private LeagueRefereeRepository $leagueRefereeRepository;
    private LeagueCoachRepository $leagueCoachRepository;
    private NotificationRepository $notificationRepository;
    private SubscriptionRepository $subscriptionRepository;
    private StandingsService $standingsService;
    private ScheduleService $scheduleService;
    private AuthService $authService;

    public function __construct(
        LeagueRepository $leagueRepository,
        TeamRepository $teamRepository,
        MatchRepository $matchRepository,
        UserRepository $userRepository,
        LeagueRefereeRepository $leagueRefereeRepository,
        LeagueCoachRepository $leagueCoachRepository,
        NotificationRepository $notificationRepository,
        SubscriptionRepository $subscriptionRepository,
        StandingsService $standingsService,
        ScheduleService $scheduleService,
        AuthService $authService
    ) {
        $this->leagueRepository = $leagueRepository;
        $this->teamRepository = $teamRepository;
        $this->matchRepository = $matchRepository;
        $this->userRepository = $userRepository;
        $this->leagueRefereeRepository = $leagueRefereeRepository;
        $this->leagueCoachRepository = $leagueCoachRepository;
        $this->notificationRepository = $notificationRepository;
        $this->subscriptionRepository = $subscriptionRepository;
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
        string $statsSort = 'goals',
        ?string $leagueSearch = null,
        ?string $weekFilter = null
    ): array {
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

        if (!in_array($statsSort, ['goals', 'assists', 'cards'], true)) {
            $statsSort = 'goals';
        }

        $standings = [];
        $matches = [];
        $allRounds = [];
        $allWeeks = [];
        $approvedTeams = [];
        $playerStats = [];

        $todayMidnight = strtotime(date('Y-m-d'));
        $todayDow = (int) date('N', $todayMidnight);
        $todayMondayTs = strtotime('-' . ($todayDow - 1) . ' days', $todayMidnight);
        $todayMonday = date('Y-m-d', $todayMondayTs);

        if ($activeLeague !== null) {
            $approvedTeams = $this->teamRepository->findByLeagueId($activeLeague->id, true);
            $allMatches = $this->matchRepository->findByLeagueId($activeLeague->id);

            $standings = $this->standingsService->calculateStandings($activeLeague, $approvedTeams, $allMatches);
            $playerStats = $this->standingsService->getPlayerStats($activeLeague->id, $statsSort, 15);

            foreach ($allMatches as $m) {
                $allRounds[$m->roundNumber] = $m->roundNumber;
                if ($m->matchDate) {
                    $ts = strtotime($m->matchDate);
                    if ($ts !== false) {
                        $dayMidnight = strtotime(date('Y-m-d', $ts));
                        $dow = (int) date('N', $dayMidnight);
                        $mondayTs = strtotime('-' . ($dow - 1) . ' days', $dayMidnight);
                        $sundayTs = strtotime('+6 days', $mondayTs);
                        $mondayIso = date('Y-m-d', $mondayTs);

                        if (!isset($allWeeks[$mondayIso])) {
                            $allWeeks[$mondayIso] = [
                                'start' => $mondayIso,
                                'end' => date('Y-m-d', $sundayTs),
                                'label' => date('d.m', $mondayTs) . ' - ' . date('d.m.Y', $sundayTs),
                                'is_current' => ($mondayIso === $todayMonday),
                            ];
                        }
                    }
                }
            }
            ksort($allRounds);
            $allRounds = array_values($allRounds);

            if ($activeLeague->status === 'active' && !isset($allWeeks[$todayMonday])) {
                $todaySundayTs = strtotime('+6 days', $todayMondayTs);
                $allWeeks[$todayMonday] = [
                    'start' => $todayMonday,
                    'end' => date('Y-m-d', $todaySundayTs),
                    'label' => date('d.m', $todayMondayTs) . ' - ' . date('d.m.Y', $todaySundayTs),
                    'is_current' => true,
                ];
            }
            ksort($allWeeks);

            if (($roundFilter !== null && $roundFilter > 0) || ($teamFilter !== null && $teamFilter > 0)) {
                $matches = $this->matchRepository->findByLeagueId($activeLeague->id, $roundFilter, $teamFilter);
            } else {
                $matches = $allMatches;
            }

            if ($weekFilter !== null) {
                $weekStartTs = strtotime($weekFilter);
                $weekEndIso = $weekStartTs !== false ? date('Y-m-d', strtotime('+6 days', $weekStartTs)) : $weekFilter;
                $matches = array_values(array_filter($matches, static function (MatchGame $m) use ($weekFilter, $weekEndIso): bool {
                    if (!$m->matchDate) {
                        return false;
                    }
                    $ts = strtotime($m->matchDate);
                    if ($ts === false) {
                        return false;
                    }
                    $dayIso = date('Y-m-d', $ts);
                    return $dayIso >= $weekFilter && $dayIso <= $weekEndIso;
                }));
            }
        }

        $currentUser = $this->authService->getCurrentUser();
        $hasActiveSubscription = $currentUser !== null
            && $this->subscriptionRepository->findActiveByUserId($currentUser->id) !== null;

        return [
            'leagues' => $leagues,
            'activeLeague' => $activeLeague,
            'standings' => $standings,
            'matches' => $matches,
            'allRounds' => $allRounds,
            'allWeeks' => $allWeeks,
            'approvedTeams' => $approvedTeams,
            'playerStats' => $playerStats,
            'roundFilter' => $roundFilter,
            'weekFilter' => $weekFilter,
            'teamFilter' => $teamFilter,
            'statsSort' => $statsSort,
            'leagueSearch' => $leagueSearch,
            'hasActiveSubscription' => $hasActiveSubscription,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getMatchDetailData(int $matchId): array
    {
        $currentUser = $this->authService->getCurrentUser();
        $match = $matchId > 0 ? $this->matchRepository->findById($matchId) : null;
        $league = $match !== null ? $this->leagueRepository->findById($match->leagueId) : null;
        if ($league !== null && !$this->leagueRepository->canUserViewLeague($league, $currentUser)) {
            return [
                'match' => null,
                'league' => null,
                'events' => [],
            ];
        }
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
        $currentUser = $this->authService->getCurrentUser();
        if ($currentUser === null) {
            return [
                'leagues' => [],
                'activeLeague' => null,
                'editLeague' => null,
                'teams' => [],
                'matches' => [],
                'disputedMatches' => [],
                'referees' => [],
                'leagueReferees' => [],
                'leagueCoaches' => [],
                'leagueCoachUsers' => [],
                'availableUsers' => [],
                'availableCoachCandidates' => [],
                'pendingRefereeInvites' => [],
                'pendingCoachInvites' => [],
                'activeUsers' => [],
                'coachTeamMap' => [],
                'coachRestrictionMap' => [],
                'activeSubscription' => null,
                'ownedLeaguesCount' => 0,
                'canCreateLeague' => false,
                'organizerSubscription' => null,
            ];
        }

        $leagues = $currentUser->isAdmin()
            ? $this->leagueRepository->findAll()
            : $this->leagueRepository->findByOrganizerId($currentUser->id);

        $activeLeague = null;
        if ($selectedLeagueId !== null) {
            foreach ($leagues as $l) {
                if ($l->id === $selectedLeagueId) {
                    $activeLeague = $l;
                    break;
                }
            }
        }
        if ($activeLeague === null && count($leagues) > 0) {
            $activeLeague = $leagues[0];
        }

        $editLeague = null;
        if ($editLeagueId !== null) {
            foreach ($leagues as $l) {
                if ($l->id === $editLeagueId) {
                    $editLeague = $l;
                    break;
                }
            }
        }

        $activeSubscription = $this->subscriptionRepository->findActiveByUserId($currentUser->id);
        $ownedLeaguesCount = $this->leagueRepository->countByOrganizerId($currentUser->id);
        $canCreateLeague = $currentUser->isAdmin()
            || ($activeSubscription !== null && $ownedLeaguesCount < $activeSubscription->maxLeagues);

        $disputedMatches = $currentUser->isAdmin()
            ? $this->matchRepository->findDisputed()
            : $this->matchRepository->findDisputedByLeagueIds(array_map(static fn(League $l): int => $l->id, $leagues));

        $teams = [];
        $matches = [];
        $referees = [];
        $leagueReferees = [];
        $leagueCoaches = [];
        $leagueCoachUsers = [];
        $availableUsers = [];
        $availableCoachCandidates = [];
        $pendingRefereeInvites = [];
        $pendingCoachInvites = [];
        $activeUsers = [];
        $coachTeamMap = [];
        $coachRestrictionMap = [];
        $organizerSubscription = null;

        if ($activeLeague !== null) {
            $teams = $this->teamRepository->findByLeagueId($activeLeague->id, false);
            $matches = $this->matchRepository->findByLeagueId($activeLeague->id);
            $leagueReferees = $this->leagueRefereeRepository->findRefereesByLeagueId($activeLeague->id);
            $referees = $this->leagueRefereeRepository->findRefereeUsersByLeagueId($activeLeague->id);
            $leagueCoaches = $this->leagueCoachRepository->findCoachesByLeagueId($activeLeague->id);
            $leagueCoachUsers = $this->leagueCoachRepository->findCoachUsersByLeagueId($activeLeague->id);
            $availableUsers = $this->userRepository->findActiveNotRefereeInLeague($activeLeague->id);
            $activeUsers = $this->userRepository->findActiveUsers();
            $coachTeamMap = $this->teamRepository->findCoachTeamMapByLeagueId($activeLeague->id);
            $coachRestrictionMap = $this->buildCoachRestrictionMap($activeUsers);
            $notCoachInLeague = $this->userRepository->findActiveNotCoachInLeague($activeLeague->id);
            foreach ($notCoachInLeague as $cand) {
                if (!isset($coachRestrictionMap[$cand->id])) {
                    $availableCoachCandidates[] = $cand;
                }
            }
            $pendingRefereeInvites = $this->notificationRepository->findPendingInvitationsByLeague($activeLeague->id, 'referee');
            $pendingCoachInvites = $this->notificationRepository->findPendingInvitationsByLeague($activeLeague->id, 'coach');
            $organizerSubscription = $this->subscriptionRepository->findActiveByUserId($activeLeague->organizerId);
        }

        return [
            'leagues' => $leagues,
            'activeLeague' => $activeLeague,
            'editLeague' => $editLeague,
            'teams' => $teams,
            'matches' => $matches,
            'disputedMatches' => $disputedMatches,
            'referees' => $referees,
            'leagueReferees' => $leagueReferees,
            'leagueCoaches' => $leagueCoaches,
            'leagueCoachUsers' => $leagueCoachUsers,
            'availableUsers' => $availableUsers,
            'availableCoachCandidates' => $availableCoachCandidates,
            'pendingRefereeInvites' => $pendingRefereeInvites,
            'pendingCoachInvites' => $pendingCoachInvites,
            'activeUsers' => $activeUsers,
            'coachTeamMap' => $coachTeamMap,
            'coachRestrictionMap' => $coachRestrictionMap,
            'activeSubscription' => $activeSubscription,
            'ownedLeaguesCount' => $ownedLeaguesCount,
            'canCreateLeague' => $canCreateLeague,
            'organizerSubscription' => $organizerSubscription,
        ];
    }

    private function canManageLeague(User $user, ?League $league): bool
    {
        return $league !== null && ($user->isAdmin() || $league->organizerId === $user->id);
    }

    /**
     * @param User[] $activeUsers
     * @return array<int, string>
     */
    private function buildCoachRestrictionMap(array $activeUsers): array
    {
        $adminIds = [];
        foreach ($activeUsers as $u) {
            if ($u->isAdmin()) {
                $adminIds[$u->id] = true;
            }
        }

        $map = [];
        foreach ($this->leagueRefereeRepository->findAllRefereeUserIds() as $uid) {
            if (!isset($adminIds[$uid])) {
                $map[$uid] = 'sędzia';
            }
        }
        foreach ($this->leagueRepository->findAllOrganizerUserIds() as $uid) {
            if (!isset($adminIds[$uid]) && !isset($map[$uid])) {
                $map[$uid] = 'organizator';
            }
        }
        foreach ($this->subscriptionRepository->findActiveSubscriptionsMap() as $uid => $sub) {
            if (!isset($adminIds[$uid]) && !isset($map[$uid])) {
                $map[$uid] = 'organizator';
            }
        }

        return $map;
    }

    public function handleOrganizerAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $currentUser = $this->authService->getCurrentUser();
        if ($currentUser === null) {
            $_SESSION['flash_error'] = 'Zaloguj się, aby zarządzać swoimi ligami.';
            header('Location: index.php?page=login');
            exit;
        }

        $action = $_POST['organizer_action'] ?? '';
        $redirectLeagueId = (int) ($_POST['league_id'] ?? 0);

        if ($action === 'create_league') {
            $activeSub = $this->subscriptionRepository->findActiveByUserId($currentUser->id);
            $ownedCount = $this->leagueRepository->countByOrganizerId($currentUser->id);

            if (!$currentUser->isAdmin()) {
                if ($activeSub === null) {
                    $_SESSION['flash_error'] = 'Aby utworzyć własną ligę, wykup abonament w sekcji zarządzania subskrypcją.';
                    header('Location: index.php?page=pricing');
                    exit;
                }
                if ($ownedCount >= $activeSub->maxLeagues) {
                    $_SESSION['flash_error'] = 'Osiągnięto limit lig (' . $activeSub->maxLeagues . ') w Twoim pakiecie. Rozszerz abonament w sekcji zarządzania subskrypcją.';
                    header('Location: index.php?page=pricing');
                    exit;
                }
            }

            $name = trim((string) ($_POST['name'] ?? ''));
            $discipline = trim((string) ($_POST['discipline'] ?? 'Piłka nożna'));
            if (!in_array($discipline, League::DISCIPLINES, true)) {
                $discipline = 'Piłka nożna';
            }
            $season = trim((string) ($_POST['season'] ?? ''));
            $pointsWin = (int) ($_POST['points_win'] ?? 3);
            $pointsDraw = (int) ($_POST['points_draw'] ?? 1);
            $pointsLoss = (int) ($_POST['points_loss'] ?? 0);
            $rules = trim((string) ($_POST['rules'] ?? ''));
            $isPrivate = (($_POST['is_private'] ?? '') === '1');

            if ($name === '' || $season === '') {
                $_SESSION['flash_error'] = 'Nazwa ligi i sezon są wymagane.';
                header('Location: index.php?page=organizer');
                exit;
            }

            $projectRoot = dirname(__DIR__, 2);
            $iconPath = null;
            if (isset($_FILES['league_icon']) && ($_FILES['league_icon']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $upload = LeagueIconService::uploadPng($_FILES['league_icon'], $projectRoot);
                if (!$upload['success']) {
                    $_SESSION['flash_error'] = $upload['error'] ?? 'Nie udało się zapisać ikony ligi.';
                    header('Location: index.php?page=organizer');
                    exit;
                }
                $iconPath = $upload['path'];
            }

            $newLeagueId = $this->leagueRepository->create(
                $currentUser->id,
                $name,
                $discipline !== '' ? $discipline : 'Piłka nożna',
                $season,
                $pointsWin,
                $pointsDraw,
                $pointsLoss,
                $rules !== '' ? $rules : null,
                $iconPath,
                $isPrivate
            );

            $_SESSION['flash_success'] = 'Utworzono nowe rozgrywki: ' . $name . '.';
            header('Location: index.php?page=organizer&league_id=' . $newLeagueId);
            exit;
        }

        if ($action === 'update_league') {
            $leagueId = (int) ($_POST['league_id'] ?? 0);
            $league = $leagueId > 0 ? $this->leagueRepository->findById($leagueId) : null;
            if (!$this->canManageLeague($currentUser, $league)) {
                $_SESSION['flash_error'] = 'Brak uprawnień do edycji tej ligi.';
                header('Location: index.php?page=organizer');
                exit;
            }

            $name = trim((string) ($_POST['name'] ?? ''));
            $discipline = trim((string) ($_POST['discipline'] ?? 'Piłka nożna'));
            if (!in_array($discipline, League::DISCIPLINES, true) && $discipline !== $league->discipline) {
                $discipline = 'Piłka nożna';
            }
            $season = trim((string) ($_POST['season'] ?? ''));
            $pointsWin = (int) ($_POST['points_win'] ?? 3);
            $pointsDraw = (int) ($_POST['points_draw'] ?? 1);
            $pointsLoss = (int) ($_POST['points_loss'] ?? 0);
            $rules = trim((string) ($_POST['rules'] ?? ''));
            $status = (string) ($_POST['status'] ?? 'registration');
            $isPrivate = (($_POST['is_private'] ?? '') === '1');

            if (!in_array($status, ['registration', 'active', 'finished'], true)) {
                $status = 'registration';
            }

            if ($name === '' || $season === '') {
                $_SESSION['flash_error'] = 'Nazwa ligi i sezon są wymagane.';
                header('Location: index.php?page=organizer&league_id=' . $leagueId);
                exit;
            }

            $projectRoot = dirname(__DIR__, 2);
            $iconPath = $league->iconPath;
            if (($_POST['remove_icon'] ?? '') === '1') {
                LeagueIconService::deleteIcon($league->iconPath, $projectRoot);
                $iconPath = null;
            }
            if (isset($_FILES['league_icon']) && ($_FILES['league_icon']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $upload = LeagueIconService::uploadPng($_FILES['league_icon'], $projectRoot);
                if (!$upload['success']) {
                    $_SESSION['flash_error'] = $upload['error'] ?? 'Nie udało się zapisać ikony ligi.';
                    header('Location: index.php?page=organizer&league_id=' . $leagueId . '&edit_league_id=' . $leagueId);
                    exit;
                }
                if ($iconPath !== null && $iconPath !== $upload['path']) {
                    LeagueIconService::deleteIcon($iconPath, $projectRoot);
                }
                $iconPath = $upload['path'];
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
                $status,
                $iconPath,
                $isPrivate
            );

            $_SESSION['flash_success'] = 'Zaktualizowano ustawienia ligi.';
            header('Location: index.php?page=organizer&league_id=' . $leagueId);
            exit;
        }

        if ($action === 'delete_league') {
            $leagueId = (int) ($_POST['league_id'] ?? 0);
            $league = $leagueId > 0 ? $this->leagueRepository->findById($leagueId) : null;
            if (!$this->canManageLeague($currentUser, $league)) {
                $_SESSION['flash_error'] = 'Brak uprawnień do usunięcia tej ligi.';
                header('Location: index.php?page=organizer');
                exit;
            }

            LeagueIconService::deleteIcon($league->iconPath, dirname(__DIR__, 2));
            $this->leagueRepository->delete($leagueId);
            $_SESSION['flash_success'] = 'Usunięto rozgrywki wraz z drużynami i terminarzem.';
            header('Location: index.php?page=organizer');
            exit;
        }

        if ($action === 'assign_referee' || $action === 'invite_referee') {
            $leagueId = (int) ($_POST['league_id'] ?? 0);
            $league = $leagueId > 0 ? $this->leagueRepository->findById($leagueId) : null;
            if (!$this->canManageLeague($currentUser, $league)) {
                $_SESSION['flash_error'] = 'Brak uprawnień do zarządzania sędziami tej ligi.';
                header('Location: index.php?page=organizer');
                exit;
            }

            $targetUserId = (int) ($_POST['referee_user_id'] ?? 0);
            $targetEmail = trim((string) ($_POST['referee_email'] ?? ''));

            $targetUser = null;
            if ($targetUserId > 0) {
                $targetUser = $this->userRepository->findById($targetUserId);
            } elseif ($targetEmail !== '') {
                $targetUser = $this->userRepository->findByEmail($targetEmail);
            }

            if ($targetUser === null || !$targetUser->isActive) {
                $_SESSION['flash_error'] = 'Nie znaleziono aktywnego użytkownika do zaproszenia jako sędzia.';
                header('Location: index.php?page=organizer&league_id=' . $leagueId);
                exit;
            }

            if ($this->leagueRefereeRepository->isRefereeForLeague($league->id, $targetUser->id)) {
                $_SESSION['flash_error'] = 'Ten użytkownik jest już przypisany jako sędzia w tej lidze.';
                header('Location: index.php?page=organizer&league_id=' . $leagueId);
                exit;
            }

            if ($this->notificationRepository->hasPendingInvitation($league->id, $targetUser->id, 'referee')) {
                $_SESSION['flash_error'] = 'Użytkownik ' . $targetUser->getFullName() . ' ma już oczekujące zaproszenie jako sędzia w tej lidze.';
                header('Location: index.php?page=organizer&league_id=' . $leagueId);
                exit;
            }

            if (!$currentUser->isAdmin()) {
                $orgSub = $this->subscriptionRepository->findActiveByUserId($league->organizerId);
                $currentRefCount = $this->leagueRefereeRepository->countByLeagueId($league->id);
                if ($orgSub !== null && $currentRefCount >= $orgSub->maxRefereesPerLeague) {
                    $_SESSION['flash_error'] = 'Osiągnięto limit sędziów (' . $orgSub->maxRefereesPerLeague . ') dla tej ligi w Twoim pakiecie.';
                    header('Location: index.php?page=organizer&league_id=' . $leagueId);
                    exit;
                }
            }

            $invitationId = $this->notificationRepository->createInvitation($league->id, $targetUser->id, $currentUser->id, 'referee');
            $this->notificationRepository->createNotification(
                $targetUser->id,
                'league_invitation',
                'Prośba o dołączenie jako sędzia',
                'Organizator ' . $currentUser->getFullName() . ' zaprasza Cię do pełnienia roli sędziego w lidze "' . $league->name . '".',
                $invitationId,
                $league->id
            );

            $_SESSION['flash_success'] = 'Wysłano prośbę o dołączenie jako sędzia do użytkownika: ' . $targetUser->getFullName() . '.';
            header('Location: index.php?page=organizer&league_id=' . $leagueId);
            exit;
        }

        if ($action === 'invite_coach') {
            $leagueId = (int) ($_POST['league_id'] ?? 0);
            $league = $leagueId > 0 ? $this->leagueRepository->findById($leagueId) : null;
            if (!$this->canManageLeague($currentUser, $league)) {
                $_SESSION['flash_error'] = 'Brak uprawnień do zarządzania trenerami tej ligi.';
                header('Location: index.php?page=organizer');
                exit;
            }

            $targetUserId = (int) ($_POST['coach_user_id'] ?? 0);
            $targetEmail = trim((string) ($_POST['coach_email'] ?? ''));

            $targetUser = null;
            if ($targetUserId > 0) {
                $targetUser = $this->userRepository->findById($targetUserId);
            } elseif ($targetEmail !== '') {
                $targetUser = $this->userRepository->findByEmail($targetEmail);
            }

            if ($targetUser === null || !$targetUser->isActive) {
                $_SESSION['flash_error'] = 'Nie znaleziono aktywnego użytkownika do zaproszenia jako trener.';
                header('Location: index.php?page=organizer&league_id=' . $leagueId);
                exit;
            }

            if (!$targetUser->isAdmin()) {
                $isRef = $this->leagueRefereeRepository->isRefereeInAnyLeague($targetUser->id);
                $isOrg = $this->leagueRepository->countByOrganizerId($targetUser->id) > 0
                    || $this->subscriptionRepository->findActiveByUserId($targetUser->id) !== null;
                if ($isRef || $isOrg) {
                    $_SESSION['flash_error'] = 'Sędziowie oraz organizatorzy nie mogą pełnić roli trenera.';
                    header('Location: index.php?page=organizer&league_id=' . $leagueId);
                    exit;
                }
            }

            if ($this->leagueCoachRepository->isCoachForLeague($league->id, $targetUser->id)) {
                $_SESSION['flash_error'] = 'Ten użytkownik jest już przypisany jako trener w tej lidze.';
                header('Location: index.php?page=organizer&league_id=' . $leagueId);
                exit;
            }

            if ($this->notificationRepository->hasPendingInvitation($league->id, $targetUser->id, 'coach')) {
                $_SESSION['flash_error'] = 'Użytkownik ' . $targetUser->getFullName() . ' ma już oczekujące zaproszenie jako trener w tej lidze.';
                header('Location: index.php?page=organizer&league_id=' . $leagueId);
                exit;
            }

            $invitationId = $this->notificationRepository->createInvitation($league->id, $targetUser->id, $currentUser->id, 'coach');
            $this->notificationRepository->createNotification(
                $targetUser->id,
                'league_invitation',
                'Prośba o dołączenie jako trener',
                'Organizator ' . $currentUser->getFullName() . ' zaprasza Cię do pełnienia roli trenera w lidze "' . $league->name . '".',
                $invitationId,
                $league->id
            );

            $_SESSION['flash_success'] = 'Wysłano prośbę o dołączenie jako trener do użytkownika: ' . $targetUser->getFullName() . '.';
            header('Location: index.php?page=organizer&league_id=' . $leagueId);
            exit;
        }

        if ($action === 'remove_coach') {
            $leagueId = (int) ($_POST['league_id'] ?? 0);
            $coachUserId = (int) ($_POST['coach_user_id'] ?? 0);
            $league = $leagueId > 0 ? $this->leagueRepository->findById($leagueId) : null;

            if (!$this->canManageLeague($currentUser, $league)) {
                $_SESSION['flash_error'] = 'Brak uprawnień do zarządzania trenerami tej ligi.';
                header('Location: index.php?page=organizer');
                exit;
            }

            if ($coachUserId > 0) {
                $this->leagueCoachRepository->remove($league->id, $coachUserId);
                $_SESSION['flash_success'] = 'Odebrano uprawnienia trenera w tej lidze.';
            }

            header('Location: index.php?page=organizer&league_id=' . $leagueId);
            exit;
        }

        if ($action === 'cancel_invitation') {
            $leagueId = (int) ($_POST['league_id'] ?? 0);
            $invitationId = (int) ($_POST['invitation_id'] ?? 0);
            $league = $leagueId > 0 ? $this->leagueRepository->findById($leagueId) : null;

            if (!$this->canManageLeague($currentUser, $league)) {
                $_SESSION['flash_error'] = 'Brak uprawnień do anulowania zaproszeń tej ligi.';
                header('Location: index.php?page=organizer');
                exit;
            }

            if ($invitationId > 0 && $this->notificationRepository->cancelPendingInvitation($invitationId, $league->id)) {
                $_SESSION['flash_success'] = 'Anulowano oczekujące zaproszenie.';
            } else {
                $_SESSION['flash_error'] = 'Nie można anulować tego zaproszenia.';
            }

            header('Location: index.php?page=organizer&league_id=' . $leagueId);
            exit;
        }

        if ($action === 'remove_referee') {
            $leagueId = (int) ($_POST['league_id'] ?? 0);
            $refereeUserId = (int) ($_POST['referee_user_id'] ?? 0);
            $league = $leagueId > 0 ? $this->leagueRepository->findById($leagueId) : null;

            if (!$this->canManageLeague($currentUser, $league)) {
                $_SESSION['flash_error'] = 'Brak uprawnień do zarządzania sędziami tej ligi.';
                header('Location: index.php?page=organizer');
                exit;
            }

            if ($refereeUserId > 0) {
                $this->leagueRefereeRepository->remove($league->id, $refereeUserId);
                $_SESSION['flash_success'] = 'Odebrano uprawnienia sędziego w tej lidze.';
            }

            header('Location: index.php?page=organizer&league_id=' . $leagueId);
            exit;
        }

        if ($action === 'create_team') {
            $leagueId = (int) ($_POST['league_id'] ?? 0);
            $league = $leagueId > 0 ? $this->leagueRepository->findById($leagueId) : null;
            if (!$this->canManageLeague($currentUser, $league)) {
                $_SESSION['flash_error'] = 'Brak uprawnień do dodawania drużyn w tej lidze.';
                header('Location: index.php?page=organizer');
                exit;
            }

            $teamName = trim((string) ($_POST['team_name'] ?? ''));
            if ($teamName === '') {
                $_SESSION['flash_error'] = 'Podaj nazwę drużyny.';
                header('Location: index.php?page=organizer&league_id=' . $league->id);
                exit;
            }

            if ($this->teamRepository->findByLeagueIdAndName($league->id, $teamName) !== null) {
                $_SESSION['flash_error'] = 'Drużyna o tej nazwie jest już zgłoszona w tej lidze.';
                header('Location: index.php?page=organizer&league_id=' . $league->id);
                exit;
            }

            if (!$currentUser->isAdmin()) {
                $orgSub = $this->subscriptionRepository->findActiveByUserId($league->organizerId);
                $teamCount = $this->teamRepository->countByLeagueId($league->id);
                if ($orgSub !== null && $teamCount >= $orgSub->maxTeamsPerLeague) {
                    $_SESSION['flash_error'] = 'Osiągnięto maksymalną liczbę drużyn (' . $orgSub->maxTeamsPerLeague . ') przewidzianą dla tej ligi.';
                    header('Location: index.php?page=organizer&league_id=' . $league->id);
                    exit;
                }
            }

            $coachIdRaw = trim((string) ($_POST['coach_id'] ?? ''));
            $coachId = $coachIdRaw !== '' ? (int) $coachIdRaw : null;

            if ($coachId !== null) {
                $coachUser = $coachId > 0 ? $this->userRepository->findById($coachId) : null;
                if ($coachUser === null || !$coachUser->isActive) {
                    $_SESSION['flash_error'] = 'Wybrany użytkownik nie istnieje lub jego konto jest nieaktywne.';
                    header('Location: index.php?page=organizer&league_id=' . $league->id);
                    exit;
                }

                if (!$coachUser->isAdmin()) {
                    $isRef = $this->leagueRefereeRepository->isRefereeInAnyLeague($coachUser->id);
                    $isOrg = $this->leagueRepository->countByOrganizerId($coachUser->id) > 0
                        || $this->subscriptionRepository->findActiveByUserId($coachUser->id) !== null;
                    if ($isRef || $isOrg) {
                        $_SESSION['flash_error'] = 'Sędziowie oraz organizatorzy nie mogą prowadzić drużyn.';
                        header('Location: index.php?page=organizer&league_id=' . $league->id);
                        exit;
                    }
                }

                if (!$this->leagueCoachRepository->isCoachForLeague($league->id, $coachId)) {
                    $_SESSION['flash_error'] = 'Wybrany użytkownik nie jest przypisany jako trener do tej ligi. Najpierw wyślij mu zaproszenie w sekcji "Trenerzy przypisani do ligi".';
                    header('Location: index.php?page=organizer&league_id=' . $league->id);
                    exit;
                }

                $otherTeam = $this->teamRepository->findByLeagueIdAndCoachId($league->id, $coachId);
                if ($otherTeam !== null) {
                    $_SESSION['flash_error'] = 'Wybrany trener prowadzi już drużynę "' . $otherTeam->name . '" w tej lidze.';
                    header('Location: index.php?page=organizer&league_id=' . $league->id);
                    exit;
                }
            }

            try {
                $this->teamRepository->create($league->id, $coachId, $teamName, true);
                $_SESSION['flash_success'] = 'Dodano i zatwierdzono drużynę "' . $teamName . '".';
            } catch (PDOException $exception) {
                $_SESSION['flash_error'] = 'Nie można dodać drużyny - wybrany trener prowadzi już drużynę w tej lidze.';
            }

            header('Location: index.php?page=organizer&league_id=' . $league->id);
            exit;
        }

        if ($action === 'update_team_coach') {
            $teamId = (int) ($_POST['team_id'] ?? 0);
            $team = $teamId > 0 ? $this->teamRepository->findById($teamId) : null;
            $league = $team !== null ? $this->leagueRepository->findById($team->leagueId) : null;

            if (!$this->canManageLeague($currentUser, $league)) {
                $_SESSION['flash_error'] = 'Brak uprawnień do przypisania trenera tej drużyny.';
                header('Location: index.php?page=organizer');
                exit;
            }

            $coachIdRaw = trim((string) ($_POST['coach_id'] ?? ''));
            $coachId = $coachIdRaw !== '' ? (int) $coachIdRaw : null;

            if ($coachId !== null) {
                $coachUser = $coachId > 0 ? $this->userRepository->findById($coachId) : null;
                if ($coachUser === null || !$coachUser->isActive) {
                    $_SESSION['flash_error'] = 'Wybrany użytkownik nie istnieje lub jego konto jest nieaktywne.';
                    header('Location: index.php?page=organizer&league_id=' . $league->id);
                    exit;
                }

                if (!$coachUser->isAdmin()) {
                    $isRef = $this->leagueRefereeRepository->isRefereeInAnyLeague($coachUser->id);
                    $isOrg = $this->leagueRepository->countByOrganizerId($coachUser->id) > 0
                        || $this->subscriptionRepository->findActiveByUserId($coachUser->id) !== null;
                    if ($isRef || $isOrg) {
                        $_SESSION['flash_error'] = 'Sędziowie oraz organizatorzy nie mogą prowadzić drużyn.';
                        header('Location: index.php?page=organizer&league_id=' . $league->id);
                        exit;
                    }
                }

                if (!$this->leagueCoachRepository->isCoachForLeague($league->id, $coachId)) {
                    $_SESSION['flash_error'] = 'Wybrany użytkownik nie jest przypisany jako trener do tej ligi. Najpierw wyślij mu zaproszenie w sekcji "Trenerzy przypisani do ligi".';
                    header('Location: index.php?page=organizer&league_id=' . $league->id);
                    exit;
                }

                $otherTeam = $this->teamRepository->findByLeagueIdAndCoachId($league->id, $coachId, $team->id);
                if ($otherTeam !== null) {
                    $_SESSION['flash_error'] = 'Ten użytkownik trenuje już drużynę "' . $otherTeam->name . '" w tej lidze. Ten sam trener nie może trenować dwóch drużyn w jednej lidze.';
                    header('Location: index.php?page=organizer&league_id=' . $league->id);
                    exit;
                }
            }

            try {
                $this->teamRepository->updateCoach($team->id, $coachId);
                $_SESSION['flash_success'] = $coachId !== null
                    ? 'Zaktualizowano trenera drużyny "' . $team->name . '".'
                    : 'Usunięto przypisanie trenera dla drużyny "' . $team->name . '".';
            } catch (PDOException $exception) {
                $_SESSION['flash_error'] = 'Wybrany trener prowadzi już inną drużynę w tej lidze.';
            }

            header('Location: index.php?page=organizer&league_id=' . $league->id);
            exit;
        }

        if ($action === 'approve_team' || $action === 'unapprove_team') {
            $teamId = (int) ($_POST['team_id'] ?? 0);
            $team = $teamId > 0 ? $this->teamRepository->findById($teamId) : null;
            $league = $team !== null ? $this->leagueRepository->findById($team->leagueId) : null;

            if (!$this->canManageLeague($currentUser, $league)) {
                $_SESSION['flash_error'] = 'Brak uprawnień do zarządzania tą drużyną.';
                header('Location: index.php?page=organizer');
                exit;
            }

            $approve = ($action === 'approve_team');
            $this->teamRepository->setApproval($teamId, $approve);
            if ($approve && $team->coachId !== null) {
                $this->leagueCoachRepository->assign($league->id, $team->coachId, $currentUser->id);
            }
            $_SESSION['flash_success'] = $approve
                ? 'Zatwierdzono uczestnictwo drużyny w lidze.'
                : 'Cofnięto zatwierdzenie drużyny.';
            header('Location: index.php?page=organizer&league_id=' . $league->id);
            exit;
        }

        if ($action === 'delete_team') {
            $teamId = (int) ($_POST['team_id'] ?? 0);
            $team = $teamId > 0 ? $this->teamRepository->findById($teamId) : null;
            $league = $team !== null ? $this->leagueRepository->findById($team->leagueId) : null;

            if (!$this->canManageLeague($currentUser, $league)) {
                $_SESSION['flash_error'] = 'Brak uprawnień do usunięcia tej drużyny.';
                header('Location: index.php?page=organizer');
                exit;
            }

            $this->teamRepository->delete($teamId);
            $_SESSION['flash_success'] = 'Usunięto drużynę z ligi.';
            header('Location: index.php?page=organizer&league_id=' . $league->id);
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

            $league = $leagueId > 0 ? $this->leagueRepository->findById($leagueId) : null;
            if (!$this->canManageLeague($currentUser, $league)) {
                $_SESSION['flash_error'] = 'Brak uprawnień do wygenerowania terminarza tej ligi.';
                header('Location: index.php?page=organizer');
                exit;
            }

            if ($refereeId !== null && !$this->leagueRefereeRepository->isRefereeForLeague($league->id, $refereeId)) {
                $refereeId = null;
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
            $match = $matchId > 0 ? $this->matchRepository->findById($matchId) : null;
            $league = $match !== null ? $this->leagueRepository->findById($match->leagueId) : null;

            if (!$this->canManageLeague($currentUser, $league)) {
                $_SESSION['flash_error'] = 'Brak uprawnień do edycji tego meczu.';
                header('Location: index.php?page=organizer');
                exit;
            }

            $matchDateRaw = trim((string) ($_POST['match_date'] ?? ''));
            $venue = trim((string) ($_POST['venue'] ?? ''));
            $refereeIdRaw = (int) ($_POST['referee_id'] ?? 0);
            $refereeId = $refereeIdRaw > 0 ? $refereeIdRaw : null;

            if ($refereeId !== null && !$this->leagueRefereeRepository->isRefereeForLeague($league->id, $refereeId)) {
                $_SESSION['flash_error'] = 'Wybrany użytkownik nie ma uprawnień sędziego w tej lidze. Najpierw przypisz go do ligi.';
                header('Location: index.php?page=organizer&league_id=' . $league->id);
                exit;
            }

            $matchDate = $matchDateRaw !== ''
                ? str_replace('T', ' ', $matchDateRaw) . (strlen($matchDateRaw) === 16 ? ':00' : '')
                : null;
            $this->matchRepository->updateDetails(
                $matchId,
                $matchDate,
                $venue !== '' ? $venue : null,
                $refereeId
            );
            $_SESSION['flash_success'] = 'Zaktualizowano termin, miejsce i sędziego spotkania.';

            header('Location: index.php?page=organizer&league_id=' . $league->id);
            exit;
        }

        if ($action === 'delete_match') {
            $matchId = (int) ($_POST['match_id'] ?? 0);
            $match = $matchId > 0 ? $this->matchRepository->findById($matchId) : null;
            $league = $match !== null ? $this->leagueRepository->findById($match->leagueId) : null;

            if (!$this->canManageLeague($currentUser, $league)) {
                $_SESSION['flash_error'] = 'Brak uprawnień do usunięcia tego meczu.';
                header('Location: index.php?page=organizer');
                exit;
            }

            $this->matchRepository->delete($matchId);
            $_SESSION['flash_success'] = 'Usunięto mecz z terminarza.';
            header('Location: index.php?page=organizer&league_id=' . $league->id);
            exit;
        }

        if ($action === 'resolve_dispute') {
            $matchId = (int) ($_POST['match_id'] ?? 0);
            $match = $matchId > 0 ? $this->matchRepository->findById($matchId) : null;
            $league = $match !== null ? $this->leagueRepository->findById($match->leagueId) : null;

            if (!$this->canManageLeague($currentUser, $league)) {
                $_SESSION['flash_error'] = 'Brak uprawnień do rozstrzygnięcia tego sporu.';
                header('Location: index.php?page=organizer');
                exit;
            }

            $this->matchRepository->resolveDispute($matchId);
            $this->matchRepository->recordProtocolEdit(
                $matchId,
                $currentUser->id,
                $currentUser->isAdmin() ? 'admin' : 'organizer',
                false
            );
            $_SESSION['flash_success'] = 'Spór został rozstrzygnięty i protokół zatwierdzono.';
            header('Location: index.php?page=organizer&league_id=' . ($redirectLeagueId > 0 ? $redirectLeagueId : $league->id));
            exit;
        }
    }
}
