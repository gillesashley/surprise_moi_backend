<?php

/**
 * Local-only catalog for the k6 buyer/seller run.
 * Inserts through the query builder so product observers do not queue embeddings.
 */

use App\Models\Category;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require '/var/www/html/vendor/autoload.php';

$app = require '/var/www/html/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$categories = Category::query()->pluck('id')->all();
if ($categories === []) {
    fwrite(STDERR, "No categories in the local database.\n");
    exit(1);
}

$vendors = User::query()->where('role', 'vendor')->orderBy('id')->limit(20)->get();
$customers = User::query()->where('role', 'customer')->orderBy('id')->limit(40)->get();

if ($vendors->isEmpty() || $customers->isEmpty()) {
    fwrite(STDERR, "Need at least one vendor and one customer.\n");
    exit(1);
}

$now = now();

if (DB::table('products')->count() < 100) {
    foreach ($vendors as $vendor) {
        $shopId = DB::table('shops')->insertGetId([
            'vendor_id' => $vendor->id,
            'category_id' => $categories[array_rand($categories)],
            'name' => 'Load Shop '.$vendor->id,
            'owner_name' => $vendor->name,
            'slug' => 'load-shop-'.$vendor->id.'-'.Str::lower(Str::random(6)),
            'description' => 'Local load-test shop',
            'is_active' => true,
            'location' => 'Accra',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $products = [];
        for ($i = 0; $i < 40; $i++) {
            $products[] = [
                'category_id' => $categories[array_rand($categories)],
                'vendor_id' => $vendor->id,
                'shop_id' => $shopId,
                'slug' => Str::lower(Str::random(16)),
                'name' => 'Gift '.$vendor->id.' '.$i,
                'description' => 'Wrapped gift for the load test catalog',
                'price' => 25 + ($i * 3),
                'currency' => 'GHS',
                'thumbnail' => 'storage/products/load.jpg',
                'stock' => 20,
                'is_available' => true,
                'is_featured' => $i % 8 === 0,
                'rating' => 4.2,
                'reviews_count' => 4,
                'free_delivery' => $i % 3 === 0,
                'delivery_fee' => $i % 3 === 0 ? 0 : 15,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('products')->insert($products);

        $videos = [];
        for ($i = 0; $i < 8; $i++) {
            $videos[] = [
                'vendor_id' => $vendor->id,
                'video_url' => 'waw-videos/'.$vendor->id.'/load-'.$i.'.mp4',
                'thumbnail_url' => 'waw-videos/'.$vendor->id.'/thumbs/load-'.$i.'.jpg',
                'caption' => 'Load test clip '.$i,
                'likes_count' => $i * 3,
                'views_count' => 100 + $i,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('waw_videos')->insert($videos);
    }

    $vendorIds = $vendors->pluck('id')->all();
    $orders = [];
    foreach ($customers as $index => $customer) {
        for ($n = 0; $n < 3; $n++) {
            $vendorId = $vendorIds[($index + $n) % count($vendorIds)];
            $total = 80 + (($index + $n) % 15) * 10;
            $orders[] = [
                'order_number' => 'LD-'.strtoupper(Str::random(12)),
                'user_id' => $customer->id,
                'vendor_id' => $vendorId,
                'subtotal' => $total,
                'discount_amount' => 0,
                'delivery_fee' => 10,
                'total' => $total + 10,
                'currency' => 'GHS',
                'status' => $n === 0 ? 'delivered' : 'pending',
                'payment_status' => $n === 0 ? 'paid' : 'unpaid',
                'delivered_at' => $n === 0 ? $now : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
    }
    foreach (array_chunk($orders, 100) as $chunk) {
        DB::table('orders')->insert($chunk);
    }
}

$buyer = $customers->first();
$seller = $vendors->first();
$buyerToken = $buyer->createToken('k6-buyer')->plainTextToken;
$sellerToken = $seller->createToken('k6-seller')->plainTextToken;

$productId = DB::table('products')->where('is_available', true)->orderBy('id')->value('id');
$shopId = DB::table('shops')->where('vendor_id', $seller->id)->orderBy('id')->value('id')
    ?? DB::table('shops')->orderBy('id')->value('id');

file_put_contents('/tmp/k6.env', implode("\n", [
    'BASE_URL=http://127.0.0.1:8082',
    'BUYER_TOKEN='.$buyerToken,
    'SELLER_TOKEN='.$sellerToken,
    'PRODUCT_ID='.$productId,
    'SHOP_ID='.$shopId,
    '',
]));

echo json_encode([
    'products' => DB::table('products')->count(),
    'shops' => DB::table('shops')->count(),
    'orders' => DB::table('orders')->count(),
    'waw_videos' => DB::table('waw_videos')->count(),
    'product_id' => $productId,
    'shop_id' => $shopId,
    'buyer_id' => $buyer->id,
    'seller_id' => $seller->id,
], JSON_PRETTY_PRINT), PHP_EOL;
