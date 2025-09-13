<?php

namespace Forger\Plugins\RBAC\Middleware;

interface AuthServiceInterface
{
    public function setCurrentUserId(?int $userId);
    public function getCurrentUserId(): ?int;
}