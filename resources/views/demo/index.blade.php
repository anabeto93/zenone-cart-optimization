<x-layouts.app title="Demo">
    @if(!$hasData)
        <!-- No Data State -->
        <div class="text-center py-16">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-amber-100 mb-4">
                <svg class="w-8 h-8 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">No Cart Data Found</h2>
            <p class="text-gray-600 mb-6">Please seed the database to create sample data.</p>
            <div class="bg-gray-900 rounded-lg p-4 inline-block text-left">
                <code class="text-green-400 text-sm">php artisan migrate:fresh --seed</code>
            </div>
        </div>
    @else
        <div id="demo-app" data-cart-id="{{ $cart->id }}">
            <!-- Page Header -->
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-gray-900">Cart Optimization Demo</h1>
                <p class="text-gray-600 mt-1">
                    Shopping cart for <span class="font-medium">{{ $cart->customer->name }}</span>
                    at {{ $cart->customer->practice_name }}
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Control Panel -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 sticky top-6">
                        <h2 class="text-lg font-semibold text-gray-900 mb-4">Optimization Settings</h2>

                        <!-- Mode Selection -->
                        <div class="space-y-3 mb-6">
                            <label class="text-sm font-medium text-gray-700">Optimization Mode</label>

                            <label class="flex items-start gap-3 p-3 rounded-lg border border-gray-200 cursor-pointer hover:bg-gray-50 transition-colors has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50">
                                <input type="radio" name="mode" value="best_value" class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                                <div>
                                    <div class="font-medium text-gray-900">Best Value</div>
                                    <div class="text-sm text-gray-500">Prioritizes lowest cost</div>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 p-3 rounded-lg border border-gray-200 cursor-pointer hover:bg-gray-50 transition-colors has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50">
                                <input type="radio" name="mode" value="fastest" class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                                <div>
                                    <div class="font-medium text-gray-900">Fastest Delivery</div>
                                    <div class="text-sm text-gray-500">Prioritizes quick shipping</div>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 p-3 rounded-lg border border-gray-200 cursor-pointer hover:bg-gray-50 transition-colors has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50">
                                <input type="radio" name="mode" value="balanced" checked class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                                <div>
                                    <div class="font-medium text-gray-900">Balanced</div>
                                    <div class="text-sm text-gray-500">Best of both worlds</div>
                                </div>
                            </label>
                        </div>

                        <!-- Include Similar -->
                        <div class="mb-6">
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" id="include-similar" checked class="rounded text-indigo-600 focus:ring-indigo-500">
                                <div>
                                    <div class="font-medium text-gray-900">Include Similar Products</div>
                                    <div class="text-sm text-gray-500">Show alternatives from other brands</div>
                                </div>
                            </label>
                        </div>

                        <!-- Optimize Button -->
                        <button
                            id="optimize-btn"
                            class="w-full bg-indigo-600 text-white font-medium py-3 px-4 rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors flex items-center justify-center gap-2"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span>Optimize Cart</span>
                        </button>

                        <!-- Loading State (hidden by default) -->
                        <div id="loading-state" class="hidden mt-4">
                            <div class="flex items-center justify-center gap-2 text-gray-600">
                                <svg class="animate-spin h-5 w-5" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>Analyzing cart...</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Content -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Current Cart -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                            <h2 class="text-lg font-semibold text-gray-900">Current Cart</h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50 border-b border-gray-200">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Distributor</th>
                                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Qty</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Delivery</th>
                                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @foreach($cart->items as $item)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4">
                                                <div class="font-medium text-gray-900">{{ $item->distributorProduct->product->name }}</div>
                                                <div class="text-sm text-gray-500">{{ $item->distributorProduct->product->brand }}</div>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-600">
                                                {{ $item->distributorProduct->distributor->name }}
                                            </td>
                                            <td class="px-6 py-4 text-center text-sm text-gray-900">
                                                {{ $item->quantity }}
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                <div class="font-medium text-gray-900">${{ number_format($item->unit_price, 2) }}</div>
                                                <div class="text-sm text-gray-500">${{ number_format($item->getSubtotal(), 2) }} total</div>
                                            </td>
                                            <td class="px-6 py-4 text-center text-sm text-gray-600">
                                                {{ $item->distributorProduct->delivery_days }} days
                                            </td>
                                            <td class="px-6 py-4 text-center">
                                                @php
                                                    $status = $item->distributorProduct->stock_status;
                                                    $statusClasses = match($status) {
                                                        'in_stock' => 'bg-green-100 text-green-800',
                                                        'low_stock' => 'bg-yellow-100 text-yellow-800',
                                                        'backordered' => 'bg-orange-100 text-orange-800',
                                                        default => 'bg-red-100 text-red-800',
                                                    };
                                                @endphp
                                                <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full {{ $statusClasses }}">
                                                    {{ str_replace('_', ' ', $status) }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-gray-50">
                                    <tr>
                                        <td colspan="3" class="px-6 py-4 text-right font-medium text-gray-900">
                                            Current Total:
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <span class="text-lg font-bold text-gray-900" id="original-total">
                                                ${{ number_format($cart->items->sum(fn($i) => $i->getSubtotal()), 2) }}
                                            </span>
                                        </td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- Optimization Results (hidden by default) -->
                    <div id="results-panel" class="hidden">
                        <!-- Summary Card -->
                        <div id="results-summary" class="bg-gradient-to-r from-green-500 to-emerald-600 rounded-xl shadow-sm p-6 text-white mb-6">
                            <!-- Content injected by JS -->
                        </div>

                        <!-- Item Recommendations -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                                <h2 class="text-lg font-semibold text-gray-900">Recommendations</h2>
                            </div>
                            <div id="recommendations-list" class="divide-y divide-gray-200">
                                <!-- Content injected by JS -->
                            </div>
                        </div>
                    </div>

                    <!-- No Optimizations State (hidden by default) -->
                    <div id="no-optimizations" class="hidden bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center">
                        <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-green-100 mb-4">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">Your Cart is Already Optimized!</h3>
                        <p class="text-gray-600">No better alternatives found for your current selections.</p>
                    </div>

                    <!-- Error State (hidden by default) -->
                    <div id="error-state" class="hidden bg-red-50 rounded-xl border border-red-200 p-6">
                        <div class="flex items-start gap-3">
                            <div class="flex-shrink-0">
                                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-medium text-red-800">Optimization Failed</h3>
                                <p id="error-message" class="text-red-700 mt-1"></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-layouts.app>
