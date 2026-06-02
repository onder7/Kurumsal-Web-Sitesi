<?php
namespace App\Repositories;

use PDO;

class ContactRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function save(array $data): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO contact_messages (full_name, email, phone, subject, message, is_read, created_at) 
            VALUES (:full_name, :email, :phone, :subject, :message, 0, CURRENT_TIMESTAMP)
        ");
        return $stmt->execute([
            ':full_name' => $data['full_name'],
            ':email' => $data['email'],
            ':phone' => $data['phone'] ?: null,
            ':subject' => $data['subject'],
            ':message' => $data['message']
        ]);
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
        return $stmt->fetchAll();
    }

    public function getUnreadCount(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0");
        return (int)$stmt->fetchColumn();
    }

    public function markAsRead(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM contact_messages WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
