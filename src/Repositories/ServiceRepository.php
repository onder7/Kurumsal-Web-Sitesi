<?php
namespace App\Repositories;

use PDO;

class ServiceRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getFeatured(): array
    {
        $stmt = $this->db->query("
            SELECT s.*, c.name as category_name 
            FROM services s 
            LEFT JOIN service_categories c ON s.category_id = c.id 
            WHERE s.is_featured = 1 AND s.is_active = 1 
            ORDER BY s.id DESC
        ");
        return $stmt->fetchAll();
    }

    public function getAllActive(): array
    {
        $stmt = $this->db->query("
            SELECT s.*, c.name as category_name 
            FROM services s 
            LEFT JOIN service_categories c ON s.category_id = c.id 
            WHERE s.is_active = 1 
            ORDER BY c.id ASC, s.title ASC
        ");
        return $stmt->fetchAll();
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("
            SELECT s.*, c.name as category_name 
            FROM services s 
            LEFT JOIN service_categories c ON s.category_id = c.id 
            ORDER BY s.id DESC
        ");
        return $stmt->fetchAll();
    }

    public function getBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare("
            SELECT s.*, c.name as category_name, c.slug as category_slug 
            FROM services s 
            LEFT JOIN service_categories c ON s.category_id = c.id 
            WHERE s.slug = :slug AND s.is_active = 1
        ");
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM services WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getCategories(): array
    {
        $stmt = $this->db->query("SELECT *, (SELECT COUNT(*) FROM services WHERE category_id = service_categories.id) as service_count FROM service_categories ORDER BY id ASC");
        return $stmt->fetchAll();
    }

    public function getCategoryById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM service_categories WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createCategory(string $name, string $slug, string $description): bool
    {
        $stmt = $this->db->prepare("INSERT INTO service_categories (name, slug, description) VALUES (:name, :slug, :description)");
        return $stmt->execute([':name' => $name, ':slug' => $slug, ':description' => $description]);
    }

    public function updateCategory(int $id, string $name, string $slug, string $description): bool
    {
        $stmt = $this->db->prepare("UPDATE service_categories SET name = :name, slug = :slug, description = :description WHERE id = :id");
        return $stmt->execute([':name' => $name, ':slug' => $slug, ':description' => $description, ':id' => $id]);
    }

    public function deleteCategory(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM service_categories WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO services (category_id, title, slug, brief_description, content, image_url, is_featured, is_active) 
            VALUES (:category_id, :title, :slug, :brief_description, :content, :image_url, :is_featured, :is_active)
        ");
        return $stmt->execute([
            ':category_id' => $data['category_id'] ?: null,
            ':title' => $data['title'],
            ':slug' => $data['slug'],
            ':brief_description' => $data['brief_description'],
            ':content' => $data['content'],
            ':image_url' => $data['image_url'] ?: 'assets/img/secure.svg',
            ':is_featured' => $data['is_featured'] ? 1 : 0,
            ':is_active' => $data['is_active'] ? 1 : 0
        ]);
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE services 
            SET category_id = :category_id, title = :title, slug = :slug, 
                brief_description = :brief_description, content = :content, 
                image_url = :image_url, is_featured = :is_featured, is_active = :is_active 
            WHERE id = :id
        ");
        return $stmt->execute([
            ':category_id' => $data['category_id'] ?: null,
            ':title' => $data['title'],
            ':slug' => $data['slug'],
            ':brief_description' => $data['brief_description'],
            ':content' => $data['content'],
            ':image_url' => $data['image_url'] ?: 'assets/img/secure.svg',
            ':is_featured' => $data['is_featured'] ? 1 : 0,
            ':is_active' => $data['is_active'] ? 1 : 0,
            ':id' => $id
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM services WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
