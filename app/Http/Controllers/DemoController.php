<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Cart;
use Illuminate\Contracts\View\View;

class DemoController extends Controller
{
    public function index(): View
    {
        $cart = Cart::with([
            'customer',
            'items.distributorProduct.product',
            'items.distributorProduct.distributor',
        ])
            ->where('status', Cart::STATUS_ACTIVE)
            ->first();

        $hasData = $cart !== null && $cart->items->isNotEmpty();

        return view('demo.index', [
            'cart' => $cart,
            'hasData' => $hasData,
        ]);
    }
}
