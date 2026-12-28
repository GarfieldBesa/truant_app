<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ClearTransactionalData extends Command
{
    protected $signature = 'app:clear-transactional-data {--force : Confirm clearing all transactional and event records}';

    protected $description = 'Clear all timesheet, event, booking, and transactional records while keeping employees, locations, positions, courts, rental items, and admin users.';

    public function handle(): int
    {
        if (! $this->option('force')) {
            $this->error('Pass --force to confirm clearing transactional data.');
            return self::FAILURE;
        }

        $tables = [
            'timesheets',
            'event_team_members',
            'event_teams',
            'event_registrations',
            'event_registration_forms',
            'events',
            'cash_advances',
            'leave_requests',
            'court_booking_rentals',
            'court_bookings',
            'court_unavailabilities',
            'vouchers',
            'ip_requests',
            'position_audit_logs',
            'jobs',
            'failed_jobs',
            'job_batches',
        ];

        $clearedSummary = [];

        Schema::disableForeignKeyConstraints();
        try {
            foreach ($tables as $table) {
                if (Schema::hasTable($table)) {
                    $count = DB::table($table)->count();
                    DB::table($table)->truncate();
                    $clearedSummary[] = "{$table}: {$count} -> 0";
                }
            }

            $nonAdminDeleted = DB::table('users')
                ->where('email', '!=', 'admin@example.com')
                ->where('role', '!=', 'admin')
                ->delete();
            $clearedSummary[] = "users (non-admin): {$nonAdminDeleted} deleted";
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->info('Cleared transactional & event records:');
        foreach ($clearedSummary as $line) {
            $this->line(' - ' . $line);
        }

        $this->info('Preserved:');
        foreach (['employees', 'employee_location', 'locations', 'positions', 'courts', 'rental_items', 'users'] as $kept) {
            if (Schema::hasTable($kept)) {
                $this->line(" - {$kept}: " . DB::table($kept)->count());
            }
        }

        return self::SUCCESS;
    }
}
