<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogsController extends Controller
{
    public function index(Request $request)
    {
        $actionFilter = (string) $request->input('action', '');
        $q = trim((string) $request->input('q', ''));

        $query = ActivityLog::latest('created_at');

        if ($actionFilter !== '') {
            $query->where('action', $actionFilter);
        }
        if ($q !== '') {
            $query->where(function ($c) use ($q) {
                $c->where('description', 'like', "%{$q}%")
                  ->orWhere('user_name', 'like', "%{$q}%")
                  ->orWhere('entity', 'like', "%{$q}%");
            });
        }

        $logs = $query->paginate(30)->withQueryString();

        // Dropdown aksi = konstanta, bukan pluck DB — pluck saat tabel kosong
        // mengembalikan 0 opsi, jadi dropdown "Semua aksi" tak punya pilihan.
        $actions = $this->knownActions();

        return view('admin.logs.index', compact('logs', 'actions', 'actionFilter', 'q'));
    }

    /** Daftar aksi yang diketahui (konstan) + aksi tak dikenal dari DB. */
    private function knownActions(): array
    {
        // Disalin dari pemanggilan log_activity() di codebase — dicek ulang
        // saat menambah aksi baru, karena tabel kosong berarti dropdown mati.
        $known = [
            // Booking
            'update_status',
            // User
            'create_user', 'update_user', 'delete_user', 'reset_password',
            'resend_verify_email', 'verify_email_code',
            // Konten
            'create_post', 'update_post', 'delete_post',
            'delete_testimonial',
            // Data
            'create_region', 'update_region', 'delete_region',
            'create_service', 'update_service', 'delete_service',
            'create_package', 'update_package', 'delete_package',
            'delete_gallery_photo',
            // Keuangan
            'export_finance_report',
            // Sistem
            'update_settings', 'delete_image',
            'login', 'login_google', 'logout',
        ];

        $excluded = ['approve_testimonial', 'reject_testimonial', 'delete_image'];

        $custom = ActivityLog::distinct()->orderBy('action')->pluck('action');
        $merged = array_merge($known, $custom->all());
        return array_values(array_unique(array_diff($merged, $excluded)));
    }
}
