<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Cart;
use App\Services\CartOptimization\CartOptimizationService;
use App\Services\CartOptimization\DTOs\OptimizationRequest;
use App\Services\CartOptimization\Scoring\OptimizationMode;
use Illuminate\Console\Command;

class OptimizeCartCommand extends Command
{
    protected $signature = 'cart:optimize
                            {cart? : The cart ID to optimize (uses first active cart if not specified)}
                            {--mode=balanced : Optimization mode (best_value, fastest, balanced)}
                            {--no-similar : Exclude similar item alternatives}';

    protected $description = 'Demonstrate the cart optimization feature by analyzing a cart and showing recommendations';

    public function __construct(
        private CartOptimizationService $optimizationService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $cart = $this->getCart();

        if ($cart === null) {
            $this->error('No cart found. Please run `php artisan db:seed` first to create sample data.');

            return Command::FAILURE;
        }

        $this->info("Optimizing Cart #{$cart->id} for {$cart->customer->name}");
        $this->newLine();

        // Show current cart contents
        $this->showCartContents($cart);

        // Run optimization
        $mode = OptimizationMode::tryFrom($this->option('mode')) ?? OptimizationMode::Balanced;
        $includeSimilar = ! $this->option('no-similar');

        $this->info("Running optimization in '{$mode->getLabel()}' mode...");
        $this->newLine();

        $request = new OptimizationRequest(
            mode: $mode,
            includeSimilar: $includeSimilar,
        );

        $result = $this->optimizationService->optimize($cart, $request);

        if (! $result->success) {
            $this->error($result->message);

            return Command::FAILURE;
        }

        // Show optimization results
        $this->showOptimizationResults($result->data);

        return Command::SUCCESS;
    }

    private function getCart(): ?Cart
    {
        $cartId = $this->argument('cart');

        if ($cartId !== null) {
            return Cart::with(['customer', 'items.distributorProduct.product', 'items.distributorProduct.distributor'])
                ->find($cartId);
        }

        return Cart::with(['customer', 'items.distributorProduct.product', 'items.distributorProduct.distributor'])
            ->where('status', Cart::STATUS_ACTIVE)
            ->first();
    }

    private function showCartContents(Cart $cart): void
    {
        $this->info('Current Cart Contents:');
        $this->table(
            ['#', 'Product', 'Distributor', 'Qty', 'Price', 'Delivery', 'Stock'],
            $cart->items->map(function ($item, $index) {
                $dp = $item->distributorProduct;

                return [
                    $index + 1,
                    substr($dp->product->name, 0, 30),
                    substr($dp->distributor->name, 0, 15),
                    $item->quantity,
                    sprintf('$%.2f', $item->unit_price),
                    $dp->delivery_days.' days',
                    $dp->stock_status,
                ];
            })->toArray()
        );

        $total = $cart->items->sum(fn ($item) => $item->quantity * $item->unit_price);
        $this->info(sprintf('Current Total: $%.2f', $total));
        $this->newLine();
    }

    private function showOptimizationResults(array $data): void
    {
        $summary = $data['summary'];

        // Summary box
        $this->info('Optimization Summary:');
        $this->table(
            ['Metric', 'Value'],
            [
                ['Mode', $summary['mode_label']],
                ['Items Analyzed', $summary['items_analyzed']],
                ['Items with Optimizations', $summary['items_with_optimizations']],
                ['Original Total', sprintf('$%.2f', $summary['original_total'])],
                ['Optimized Total', sprintf('$%.2f', $summary['optimized_total'])],
                ['Total Savings', sprintf('$%.2f', $summary['total_savings'])],
                ['Savings Percentage', sprintf('%.1f%%', $summary['savings_percentage'])],
            ]
        );

        $this->newLine();

        // Per-item recommendations
        if ($summary['has_optimizations']) {
            $this->info('Recommended Optimizations:');
            $this->newLine();

            foreach ($data['item_optimizations'] as $itemOpt) {
                if ($itemOpt['has_optimization']) {
                    $this->showItemOptimization($itemOpt);
                }
            }
        } else {
            $this->comment('No optimizations found. Your cart is already optimized!');
        }

        // Show all alternatives if verbose
        if ($this->getOutput()->isVerbose()) {
            $this->newLine();
            $this->info('All Alternatives Found:');

            foreach ($data['item_optimizations'] as $itemOpt) {
                $this->comment("Product: {$itemOpt['original']['product_name']}");
                $this->line("  Alternatives: {$itemOpt['alternatives_count']}");

                foreach ($itemOpt['alternatives'] as $alt) {
                    $this->line(sprintf(
                        '    - %s: $%.2f (Score: %.2f, Match: %s)',
                        $alt['distributor_name'],
                        $alt['price'],
                        $alt['total_score'],
                        $alt['match_type']
                    ));
                }
                $this->newLine();
            }
        }
    }

    private function showItemOptimization(array $itemOpt): void
    {
        $original = $itemOpt['original'];
        $recommended = $itemOpt['recommended'];

        $this->line("<fg=yellow>Product:</> {$original['product_name']}");
        $this->line("  <fg=gray>Current:</> {$original['distributor_name']} @ \${$original['unit_price']} ({$original['delivery_days']} days)");

        if ($recommended !== null) {
            $this->line(sprintf(
                '  <fg=green>Recommended:</> %s @ $%.2f (%d days)',
                $recommended['distributor_name'],
                $recommended['price'],
                $recommended['delivery_days']
            ));

            if ($itemOpt['potential_savings'] > 0) {
                $this->line(sprintf('  <fg=green>Savings:</> $%.2f', $itemOpt['potential_savings']));
            }

            if ($itemOpt['delivery_improvement_days'] > 0) {
                $this->line(sprintf('  <fg=cyan>Faster by:</> %d days', $itemOpt['delivery_improvement_days']));
            }
        }

        $this->line("  <fg=gray>Reason:</> {$itemOpt['explanation']}");
        $this->newLine();
    }
}
