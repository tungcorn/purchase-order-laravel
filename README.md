# Purchase Order and Inventory Management

Web application built with Laravel 12, PHP 8.2+, SQL Server, Blade, and JavaScript for managing suppliers, product categories, items, and purchase orders.

## Features

- **Purchase Orders (`DonNhapHang`):**
  - Multi-item purchase order creation with dynamic line-item rows in JavaScript and server-side validation.
  - Transactional persistence (`DB::beginTransaction` / `commit` / `rollBack`) across order headers and detail rows, merging duplicate items to respect the composite primary key (`FK_Id_DonNhapHang`, `FK_Id_MatHang`).
  - Eager loading (`with(['ncc', 'chiTiet.matHang'])`) to prevent N+1 queries when listing orders.
  - Multi-criteria filtering by supplier checkboxes (`ncc_ids[]`) and date range (`tu_ngay`, `den_ngay`), with pagination and filtered total aggregation.
  - Order detail inspection modal.
- **Catalog and Suppliers (`NCC`, `LoaiHang`, `MatHang`):**
  - CRUD workflows with modal forms, relationship counts (`withCount`), category/unit filters, and pagination preserving query parameters.
  - Referential integrity checks that block deletion when a supplier, category, or item is referenced by existing records.

## Tech Stack

- **Backend:** PHP 8.2+, Laravel 12, Eloquent ORM
- **Database:** SQL Server (`sqlsrv`), SQLite (`:memory:` for automated tests)
- **Frontend:** Laravel Blade, Bootstrap 5, Vanilla JavaScript
- **Testing:** PHPUnit 11

## Database Schema

- `NCC` (`Id_NCC`, `Ten_NCC`, `DiaChi`, `Email`)
- `LoaiHang` (`Id_LoaiHang`, `Name`)
- `MatHang` (`Id_MatHang`, `Ten_MatHang`, `DonViTinh`, `DonGia`, `FK_Id_LoaiHang`)
- `DonNhapHang` (`Id_DonNhapHang`, `FK_Id_NCC`, `NgayNhap`)
- `ChiTietDonNhap` (`FK_Id_DonNhapHang`, `FK_Id_MatHang`, `Count` — composite primary key)

Raw T-SQL scripts are included in `database/build_db.sql` and `database/seed_data.sql` alongside Laravel migrations, factories, and seeders in `database/migrations/` and `database/seeders/`.

## Local Setup

1. Install dependencies:
   ```bash
   composer install
   ```
2. Configure environment:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update the `DB_*` settings in `.env` for your database instance (or run `database/build_db.sql` and `database/seed_data.sql` in SQL Server).
3. Run migrations and seeders (when using Laravel migrations):
   ```bash
   php artisan migrate --seed
   ```
4. Start the local server:
   ```bash
   php artisan serve
   ```

## Running Tests

Feature and unit tests run against an in-memory SQLite database configured in `phpunit.xml`:

```bash
php artisan test
```
