<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 14 - Security Audit & Hardening | Date: 2026-12-14
 *
 * File-based per-IP login rate limiter (max 5 failed attempts in 15 minutes -> 15-minute lockout).
 */

namespace App\Core;

class RateLimiter
{
    public const MAX_ATTEMPTS = 5;
    public const WINDOW_SECONDS = 900;   // 15 minutes
    public const LOCKOUT_SECONDS = 900;  // 15 minutes

    private string $storageDir;

    public function __construct(?string $storageDir = null)
    {
        $this->storageDir = $storageDir ?? (dirname(__DIR__, 2) . '/storage/ratelimit');
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0755, true);
        }
    }

    /**
     * Resolve client IP address from REMOTE_ADDR (avoids spoofable proxy headers).
     */
    public static function getClientIp(): string
    {
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
        return $ip !== '' ? $ip : '127.0.0.1';
    }

    /**
     * Check whether the given client IP is currently locked out.
     */
    public function isLockedOut(string $ip): bool
    {
        $this->cleanupExpiredFiles();
        $data = $this->readState($ip);
        $now = time();

        return $data['locked_until'] > $now;
    }

    /**
     * Return the remaining lockout duration in whole minutes (rounded up, minimum 1 when locked).
     */
    public function getRemainingLockoutMinutes(string $ip): int
    {
        $data = $this->readState($ip);
        $remainingSeconds = $data['locked_until'] - time();

        if ($remainingSeconds <= 0) {
            return 0;
        }

        return max(1, (int) ceil($remainingSeconds / 60));
    }

    /**
     * Record a failed login attempt for the IP and engage a 15-minute lockout upon reaching 5 failures.
     *
     * @return array{locked: bool, attempts: int, remaining_minutes: int}
     */
    public function recordFailedAttempt(string $ip): array
    {
        $now = time();
        $data = $this->readState($ip);

        // If already locked, keep current lockout window intact
        if ($data['locked_until'] > $now) {
            return [
                'locked'            => true,
                'attempts'          => count($data['attempts']),
                'remaining_minutes' => max(1, (int) ceil(($data['locked_until'] - $now) / 60)),
            ];
        }

        // Retain only attempts within the active 15-minute window
        $cutoff = $now - self::WINDOW_SECONDS;
        $attempts = array_values(array_filter(
            $data['attempts'],
            static fn(int $ts): bool => $ts > $cutoff
        ));
        $attempts[] = $now;

        $lockedUntil = 0;
        if (count($attempts) >= self::MAX_ATTEMPTS) {
            $lockedUntil = $now + self::LOCKOUT_SECONDS;
        }

        $this->writeState($ip, [
            'attempts'     => $attempts,
            'locked_until' => $lockedUntil,
        ]);

        return [
            'locked'            => $lockedUntil > $now,
            'attempts'          => count($attempts),
            'remaining_minutes' => $lockedUntil > $now ? max(1, (int) ceil(($lockedUntil - $now) / 60)) : 0,
        ];
    }

    /**
     * Clear the rate-limit state for an IP after a successful login.
     */
    public function clear(string $ip): void
    {
        $path = $this->filePathForIp($ip);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Build a safe hashed JSON path per IP (prevents path traversal and handles IPv6 colons on Windows).
     */
    public function filePathForIp(string $ip): string
    {
        return $this->storageDir . '/' . hash('sha256', $ip) . '.json';
    }

    /**
     * Read and prune expired entries from the IP's JSON state file.
     *
     * @return array{attempts: int[], locked_until: int}
     */
    private function readState(string $ip): array
    {
        $path = $this->filePathForIp($ip);
        if (!is_file($path)) {
            return ['attempts' => [], 'locked_until' => 0];
        }

        $raw = @file_get_contents($path);
        if ($raw === false) {
            return ['attempts' => [], 'locked_until' => 0];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            @unlink($path);
            return ['attempts' => [], 'locked_until' => 0];
        }

        $now = time();
        $cutoff = $now - self::WINDOW_SECONDS;

        $lockedUntil = isset($decoded['locked_until']) ? (int) $decoded['locked_until'] : 0;
        if ($lockedUntil <= $now) {
            $lockedUntil = 0;
        }

        $rawAttempts = is_array($decoded['attempts'] ?? null) ? $decoded['attempts'] : [];
        $attempts = [];
        foreach ($rawAttempts as $ts) {
            $intTs = (int) $ts;
            if ($intTs > $cutoff) {
                $attempts[] = $intTs;
            }
        }

        // Remove stale file when lockout and all attempt timestamps have expired
        if ($lockedUntil === 0 && empty($attempts)) {
            @unlink($path);
            return ['attempts' => [], 'locked_until' => 0];
        }

        return [
            'attempts'     => $attempts,
            'locked_until' => $lockedUntil,
        ];
    }

    /**
     * Persist rate-limit JSON atomically using LOCK_EX.
     *
     * @param array{attempts: int[], locked_until: int} $state
     */
    private function writeState(string $ip, array $state): void
    {
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0755, true);
        }

        $path = $this->filePathForIp($ip);
        @file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT), LOCK_EX);
    }

    /**
     * Opportunistically clean up expired rate-limit JSON files in storage/ratelimit/.
     */
    private function cleanupExpiredFiles(): void
    {
        $files = @glob($this->storageDir . '/*.json');
        if (!is_array($files)) {
            return;
        }

        $now = time();
        $cutoff = $now - self::WINDOW_SECONDS;

        foreach ($files as $file) {
            $raw = @file_get_contents($file);
            if ($raw === false) {
                continue;
            }
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                @unlink($file);
                continue;
            }

            $lockedUntil = (int) ($decoded['locked_until'] ?? 0);
            $attempts = is_array($decoded['attempts'] ?? null) ? $decoded['attempts'] : [];
            $hasActiveAttempt = false;
            foreach ($attempts as $ts) {
                if ((int) $ts > $cutoff) {
                    $hasActiveAttempt = true;
                    break;
                }
            }

            if ($lockedUntil <= $now && !$hasActiveAttempt) {
                @unlink($file);
            }
        }
    }
}
