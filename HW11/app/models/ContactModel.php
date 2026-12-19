<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 11 - OOP & MVC Contact Manager | Date: 2026-12-12
 *
 * ContactModel encapsulates all database operations for the contacts table using PDO prepared statements.
 */

namespace App\Models;

class ContactModel extends Model
{
    public const GROUPS = ['Family', 'Friends', 'Work', 'Other', 'General'];

    private const ALLOWED_SORT_COLUMNS = [
        'name'       => 'name',
        'email'      => 'email',
        'phone'      => 'phone',
        'group_name' => 'group_name',
        'created_at' => 'created_at',
    ];

    /**
     * Return allowed sort column keys.
     *
     * @return string[]
     */
    public static function getAllowedSortColumns(): array
    {
        return array_keys(self::ALLOWED_SORT_COLUMNS);
    }

    /**
     * Count total contacts stored in the database.
     */
    public function countAll(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM contacts');
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Retrieve contacts with optional search filtering (name or email) and whitelisted sorting.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(string $search = '', string $sort = 'name', string $dir = 'ASC'): array
    {
        $orderColumn = self::ALLOWED_SORT_COLUMNS[$sort] ?? 'name';
        $direction = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';

        $search = trim($search);

        if ($search !== '') {
            $sql = "SELECT id, name, email, phone, group_name, notes, created_at, updated_at
                    FROM contacts
                    WHERE name LIKE :search OR email LIKE :search_email
                    ORDER BY {$orderColumn} {$direction}, id ASC";

            $stmt = $this->db->prepare($sql);
            $likeValue = '%' . $search . '%';
            $stmt->execute([
                ':search'       => $likeValue,
                ':search_email' => $likeValue,
            ]);
        } else {
            $sql = "SELECT id, name, email, phone, group_name, notes, created_at, updated_at
                    FROM contacts
                    ORDER BY {$orderColumn} {$direction}, id ASC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute();
        }

        return $stmt->fetchAll();
    }

    /**
     * Find a single contact by primary key ID.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, phone, group_name, notes, created_at, updated_at
             FROM contacts
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $contact = $stmt->fetch();

        return $contact !== false ? $contact : null;
    }

    /**
     * Check whether an email address already exists (optionally excluding a specific contact ID).
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare(
                'SELECT id FROM contacts WHERE email = :email AND id != :id LIMIT 1'
            );
            $stmt->execute([
                ':email' => $email,
                ':id'    => $excludeId,
            ]);
        } else {
            $stmt = $this->db->prepare(
                'SELECT id FROM contacts WHERE email = :email LIMIT 1'
            );
            $stmt->execute([':email' => $email]);
        }

        return $stmt->fetch() !== false;
    }

    /**
     * Insert a new contact record and return the newly created ID.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO contacts (name, email, phone, group_name, notes)
             VALUES (:name, :email, :phone, :group_name, :notes)'
        );
        $stmt->execute([
            ':name'       => $data['name'],
            ':email'      => $data['email'],
            ':phone'      => ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
            ':group_name' => $data['group_name'] ?? 'General',
            ':notes'      => ($data['notes'] ?? '') !== '' ? $data['notes'] : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update an existing contact record by ID.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE contacts
             SET name = :name,
                 email = :email,
                 phone = :phone,
                 group_name = :group_name,
                 notes = :notes
             WHERE id = :id'
        );

        return $stmt->execute([
            ':name'       => $data['name'],
            ':email'      => $data['email'],
            ':phone'      => ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
            ':group_name' => $data['group_name'] ?? 'General',
            ':notes'      => ($data['notes'] ?? '') !== '' ? $data['notes'] : null,
            ':id'         => $id,
        ]);
    }

    /**
     * Permanently delete a contact by ID.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM contacts WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
