<?php

namespace Forger\Plugins\RBAC\Middleware;

class MockAuthService implements AuthServiceInterface
{
    private ?int $currentUserId = null;

    public function setCurrentUserId(?int $userId)
    {
        $this->currentUserId = $userId;
    }

    public function getCurrentUserId(): ?int
    {
        return $this->currentUserId;
    }
}