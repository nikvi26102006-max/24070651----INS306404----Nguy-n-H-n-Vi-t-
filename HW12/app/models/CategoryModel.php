<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 12 - Product Management System | Date: 2026-12-13
 *
 * CategoryModel handles all PDO prepared-statement queries for the categories table.
 */

namespace App\Models;

class CategoryModel extends Model
{
    /**
     * Fetch all categories along with the number of products in each category.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllWithProductCount(): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id, c.name, c.description, c.created_at, COUNT(p.id) AS product_count
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id
             GROUP BY c.id, c.name, c.description, c.created_at
             ORDER BY c.name ASC'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Fetch all categories sorted alphabetically for dropdown menus.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, description, created_at
             FROM categories
             ORDER BY name ASC'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Find a single category by its ID.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, description, created_at
             FROM categories
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * Check whether a category with the same name already exists.
     */
    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare(
                'SELECT id FROM categories WHERE LOWER(name) = LOWER(:name) AND id != :id LIMIT 1'
            );
            $stmt->execute([
                ':name' => $name,
                ':id'   => $excludeId,
            ]);
        } else {
            $stmt = $this->db->prepare(
                'SELECT id FROM categories WHERE LOWER(name) = LOWER(:name) LIMIT 1'
            );
            $stmt->execute([':name' => $name]);
        }

        return $stmt->fetch() !== false;
    }

    /**
     * Insert a new category and return its generated ID.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO categories (name, description)
             VALUES (:name, :description)'
        );
        $stmt->execute([
            ':name'        => $data['name'],
            ':description' => ($data['description'] ?? '') !== '' ? $data['description'] : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update an existing category by ID.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE categories
             SET name = :name,
                 description = :description
             WHERE id = :id'
        );

        return $stmt->execute([
            ':name'        => $data['name'],
            ':description' => ($data['description'] ?? '') !== '' ? $data['description'] : null,
            ':id'          => $id,
        ]);
    }

    /**
     * Delete a category by ID. Related products automatically receive category_id = NULL
     * via the foreign key ON DELETE SET NULL constraint.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
