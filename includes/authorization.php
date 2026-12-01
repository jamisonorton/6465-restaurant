<?php

function requireRole(array $user, array $allowedRoles): void
{
    if (!in_array($user['role'] ?? null, $allowedRoles, true)) {
        http_response_code(403);
        exit('You are not authorized to perform this action.');
    }
}

function requireOwnerOrAdmin(array $user, int $ownerId): void
{
    if (($user['role'] ?? null) !== 'admin' && (int) ($user['user_id'] ?? 0) !== $ownerId) {
        http_response_code(403);
        exit('You are not authorized to perform this action.');
    }
}