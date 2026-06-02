<?php
namespace App\Repositories;

use PDO;

class ProductRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAllActive(): array
    {
        $stmt = $this->db->query("SELECT * FROM products WHERE is_active = 1 ORDER BY brand ASC, name ASC");
        return $stmt->fetchAll();
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM products ORDER BY id DESC");
        return $stmt->fetchAll();
    }

    public function getBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE slug = :slug AND is_active = 1");
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getRelated(int $excludeId, ?string $brand): array
    {
        if ($brand) {
            $stmt = $this->db->prepare(
                "SELECT * FROM products WHERE is_active = 1 AND id != :id AND brand = :brand ORDER BY name ASC LIMIT 6"
            );
            $stmt->execute([':id' => $excludeId, ':brand' => $brand]);
            $rows = $stmt->fetchAll();
            if ($rows) return $rows;
        }
        $stmt = $this->db->prepare(
            "SELECT * FROM products WHERE is_active = 1 AND id != :id ORDER BY brand ASC, name ASC LIMIT 6"
        );
        $stmt->execute([':id' => $excludeId]);
        return $stmt->fetchAll();
    }

    public function getBrands(): array
    {
        $stmt = $this->db->query("SELECT DISTINCT brand FROM products WHERE is_active = 1 AND brand IS NOT NULL AND brand != '' ORDER BY brand ASC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO products (name, slug, brand, short_description, long_description, product_url, image_url, is_active) 
            VALUES (:name, :slug, :brand, :short_description, :long_description, :product_url, :image_url, :is_active)
        ");
        return $stmt->execute([
            ':name' => $data['name'],
            ':slug' => $data['slug'],
            ':brand' => $data['brand'],
            ':short_description' => $data['short_description'],
            ':long_description' => $data['long_description'],
            ':product_url' => $data['product_url'],
            ':image_url' => $data['image_url'] ?: 'assets/img/01.jpg',
            ':is_active' => $data['is_active'] ? 1 : 0
        ]);
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE products
            SET name = :name, slug = :slug, brand = :brand,
                short_description = :short_description, long_description = :long_description,
                product_url = :product_url,
                image_url = COALESCE(:image_url, image_url),
                is_active = :is_active
            WHERE id = :id
        ");
        return $stmt->execute([
            ':name' => $data['name'],
            ':slug' => $data['slug'],
            ':brand' => $data['brand'],
            ':short_description' => $data['short_description'],
            ':long_description' => $data['long_description'],
            ':product_url' => $data['product_url'],
            ':image_url' => $data['image_url'] ?: null,
            ':is_active' => $data['is_active'] ? 1 : 0,
            ':id' => $id
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM products WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
