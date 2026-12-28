<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_first_launch_redirects_to_local_business_setup(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('business.getRegister'));
    }

    public function test_first_run_business_registration_page_is_renderable(): void
    {
        $response = $this->get(route('business.getRegister'));

        $response->assertOk();
    }

    public function test_login_page_is_renderable(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
    }

    public function test_uploads_are_served_from_persistent_local_storage(): void
    {
        Storage::disk('local')->put('test-offline-upload.txt', 'offline-upload-ok');

        $expectedPath = Storage::disk('local')->path('test-offline-upload.txt');

        try {
            $response = $this->get('/uploads/test-offline-upload.txt');

            $response->assertOk();
            $this->assertInstanceOf('Symfony\Component\HttpFoundation\BinaryFileResponse', $response->baseResponse);
            $this->assertSame(realpath($expectedPath), realpath($response->baseResponse->getFile()->getPathname()));
            $this->assertSame('offline-upload-ok', file_get_contents($expectedPath));
        } finally {
            Storage::disk('local')->delete('test-offline-upload.txt');
        }
    }

    public function test_sqlite_supports_legacy_mysql_functions_used_by_pos_queries(): void
    {
        $result = DB::selectOne("SELECT
            IF(1, 'yes', 'no') as conditional_value,
            CONCAT('Simplex', ' ', 'Gestion') as concatenated_value,
            DATE_FORMAT('2026-12-28 14:35:00', '%Y-%m-%d %H:%i') as formatted_value,
            DAYNAME('2026-12-28') as day_name,
            DAYOFWEEK('2026-12-28') as day_of_week");

        $this->assertSame('yes', $result->conditional_value);
        $this->assertSame('Simplex Gestion', $result->concatenated_value);
        $this->assertSame('2026-12-28 14:35', $result->formatted_value);
        $this->assertSame('Monday', $result->day_name);
        $this->assertSame(2, (int) $result->day_of_week);
    }

    public function test_sqlite_supports_grouped_invoice_ordering_and_overdue_dates(): void
    {
        $result = DB::selectOne("WITH transactions(id) AS (SELECT 1),
            sales(invoice_no, transaction_date, grouped_invoice_id) AS (
                SELECT 'INV-2', '2026-01-02', 1
                UNION ALL
                SELECT 'INV-1', '2026-01-01', 1
            )
            SELECT
                (SELECT GROUP_CONCAT(cs.invoice_no, '|||') OVER (
                    ORDER BY cs.transaction_date
                    ROWS BETWEEN UNBOUNDED PRECEDING AND UNBOUNDED FOLLOWING
                )
                FROM sales AS cs
                WHERE cs.grouped_invoice_id = transactions.id
                LIMIT 1) AS sales_invoices,
                CASE
                    WHEN 'days' = 'days'
                        THEN date('2026-01-01', '+' || 30 || ' days') < date('2026-02-01')
                    ELSE date('2026-01-01', '+' || 1 || ' months') < date('2026-02-01')
                END AS is_overdue
            FROM transactions");

        $this->assertSame('INV-1|||INV-2', $result->sales_invoices);
        $this->assertSame(1, (int) $result->is_overdue);
    }

    public function test_upload_route_rejects_path_traversal(): void
    {
        $response = $this->get('/uploads/%2e%2e%2f.env');

        $response->assertNotFound();
    }
}
