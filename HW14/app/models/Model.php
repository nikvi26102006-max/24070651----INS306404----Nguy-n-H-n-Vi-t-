<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 12 - Product Management System | Date: 2026-12-13
 *
 * Abstract base Model exposing a protected PDO connection via the Database Singleton.
 */

namespace App\Models;

use App\Core\Database;
use PDO;

abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }
}
