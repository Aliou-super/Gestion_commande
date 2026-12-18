<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Client;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /** @var OrderService $orders */
        $orders = app(OrderService::class);
        /** @var PaymentService $payments */
        $payments = app(PaymentService::class);
        /** @var StockService $stock */
        $stock = app(StockService::class);

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Administrateur',
                'password' => 'Admin@1234',
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $categories = collect([
            ['name' => 'C�r�ales & F�culents', 'color' => '#d97706', 'description' => 'Riz, p�tes, farine et f�culents.'],
            ['name' => 'Huiles & Condiments', 'color' => '#65a30d', 'description' => 'Huiles, sauces, sel et condiments.'],
            ['name' => '�picerie sucr�e', 'color' => '#db2777', 'description' => 'Sucre, biscuits, caf� et th�.'],
            ['name' => 'Produits laitiers', 'color' => '#0ea5e9', 'description' => 'Lait, beurre et produits frais.'],
            ['name' => 'Boissons', 'color' => '#2563eb', 'description' => 'Eaux, jus et boissons.'],
            ['name' => 'Conserves', 'color' => '#ea580c', 'description' => 'Conserves et produits pr�ts � cuisiner.'],
        ])->mapWithKeys(function (array $data) {
            $category = Category::query()->updateOrCreate(
                ['slug' => Str::slug($data['name'])],
                [
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'color' => $data['color'],
                    'is_active' => true,
                ]
            );

            return [$category->name => $category];
        });

        $productsData = [
            ['name' => 'Riz parfum� 25 kg', 'reference' => 'ALI-RIZ-001', 'price' => 18500, 'cost_price' => 15000, 'stock' => 40, 'stock_alert' => 5, 'categories' => ['C�r�ales & F�culents'], 'image' => 'images/products/riz-25kg.jpg', 'description' => 'Sac de riz parfum� de 25 kg, id�al pour la famille.'],
            ['name' => 'Riz bris� 25 kg', 'reference' => 'ALI-RIZ-002', 'price' => 16500, 'cost_price' => 13500, 'stock' => 35, 'stock_alert' => 5, 'categories' => ['C�r�ales & F�culents'], 'image' => 'images/products/riz-25kg.jpg', 'description' => 'Sac de riz bris� 25 kg, �conomique et savoureux.'],
            ['name' => 'Spaghetti 500 g', 'reference' => 'ALI-PAT-001', 'price' => 750, 'cost_price' => 500, 'stock' => 120, 'stock_alert' => 20, 'categories' => ['C�r�ales & F�culents'], 'image' => 'images/products/pates-500g.jpg', 'description' => 'Paquet de spaghetti 500 g, cuisson rapide.'],
            ['name' => 'Macaroni 500 g', 'reference' => 'ALI-PAT-002', 'price' => 800, 'cost_price' => 550, 'stock' => 100, 'stock_alert' => 15, 'categories' => ['C�r�ales & F�culents'], 'image' => 'images/products/pates-500g.jpg', 'description' => 'Macaroni 500 g, parfait pour les gratins et sauces.'],
            ['name' => 'Farine de bl� 1 kg', 'reference' => 'ALI-FAR-001', 'price' => 900, 'cost_price' => 650, 'stock' => 80, 'stock_alert' => 10, 'categories' => ['C�r�ales & F�culents'], 'image' => 'images/products/farine-1kg.jpg', 'description' => 'Farine de bl� tendre 1 kg pour p�tisserie et cuisine.'],
            ['name' => 'Huile v�g�tale 5 L', 'reference' => 'ALI-HUI-001', 'price' => 7500, 'cost_price' => 6000, 'stock' => 60, 'stock_alert' => 8, 'categories' => ['Huiles & Condiments'], 'image' => 'images/products/huile-5l.jpg', 'description' => 'Bidon d�huile v�g�tale 5 litres pour la cuisine quotidienne.'],
            ['name' => 'Huile v�g�tale 1 L', 'reference' => 'ALI-HUI-002', 'price' => 1800, 'cost_price' => 1400, 'stock' => 90, 'stock_alert' => 12, 'categories' => ['Huiles & Condiments'], 'image' => 'images/products/huile-5l.jpg', 'description' => 'Bouteille d�huile v�g�tale 1 litre.'],
            ['name' => 'Mayonnaise 500 g', 'reference' => 'ALI-MAY-001', 'price' => 2000, 'cost_price' => 1500, 'stock' => 45, 'stock_alert' => 8, 'categories' => ['Huiles & Condiments'], 'image' => 'images/products/mayonnaise.jpg', 'description' => 'Mayonnaise onctueuse, pot de 500 g.'],
            ['name' => 'Tomate concentr�e 400 g', 'reference' => 'ALI-TOM-001', 'price' => 700, 'cost_price' => 450, 'stock' => 150, 'stock_alert' => 20, 'categories' => ['Conserves', 'Huiles & Condiments'], 'image' => 'images/products/tomate-concentre.jpg', 'description' => 'Concentr� de tomate 400 g, base id�ale pour sauces.'],
            ['name' => 'Sardines � l�huile', 'reference' => 'ALI-SAR-001', 'price' => 1200, 'cost_price' => 850, 'stock' => 70, 'stock_alert' => 10, 'categories' => ['Conserves'], 'image' => 'images/products/sardines.jpg', 'description' => 'Sardines � l�huile v�g�tale, bo�te de conserve.'],
            ['name' => 'Sucre en poudre 1 kg', 'reference' => 'ALI-SUC-001', 'price' => 1200, 'cost_price' => 900, 'stock' => 100, 'stock_alert' => 15, 'categories' => ['�picerie sucr�e'], 'image' => 'images/products/sucre-1kg.jpg', 'description' => 'Sucre en poudre, paquet de 1 kg.'],
            ['name' => 'Caf� soluble 100 g', 'reference' => 'ALI-CAF-001', 'price' => 3500, 'cost_price' => 2600, 'stock' => 55, 'stock_alert' => 10, 'categories' => ['�picerie sucr�e', 'Boissons'], 'image' => 'images/products/cafe.jpg', 'description' => 'Caf� soluble 100 g, ar�me intense.'],
            ['name' => 'Th� en sachets (25)', 'reference' => 'ALI-THE-001', 'price' => 1500, 'cost_price' => 1000, 'stock' => 65, 'stock_alert' => 10, 'categories' => ['�picerie sucr�e', 'Boissons'], 'image' => 'images/products/the.jpg', 'description' => 'Bo�te de 25 sachets de th�.'],
            ['name' => 'Biscuits beurre 200 g', 'reference' => 'ALI-BIS-001', 'price' => 1000, 'cost_price' => 700, 'stock' => 85, 'stock_alert' => 15, 'categories' => ['�picerie sucr�e'], 'image' => 'images/products/biscuits.jpg', 'description' => 'Biscuits au beurre croustillants, paquet de 200 g.'],
            ['name' => 'Lait en poudre 400 g', 'reference' => 'ALI-LAI-001', 'price' => 3500, 'cost_price' => 2800, 'stock' => 50, 'stock_alert' => 10, 'categories' => ['Produits laitiers'], 'image' => 'images/products/lait-en-poudre.jpg', 'description' => 'Lait en poudre enrichi, bo�te de 400 g.'],
            ['name' => 'Lait liquide 1 L', 'reference' => 'ALI-LAI-002', 'price' => 1200, 'cost_price' => 900, 'stock' => 60, 'stock_alert' => 10, 'categories' => ['Produits laitiers', 'Boissons'], 'image' => 'images/products/lait-liquide.jpg', 'description' => 'Lait liquide UHT 1 litre.'],
            ['name' => 'Beurre 250 g', 'reference' => 'ALI-BEU-001', 'price' => 2200, 'cost_price' => 1700, 'stock' => 35, 'stock_alert' => 6, 'categories' => ['Produits laitiers'], 'image' => 'images/products/beurre.jpg', 'description' => 'Beurre doux 250 g.'],
            ['name' => 'Eau min�rale 1,5 L', 'reference' => 'BOI-EAU-001', 'price' => 500, 'cost_price' => 300, 'stock' => 200, 'stock_alert' => 30, 'categories' => ['Boissons'], 'image' => 'images/products/eau-minerale.jpg', 'description' => 'Bouteille d�eau min�rale 1,5 litre.'],
            ['name' => 'Jus d�orange 1 L', 'reference' => 'BOI-JUS-001', 'price' => 1500, 'cost_price' => 1100, 'stock' => 70, 'stock_alert' => 10, 'categories' => ['Boissons'], 'image' => 'images/products/jus-orange.jpg', 'description' => 'Jus d�orange 1 litre, go�t fruit�.'],
            ['name' => 'Pain de mie 500 g', 'reference' => 'ALI-PAI-001', 'price' => 1500, 'cost_price' => 1000, 'stock' => 30, 'stock_alert' => 5, 'categories' => ['C�r�ales & F�culents'], 'image' => 'images/products/pain-mie.jpg', 'description' => 'Pain de mie moelleux, paquet de 500 g.'],
        ];

        $products = collect($productsData)->mapWithKeys(function (array $data) use ($categories, $stock, $admin) {
            $categoryNames = $data['categories'];
            unset($data['categories']);

            $initialStock = (int) $data['stock'];
            $data['stock'] = 0;
            $data['slug'] = Str::slug($data['name']);
            $data['is_active'] = true;

            $product = Product::query()->updateOrCreate(
                ['reference' => $data['reference']],
                $data
            );

            $product->categories()->sync(
                collect($categoryNames)->map(fn (string $name) => $categories[$name]->id)->all()
            );

            $stock->initial($product, $initialStock, $admin);

            return [$product->reference => $product->fresh()];
        });

        $clientsData = [
            ['first_name' => 'Awa', 'last_name' => 'Traor�', 'company' => 'Boutique Awa', 'city' => 'Abidjan', 'email' => 'awa.traore@example.com', 'phone' => '+225 07 00 00 01', 'address' => 'Cocody, Riviera 2'],
            ['first_name' => 'Kouadio', 'last_name' => 'Konan', 'company' => null, 'city' => 'Abidjan', 'email' => 'kouadio.konan@example.com', 'phone' => '+225 05 00 00 02', 'address' => 'Yopougon, Maroc'],
            ['first_name' => 'Mariam', 'last_name' => 'Coulibaly', 'company' => '�picerie Mariam', 'city' => 'Bouak�', 'email' => 'mariam.coulibaly@example.com', 'phone' => '+225 07 00 00 03', 'address' => 'Quartier Commerce'],
            ['first_name' => 'Jean', 'last_name' => 'Koffi', 'company' => null, 'city' => 'Daloa', 'email' => 'jean.koffi@example.com', 'phone' => '+225 01 00 00 04', 'address' => 'Centre-ville'],
            ['first_name' => 'Fatou', 'last_name' => 'Bamba', 'company' => 'Maquis Chez Fatou', 'city' => 'Abidjan', 'email' => 'fatou.bamba@example.com', 'phone' => '+225 05 00 00 05', 'address' => 'Adjam�, March�'],
            ['first_name' => 'Yao', 'last_name' => 'N�Guessan', 'company' => 'Superette Yao', 'city' => 'Yamoussoukro', 'email' => 'yao.nguessan@example.com', 'phone' => '+225 07 00 00 06', 'address' => 'Habitat'],
        ];

        $clients = collect($clientsData)->map(function (array $data) {
            return Client::query()->updateOrCreate(
                ['email' => $data['email']],
                $data + [
                    'code' => Client::query()->where('email', $data['email'])->value('code') ?? Client::nextCode(),
                    'notes' => null,
                    'is_active' => true,
                ]
            );
        })->values();

        $scenarios = [
            ['client' => 0, 'items' => ['ALI-RIZ-001' => 2, 'ALI-HUI-001' => 1, 'ALI-SUC-001' => 5], 'scenario' => 'delivered_full', 'days' => 12, 'method' => 'orange_money'],
            ['client' => 1, 'items' => ['ALI-PAT-001' => 10, 'ALI-TOM-001' => 12, 'ALI-SAR-001' => 6], 'scenario' => 'shipped_partial', 'days' => 7, 'method' => 'mtn_momo'],
            ['client' => 2, 'items' => ['ALI-LAI-001' => 4, 'ALI-CAF-001' => 2, 'ALI-BIS-001' => 6], 'scenario' => 'confirmed_unpaid', 'days' => 3, 'method' => 'wave'],
            ['client' => 3, 'items' => ['BOI-EAU-001' => 20, 'BOI-JUS-001' => 6], 'scenario' => 'pending', 'days' => 1, 'method' => 'cash'],
            ['client' => 4, 'items' => ['ALI-RIZ-002' => 3, 'ALI-HUI-002' => 5, 'ALI-MAY-001' => 3], 'scenario' => 'preparing_full', 'days' => 5, 'method' => 'transfer'],
            ['client' => 5, 'items' => ['ALI-PAI-001' => 10, 'ALI-BEU-001' => 4, 'ALI-LAI-002' => 10], 'scenario' => 'delivered_full', 'days' => 15, 'method' => 'cash'],
            ['client' => 0, 'items' => ['ALI-THE-001' => 3, 'ALI-SUC-001' => 2], 'scenario' => 'cancelled', 'days' => 9, 'method' => 'cash'],
            ['client' => 2, 'items' => ['ALI-FAR-001' => 10, 'ALI-HUI-001' => 2], 'scenario' => 'confirmed_partial', 'days' => 2, 'method' => 'moov_money'],
        ];

        foreach ($scenarios as $index => $config) {
            $client = $clients[$config['client']];
            $items = [];
            foreach ($config['items'] as $reference => $quantity) {
                $items[] = ['product_id' => $products[$reference]->id, 'quantity' => $quantity];
            }

            $orderDate = now()->subDays($config['days']);
            $order = $orders->create([
                'client_id' => $client->id,
                'order_date' => $orderDate->toDateString(),
                'expected_delivery_date' => $orderDate->copy()->addDays(3)->toDateString(),
                'discount' => 0,
                'tax' => 0,
                'notes' => $index === 3 ? 'Livraison dans l�apr�s-midi.' : null,
            ], $items, $admin);

            match ($config['scenario']) {
                'confirmed_unpaid' => $orders->confirm($order, $admin),
                'confirmed_partial' => tap($orders->confirm($order, $admin), function ($confirmed) use ($payments, $admin, $config) {
                    $payments->record($confirmed, ['amount' => round((float) $confirmed->total / 2, 0), 'method' => $config['method'], 'paid_at' => now()], $admin);
                }),
                'preparing_full' => tap($orders->confirm($order, $admin), function ($confirmed) use ($orders, $payments, $admin, $config) {
                    $orders->advance($confirmed, $admin);
                    $payments->record($confirmed->fresh(), ['amount' => (float) $confirmed->total, 'method' => $config['method'], 'paid_at' => now()], $admin);
                }),
                'shipped_partial' => tap($orders->confirm($order, $admin), function ($confirmed) use ($orders, $payments, $admin, $config) {
                    $orders->advance($confirmed, $admin);
                    $orders->advance($confirmed->fresh(), $admin);
                    $payments->record($confirmed->fresh(), ['amount' => round((float) $confirmed->total / 2, 0), 'method' => $config['method'], 'paid_at' => now()], $admin);
                }),
                'delivered_full' => tap($orders->confirm($order, $admin), function ($confirmed) use ($orders, $payments, $admin, $config) {
                    $orders->advance($confirmed, $admin);
                    $orders->advance($confirmed->fresh(), $admin);
                    $orders->advance($confirmed->fresh(), $admin);
                    $payments->record($confirmed->fresh(), ['amount' => (float) $confirmed->total, 'method' => $config['method'], 'paid_at' => now()], $admin);
                }),
                'cancelled' => tap($orders->confirm($order, $admin), function ($confirmed) use ($orders, $admin) {
                    $orders->cancel($confirmed, $admin, 'Annul� sur demande du client.');
                }),
                default => null,
            };
        }

        $this->command?->info('Catalogue alimentaire, clients, commandes et paiements cr��s.');
        $this->command?->info('Admin : admin@example.com / Admin@1234');
    }
}
