<?php

namespace Tests\Feature;

use App\Enums\DeliveryNoteStatus;
use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Enums\Role as RoleEnum;
use App\Enums\SalesOrderStatus;
use App\Models\CompanySetting;
use App\Models\DeliveryItem;
use App\Models\DeliveryNote;
use App\Models\Partner;
use App\Models\Product;
use App\Models\Role;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\TaxRate;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RbacSeeder;
use Database\Seeders\TaxRateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserProfileAndEWayBillTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        $this->seed(TaxRateSeeder::class);

        $this->admin = User::factory()->create([
            'name' => 'System Admin',
            'email' => 'admin@erp.local',
            'password' => Hash::make('secret-admin-pass'),
            'role' => RoleEnum::ADMIN,
        ]);
        $this->admin->assignRole('admin');

        $this->staff = User::factory()->create([
            'name' => 'Jane Staff',
            'email' => 'jane.staff@erp.local',
            'password' => Hash::make('secret-staff-pass'),
            'role' => RoleEnum::SALES_REP,
        ]);
        $this->staff->assignRole('sales_rep');

        CompanySetting::updateOrCreate(
            ['id' => 1],
            [
                'company_name' => 'Advaith Engineering Works',
                'tax_id' => '23AAACS1234F1Z5',
                'currency_symbol' => '₹',
                'address' => '12 Industrial Area Phase II, Indore, MP 452001',
            ]
        );
    }

    public function test_user_can_view_profile_page(): void
    {
        $response = $this->actingAs($this->staff)->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertSee('Jane Staff');
        $response->assertSee('jane.staff@erp.local');
    }

    public function test_user_can_update_their_profile_information(): void
    {
        $response = $this->actingAs($this->staff)->put(route('profile.update'), [
            'name' => 'Jane Super Staff',
            'email' => 'jane.updated@erp.local',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $this->staff->id,
            'name' => 'Jane Super Staff',
            'email' => 'jane.updated@erp.local',
        ]);
    }

    public function test_user_can_upload_and_remove_profile_photo(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('avatar.jpg', 200, 200);

        $response = $this->actingAs($this->staff)->put(route('profile.update'), [
            'name' => $this->staff->name,
            'email' => $this->staff->email,
            'photo' => $file,
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success');

        $freshStaff = $this->staff->fresh();
        $this->assertNotNull($freshStaff->avatar);
        Storage::disk('public')->assertExists($freshStaff->avatar);
        $this->assertStringContainsString('storage/avatars/', $freshStaff->avatar_url);

        // Now test removing the photo
        $responseRemove = $this->actingAs($this->staff)->put(route('profile.update'), [
            'name' => $this->staff->name,
            'email' => $this->staff->email,
            'remove_photo' => 1,
        ]);

        $responseRemove->assertRedirect(route('profile.edit'));
        $this->assertNull($this->staff->fresh()->avatar);
        $this->assertNull($this->staff->fresh()->avatar_url);
    }

    public function test_user_can_change_their_password_with_valid_current_password(): void
    {
        $response = $this->actingAs($this->staff)->put(route('profile.update'), [
            'name' => $this->staff->name,
            'email' => $this->staff->email,
            'current_password' => 'secret-staff-pass',
            'password' => 'new-secret-password-123',
            'password_confirmation' => 'new-secret-password-123',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success');

        $this->assertTrue(Hash::check('new-secret-password-123', $this->staff->fresh()->password));
    }

    public function test_user_cannot_change_password_with_wrong_current_password(): void
    {
        $response = $this->actingAs($this->staff)->put(route('profile.update'), [
            'name' => $this->staff->name,
            'email' => $this->staff->email,
            'current_password' => 'wrong-current-password',
            'password' => 'new-secret-password-123',
            'password_confirmation' => 'new-secret-password-123',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('secret-staff-pass', $this->staff->fresh()->password));
    }

    public function test_admin_can_view_user_directory(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.index'));

        $response->assertStatus(200);
        $response->assertSee('Staff & Security Directory', false);
        $response->assertSee($this->staff->name);
        $response->assertSee($this->staff->email);
    }

    public function test_admin_can_create_new_staff_user(): void
    {
        $salesRole = Role::where('slug', 'sales_rep')->first();

        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Robert Operator',
            'email' => 'robert.op@erp.local',
            'password' => 'Password1234!',
            'password_confirmation' => 'Password1234!',
            'roles' => [$salesRole->id],
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'robert.op@erp.local',
            'name' => 'Robert Operator',
        ]);

        $newUser = User::where('email', 'robert.op@erp.local')->first();
        $this->assertTrue($newUser->hasRole('sales_rep'));
        $this->assertTrue(Hash::check('Password1234!', $newUser->password));
    }

    public function test_admin_can_reset_user_password(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.users.password', $this->staff->id), [
            'password' => 'AdminReset999!',
            'password_confirmation' => 'AdminReset999!',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $this->assertTrue(Hash::check('AdminReset999!', $this->staff->fresh()->password));
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $response = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin->id));

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_admin_can_delete_other_user(): void
    {
        $targetUser = User::factory()->create([
            'name' => 'To Be Deleted',
            'email' => 'delete.me@erp.local',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $targetUser->id));

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $targetUser->id]);
    }

    public function test_company_logo_upload_and_removal(): void
    {
        Storage::fake('public');

        // Create a dummy image file without requiring GD extension
        $fakeLogo = UploadedFile::fake()->create('brand_logo.png', 50, 'image/png');

        // Upload Logo
        $response = $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'company_name' => 'Advaith Engineering Works Ltd',
            'tax_id' => '23AAACS1234F1Z5',
            'currency_symbol' => '₹',
            'default_tax_rate' => 18.00,
            'logo' => $fakeLogo,
        ]);

        $response->assertRedirect(route('admin.settings.edit'));
        $response->assertSessionHas('success');

        $company = CompanySetting::first();
        $this->assertNotNull($company->logo_path);
        Storage::disk('public')->assertExists($company->logo_path);

        // Remove Logo
        $response = $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'company_name' => 'Advaith Engineering Works Ltd',
            'tax_id' => '23AAACS1234F1Z5',
            'currency_symbol' => '₹',
            'default_tax_rate' => 18.00,
            'remove_logo' => '1',
        ]);

        $response->assertRedirect(route('admin.settings.edit'));
        $company->refresh();
        $this->assertNull($company->logo_path);
    }

    public function test_delivery_eway_bill_pdf_generation(): void
    {
        $uom = UnitOfMeasure::create(['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs']);
        $warehouse = Warehouse::create(['code' => 'WH-TEST', 'name' => 'Main Warehouse']);
        $customer = Partner::create([
            'partner_number' => 'CUST-EWB',
            'name' => 'Logistics Express Hub',
            'type' => PartnerType::CUSTOMER,
            'tax_number' => '23ABCDE1234F1Z5',
            'billing_address' => 'Plot 44, Transport Nagar, Indore MP',
            'shipping_address' => 'Plot 44, Transport Nagar, Indore MP',
        ]);

        $product = Product::create([
            'sku' => 'EWB-PROD-01',
            'name' => 'High Capacity Conveyor Belt Roller',
            'type' => ProductType::FINISHED_GOODS,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 500.00,
            'selling_price' => 1200.00,
            'hsn_code' => '843139',
        ]);

        $tax18 = TaxRate::where('rate_percent', 18)->first();

        $order = SalesOrder::create([
            'so_number' => 'SO-EWB-TEST',
            'customer_id' => $customer->id,
            'status' => SalesOrderStatus::CONFIRMED,
            'order_date' => now(),
            'total_amount' => 2832.00,
        ]);

        $orderItem = SalesOrderItem::create([
            'sales_order_id' => $order->id,
            'product_id' => $product->id,
            'tax_rate_id' => $tax18?->id,
            'tax_percent' => 18.00,
            'ordered_quantity' => 2,
            'unit_price' => 1200.00,
            'tax_amount' => 432.00,
            'line_total' => 2832.00,
        ]);

        $delivery = DeliveryNote::create([
            'delivery_number' => 'DN-EWB-TEST',
            'sales_order_id' => $order->id,
            'status' => DeliveryNoteStatus::DISPATCHED,
            'delivery_date' => now(),
            'vehicle_number' => 'MP 09 AB 1234',
            'transporter_name' => 'VRL Logistics India',
            'transporter_id' => '27AAACV1234A1Z1',
            'eway_bill_no' => '321098765432',
            'distance_km' => 120,
            'warehouse_id' => $warehouse->id,
        ]);

        DeliveryItem::create([
            'delivery_note_id' => $delivery->id,
            'sales_order_item_id' => $orderItem->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($this->admin)->get(route('documents.delivery.eway-bill.pdf', $delivery->id));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }
}
