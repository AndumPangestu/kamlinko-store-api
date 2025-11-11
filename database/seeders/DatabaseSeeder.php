<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\Brand;
use App\Models\Notification;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Voucher;
use App\Models\Transaction;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Notifications\Customer\PaymentReminderNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Eloquent\Factories\Sequence;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Load city and province list once
        // $provinces = [];
        // $citiesByProvince = [];

        // if (($open = fopen(storage_path('app/public/wilayah.csv'), "r")) !== false) {
        //     while (($data = fgetcsv($open, 1000, ",")) !== false) {
        //         $current = explode(',', trim($data[0]));
        //         $code = $current[0];
        //         $name = $current[1];
        //         if (strlen($code) === 2) {
        //             $provinces[] = [
        //                 'id' => $code,
        //                 'name' => $name
        //             ];
        //         } elseif (strlen($code) === 5) {
        //             $provinceCode = substr($code, 0, 2);
        //             $citiesByProvince[$provinceCode][] = [
        //                 'id' => $code,
        //                 'name' => $name
        //             ];
        //         }
        //     }
        //     fclose($open);
        // }
        // // for Customer, UserAddress factory also creates user 
        // UserAddress::factory()->count(20)->state(new Sequence(function () use ($provinces, $citiesByProvince) {
        //     $randomProvince = fake()->randomElement($provinces);
        //     $provinceId = $randomProvince['id'];
        //     $provinceName = $randomProvince['name'];
        //     $randomCity = fake()->randomElement($citiesByProvince[$provinceId])['name'];
        //     return ['province' => $provinceName, 'city' => $randomCity];
        // }))->create();

        // Admin
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'sahcadmin',
            'email' => 'admin@test.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'phone' => '1234567890',
        ]);

        $admin->addMediaFromUrl('https://png.pngtree.com/png-vector/20240601/ourmid/pngtree-casual-man-flat-design-avatar-profile-picture-vector-png-image_12593008.png')->preservingOriginal()
            ->toMediaCollection('user/profile_picture');

        // Super Admin
        $admin = User::create([
            'name' => 'Super',
            'username' => 'sahcsuper',
            'email' => 'super@test.com',
            'password' => Hash::make('password'),
            'role' => 'superadmin',
            'phone' => '12345678901',
        ]);
        $admin->addMediaFromUrl('https://png.pngtree.com/png-vector/20240601/ourmid/pngtree-casual-man-flat-design-avatar-profile-picture-vector-png-image_12593008.png')->preservingOriginal()
            ->toMediaCollection('user/profile_picture');

        $this->call(ProductCategorySeeder::class);
        $this->call(ProductTagSeeder::class);

        $this->call(BrandSeeder::class);
        $this->call(ProductSeeder::class);

        $this->call(VoucherSeeder::class);
        // $this->call(TransactionSeeder::class);
        $this->call(BannerSeeder::class);

    }
}
