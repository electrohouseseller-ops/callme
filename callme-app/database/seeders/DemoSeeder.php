<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\OrderIntakeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Sample products, a store and test orders, for trying the app.
 * php artisan db:seed --class=DemoSeeder
 * Demo users get random passwords that are printed once in the terminal.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        foreach ([['Agent Demo', 'agent@demo.test', 'agent'], ['Packer Demo', 'packer@demo.test', 'packer']] as [$name, $email, $role]) {
            if (! User::where('email', $email)->exists()) {
                $password = Str::password(12, symbols: false);
                User::create(compact('name', 'email', 'role', 'password') + ['is_active' => true]);
                $this->command?->info("Demo $role: $email / $password");
            }
        }

        $gel = Product::firstOrCreate(['sku' => 'GEL-01'], [
            'internal_name' => 'Joint gel', 'display_name' => 'جل المفاصل', 'color' => '#16a34a',
            'unit_cost' => 22, 'weight' => 0.2, 'priority' => 1, 'is_active' => true,
        ]);
        if ($gel->offers()->doesntExist()) {
            $gel->offers()->createMany([
                ['qty_paid' => 1, 'qty_free' => 0, 'price' => 149, 'sort' => 0],
                ['qty_paid' => 2, 'qty_free' => 1, 'price' => 249, 'sort' => 1],
                ['qty_paid' => 3, 'qty_free' => 2, 'price' => 349, 'sort' => 2],
            ]);
        }
        $cream = Product::firstOrCreate(['sku' => 'CRM-01'], [
            'internal_name' => 'Face cream', 'display_name' => 'كريم الوجه', 'color' => '#db2777',
            'unit_cost' => 15, 'weight' => 0.15, 'priority' => 2, 'is_active' => true,
        ]);
        if ($cream->offers()->doesntExist()) {
            $cream->offers()->createMany([
                ['qty_paid' => 1, 'qty_free' => 0, 'price' => 129, 'sort' => 0],
                ['qty_paid' => 2, 'qty_free' => 0, 'price' => 199, 'sort' => 1],
            ]);
        }
        if ($gel->upsells()->doesntExist()) {
            $gel->upsells()->create(['name' => 'كريم X', 'price' => 50, 'upsell_product_id' => $cream->id]);
        }

        $store = Store::firstOrCreate(['name' => 'Demo Store'], ['is_active' => true]);
        if ($store->apiKeys()->doesntExist()) {
            $this->command?->info('Demo store API key: '.$store->issueApiKey('demo'));
        }

        $intake = app(OrderIntakeService::class);
        $samples = [
            ['Hassan Alaoui', '0612345678', 'Casablanca', 'Hay Hassani, rue 12', 'GEL-01', 2, ['utm_source' => 'tiktok', 'ttclid' => 'E.C.P.abc']],
            ['Fatima Zahra', '0698765432', 'Rabat', 'Agdal, av. Fal Ould Oumeir', 'CRM-01', 1, ['utm_source' => 'facebook', 'fbclid' => 'IwAR1']],
            ['Youssef B.', '0711223344', 'Marrakech', 'Gueliz', 'GEL-01', 3, ['utm_source' => 'ig', 'utm_medium' => 'paid']],
            ['Bot Order', '12345', 'Nowhere', '', 'GEL-01', 1, []],
        ];
        foreach ($samples as [$name, $phone, $city, $address, $sku, $qty, $utm]) {
            $intake->create([
                'customer_name' => $name, 'phone' => $phone, 'city' => $city, 'address' => $address,
                'items' => [['sku' => $sku, 'quantity' => $qty]],
            ] + $utm, $store, ['via' => 'api']);
        }
    }
}
