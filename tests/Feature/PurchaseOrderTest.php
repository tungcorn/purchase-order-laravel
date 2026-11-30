<?php

namespace Tests\Feature;

use App\Models\ChiTietDonNhap;
use App\Models\DonNhapHang;
use App\Models\LoaiHang;
use App\Models\MatHang;
use App\Models\NCC;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_order_merges_duplicate_items_and_persists_atomically(): void
    {
        $ncc = NCC::factory()->create();
        $loai = LoaiHang::create(['Name' => 'Linh kien']);
        $itemA = MatHang::create([
            'Ten_MatHang' => 'RAM 8GB',
            'DonViTinh' => 'Cai',
            'DonGia' => 500000,
            'FK_Id_LoaiHang' => $loai->Id_LoaiHang,
        ]);
        $itemB = MatHang::create([
            'Ten_MatHang' => 'SSD 500GB',
            'DonViTinh' => 'Cai',
            'DonGia' => 1200000,
            'FK_Id_LoaiHang' => $loai->Id_LoaiHang,
        ]);

        $response = $this->post(route('don-nhap.store'), [
            'FK_Id_NCC' => $ncc->Id_NCC,
            'NgayNhap' => '2026-02-23',
            'items' => [
                ['FK_Id_MatHang' => $itemA->Id_MatHang, 'Count' => 2],
                ['FK_Id_MatHang' => $itemA->Id_MatHang, 'Count' => 3],
                ['FK_Id_MatHang' => $itemB->Id_MatHang, 'Count' => 1],
            ],
        ]);

        $response->assertRedirect(route('don-nhap.index'));
        $this->assertDatabaseCount('DonNhapHang', 1);
        $this->assertDatabaseCount('ChiTietDonNhap', 2);

        $order = DonNhapHang::firstOrFail();
        $this->assertDatabaseHas('ChiTietDonNhap', [
            'FK_Id_DonNhapHang' => $order->Id_DonNhapHang,
            'FK_Id_MatHang' => $itemA->Id_MatHang,
            'Count' => 5,
        ]);
        $this->assertDatabaseHas('ChiTietDonNhap', [
            'FK_Id_DonNhapHang' => $order->Id_DonNhapHang,
            'FK_Id_MatHang' => $itemB->Id_MatHang,
            'Count' => 1,
        ]);
    }

    public function test_creating_order_requires_valid_supplier_and_items(): void
    {
        $response = $this->post(route('don-nhap.store'), [
            'FK_Id_NCC' => 9999,
            'NgayNhap' => 'invalid-date',
            'items' => [],
        ]);

        $response->assertSessionHasErrors(['FK_Id_NCC', 'NgayNhap', 'items']);
        $this->assertDatabaseCount('DonNhapHang', 0);
    }

    public function test_filtering_orders_by_supplier_and_date_range_updates_list_and_total(): void
    {
        $nccA = NCC::create(['Ten_NCC' => 'NCC Alpha']);
        $nccB = NCC::create(['Ten_NCC' => 'NCC Beta']);
        $loai = LoaiHang::create(['Name' => 'Dien tu']);
        $item = MatHang::create([
            'Ten_MatHang' => 'Router',
            'DonViTinh' => 'Cai',
            'DonGia' => 100000,
            'FK_Id_LoaiHang' => $loai->Id_LoaiHang,
        ]);

        $orderAIn = DonNhapHang::create(['FK_Id_NCC' => $nccA->Id_NCC, 'NgayNhap' => '2026-02-20']);
        ChiTietDonNhap::create([
            'FK_Id_DonNhapHang' => $orderAIn->Id_DonNhapHang,
            'FK_Id_MatHang' => $item->Id_MatHang,
            'Count' => 3,
        ]);

        $orderAOut = DonNhapHang::create(['FK_Id_NCC' => $nccA->Id_NCC, 'NgayNhap' => '2026-02-01']);
        ChiTietDonNhap::create([
            'FK_Id_DonNhapHang' => $orderAOut->Id_DonNhapHang,
            'FK_Id_MatHang' => $item->Id_MatHang,
            'Count' => 10,
        ]);

        $orderBIn = DonNhapHang::create(['FK_Id_NCC' => $nccB->Id_NCC, 'NgayNhap' => '2026-02-20']);
        ChiTietDonNhap::create([
            'FK_Id_DonNhapHang' => $orderBIn->Id_DonNhapHang,
            'FK_Id_MatHang' => $item->Id_MatHang,
            'Count' => 7,
        ]);

        $response = $this->get(route('don-nhap.index', [
            'ncc_ids' => [$nccA->Id_NCC],
            'tu_ngay' => '2026-02-15',
            'den_ngay' => '2026-02-25',
        ]));

        $response->assertStatus(200);
        $response->assertViewHas('tongCong', 300000);
        $response->assertViewHas('dsDonNhap', function ($paginator) use ($orderAIn) {
            return $paginator->total() === 1 && $paginator->first()->Id_DonNhapHang === $orderAIn->Id_DonNhapHang;
        });
    }
}
