<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PaymentHead;
use App\Models\PaymentRequest;
use App\Models\Project;
use App\Models\Receipt;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPurchaseOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SolarPayDeskTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_employee_code(): void
    {
        User::factory()->create([
            'employee_code' => 'SL-900',
            'password' => Hash::make('secret123'),
        ]);

        $this->post('/login', ['login' => 'SL-900', 'password' => 'secret123'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }

    public function test_guest_is_redirected_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_manager_can_create_payment_request_and_admin_can_update_status(): void
    {
        [$manager, $admin, $project, $head, $vendor] = $this->fixture();

        $this->actingAs($manager)->post(route('payment-requests.store'), [
            'request_date' => '2026-05-25',
            'project_id' => $project->id,
            'payment_head_id' => $head->id,
            'vendor_id' => $vendor->id,
            'amount' => 2500,
            'description' => 'Site material payment',
        ])->assertRedirect(route('payment-requests.index'));

        $request = PaymentRequest::firstOrFail();
        $this->assertSame('Requested', $request->status);
        $this->assertSame($manager->id, $request->requested_by_id);
        $this->assertDatabaseHas('payment_request_status_histories', ['payment_request_id' => $request->id, 'status' => 'Requested']);

        $this->actingAs($admin)->patch(route('payment-requests.status', $request), ['status' => 'Approved'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('Approved', $request->fresh()->status);
    }

    public function test_manager_cannot_force_rejected_status_on_own_requested_payment(): void
    {
        [$manager, , $project, $head, $vendor] = $this->fixture();
        $request = PaymentRequest::create([
            'request_date' => '2026-05-25',
            'project_id' => $project->id,
            'payment_head_id' => $head->id,
            'vendor_id' => $vendor->id,
            'payee_name' => $vendor->name,
            'amount' => 2500,
            'status' => 'Requested',
            'requested_by_id' => $manager->id,
        ]);

        $this->actingAs($manager)->patch(route('payment-requests.status', $request), ['status' => 'Rejected'])
            ->assertSessionHasErrors('status');

        $this->assertSame('Requested', $request->fresh()->status);
    }

    public function test_po_limit_warning_is_recorded(): void
    {
        [$manager, , $project, $head, $vendor] = $this->fixture();
        VendorPurchaseOrder::create([
            'vendor_id' => $vendor->id,
            'project_id' => $project->id,
            'po_number' => 'PO-1',
            'po_value' => 100,
            'gst_pct' => 0,
            'status' => 'Active',
        ]);

        $this->actingAs($manager)->post(route('payment-requests.store'), [
            'request_date' => '2026-05-25',
            'project_id' => $project->id,
            'payment_head_id' => $head->id,
            'vendor_id' => $vendor->id,
            'amount' => 125,
        ])->assertRedirect();

        $this->assertTrue(PaymentRequest::firstOrFail()->po_exceeded);
    }

    public function test_receipts_link_to_invoices_and_outstanding_export_downloads(): void
    {
        [$manager, , $project] = $this->fixture();
        $invoice = Invoice::create([
            'project_id' => $project->id,
            'invoice_no' => 'INV-1',
            'invoice_date' => '2026-05-25',
            'base_value' => 1000,
            'gst_pct' => 18,
            'total_amount' => 1180,
        ]);

        Receipt::create([
            'project_id' => $project->id,
            'invoice_id' => $invoice->id,
            'receipt_date' => '2026-05-26',
            'amount' => 500,
        ]);

        $this->actingAs($manager)->get(route('exports.outstanding'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=utf-8');
    }

    public function test_voucher_route_returns_pdf_response(): void
    {
        [$manager, , $project, $head, $vendor] = $this->fixture();
        $request = PaymentRequest::create([
            'request_date' => '2026-05-25',
            'project_id' => $project->id,
            'payment_head_id' => $head->id,
            'vendor_id' => $vendor->id,
            'payee_name' => $vendor->name,
            'amount' => 2500,
            'status' => 'Requested',
            'requested_by_id' => $manager->id,
        ]);

        $this->actingAs($manager)->get(route('exports.voucher', $request))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_master_data_has_tabs_and_vendor_import(): void
    {
        [, $admin] = $this->fixture();

        $this->actingAs($admin)->get(route('master.index'))
            ->assertOk()
            ->assertSee('master-tabs', false)
            ->assertSee('Bulk Import')
            ->assertSee('Vendor-wise Summary')
            ->assertSee('Manage POs')
            ->assertSee('Employees (')
            ->assertSee('Regular Rentals');

        $this->actingAs($admin)->post(route('master.import', 'vendors'), [
            'bulk_text' => "Imported Vendor\nSunlight Connect",
        ])->assertRedirect(route('master.index', ['tab' => 'payees']));

        $this->assertDatabaseHas('vendors', ['name' => 'Imported Vendor']);
        $this->assertSame(1, Vendor::where('name', 'Sunlight Connect')->count());
    }

    public function test_admin_can_update_and_delete_vendor_and_vendor_po(): void
    {
        [, $admin, $project, , $vendor] = $this->fixture();
        $po = VendorPurchaseOrder::create([
            'vendor_id' => $vendor->id,
            'project_id' => $project->id,
            'po_number' => 'PO-OLD',
            'so_number' => 'SO-OLD',
            'po_value' => 100,
            'gst_pct' => 18,
            'status' => 'Active',
        ]);

        $this->actingAs($admin)->patch(route('master.vendors.update', $vendor), [
            'name' => 'Sunlight Connect Updated',
            'code' => 'SCU',
        ])->assertRedirect(route('master.index', ['tab' => 'payees', 'vendor_id' => $vendor->id]));

        $this->assertDatabaseHas('vendors', ['id' => $vendor->id, 'name' => 'Sunlight Connect Updated', 'code' => 'SCU']);

        $this->actingAs($admin)->patch(route('master.vendor-pos.update', $po), [
            'project_id' => '',
            'po_number' => 'PO-NEW',
            'so_number' => 'SO-NEW',
            'po_value' => 250,
            'gst_pct' => 12,
            'status' => 'Closed',
        ])->assertRedirect(route('master.index', ['tab' => 'payees', 'vendor_id' => $vendor->id]));

        $this->assertDatabaseHas('vendor_purchase_orders', ['id' => $po->id, 'po_number' => 'PO-NEW', 'status' => 'Closed']);

        $this->actingAs($admin)->delete(route('master.vendor-pos.destroy', $po))->assertRedirect();
        $this->assertDatabaseMissing('vendor_purchase_orders', ['id' => $po->id]);

        $this->actingAs($admin)->delete(route('master.vendors.destroy', $vendor))->assertRedirect(route('master.index', ['tab' => 'payees']));
        $this->assertDatabaseMissing('vendors', ['id' => $vendor->id]);
    }

    public function test_admin_can_update_and_delete_employee_but_not_self(): void
    {
        [, $admin] = $this->fixture();
        $employee = User::factory()->create([
            'name' => 'Old Employee',
            'email' => 'old-employee@example.test',
            'employee_code' => 'SL-777',
            'role' => 'manager',
            'active' => true,
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin)->patch(route('master.employees.update', $employee), [
            'name' => 'Updated Employee',
            'employee_code' => 'SL-778',
            'email' => 'updated-employee@example.test',
            'password' => '',
            'role' => 'admin',
            'active' => '1',
        ])->assertRedirect(route('master.index', ['tab' => 'employees']));

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'name' => 'Updated Employee',
            'employee_code' => 'SL-778',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->delete(route('master.employees.destroy', $admin))
            ->assertRedirect(route('master.index', ['tab' => 'employees']))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $this->actingAs($admin)->delete(route('master.employees.destroy', $employee))
            ->assertRedirect(route('master.index', ['tab' => 'employees']));
        $this->assertDatabaseMissing('users', ['id' => $employee->id]);
    }

    private function fixture(): array
    {
        $manager = User::firstOrCreate(
            ['employee_code' => 'SL-901'],
            ['name' => 'Manager User', 'email' => 'manager@example.test', 'role' => 'manager', 'active' => true, 'password' => Hash::make('password')]
        );
        $admin = User::firstOrCreate(
            ['employee_code' => 'ADMIN'],
            ['name' => 'Admin User', 'email' => 'admin@example.test', 'role' => 'admin', 'active' => true, 'password' => Hash::make('password')]
        );
        $project = Project::firstOrCreate(['name' => 'BREDA'], ['budget' => 0]);
        $head = PaymentHead::firstOrCreate(['name' => 'Transportation & Labour']);
        $vendor = Vendor::firstOrCreate(['name' => 'Sunlight Connect']);

        return [$manager, $admin, $project, $head, $vendor];
    }
}
