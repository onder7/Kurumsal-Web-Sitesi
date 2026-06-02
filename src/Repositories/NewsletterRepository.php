<?php
namespace App\Repositories;

use PDO;

class NewsletterRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function subscribe(string $email): string
    {
        // Already subscribed?
        $stmt = $this->db->prepare("SELECT id, is_active FROM newsletter_subscribers WHERE email = :email");
        $stmt->execute([':email' => $email]);
        $existing = $stmt->fetch();

        if ($existing) {
            if ($existing['is_active']) {
                return 'already';
            }
            // Re-activate
            $this->db->prepare("UPDATE newsletter_subscribers SET is_active = 1, subscribed_at = CURRENT_TIMESTAMP WHERE id = :id")
                     ->execute([':id' => $existing['id']]);
            return 'reactivated';
        }

        $this->db->prepare("INSERT INTO newsletter_subscribers (email) VALUES (:email)")
                 ->execute([':email' => $email]);
        return 'subscribed';
    }

    public function getAll(): array
    {
        return $this->db
            ->query("SELECT * FROM newsletter_subscribers ORDER BY subscribed_at DESC")
            ->fetchAll();
    }

    public function countActive(): int
    {
        return (int) $this->db
            ->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE is_active = 1")
            ->fetchColumn();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM newsletter_subscribers WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function toggle(int $id): void
    {
        $this->db->prepare("UPDATE newsletter_subscribers SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = :id")
                 ->execute([':id' => $id]);
    }

    public function delete(int $id): void
    {
        $this->db->prepare("DELETE FROM newsletter_subscribers WHERE id = :id")
                 ->execute([':id' => $id]);
    }

    public function getActiveEmails(): array
    {
        return $this->db
            ->query("SELECT email FROM newsletter_subscribers WHERE is_active = 1")
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    // --- Campaigns ---

    public function createCampaign(string $subject, string $body): int
    {
        $this->db->prepare(
            "INSERT INTO newsletter_campaigns (subject, body, status) VALUES (:subject, :body, 'draft')"
        )->execute([':subject' => $subject, ':body' => $body]);
        return (int) $this->db->lastInsertId();
    }

    public function updateCampaign(int $id, string $subject, string $body): void
    {
        $this->db->prepare(
            "UPDATE newsletter_campaigns SET subject = :subject, body = :body WHERE id = :id AND status = 'draft'"
        )->execute([':subject' => $subject, ':body' => $body, ':id' => $id]);
    }

    public function getCampaigns(): array
    {
        return $this->db
            ->query("SELECT * FROM newsletter_campaigns ORDER BY created_at DESC")
            ->fetchAll();
    }

    public function getCampaignById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM newsletter_campaigns WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function markSent(int $id, int $sentCount): void
    {
        $this->db->prepare(
            "UPDATE newsletter_campaigns SET status = 'sent', sent_count = :count, sent_at = CURRENT_TIMESTAMP WHERE id = :id"
        )->execute([':count' => $sentCount, ':id' => $id]);
    }

    public function deleteCampaign(int $id): void
    {
        $this->db->prepare("DELETE FROM newsletter_campaigns WHERE id = :id AND status = 'draft'")
                 ->execute([':id' => $id]);
    }
}
