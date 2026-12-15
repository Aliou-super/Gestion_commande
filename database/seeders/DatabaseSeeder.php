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

        $demoUser = User::query()->updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Utilisateur Démo',
                'password' => 'User@1234',
                'role' => UserRole::User,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $categories = collect([
            ['name' => 'Informatique', 'color' => '#4f46e5', 'description' => 'Ordinateurs, écrans et périphériques.'],
            ['name' => 'Accessoires', 'color' => '#0ea5e9', 'description' => 'Souris, claviers, câbles et sacoches.'],
            ['name' => 'Mobilier', 'color' => '#d97706', 'description' => 'Bureaux, sièges et rangements.'],
            ['name' => 'Audio', 'color' => '#059669', 'description' => 'Casques, enceintes et microphones.'],
            ['name' => 'Papeterie', 'color' => '#7c3aed', 'description' => 'Carnets, stylos et fournitures de bureau.'],
        ])->mapWithKeys(function (array $data) {
            $category = Category::query()->create([
                'name' => $data['name'],
                'slug' => Str::slug($data['name']),
                'description' => $data['description'],
                'color' => $data['color'],
                'is_active' => true,
            ]);

            return [$category->name => $category];
        });

        $productsData = [
            [
                'name' => 'Ordinateur portable Pro 14',
                'reference' => 'PRD-INFO-001',
                'price' => 1299.00,
                'cost_price' => 980.00,
                'stock' => 24,
                'stock_alert' => 5,
                'categories' => ['Informatique'],
                'description' => 'Ultraportable 14 pouces, 16 Go de RAM, SSD 512 Go, garantie 2 ans.',
            ],
            [
                'name' => 'Écran 27 pouces QHD',
                'reference' => 'PRD-INFO-002',
                'price' => 349.90,
                'cost_price' => 250.00,
                'stock' => 18,
                'stock_alert' => 4,
                'categories' => ['Informatique', 'Accessoires'],
                'description' => 'Dalle IPS 2560 × 1440, 75 Hz, connectique HDMI et DisplayPort.',
            ],
            [
                'name' => 'Clavier mécanique compact',
                'reference' => 'PRD-ACC-001',
                'price' => 89.90,
                'cost_price' => 55.00,
                'stock' => 40,
                'stock_alert' => 8,
                'categories' => ['Accessoires', 'Informatique'],
                'description' => 'Clavier 75 %, switches rouges, rétroéclairage blanc.',
            ],
            [
                'name' => 'Souris ergonomique sans fil',
                'reference' => 'PRD-ACC-002',
                'price' => 49.90,
                'cost_price' => 28.00,
                'stock' => 65,
                'stock_alert' => 10,
                'categories' => ['Accessoires'],
                'description' => 'Souris verticale, récepteur USB et Bluetooth, autonomie 6 mois.',
            ],
            [
                'name' => 'Sacoche ordinateur 15 pouces',
                'reference' => 'PRD-ACC-003',
                'price' => 39.90,
                'cost_price' => 21.50,
                'stock' => 30,
                'stock_alert' => 6,
                'categories' => ['Accessoires'],
                'description' => 'Tissu déperlant, compartiment rembourré, bandoulière amovible.',
            ],
            [
                'name' => 'Fauteuil de bureau ergonomique',
                'reference' => 'PRD-MOB-001',
                'price' => 259.00,
                'cost_price' => 175.00,
                'stock' => 12,
                'stock_alert' => 3,
                'categories' => ['Mobilier'],
                'description' => 'Assise réglable, soutien lombaire, accoudoirs 3D, roulettes silencieuses.',
            ],
            [
                'name' => 'Bureau assis-debout',
                'reference' => 'PRD-MOB-002',
                'price' => 499.00,
                'cost_price' => 340.00,
                'stock' => 8,
                'stock_alert' => 2,
                'categories' => ['Mobilier'],
                'description' => 'Plateau 140 × 70 cm, motorisation électrique, mémoire de hauteur.',
            ],
            [
                'name' => 'Casque audio Bluetooth ANC',
                'reference' => 'PRD-AUD-001',
                'price' => 179.00,
                'cost_price' => 115.00,
                'stock' => 22,
                'stock_alert' => 5,
                'categories' => ['Audio', 'Accessoires'],
                'description' => 'Réduction de bruit active, 30 h d’autonomie, micro intégré.',
            ],
            [
                'name' => 'Enceinte de bureau compacte',
                'reference' => 'PRD-AUD-002',
                'price' => 69.90,
                'cost_price' => 42.00,
                'stock' => 15,
                'stock_alert' => 4,
                'categories' => ['Audio'],
                'description' => 'Paire stéréo USB-C, réglage du volume, finition bois.',
            ],
            [
                'name' => 'Carnet de notes A5',
                'reference' => 'PRD-PAP-001',
                'price' => 12.50,
                'cost_price' => 5.20,
                'stock' => 120,
                'stock_alert' => 20,
                'categories' => ['Papeterie'],
                'description' => 'Carnet relié, 160 pages lignées, papier 100 g/m².',
            ],
            [
                'name' => 'Stylo plume métal',
                'reference' => 'PRD-PAP-002',
                'price' => 34.00,
                'cost_price' => 18.00,
                'stock' => 45,
                'stock_alert' => 10,
                'categories' => ['Papeterie'],
                'description' => 'Corps en aluminium brossé, plume moyenne, convertisseur inclus.',
            ],
            [
                'name' => 'Webcam Full HD',
                'reference' => 'PRD-INFO-003',
                'price' => 79.90,
                'cost_price' => 48.00,
                'stock' => 5,
                'stock_alert' => 6,
                'categories' => ['Informatique', 'Accessoires'],
                'description' => 'Capteur 1080p, autofocus, double micro antibruit.',
            ],
        ];

        $products = collect($productsData)->mapWithKeys(function (array $data) use ($categories, $stock, $admin) {
            $categoryNames = $data['categories'];
            unset($data['categories']);

            $initialStock = $data['stock'];
            $data['stock'] = 0;
            $data['slug'] = Str::slug($data['name']);
            $data['is_active'] = true;
            $data['image'] = 'images/products/' . strtolower($data['reference']) . '.svg';

            $product = Product::query()->create($data);
            $product->categories()->sync(
                collect($categoryNames)->map(fn (string $name) => $categories[$name]->id)->all()
            );
            $stock->initial($product, $initialStock, $admin);

            return [$product->reference => $product];
        });

        $clientsData = [
            ['first_name' => 'Camille', 'last_name' => 'Martin', 'company' => 'Atelier Martin', 'city' => 'Lyon', 'email' => 'camille.martin@example.com', 'phone' => '+33 6 12 34 56 78', 'address' => '18 rue des Fleurs'],
            ['first_name' => 'Thomas', 'last_name' => 'Bernard', 'company' => 'Bernard Conseil', 'city' => 'Paris', 'email' => 'thomas.bernard@example.com', 'phone' => '+33 6 23 45 67 89', 'address' => '5 avenue de la République'],
            ['first_name' => 'Léa', 'last_name' => 'Dubois', 'company' => null, 'city' => 'Bordeaux', 'email' => 'lea.dubois@example.com', 'phone' => '+33 6 34 56 78 90', 'address' => '32 cours Victor Hugo'],
            ['first_name' => 'Hugo', 'last_name' => 'Moreau', 'company' => 'Studio Moreau', 'city' => 'Lille', 'email' => 'hugo.moreau@example.com', 'phone' => '+33 6 45 67 89 01', 'address' => '7 place du Théâtre'],
            ['first_name' => 'Manon', 'last_name' => 'Lefèvre', 'company' => 'Lefèvre & Fils', 'city' => 'Nantes', 'email' => 'manon.lefevre@example.com', 'phone' => '+33 6 56 78 90 12', 'address' => '21 rue Crébillon'],
            ['first_name' => 'Nathan', 'last_name' => 'Roux', 'company' => 'Roux Digital', 'city' => 'Toulouse', 'email' => 'nathan.roux@example.com', 'phone' => '+33 6 67 89 01 23', 'address' => '14 allée Jean Jaurès'],
            ['first_name' => 'Chloé', 'last_name' => 'Fournier', 'company' => null, 'city' => 'Strasbourg', 'email' => 'chloe.fournier@example.com', 'phone' => '+33 6 78 90 12 34', 'address' => '3 quai des Bateliers'],
            ['first_name' => 'Louis', 'last_name' => 'Girard', 'company' => 'Girard Éditions', 'city' => 'Marseille', 'email' => 'louis.girard@example.com', 'phone' => '+33 6 89 01 23 45', 'address' => '27 rue Paradis'],
        ];

        $clients = collect($clientsData)->map(function (array $data) {
            return Client::query()->create($data + [
                'code' => Client::nextCode(),
                'notes' => null,
                'image' => 'images/clients/' . Str::slug($data['first_name'] . ' ' . $data['last_name']) . '.svg',
                'is_active' => true,
            ]);
        });

        // Fiche client liée au compte de démonstration user@example.com.
        $demoClient = $demoUser->ensureClient();
        $demoClient->update([
            'first_name' => 'Utilisateur',
            'last_name' => 'Démo',
            'company' => 'Démo SARL',
            'phone' => '+33 6 00 00 00 00',
            'address' => '1 place de la Démo',
            'city' => 'Paris',
            'image' => 'images/clients/utilisateur-demo.svg',
        ]);
        $clients->push($demoClient);

        $scenarios = [
            ['client' => 8, 'items' => ['PRD-INFO-001' => 1, 'PRD-ACC-001' => 1], 'scenario' => 'delivered_full', 'days' => 21],
            ['client' => 1, 'items' => ['PRD-MOB-001' => 2, 'PRD-MOB-002' => 1], 'scenario' => 'delivered_refunded', 'days' => 18],
            ['client' => 2, 'items' => ['PRD-AUD-001' => 1, 'PRD-PAP-001' => 3], 'scenario' => 'shipped_partial', 'days' => 14],
            ['client' => 3, 'items' => ['PRD-INFO-002' => 2], 'scenario' => 'preparing_full', 'days' => 10],
            ['client' => 4, 'items' => ['PRD-ACC-002' => 3, 'PRD-ACC-003' => 1, 'PRD-PAP-002' => 2], 'scenario' => 'confirmed_partial', 'days' => 8],
            ['client' => 5, 'items' => ['PRD-INFO-003' => 1], 'scenario' => 'cancelled_refund', 'days' => 6],
            ['client' => 6, 'items' => ['PRD-AUD-002' => 2, 'PRD-PAP-001' => 5], 'scenario' => 'confirmed_unpaid', 'days' => 4],
            ['client' => 7, 'items' => ['PRD-INFO-001' => 1, 'PRD-INFO-002' => 1, 'PRD-AUD-001' => 1], 'scenario' => 'pending', 'days' => 2],
            ['client' => 8, 'items' => ['PRD-MOB-002' => 1], 'scenario' => 'confirmed_partial', 'days' => 1],
            ['client' => 2, 'items' => ['PRD-PAP-002' => 4, 'PRD-ACC-001' => 2], 'scenario' => 'cancelled', 'days' => 12],
        ];

        foreach ($scenarios as $index => $config) {
            $client = $clients[$config['client']];
            $creator = $client->user_id ? (User::query()->find($client->user_id) ?? $admin) : $admin;
            $items = [];

            foreach ($config['items'] as $reference => $quantity) {
                $items[] = [
                    'product_id' => $products[$reference]->id,
                    'quantity' => $quantity,
                ];
            }

            $orderDate = now()->subDays($config['days']);

            $order = $orders->create([
                'client_id' => $client->id,
                'order_date' => $orderDate->toDateString(),
                'expected_delivery_date' => $orderDate->copy()->addDays(5)->toDateString(),
                'discount' => $index % 4 === 0 ? 20 : 0,
                'tax' => 0,
                'notes' => $index === 7 ? 'Livraison au 3e étage, prévoir un créneau le matin.' : null,
            ], $items, $creator);

            match ($config['scenario']) {
                'confirmed_unpaid' => $orders->confirm($order, $admin),
                'confirmed_partial' => tap($orders->confirm($order, $admin), function ($confirmed) use ($orders, $payments, $creator, $admin) {
                    $payments->record($confirmed, ['amount' => round((float) $confirmed->total / 2, 2), 'method' => 'card', 'paid_at' => now()], $creator);
                }),
                'preparing_full' => tap($orders->confirm($order, $admin), function ($confirmed) use ($orders, $payments, $creator, $admin) {
                    $orders->advance($confirmed, $admin);
                    $payments->record($confirmed->fresh(), ['amount' => (float) $confirmed->total, 'method' => 'transfer', 'paid_at' => now()], $creator);
                }),
                'shipped_partial' => tap($orders->confirm($order, $admin), function ($confirmed) use ($orders, $payments, $creator, $admin) {
                    $orders->advance($confirmed, $admin);
                    $orders->advance($confirmed->fresh(), $admin);
                    $payments->record($confirmed->fresh(), ['amount' => round((float) $confirmed->total / 2, 2), 'method' => 'cash', 'paid_at' => now()], $creator);
                }),
                'delivered_full' => tap($orders->confirm($order, $admin), function ($confirmed) use ($orders, $payments, $creator, $admin) {
                    $orders->advance($confirmed, $admin);
                    $orders->advance($confirmed->fresh(), $admin);
                    $orders->advance($confirmed->fresh(), $admin);
                    $payments->record($confirmed->fresh(), ['amount' => (float) $confirmed->total, 'method' => 'transfer', 'paid_at' => now()], $creator);
                }),
                'delivered_refunded' => tap($orders->confirm($order, $admin), function ($confirmed) use ($orders, $payments, $creator, $admin) {
                    $orders->advance($confirmed, $admin);
                    $orders->advance($confirmed->fresh(), $admin);
                    $orders->advance($confirmed->fresh(), $admin);
                    $payments->record($confirmed->fresh(), ['amount' => (float) $confirmed->total, 'method' => 'transfer', 'paid_at' => now()], $creator);
                    $payments->refund($confirmed->fresh(), ['amount' => (float) $confirmed->total, 'method' => 'transfer', 'paid_at' => now(), 'notes' => 'Remboursement intégral de démonstration.'], $admin);
                }),
                'cancelled_refund' => tap($orders->confirm($order, $admin), function ($confirmed) use ($orders, $payments, $creator, $admin) {
                    $payments->record($confirmed, ['amount' => round((float) $confirmed->total / 2, 2), 'method' => 'card', 'paid_at' => now()], $creator);
                    $orders->cancel($confirmed->fresh(), $admin, 'Client injoignable, annulation après encaissement partiel.', true, 'card');
                }),
                'cancelled' => tap($orders->confirm($order, $admin), function ($confirmed) use ($orders, $admin) {
                    $orders->cancel($confirmed, $admin, 'Produit indisponible chez le fournisseur.');
                }),
                default => null,
            };
        }

        // Quelques mouvements manuels pour illustrer entrées et ajustements d'inventaire.
        $stock->adjust($products['PRD-ACC-002'], [
            'type' => 'in',
            'quantity' => 20,
            'reason' => 'Réception fournisseur',
            'notes' => 'Bon de livraison BL-2026-0142',
        ], $admin);

        $stock->adjust($products['PRD-PAP-001'], [
            'type' => 'adjustment',
            'quantity' => 118,
            'reason' => 'Inventaire mensuel',
            'notes' => 'Écart de 2 unités constaté lors du comptage.',
        ], $admin);

        $this->command?->info('Données de démonstration créées.');
        $this->command?->info('Admin : admin@example.com / Admin@1234');
        $this->command?->info('Utilisateur : user@example.com / User@1234');
    }
}
