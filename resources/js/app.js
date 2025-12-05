import './bootstrap';

// Cart Optimizer Demo
document.addEventListener('DOMContentLoaded', () => {
    const demoApp = document.getElementById('demo-app');
    if (!demoApp) return;

    const cartId = demoApp.dataset.cartId;
    const optimizeBtn = document.getElementById('optimize-btn');
    const loadingState = document.getElementById('loading-state');
    const resultsPanel = document.getElementById('results-panel');
    const resultsSummary = document.getElementById('results-summary');
    const recommendationsList = document.getElementById('recommendations-list');
    const noOptimizations = document.getElementById('no-optimizations');
    const errorState = document.getElementById('error-state');
    const errorMessage = document.getElementById('error-message');

    optimizeBtn.addEventListener('click', async () => {
        // Get selected options
        const mode = document.querySelector('input[name="mode"]:checked')?.value || 'balanced';
        const includeSimilar = document.getElementById('include-similar')?.checked ?? true;

        // Hide previous results and errors
        resultsPanel.classList.add('hidden');
        noOptimizations.classList.add('hidden');
        errorState.classList.add('hidden');

        // Show loading
        optimizeBtn.disabled = true;
        optimizeBtn.classList.add('opacity-50', 'cursor-not-allowed');
        loadingState.classList.remove('hidden');

        try {
            const response = await axios.post(`/api/v1/carts/${cartId}/optimize`, {
                mode: mode,
                include_similar: includeSimilar
            });

            const data = response.data;

            if (data.success) {
                renderResults(data.data);
            } else {
                showError(data.message || 'Optimization failed');
            }
        } catch (error) {
            const message = error.response?.data?.message || error.message || 'An error occurred';
            showError(message);
        } finally {
            // Hide loading
            optimizeBtn.disabled = false;
            optimizeBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            loadingState.classList.add('hidden');
        }
    });

    function renderResults(data) {
        const summary = data.summary;

        if (!summary.has_optimizations) {
            noOptimizations.classList.remove('hidden');
            return;
        }

        // Render summary
        resultsSummary.innerHTML = `
            <div class="flex items-center justify-between flex-wrap gap-4">
                <div>
                    <div class="text-white/80 text-sm mb-1">Optimization Complete</div>
                    <div class="text-2xl font-bold">
                        Save $${summary.total_savings.toFixed(2)}
                        <span class="text-lg font-normal text-white/80">(${summary.savings_percentage.toFixed(1)}%)</span>
                    </div>
                </div>
                <div class="flex gap-6 text-center">
                    <div>
                        <div class="text-2xl font-bold">$${summary.original_total.toFixed(2)}</div>
                        <div class="text-white/80 text-sm">Original</div>
                    </div>
                    <div class="text-white/60 self-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-2xl font-bold">$${summary.optimized_total.toFixed(2)}</div>
                        <div class="text-white/80 text-sm">Optimized</div>
                    </div>
                </div>
            </div>
            <div class="mt-4 pt-4 border-t border-white/20 flex gap-6 text-sm">
                <div><span class="font-medium">${summary.items_analyzed}</span> items analyzed</div>
                <div><span class="font-medium">${summary.items_with_optimizations}</span> optimizations found</div>
                <div>Mode: <span class="font-medium">${summary.mode_label}</span></div>
            </div>
        `;

        // Render recommendations
        let recommendationsHtml = '';
        data.item_optimizations.forEach(item => {
            if (item.has_optimization && item.recommended) {
                recommendationsHtml += renderRecommendation(item);
            }
        });

        // Also show items without optimizations
        data.item_optimizations.forEach(item => {
            if (!item.has_optimization) {
                recommendationsHtml += renderNoChange(item);
            }
        });

        recommendationsList.innerHTML = recommendationsHtml;
        resultsPanel.classList.remove('hidden');
    }

    function renderRecommendation(item) {
        const original = item.original;
        const recommended = item.recommended;
        const savings = item.potential_savings;
        const fasterDays = item.delivery_improvement_days;

        let badges = '';
        if (savings > 0) {
            badges += `<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                Save $${savings.toFixed(2)}
            </span>`;
        }
        if (fasterDays > 0) {
            badges += `<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                ${fasterDays} day${fasterDays > 1 ? 's' : ''} faster
            </span>`;
        }

        const matchTypeLabel = getMatchTypeLabel(recommended.match_type);

        return `
            <div class="p-6 hover:bg-gray-50">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-2">
                            <h4 class="font-medium text-gray-900">${original.product_name}</h4>
                            ${matchTypeLabel}
                        </div>

                        <div class="grid grid-cols-2 gap-4 mt-3">
                            <!-- Current -->
                            <div class="p-3 bg-gray-100 rounded-lg">
                                <div class="text-xs font-medium text-gray-500 uppercase mb-1">Current</div>
                                <div class="text-sm font-medium text-gray-900">${original.distributor_name}</div>
                                <div class="text-sm text-gray-600">$${original.unit_price.toFixed(2)} &middot; ${original.delivery_days} days</div>
                            </div>

                            <!-- Recommended -->
                            <div class="p-3 bg-green-50 border border-green-200 rounded-lg">
                                <div class="text-xs font-medium text-green-700 uppercase mb-1">Recommended</div>
                                <div class="text-sm font-medium text-gray-900">${recommended.distributor_name}</div>
                                <div class="text-sm text-gray-600">$${recommended.price.toFixed(2)} &middot; ${recommended.delivery_days} days</div>
                            </div>
                        </div>

                        <p class="text-sm text-gray-600 mt-3">${item.explanation}</p>
                    </div>

                    <div class="flex flex-col gap-2">
                        ${badges}
                    </div>
                </div>
            </div>
        `;
    }

    function renderNoChange(item) {
        const original = item.original;

        return `
            <div class="p-6 hover:bg-gray-50 opacity-60">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-2">
                            <h4 class="font-medium text-gray-900">${original.product_name}</h4>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600">
                                No change
                            </span>
                        </div>
                        <p class="text-sm text-gray-500">${item.explanation}</p>
                    </div>
                    <div class="text-right text-sm text-gray-600">
                        <div>${original.distributor_name}</div>
                        <div>$${original.unit_price.toFixed(2)}</div>
                    </div>
                </div>
            </div>
        `;
    }

    function getMatchTypeLabel(matchType) {
        const labels = {
            'same_product': { text: 'Same Product', class: 'bg-indigo-100 text-indigo-800' },
            'same_brand': { text: 'Same Brand', class: 'bg-purple-100 text-purple-800' },
            'similar_item': { text: 'Similar', class: 'bg-amber-100 text-amber-800' }
        };

        const label = labels[matchType];
        if (!label) return '';

        return `<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${label.class}">${label.text}</span>`;
    }

    function showError(message) {
        errorMessage.textContent = message;
        errorState.classList.remove('hidden');
    }
});
