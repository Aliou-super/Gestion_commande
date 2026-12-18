<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Administrateur',
                'password' => 'Admin@1234',
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $alimentation = Category::query()->updateOrCreate(
            ['slug' => 'alimentation'],
            [
                'name' => 'Alimentation',
                'description' => 'Produits alimentaires et essentiels du quotidien.',
                'color' => '#16a34a',
                'is_active' => true,
            ]
        );

        $boissons = Category::query()->updateOrCreate(
            ['slug' => 'boissons'],
            [
                'name' => 'Boissons',
                'description' => 'Eaux et boissons.',
                'color' => '#0ea5e9',
                'is_active' => true,
            ]
        );

        $products = [
            [
                'name' => 'Riz parfum� 25 kg',
                'reference' => 'ALI-RIZ-001',
                'price' => 18500,
                'cost_price' => 15000,
                'stock' => 40,
                'stock_alert' => 5,
                'image' => 'images/products/riz-25kg.jpg',
                'description' => 'Sac de riz parfum� de 25 kg, id�al pour toute la famille.',
                'categories' => [$alimentation->id],
            ],
            [
                'name' => 'Huile v�g�tale 5 L',
                'reference' => 'ALI-HUI-001',
                'price' => 7500,
                'cost_price' => 6000,
                'stock' => 60,
                'stock_alert' => 8,
                'image' => 'images/products/huile-5l.jpg',
                'description' => 'Bidon d�huile v�g�tale 5 litres pour la cuisine quotidienne.',
                'categories' => [$alimentation->id],
            ],
            [
                'name' => 'Sucre en poudre 1 kg',
                'reference' => 'ALI-SUC-001',
                'price' => 1200,
                'cost_price' => 900,
                'stock' => 100,
                'stock_alert' => 15,
                'image' => 'images/products/sucre-1kg.jpg',
                'description' => 'Sucre en poudre, paquet de 1 kg.',
                'categories' => [$alimentation->id],
            ],
            [
                'name' => 'Lait en poudre 400 g',
                'reference' => 'ALI-LAI-001',
                'price' => 3500,
                'cost_price' => 2800,
                'stock' => 50,
                'stock_alert' => 10,
                'image' => 'images/products/lait-en-poudre.jpg',
                'description' => 'Lait en poudre enrichi, bo�te de 400 g.',
                'categories' => [$alimentation->id],
            ],
            [
                'name' => 'Spaghetti 500 g',
                'reference' => 'ALI-PAT-001',
                'price' => 750,
                'cost_price' => 500,
                'stock' => 120,
                'stock_alert' => 20,
                'image' => 'images/products/pates-500g.jpg',
                'description' => 'Paquet de spaghetti 500 g, cuisson rapide.',
                'categories' => [$alimentation->id],
            ],
            [
                'name' => 'Eau min�rale 1,5 L',
                'reference' => 'BOI-EAU-001',
                'price' => 500,
                'cost_price' => 300,
                'stock' => 200,
                'stock_alert' => 30,
                'image' => 'images/products/eau-minerale.jpg',
                'description' => 'Bouteille d�eau min�rale 1,5 litre.',
                'categories' => [$boissons->id, $alimentation->id],
            ],
        ];

        foreach ($products as $data) {
            $categoryIds = $data['categories'];
            unset($data['categories']);

            $product = Product::query()->updateOrCreate(
                ['reference' => $data['reference']],
                $data + [
                    'slug' => Str::slug($data['name']),
                    'is_active' => true,
                ]
            );
            $product->categories()->sync($categoryIds);
        }

        $this->command?->info('Compte administrateur et catalogue alimentaire cr��s.');
        $this->command?->info('Admin : admin@example.com / Admin@1234');
    }
}
