<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 12 - Product Management System | Date: 2026-12-13
 *
 * ProductModel encapsulates all PDO prepared-statement queries for products,
 * including search, category filtering, COUNT(*), and LIMIT/OFFSET pagination.
 */

namespace App\Models;

use PDO;

class ProductModel extends Model
{
    /**
     * Count products matching the optional search query and category filter.
     */
    public function countFiltered(string $search = '', ?int $categoryId = null, bool $uncategorizedOnly = false): int
    {
        $conditions = [];
        $search = trim($search);

        if ($search !== '') {
            $conditions[] = 'p.name LIKE :search';
        }
        if ($uncategorizedOnly) {
            $conditions[] = 'p.category_id IS NULL';
        } elseif ($categoryId !== null && $categoryId > 0) {
            $conditions[] = 'p.category_id = :category_id';
        }

        $sql = 'SELECT COUNT(*) FROM products p';
        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $stmt = $this->db->prepare($sql);
        if ($search !== '') {
            $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
        }
        if (!$uncategorizedOnly && $categoryId !== null && $categoryId > 0) {
            $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Fetch a paginated slice of products with joined category names.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPaginated(
        string $search = '',
        ?int $categoryId = null,
        bool $uncategorizedOnly = false,
        int $limit = 10,
        int $offset = 0
    ): array {
        $conditions = [];
        $search = trim($search);

        if ($search !== '') {
            $conditions[] = 'p.name LIKE :search';
        }
        if ($uncategorizedOnly) {
            $conditions[] = 'p.category_id IS NULL';
        } elseif ($categoryId !== null && $categoryId > 0) {
            $conditions[] = 'p.category_id = :category_id';
        }

        $sql = 'SELECT p.id, p.name, p.description, p.price, p.category_id, p.image,
                       p.created_at, p.updated_at,
                       c.name AS category_name
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id';

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY p.created_at DESC, p.id DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);

        if ($search !== '') {
            $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
        }
        if (!$uncategorizedOnly && $categoryId !== null && $categoryId > 0) {
            $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Find a single product by ID, including its joined category name.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id, p.name, p.description, p.price, p.category_id, p.image,
                    p.created_at, p.updated_at,
                    c.name AS category_name
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id
             LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * Insert a new product and return its generated ID.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO products (name, description, price, category_id, image)
             VALUES (:name, :description, :price, :category_id, :image)'
        );

        $stmt->bindValue(':name', $data['name'], PDO::PARAM_STR);
        $stmt->bindValue(
            ':description',
            ($data['description'] ?? '') !== '' ? $data['description'] : null,
            ($data['description'] ?? '') !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL
        );
        $stmt->bindValue(':price', $data['price'], PDO::PARAM_STR);
        if (isset($data['category_id']) && $data['category_id'] !== null) {
            $stmt->bindValue(':category_id', (int) $data['category_id'], PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':category_id', null, PDO::PARAM_NULL);
        }
        if (!empty($data['image'])) {
            $stmt->bindValue(':image', $data['image'], PDO::PARAM_STR);
        } else {
            $stmt->bindValue(':image', null, PDO::PARAM_NULL);
        }

        $stmt->execute();

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update an existing product by ID.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE products
             SET name = :name,
                 description = :description,
                 price = :price,
                 category_id = :category_id,
                 image = :image
             WHERE id = :id'
        );

        $stmt->bindValue(':name', $data['name'], PDO::PARAM_STR);
        $stmt->bindValue(
            ':description',
            ($data['description'] ?? '') !== '' ? $data['description'] : null,
            ($data['description'] ?? '') !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL
        );
        $stmt->bindValue(':price', $data['price'], PDO::PARAM_STR);
        if (isset($data['category_id']) && $data['category_id'] !== null) {
            $stmt->bindValue(':category_id', (int) $data['category_id'], PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':category_id', null, PDO::PARAM_NULL);
        }
        if (!empty($data['image'])) {
            $stmt->bindValue(':image', $data['image'], PDO::PARAM_STR);
        } else {
            $stmt->bindValue(':image', null, PDO::PARAM_NULL);
        }
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Permanently delete a product by ID.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM products WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}
