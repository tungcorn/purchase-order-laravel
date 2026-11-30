<?php

namespace Tests\Feature;

use App\Models\ChiTietDonNhap;
use App\Models\DonNhapHang;
use App\Models\LoaiHang;
use App\Models\MatHang;
use App\Models\NCC;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_crud_and_delete_guard_when_orders_exist(): void
    {
        $this->post(route('ncc.store'), [
            'Ten_NCC' => 'Cong ty Minh Anh',
            'DiaChi' => 'Ha Noi',
            'Email' => 'contact@minhanh.test',
        ])->assertRedirect(route('ncc.index'));

        $ncc = NCC::firstOrFail();

        $this->put(route('ncc.update', $ncc->Id_NCC), [
            'Ten_NCC' => 'Cong ty Minh Anh Updated',
            'DiaChi' => 'Ha Noi',
            'Email' => 'sales@minhanh.test',
        ])->assertRedirect(route('ncc.index'));

        $this->assertDatabaseHas('NCC', ['Ten_NCC' => 'Cong ty Minh Anh Updated']);

        DonNhapHang::create(['FK_Id_NCC' => $ncc->Id_NCC, 'NgayNhap' => '2026-02-23']);

        $this->delete(route('ncc.destroy', $ncc->Id_NCC))
            ->assertRedirect(route('ncc.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('NCC', ['Id_NCC' => $ncc->Id_NCC]);
    }

    public function test_category_delete_is_blocked_when_items_exist(): void
    {
        $loai = LoaiHang::create(['Name' => 'Thiet bi mang']);
        MatHang::create([
            'Ten_MatHang' => 'Switch 8 port',
            'DonViTinh' => 'Cai',
            'DonGia' => 450000,
            'FK_Id_LoaiHang' => $loai->Id_LoaiHang,
        ]);

        $this->delete(route('loai-hang.destroy', $loai->Id_LoaiHang))
            ->assertRedirect(route('loai-hang.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('LoaiHang', ['Id_LoaiHang' => $loai->Id_LoaiHang]);
    }

    public function test_item_filtering_and_delete_guard_when_used_in_order(): void
    {
        $loaiA = LoaiHang::create(['Name' => 'Loai A']);
        $loaiB = LoaiHang::create(['Name' => 'Loai B']);

        $itemA = MatHang::create([
            'Ten_MatHang' => 'Ban phim',
            'DonViTinh' => 'Cái',
            'DonGia' => 300000,
            'FK_Id_LoaiHang' => $loaiA->Id_LoaiHang,
        ]);
        MatHang::create([
            'Ten_MatHang' => 'Giay A4',
            'DonViTinh' => 'Hộp',
            'DonGia' => 80000,
            'FK_Id_LoaiHang' => $loaiB->Id_LoaiHang,
        ]);

        $this->get(route('mat-hang.index', ['loai_hang' => $loaiA->Id_LoaiHang, 'don_vi' => 'Cái']))
            ->assertStatus(200)
            ->assertViewHas('dsMatHang', fn ($p) => $p->total() === 1 && $p->first()->Id_MatHang === $itemA->Id_MatHang);

        $ncc = NCC::create(['Ten_NCC' => 'NCC Demo']);
        $order = DonNhapHang::create(['FK_Id_NCC' => $ncc->Id_NCC, 'NgayNhap' => '2026-02-23']);
        ChiTietDonNhap::create([
            'FK_Id_DonNhapHang' => $order->Id_DonNhapHang,
            'FK_Id_MatHang' => $itemA->Id_MatHang,
            'Count' => 2,
        ]);

        $this->delete(route('mat-hang.destroy', $itemA->Id_MatHang))
            ->assertRedirect(route('mat-hang.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('MatHang', ['Id_MatHang' => $itemA->Id_MatHang]);
    }
}
