<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApiTokenModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $modules = [
            [
                'title' => 'Invoice',
                'slug' => 'invoice',
                'description' => 'Module for handling invoices',
                'children' => [
                    ['title' => 'Create Invoice', 'slug' => 'create-invoice', 'description' => 'Create new invoices'],
                    ['title' => 'View Invoice', 'slug' => 'view-invoice', 'description' => 'View invoices'],
                    ['title' => 'Update Invoice', 'slug' => 'update-invoice', 'description' => 'Update invoices'],
                    ['title' => 'Delete Invoice', 'slug' => 'delete-invoice', 'description' => 'Delete invoices'],
                ],
            ],
            [
                'title' => 'Customer',
                'slug' => 'customer',
                'description' => 'Module for managing customers',
                'children' => [
                    ['title' => 'Add Customer', 'slug' => 'add-customer', 'description' => 'Add new customers'],
                    ['title' => 'Update Customer', 'slug' => 'update-customer', 'description' => 'Update customer details'],
                    ['title' => 'Delete Customer', 'slug' => 'delete-customer', 'description' => 'Delete customer accounts'],
                ],
            ],
            [
                'title' => 'Third Party Integration',
                'slug' => 'third-party-integration',
                'description' => 'Module for third-party integrations',
                'children' => [
                    ['title' => 'Connect Quick Book', 'slug' => 'connect-quick-book', 'description' => 'Connect to Quick Book'],
                    ['title' => 'Connect Odoo', 'slug' => 'connect-odoo', 'description' => 'Connect to Odoo']

                ],
            ],
            [
                'title' => 'Payment Gateway',
                'slug' => 'payment-gateway',
                'description' => 'Module for payment processing',
                'children' => [
                    ['title' => 'Direct Payment', 'slug' => 'direct-payment', 'description' => 'Process direct payments'],
                    ['title' => 'Net-terms', 'slug' => 'net-terms', 'description' => 'Process payments with net-terms']
                ],
            ],
            [
                'title' => 'Subscriptions',
                'slug' => 'subscriptions',
                'description' => 'Module for subscription management',
                'children' => [
                    ['title' => 'Create Subscription', 'slug' => 'create-subscription', 'description' => 'Create new subscriptions'],
                    ['title' => 'Cancel Subscription', 'slug' => 'cancel-subscription', 'description' => 'Cancel existing subscriptions'],
                    ['title' => 'Renew Subscription', 'slug' => 'renew-subscription', 'description' => 'Renew subscriptions'],
                ],
            ],
        ];

        foreach ($modules as $module) {
            // Insert parent module
            $parentId = DB::connection('api_db')->table('api_token_modules')->insertGetId([
                'uuid' => Str::uuid(),
                'title' => $module['title'],
                'slug' => $module['slug'],
                'description' => $module['description'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Insert child modules
            if (!empty($module['children'])) {
                foreach ($module['children'] as $child) {
                    DB::connection('api_db')->table('api_token_modules')->insert([
                        'uuid' => Str::uuid(),
                        'parent_id' => $parentId,
                        'title' => $child['title'],
                        'slug' => $child['slug'],
                        'description' => $child['description'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

}
