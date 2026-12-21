<?php

declare(strict_types=1);

class NotificationRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function createInvitation(int $leagueId, int $invitedUserId, int $invitedBy, string $inviteRole): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO league_invitations (league_id, invited_user_id, invited_by, invite_role, status)
             VALUES (:league_id, :invited_user_id, :invited_by, :invite_role, \'pending\')'
        );
        $stmt->execute([
            'league_id' => $leagueId,
            'invited_user_id' => $invitedUserId,
            'invited_by' => $invitedBy,
            'invite_role' => $inviteRole,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function hasPendingInvitation(int $leagueId, int $invitedUserId, string $inviteRole): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1
             FROM league_invitations
             WHERE league_id = :league_id
               AND invited_user_id = :invited_user_id
               AND invite_role = :invite_role
               AND status = \'pending\'
             LIMIT 1'
        );
        $stmt->execute([
            'league_id' => $leagueId,
            'invited_user_id' => $invitedUserId,
            'invite_role' => $inviteRole,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findInvitationById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT li.*,
                    l.name AS league_name,
                    l.organizer_id AS league_organizer_id,
                    iu.full_name AS invited_user_name,
                    iu.email AS invited_user_email,
                    ib.full_name AS inviter_name
             FROM league_invitations li
             INNER JOIN leagues l ON li.league_id = l.id
             INNER JOIN users iu ON li.invited_user_id = iu.id
             INNER JOIN users ib ON li.invited_by = ib.id
             WHERE li.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findPendingInvitationsByLeague(int $leagueId, ?string $inviteRole = null): array
    {
        $sql = 'SELECT li.*,
                       u.full_name AS invited_user_name,
                       u.email AS invited_user_email
                FROM league_invitations li
                INNER JOIN users u ON li.invited_user_id = u.id
                WHERE li.league_id = :league_id
                  AND li.status = \'pending\'';
        $params = ['league_id' => $leagueId];

        if ($inviteRole !== null) {
            $sql .= ' AND li.invite_role = :invite_role';
            $params['invite_role'] = $inviteRole;
        }

        $sql .= ' ORDER BY li.created_at DESC, li.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function updateInvitationStatus(int $invitationId, string $status): void
    {
        $stmt = $this->db->prepare(
            'UPDATE league_invitations
             SET status = :status,
                 responded_at = :responded_at
             WHERE id = :id'
        );
        $stmt->execute([
            'status' => $status,
            'responded_at' => date('Y-m-d H:i:s'),
            'id' => $invitationId,
        ]);
    }

    public function cancelPendingInvitation(int $invitationId, int $leagueId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM league_invitations
             WHERE id = :id AND league_id = :league_id AND status = \'pending\'
             LIMIT 1'
        );
        $stmt->execute([
            'id' => $invitationId,
            'league_id' => $leagueId,
        ]);
        if (!$stmt->fetchColumn()) {
            return false;
        }

        $dismissStmt = $this->db->prepare(
            'UPDATE notifications SET is_dismissed = 1 WHERE invitation_id = :invitation_id'
        );
        $dismissStmt->execute(['invitation_id' => $invitationId]);

        $delStmt = $this->db->prepare('DELETE FROM league_invitations WHERE id = :id');
        $delStmt->execute(['id' => $invitationId]);

        return true;
    }

    public function createNotification(
        int $userId,
        string $type,
        string $title,
        string $message,
        ?int $invitationId = null,
        ?int $leagueId = null
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO notifications (user_id, type, title, message, invitation_id, league_id, is_dismissed)
             VALUES (:user_id, :type, :title, :message, :invitation_id, :league_id, 0)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'invitation_id' => $invitationId,
            'league_id' => $leagueId,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findActiveByUserId(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT n.*,
                    li.status AS invitation_status,
                    li.invite_role AS invite_role,
                    li.invited_by AS invited_by,
                    inv.full_name AS inviter_name,
                    l.name AS league_name
             FROM notifications n
             LEFT JOIN league_invitations li ON n.invitation_id = li.id
             LEFT JOIN leagues l ON n.league_id = l.id
             LEFT JOIN users inv ON li.invited_by = inv.id
             WHERE n.user_id = :user_id
               AND n.is_dismissed = 0
             ORDER BY n.created_at DESC, n.id DESC'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }

    public function countActiveByUserId(int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM notifications
             WHERE user_id = :user_id AND is_dismissed = 0'
        );
        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    public function dismissNotification(int $notificationId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE notifications
             SET is_dismissed = 1
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'id' => $notificationId,
            'user_id' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }
}
