<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 13 - Authentication System | Date: 2026-12-13
 *
 * UserModel handles all PDO prepared-statement queries for the users table.
 */

namespace App\Models;

use PDO;

class UserModel extends Model
{
    /**
     * Insert a new user account with a hashed password and return its generated ID.
     */
    public function create(string $username, string $email, string $hashedPassword): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password)
             VALUES (:username, :email, :password)'
        );
        $stmt->execute([
            ':username' => $username,
            ':email'    => $email,
            ':password' => $hashedPassword,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Find a user record by primary key ID.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, username, email, password, remember_token, created_at
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $user = $stmt->fetch();

        return $user !== false ? $user : null;
    }

    /**
     * Find a user by either username or email address.
     *
     * @return array<string, mixed>|null
     */
    public function findByUsernameOrEmail(string $identifier): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, username, email, password, remember_token, created_at
             FROM users
             WHERE username = :username OR email = :email
             LIMIT 1'
        );
        $stmt->execute([
            ':username' => $identifier,
            ':email'    => $identifier,
        ]);
        $user = $stmt->fetch();

        return $user !== false ? $user : null;
    }

    /**
     * Check whether a username is already registered.
     */
    public function usernameExists(string $username): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM users WHERE LOWER(username) = LOWER(:username) LIMIT 1'
        );
        $stmt->execute([':username' => $username]);

        return $stmt->fetch() !== false;
    }

    /**
     * Check whether an email address is already registered (optionally excluding a user ID).
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare(
                'SELECT id FROM users WHERE LOWER(email) = LOWER(:email) AND id != :id LIMIT 1'
            );
            $stmt->bindValue(':email', $email, PDO::PARAM_STR);
            $stmt->bindValue(':id', $excludeId, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = $this->db->prepare(
                'SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1'
            );
            $stmt->bindValue(':email', $email, PDO::PARAM_STR);
            $stmt->execute();
        }

        return $stmt->fetch() !== false;
    }

    /**
     * Update a user's email address.
     */
    public function updateEmail(int $id, string $email): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET email = :email WHERE id = :id'
        );
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Update a user's hashed password.
     */
    public function updatePassword(int $id, string $hashedPassword): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET password = :password WHERE id = :id'
        );
        $stmt->bindValue(':password', $hashedPassword, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Store a SHA-256 hashed remember-me token for persistent login.
     */
    public function updateRememberToken(int $id, string $hashedToken): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET remember_token = :remember_token WHERE id = :id'
        );
        $stmt->bindValue(':remember_token', $hashedToken, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Look up a user by their SHA-256 hashed remember-me token.
     *
     * @return array<string, mixed>|null
     */
    public function findByRememberToken(string $hashedToken): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, username, email, password, remember_token, created_at
             FROM users
             WHERE remember_token = :remember_token
             LIMIT 1'
        );
        $stmt->execute([':remember_token' => $hashedToken]);
        $user = $stmt->fetch();

        return $user !== false ? $user : null;
    }

    /**
     * Clear the remember-me token in the database upon logout.
     */
    public function clearRememberToken(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET remember_token = NULL WHERE id = :id'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }
}
