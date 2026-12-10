<?php

namespace Database\Seeders;

use App\Models\OrderStatus;
use App\Models\WhatsappTemplate;
use Illuminate\Database\Seeder;

/** Base data every installation needs. Contains no users and no passwords. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $i = 0;
        foreach (OrderStatus::SYSTEM as $key => [$en, $fr, $ar, $color]) {
            OrderStatus::firstOrCreate(['key' => $key], [
                'label_en' => $en, 'label_fr' => $fr, 'label_ar' => $ar, 'color' => $color, 'sort' => $i++,
            ]);
        }
        OrderStatus::flush();
        WhatsappTemplate::firstOrCreate(['product_id' => null], ['body' => WhatsappTemplate::DEFAULT_BODY]);
    }
}
