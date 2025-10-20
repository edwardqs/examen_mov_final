<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use App\Services\FirebaseService;

class TestFirebaseSync extends Command
{
    protected $signature = 'test:firebase-sync';
    protected $description = 'Test Firebase synchronization for products';

    protected $firebaseService;

    public function __construct(FirebaseService $firebaseService)
    {
        parent::__construct();
        $this->firebaseService = $firebaseService;
    }

    public function handle()
    {
        $this->info('Testing Firebase synchronization...');

        try {
            // Get first product
            $product = Product::with('category')->first();
            
            if (!$product) {
                $this->error('No products found in database');
                return 1;
            }

            $this->info("Testing with product: {$product->name} (ID: {$product->id})");

            // Test Firebase connection
            $this->info('Testing Firebase connection...');
            $result = $this->firebaseService->syncProduct($product);

            if ($result) {
                $this->info('✅ Firebase synchronization successful!');
                $this->info('Product synced to Firebase successfully');
            } else {
                $this->error('❌ Firebase synchronization failed!');
                $this->error('Check the logs for more details');
            }

            // Test update
            $this->info('Testing product update...');
            $originalName = $product->name;
            $testName = $originalName . ' - Test Update';
            
            $product->update(['name' => $testName]);
            $this->info("Product name updated to: {$testName}");

            // Sync updated product
            $syncResult = $this->firebaseService->syncProduct($product);
            
            if ($syncResult) {
                $this->info('✅ Updated product synced to Firebase successfully!');
            } else {
                $this->error('❌ Failed to sync updated product to Firebase!');
            }

            // Restore original name
            $product->update(['name' => $originalName]);
            $this->firebaseService->syncProduct($product);
            $this->info("Product name restored to: {$originalName}");

        } catch (\Exception $e) {
            $this->error('Error during Firebase sync test: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            return 1;
        }

        return 0;
    }
}
