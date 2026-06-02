<?php
namespace App\Repositories;

use PDO;

class TestimonialRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        return $this->db
            ->query("SELECT * FROM testimonials ORDER BY sort_order ASC, id ASC")
            ->fetchAll();
    }

    public function getActive(): array
    {
        return $this->db
            ->query("SELECT * FROM testimonials WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")
            ->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM testimonials WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $name, string $title, string $quote, ?string $avatarUrl, int $sortOrder, int $isActive): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO testimonials (name, title, quote, avatar_url, sort_order, is_active)
             VALUES (:name, :title, :quote, :avatar_url, :sort_order, :is_active)"
        );
        $stmt->execute([
            ':name'       => $name,
            ':title'      => $title,
            ':quote'      => $quote,
            ':avatar_url' => $avatarUrl,
            ':sort_order' => $sortOrder,
            ':is_active'  => $isActive,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name, string $title, string $quote, ?string $avatarUrl, int $sortOrder, int $isActive): void
    {
        $stmt = $this->db->prepare(
            "UPDATE testimonials
             SET name = :name, title = :title, quote = :quote,
                 avatar_url = COALESCE(:avatar_url, avatar_url),
                 sort_order = :sort_order, is_active = :is_active
             WHERE id = :id"
        );
        $stmt->execute([
            ':name'       => $name,
            ':title'      => $title,
            ':quote'      => $quote,
            ':avatar_url' => $avatarUrl,
            ':sort_order' => $sortOrder,
            ':is_active'  => $isActive,
            ':id'         => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare("DELETE FROM testimonials WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }
}
