<?php
namespace App\Repositories;

use PDO;

class BlogRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getPaginated(int $page, int $perPage = 6): array
    {
        $offset = ($page - 1) * $perPage;
        
        $countStmt = $this->db->query("SELECT COUNT(*) FROM blog_posts WHERE is_active = 1");
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT * FROM blog_posts 
            WHERE is_active = 1 
            ORDER BY created_at DESC 
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll();

        return [
            'items' => $items,
            'total' => $total,
            'current_page' => $page,
            'per_page' => $perPage,
            'last_page' => max(1, ceil($total / $perPage))
        ];
    }

    public function getRecent(int $limit = 3): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM blog_posts 
            WHERE is_active = 1 
            ORDER BY created_at DESC 
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM blog_posts ORDER BY id DESC");
        return $stmt->fetchAll();
    }

    public function getBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM blog_posts WHERE slug = :slug AND is_active = 1");
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM blog_posts WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function incrementViews(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE blog_posts SET view_count = view_count + 1 WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO blog_posts (title, slug, summary, content, image_url, view_count, is_active, created_at) 
            VALUES (:title, :slug, :summary, :content, :image_url, 0, :is_active, CURRENT_TIMESTAMP)
        ");
        return $stmt->execute([
            ':title' => $data['title'],
            ':slug' => $data['slug'],
            ':summary' => $data['summary'],
            ':content' => $data['content'],
            ':image_url' => $data['image_url'] ?: 'assets/img/01_7.jpg',
            ':is_active' => $data['is_active'] ? 1 : 0
        ]);
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE blog_posts 
            SET title = :title, slug = :slug, summary = :summary, 
                content = :content, image_url = :image_url, is_active = :is_active 
            WHERE id = :id
        ");
        return $stmt->execute([
            ':title' => $data['title'],
            ':slug' => $data['slug'],
            ':summary' => $data['summary'],
            ':content' => $data['content'],
            ':image_url' => $data['image_url'] ?: 'assets/img/01_7.jpg',
            ':is_active' => $data['is_active'] ? 1 : 0,
            ':id' => $id
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM blog_posts WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
