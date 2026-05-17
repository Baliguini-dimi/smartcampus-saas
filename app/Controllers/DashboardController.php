<?php

namespace App\Controllers;

use App\Models\TenantModel;

class DashboardController extends Controller
{
    public function index(): void
    {
        $role     = auth_role();
        $tenantId = tenant_id();
        $userId   = auth_id();
        $db       = \App\Models\Database::getInstance();

        // ── Stats communes ────────────────────────────────────────────────────
        $stats = [];

        if (has_any_role(['admin', 'super_admin'])) {
            $stats['students']   = (int) $db->query("SELECT COUNT(*) FROM students WHERE tenant_id = $tenantId")->fetchColumn();
            $stats['professors'] = (int) $db->query("SELECT COUNT(*) FROM professors WHERE tenant_id = $tenantId")->fetchColumn();
            $stats['courses']    = (int) $db->query("SELECT COUNT(*) FROM courses WHERE tenant_id = $tenantId")->fetchColumn();
            $stats['avg_grade']  = round((float) $db->query(
                "SELECT AVG(average_score) FROM grades WHERE tenant_id = $tenantId AND average_score IS NOT NULL"
            )->fetchColumn(), 2);
        }

        if (has_role('professor')) {
            $prof = $db->prepare(
                "SELECT id FROM professors WHERE user_id = ? AND tenant_id = ?"
            );
            $prof->execute([$userId, $tenantId]);
            $profData = $prof->fetch(\PDO::FETCH_ASSOC);
            $profId   = $profData['id'] ?? 0;

            $stats['my_courses']  = (int) $db->query("SELECT COUNT(*) FROM courses WHERE professor_id = $profId AND tenant_id = $tenantId")->fetchColumn();
            $stats['my_students'] = (int) $db->query(
                "SELECT COUNT(DISTINCT e.student_id) FROM enrollments e
                 JOIN courses c ON e.course_id = c.id
                 WHERE c.professor_id = $profId AND c.tenant_id = $tenantId"
            )->fetchColumn();
            $stats['pending_grades'] = (int) $db->query(
                "SELECT COUNT(*) FROM enrollments e
                 JOIN courses c ON e.course_id = c.id
                 LEFT JOIN grades g ON g.enrollment_id = e.id
                 WHERE c.professor_id = $profId AND g.id IS NULL"
            )->fetchColumn();
        }

        if (has_role('student')) {
            $stu = $db->prepare("SELECT id, gpa FROM students WHERE user_id = ? AND tenant_id = ?");
            $stu->execute([$userId, $tenantId]);
            $stuData = $stu->fetch(\PDO::FETCH_ASSOC);
            $stuId   = $stuData['id'] ?? 0;

            $stats['my_courses']  = (int) $db->query("SELECT COUNT(*) FROM enrollments WHERE student_id = $stuId")->fetchColumn();
            $stats['my_grades']   = (int) $db->query("SELECT COUNT(*) FROM grades WHERE student_id = $stuId AND average_score IS NOT NULL")->fetchColumn();
            $stats['my_avg']      = round((float) $db->query("SELECT AVG(average_score) FROM grades WHERE student_id = $stuId")->fetchColumn(), 2);
            $stats['gpa']         = $stuData['gpa'] ?? 0;
        }

        // ── Messages non lus ─────────────────────────────────────────────────
        $unreadMessages = (int) $db->prepare(
            "SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND tenant_id = ? AND is_read = 0"
        )->execute([$userId, $tenantId]) ? $db->query(
            "SELECT COUNT(*) FROM messages WHERE recipient_id = $userId AND tenant_id = $tenantId AND is_read = 0"
        )->fetchColumn() : 0;

        // ── Annonces récentes ─────────────────────────────────────────────────
        $announcements = $db->prepare(
            "SELECT a.*, u.first_name, u.last_name
             FROM announcements a
             JOIN users u ON a.author_id = u.id
             WHERE a.tenant_id = ? AND a.is_published = 1
               AND (a.expires_at IS NULL OR a.expires_at > NOW())
             ORDER BY a.priority DESC, a.created_at DESC
             LIMIT 4"
        );
        $announcements->execute([$tenantId]);
        $announcements = $announcements->fetchAll(\PDO::FETCH_ASSOC);

        // ── Graphique : répartition des notes ────────────────────────────────
        $dist = $db->query(
            "SELECT
               SUM(CASE WHEN average_score >= 16 THEN 1 ELSE 0 END) as tres_bien,
               SUM(CASE WHEN average_score >= 14 AND average_score < 16 THEN 1 ELSE 0 END) as bien,
               SUM(CASE WHEN average_score >= 12 AND average_score < 14 THEN 1 ELSE 0 END) as assez_bien,
               SUM(CASE WHEN average_score >= 10 AND average_score < 12 THEN 1 ELSE 0 END) as passable,
               SUM(CASE WHEN average_score < 10 THEN 1 ELSE 0 END) as insuff
             FROM grades WHERE tenant_id = $tenantId AND average_score IS NOT NULL"
        )->fetch(\PDO::FETCH_ASSOC);

        // ── XP & Gamification de l'utilisateur connecté ──────────────────────
        $userXP    = auth()['xp_points'] ?? 0;
        $userLevel = auth()['level']     ?? 1;
        $xpForNext = $userLevel * 500;
        $xpPct     = min(100, round(($userXP % 500) / 5));

        // ── Activité récente ─────────────────────────────────────────────────
        $recentActivity = $db->prepare(
            "SELECT action, description, created_at FROM activity_logs
             WHERE user_id = ? ORDER BY created_at DESC LIMIT 5"
        );
        $recentActivity->execute([$userId]);
        $recentActivity = $recentActivity->fetchAll(\PDO::FETCH_ASSOC);

        $this->view('dashboard/index', compact(
            'stats', 'unreadMessages', 'announcements',
            'dist', 'userXP', 'userLevel', 'xpForNext', 'xpPct',
            'recentActivity', 'role', 'tenantId'
        ));
    }

