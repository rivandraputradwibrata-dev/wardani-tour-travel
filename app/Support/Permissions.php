<?php

namespace App\Support;

use App\Models\User;

class Permissions
{
    /**
     * Permission map per role.
     *
     * - user: tidak punya access ke admin area
     * - admin: semua akses di area admin
     */
    public const MAP = [
        'user' => [
            'view_dashboard',
        ],
        'admin' => [
            'view_dashboard',
            'manage_bookings',
            'change_booking_status',
            'export_csv',
            'manage_packages',
            'manage_services',
            'manage_regions',
            'manage_reviews',
            'manage_users',
            'manage_roles',
            'delete_master_data',
            'manage_system_settings',
            'view_activity_logs',
            'manage_email_verification',
            'access_all_admin_menus',
        ],
    ];

    public static function has(User $user, string $permission): bool
    {
        $map = self::MAP[$user->role] ?? [];
        return in_array($permission, $map, true);
    }

    public static function forRole(string $role): array
    {
        return self::MAP[$role] ?? [];
    }
}
