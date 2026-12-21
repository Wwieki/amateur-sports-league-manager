<?php

declare(strict_types=1);

class NotificationController
{
    private NotificationRepository $notificationRepository;
    private LeagueRepository $leagueRepository;
    private LeagueRefereeRepository $leagueRefereeRepository;
    private LeagueCoachRepository $leagueCoachRepository;
    private SubscriptionRepository $subscriptionRepository;
    private AuthService $authService;

    public function __construct(
        NotificationRepository $notificationRepository,
        LeagueRepository $leagueRepository,
        LeagueRefereeRepository $leagueRefereeRepository,
        LeagueCoachRepository $leagueCoachRepository,
        SubscriptionRepository $subscriptionRepository,
        AuthService $authService
    ) {
        $this->notificationRepository = $notificationRepository;
        $this->leagueRepository = $leagueRepository;
        $this->leagueRefereeRepository = $leagueRefereeRepository;
        $this->leagueCoachRepository = $leagueCoachRepository;
        $this->subscriptionRepository = $subscriptionRepository;
        $this->authService = $authService;
    }

    /**
     * @return array<string, mixed>
     */
    public function getNotificationsData(): array
    {
        $currentUser = $this->authService->getCurrentUser();
        if ($currentUser === null) {
            return ['notifications' => []];
        }

        return [
            'notifications' => $this->notificationRepository->findActiveByUserId($currentUser->id),
        ];
    }

    private function getRedirectUrl(): string
    {
        $returnTo = trim((string) ($_POST['return_to'] ?? ''));
        if (
            $returnTo !== ''
            && str_starts_with($returnTo, 'index.php')
            && !str_contains($returnTo, "\n")
            && !str_contains($returnTo, "\r")
            && !str_contains($returnTo, '//')
        ) {
            return $returnTo;
        }

        return 'index.php?page=notifications';
    }

    public function handleNotificationAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $currentUser = $this->authService->getCurrentUser();
        if ($currentUser === null) {
            $_SESSION['flash_error'] = 'Zaloguj się, aby zarządzać powiadomieniami.';
            header('Location: index.php?page=login');
            exit;
        }

        $action = (string) ($_POST['notification_action'] ?? '');
        $redirectUrl = $this->getRedirectUrl();

        if ($action === 'dismiss_notification') {
            $notificationId = (int) ($_POST['notification_id'] ?? 0);
            if ($notificationId > 0) {
                $this->notificationRepository->dismissNotification($notificationId, $currentUser->id);
            }
            header('Location: ' . $redirectUrl);
            exit;
        }

        if ($action === 'accept_invitation' || $action === 'reject_invitation') {
            $invitationId = (int) ($_POST['invitation_id'] ?? 0);
            $invitation = $invitationId > 0 ? $this->notificationRepository->findInvitationById($invitationId) : null;

            if ($invitation === null || (int) $invitation['invited_user_id'] !== $currentUser->id) {
                $_SESSION['flash_error'] = 'Nie znaleziono wybranej prośby o dołączenie.';
                header('Location: ' . $redirectUrl);
                exit;
            }

            if (($invitation['status'] ?? '') !== 'pending') {
                $_SESSION['flash_error'] = 'Ta prośba o dołączenie została już rozpatrzona.';
                header('Location: ' . $redirectUrl);
                exit;
            }

            $leagueId = (int) $invitation['league_id'];
            $league = $this->leagueRepository->findById($leagueId);
            if ($league === null) {
                $_SESSION['flash_error'] = 'Liga powiązana z tym zaproszeniem już nie istnieje.';
                header('Location: ' . $redirectUrl);
                exit;
            }

            $inviteRole = (string) $invitation['invite_role'];
            $inviterId = (int) $invitation['invited_by'];
            $roleNamePl = $inviteRole === 'referee' ? 'sędziego' : 'trenera';

            if ($action === 'accept_invitation') {
                if ($inviteRole === 'referee') {
                    $orgSub = $this->subscriptionRepository->findActiveByUserId($league->organizerId);
                    $currentRefCount = $this->leagueRefereeRepository->countByLeagueId($league->id);
                    if ($orgSub !== null && $currentRefCount >= $orgSub->maxRefereesPerLeague) {
                        $_SESSION['flash_error'] = 'Nie można zaakceptować zaproszenia - osiągnięto limit sędziów w tej lidze.';
                        header('Location: ' . $redirectUrl);
                        exit;
                    }

                    $this->leagueRefereeRepository->assign($league->id, $currentUser->id, $inviterId);
                } elseif ($inviteRole === 'coach') {
                    if (!$currentUser->isAdmin()) {
                        $isRef = $this->leagueRefereeRepository->isRefereeInAnyLeague($currentUser->id);
                        $isOrg = $this->leagueRepository->countByOrganizerId($currentUser->id) > 0
                            || $this->subscriptionRepository->findActiveByUserId($currentUser->id) !== null;
                        if ($isRef || $isOrg) {
                            $_SESSION['flash_error'] = 'Sędziowie oraz organizatorzy nie mogą pełnić roli trenera.';
                            header('Location: ' . $redirectUrl);
                            exit;
                        }
                    }

                    $this->leagueCoachRepository->assign($league->id, $currentUser->id, $inviterId);
                }

                $this->notificationRepository->updateInvitationStatus($invitationId, 'accepted');
                $this->notificationRepository->createNotification(
                    $inviterId,
                    'invitation_accepted',
                    'Zaproszenie ' . $roleNamePl . ' zaakceptowane',
                    $currentUser->getFullName() . ' (' . $currentUser->email . ') zaakceptował prośbę o dołączenie jako '
                    . ($inviteRole === 'referee' ? 'sędzia' : 'trener')
                    . ' w lidze "' . $league->name . '".',
                    $invitationId,
                    $league->id
                );

                $_SESSION['flash_success'] = 'Zaakceptowano prośbę o dołączenie do ligi "' . $league->name . '" jako '
                    . ($inviteRole === 'referee' ? 'sędzia' : 'trener') . '.';
            } else {
                $this->notificationRepository->updateInvitationStatus($invitationId, 'rejected');
                $this->notificationRepository->createNotification(
                    $inviterId,
                    'invitation_rejected',
                    'Zaproszenie ' . $roleNamePl . ' odrzucone',
                    $currentUser->getFullName() . ' (' . $currentUser->email . ') odrzucił prośbę o dołączenie jako '
                    . ($inviteRole === 'referee' ? 'sędzia' : 'trener')
                    . ' w lidze "' . $league->name . '".',
                    $invitationId,
                    $league->id
                );

                $_SESSION['flash_success'] = 'Odrzucono prośbę o dołączenie do ligi "' . $league->name . '".';
            }

            header('Location: ' . $redirectUrl);
            exit;
        }
    }
}
