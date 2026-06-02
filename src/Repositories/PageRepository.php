<?php
namespace App\Repositories;

use PDO;

class PageRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM pages WHERE slug = :slug AND is_active = 1");
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM pages ORDER BY title ASC");
        return $stmt->fetchAll();
    }

    public function update(int $id, string $title, string $content, int $isActive, ?string $image1 = null, ?string $image2 = null): bool
    {
        $params = [
            ':title'     => $title,
            ':content'   => $content,
            ':is_active' => $isActive,
            ':id'        => $id,
        ];

        $imgSql = '';
        if ($image1 !== null) {
            $imgSql .= ', image_1 = :image_1';
            $params[':image_1'] = $image1;
        }
        if ($image2 !== null) {
            $imgSql .= ', image_2 = :image_2';
            $params[':image_2'] = $image2;
        }

        $stmt = $this->db->prepare("UPDATE pages SET title = :title, content = :content, is_active = :is_active{$imgSql}, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
        return $stmt->execute($params);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM pages WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
