<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FinanceProgramCreationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['tour', 'car', 'funactivity', 'airport', 'hotel_transfer'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->boolean('is_finance')->default(false);
                foreach (['title', 'slug', 'status', 'content', 'harga', 'price', 'start', 'destination'] as $column) {
                    $table->string($column)->nullable();
                }
                $table->integer('hit')->default(0);
            });
        }
    }

    public function test_finance_can_create_all_four_categories_and_both_transfer_types(): void
    {
        $this->actingAs(new User(['username' => 'finance', 'nama' => 'Finance', 'level' => 'finance']));
        $this->get(route('admin.finance.programs.create'))->assertOk()->assertSee('Simpan Program');
        foreach (['tour' => 'tour', 'mobil' => 'car', 'activity' => 'funactivity'] as $category => $table) {
            $this->post(route('admin.finance.programs.store'), [
                'category' => $category, 'title' => 'Program Baru', 'price' => 350000,
                'description' => 'Keterangan', 'status' => 'Show',
            ])->assertRedirect();
            $this->assertDatabaseHas($table, ['title' => 'Program Baru', 'status' => 'Hide', 'is_finance' => true]);
        }
        foreach (['airport' => 'airport', 'hotel' => 'hotel_transfer'] as $type => $table) {
            $this->post(route('admin.finance.programs.store'), [
                'category' => 'transfer', 'transfer_type' => $type, 'start' => 'Asal',
                'destination' => 'Tujuan', 'price' => 200000,
            ])->assertRedirect();
            $this->assertDatabaseHas($table, ['start' => 'Asal', 'destination' => 'Tujuan', 'status' => 'Hide', 'is_finance' => true]);
        }
    }

    public function test_superadmin_can_access_but_content_admin_cannot_create_finance_programs(): void
    {
        $this->actingAs(new User(['username' => 'owner', 'nama' => 'Owner', 'level' => 'superadmin']))
            ->get(route('admin.finance.programs.create'))->assertOk();
        $this->actingAs(new User(['username' => 'admin', 'level' => 'admin']))
            ->get(route('admin.finance.programs.create'))->assertForbidden();
        $this->post(route('admin.finance.programs.store'), ['category' => 'tour', 'title' => 'Denied'])->assertForbidden();
        $this->assertDatabaseCount('tour', 0);
    }

    public function test_invalid_category_missing_route_and_negative_price_are_rejected(): void
    {
        $this->actingAs(new User(['username' => 'finance', 'level' => 'finance']));
        $this->post(route('admin.finance.programs.store'), ['category' => 'other'])->assertSessionHasErrors('category');
        $this->post(route('admin.finance.programs.store'), ['category' => 'transfer', 'transfer_type' => 'airport', 'price' => -1])
            ->assertSessionHasErrors(['start', 'destination', 'price']);
        $this->assertDatabaseCount('airport', 0);
    }

    public function test_duplicate_titles_receive_distinct_slugs(): void
    {
        $this->actingAs(new User(['username' => 'finance', 'level' => 'finance']));
        for ($i = 0; $i < 2; $i++) {
            $this->post(route('admin.finance.programs.store'), ['category' => 'tour', 'title' => 'Tour Bali'])->assertRedirect();
        }
        $this->assertSame(['tour-bali', 'tour-bali-2'], DB::table('tour')->orderBy('id')->pluck('slug')->all());
    }

    public function test_save_and_add_returns_success_without_leaving_the_form(): void
    {
        $this->actingAs(new User(['username' => 'finance', 'level' => 'finance']));
        $this->postJson(route('admin.finance.programs.store'), [
            'category' => 'tour', 'title' => 'Tour Berikutnya', '_save_action' => 'add',
        ])->assertOk()->assertJsonStructure(['message']);
        $this->assertDatabaseHas('tour', ['title' => 'Tour Berikutnya']);
    }

    public function test_save_and_add_keeps_validation_errors_and_does_not_store_invalid_data(): void
    {
        $this->actingAs(new User(['username' => 'finance', 'level' => 'finance']));
        $this->postJson(route('admin.finance.programs.store'), [
            'category' => 'tour', '_save_action' => 'add',
        ])->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->assertDatabaseCount('tour', 0);
    }

    public function test_save_and_close_preserves_normal_redirect(): void
    {
        $this->actingAs(new User(['username' => 'finance', 'level' => 'finance']));
        $this->post(route('admin.finance.programs.store'), [
            'category' => 'tour', 'title' => 'Tour Selesai', '_save_action' => 'close',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('tour', ['title' => 'Tour Selesai']);
    }

    public function test_car_program_price_is_visible_validated_and_saved(): void
    {
        $this->actingAs(new User(['username' => 'finance', 'level' => 'finance']));
        $this->get(route('admin.finance.programs.create', ['category' => 'mobil']))
            ->assertOk()->assertSee('Harga Acuan (Rp)')
            ->assertDontSee(':disabled="category === \'mobil\'"', false);

        $this->post(route('admin.finance.programs.store'), [
            'category' => 'mobil', 'title' => 'Avanza Finance', 'price' => 450000.50,
        ])->assertRedirect();
        $this->assertDatabaseHas('car', [
            'title' => 'Avanza Finance', 'price' => 450000.50, 'is_finance' => true,
        ]);
        $this->assertSame('450000.50', \App\Models\Finance\Car::first()->price);
        $this->assertSame(0, \App\Models\Car::count());

        $this->post(route('admin.finance.programs.store'), [
            'category' => 'mobil', 'title' => 'Harga Negatif', 'price' => -1,
        ])->assertSessionHasErrors('price');
        $this->assertDatabaseCount('car', 1);
    }

    public function test_finance_uses_both_sources_but_website_never_exposes_manual_finance_programs(): void
    {
        foreach (['Tour', 'Car', 'Funactivity', 'Airport', 'HotelTransfer'] as $name) {
            $websiteModel = 'App\\Models\\' . $name;
            $financeModel = 'App\\Models\\Finance\\' . $name;
            $attributes = in_array($name, ['Airport', 'HotelTransfer'])
                ? ['start' => 'Sanur', 'destination' => 'Ubud', 'status' => 'Show']
                : ['title' => 'Program', 'slug' => 'program', 'status' => 'Show'];
            $website = $websiteModel::create($attributes);
            $finance = $financeModel::create($attributes);

            $this->assertNull($websiteModel::find($finance->id));
            $this->assertNotNull($financeModel::find($website->id));
            $this->assertSame(1, $websiteModel::count());
            $this->assertSame(2, $financeModel::count());
        }
        $options = \App\Services\StandardTransactionInput::programs();
        $this->assertArrayHasKey('tour_1', $options);
        $this->assertArrayHasKey('tour_2', $options);
        foreach ([1, 2] as $id) {
            $request = \Illuminate\Http\Request::create('/', 'POST', [
                'standard_form' => 1, 'program' => 'tour_' . $id, 'unit' => 'Pax',
                'volume' => 1, 'unit_price' => 100, 'payment_status' => 'lunas',
            ]);
            \App\Services\StandardTransactionInput::prepare($request);
            $this->assertSame($id, $request->input('tour_id'));
        }
    }
}
