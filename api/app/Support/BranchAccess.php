<?php

namespace App\Support;

use App\Models\User;
use RuntimeException;

class BranchAccess
{
    public const BRANCH_MEDAN = 'medan';
    public const BRANCH_MARIHAT = 'marihat';

    /**
     * List supported library branches with their display labels.
     *
     * @return array<int, array{code: string, label: string}>
     */
    public static function branches(): array
    {
        return [
            [
                'code' => self::BRANCH_MEDAN,
                'label' => self::label(self::BRANCH_MEDAN),
            ],
            [
                'code' => self::BRANCH_MARIHAT,
                'label' => self::label(self::BRANCH_MARIHAT),
            ],
        ];
    }

    /**
     * Resolve human-readable label for a branch code.
     */
    public static function label(?string $code): string
    {
        return match (self::normalizeBranchCode($code)) {
            self::BRANCH_MARIHAT => 'Puslit Marihat',
            default => 'PPKS Medan',
        };
    }

    /**
     * Resolve the effective branch code for a user, defaulting to Medan.
     */
    public static function userBranch(?User $user): string
    {
        return self::normalizeBranchCode($user?->getAttribute('branch_code'));
    }

    /**
     * Determine whether the user belongs to the Puslit Marihat branch.
     */
    public static function isMarihat(?User $user): bool
    {
        return self::userBranch($user) === self::BRANCH_MARIHAT;
    }

    /**
     * Medan users can write any branch; Marihat users can only write Marihat records.
     */
    public static function canWrite(?User $user, ?string $recordBranch): bool
    {
        if (! self::isMarihat($user)) {
            return true;
        }

        return self::normalizeBranchCode($recordBranch) === self::BRANCH_MARIHAT;
    }

    /**
     * Enforce write access for the user against a target record's branch.
     *
     * @throws RuntimeException
     */
    public static function assertCanWrite(?User $user, ?string $recordBranch): void
    {
        if (! self::canWrite($user, $recordBranch)) {
            throw new RuntimeException(
                'Akses tulis ditolak: akun Puslit Marihat hanya memiliki akses baca pada data PPKS Medan.'
            );
        }
    }

    private static function normalizeBranchCode(?string $code): string
    {
        $normalized = strtolower(trim((string) ($code ?? '')));

        return $normalized === self::BRANCH_MARIHAT
            ? self::BRANCH_MARIHAT
            : self::BRANCH_MEDAN;
    }
}
