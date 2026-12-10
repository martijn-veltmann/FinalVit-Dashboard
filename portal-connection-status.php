<?php
declare(strict_types=1);

function fv_connection_attempt(array $previous, string $state, string $message = ''): array
{
    $now = gmdate('c');
    return [
        'state' => $state,
        'checked_at' => $now,
        'last_success_at' => $state === 'success' ? $now : ($previous['last_success_at'] ?? null),
        'message' => $message,
    ];
}

function fv_connection_status(?array $check, ?string $priorSuccess = null, ?string $block = null, string $message = ''): array
{
    $state = $block ?? $check['state'] ?? ($priorSuccess ? 'success' : 'required');
    return [
        'state' => $state,
        'checked_at' => $check['checked_at'] ?? $priorSuccess,
        'last_success_at' => $check['last_success_at'] ?? $priorSuccess,
        'message' => $block ? $message : ($check['message'] ?? $message),
    ];
}