    // ── API : stats polling ───────────────────────────────────────────────────
    public function stats(): void
    {
        $userId   = auth_id();
        $tenantId = tenant_id();
        $db       = \App\Models\Database::getInstance();

        $unreadMessages = (int) $db->query(
            "SELECT COUNT(*) FROM messages WHERE recipient_id = $userId AND tenant_id = $tenantId AND is_read = 0"
        )->fetchColumn();

        $unreadNotifs = (int) $db->query(
            "SELECT COUNT(*) FROM notifications WHERE user_id = $userId AND tenant_id = $tenantId AND is_read = 0"
        )->fetchColumn();

        $this->json([
            'unread_messages'     => $unreadMessages,
            'unread_count'        => $unreadNotifs,
        ]);
    }

    // ── API : notifications ───────────────────────────────────────────────────
    public function notifications(): void
    {
        $userId   = auth_id();
        $tenantId = tenant_id();
        $db       = \App\Models\Database::getInstance();

        $notifs = $db->prepare(
            "SELECT * FROM notifications WHERE user_id = ? AND tenant_id = ?
             ORDER BY created_at DESC LIMIT 10"
        );
        $notifs->execute([$userId, $tenantId]);

        $unread = (int) $db->query(
            "SELECT COUNT(*) FROM messages WHERE recipient_id = $userId AND tenant_id = $tenantId AND is_read = 0"
        )->fetchColumn();

        $this->json([
            'notifications'   => $notifs->fetchAll(\PDO::FETCH_ASSOC),
            'unread_count'    => $unread,
            'unread_messages' => $unread,
        ]);
    }

    public function readNotification(int $id): void
    {
        $db = \App\Models\Database::getInstance();
        $db->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ?")
           ->execute([$id, auth_id()]);
        $this->json(['success' => true]);
    }
}
