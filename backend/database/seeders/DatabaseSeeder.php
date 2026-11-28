<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $samples = [
            ['ORD-1001','Aarav Mehta','aarav@example.test','9876500001','12 Riverfront Road','', 'Ahmedabad','Gujarat','380001','IN','processed'],
            ['ORD-1002','Diya Shah','diya@example.test','9876500002','44 Satellite Main Road','Flat 3','Ahmedabad','Gujarat','380015','IN','processed'],
            ['ORD-1003','Kabir Patel','kabir@example.test','9876500003','8 FC Road','','Pune','Maharashtra','411004','IN','pending'],
            ['ORD-1004','Mira Joshi','mira@example.test','9876500004','21 MG Road','','Vadodara','Gujarat','390001','IN','processed'],
            ['ORD-1005','Ishaan Desai','ishaan@example.test','9876500005','17 Law Garden','','Ahmedabad','Gujarat','380006','IN','cancelled'],
            ['ORD-1006','Anaya Rao','anaya@example.test','9876500006','5 Indiranagar','','Bengaluru','Karnataka','560038','IN','processed'],
        ];
        foreach ($samples as $row) {
            $order = Order::firstOrCreate(['order_number' => $row[0]], [
                'customer_name'=>$row[1], 'customer_email'=>$row[2], 'customer_phone'=>$row[3], 'shipping_address_line1'=>$row[4],
                'shipping_address_line2'=>$row[5] ?: null, 'shipping_city'=>$row[6], 'shipping_state'=>$row[7], 'shipping_postal_code'=>$row[8], 'shipping_country'=>$row[9],
                'status'=>$row[10], 'processed_at'=>$row[10] === 'processed' ? now()->subDays(2) : null,
            ]);

            $products = [
                ['SKU-TSHIRT-01', 'Classic Cotton T-Shirt', 3, 499.00],
                ['SKU-JEANS-02', 'Regular Fit Jeans', 2, 1299.00],
                ['SKU-SHOES-03', 'Everyday Sneakers', 1, 1899.00],
            ];
            foreach ($products as [$sku, $name, $quantity, $price]) {
                OrderItem::firstOrCreate(['order_id' => $order->id, 'sku' => $sku], [
                    'product_name' => $name, 'quantity' => $quantity, 'unit_price' => $price,
                ]);
            }
        }
    }
}
