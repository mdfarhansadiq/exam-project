<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Models\Customer;



// Route::get('/', function () {
//     return view('welcome');
// });

// Task 1:
Route::get('/products', function (Request $request) {

    $allProducts = DB::table('products')->get();

    $lowStockProducts = DB::table('products')
        ->where('stock', '<', 10)
        ->get();

    $priceStats = DB::table('products')
        ->selectRaw('SUM(price) as total_price, AVG(price) as average_price')
        ->first();

    return response()->json([
        'all_products' => $allProducts,
        'low_stock_products' => $lowStockProducts,
        'total_price' => $priceStats->total_price ?? 0,
        'average_price' => $priceStats->average_price ?? 0,
    ]);
});

// Task 2:
Route::get('/customer-orders/{id}', function ($id) {
    $customer = Customer::with('orders')->find($id);

    if (!$customer) {
        return response()->json([
            'customer' => [],
            'orders' => [],
        ], 404);
    }

    return response()->json([
        'customer' => $customer,
        'orders' => $customer->orders,
    ]);
});

// Task 3:
Route::post('/sales', function (Request $request) {
    $validated = $request->validate([
        'product_name' => 'required|string|max:255',
        'quantity' => 'required|integer|min:1',
        'price' => 'required|numeric|min:0',
    ]);

    DB::table('sales')->insert([
        'product_name' => $validated['product_name'],
        'quantity' => $validated['quantity'],
        'price' => $validated['price'],
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return response()->json([
        'status' => 'success',
        'message' => 'Sale inserted successfully'
    ]);
});

Route::get('/sales/report', function () {
    $todaySales = DB::table('sales')
        ->whereDate('created_at', today())
        ->sum(DB::raw('quantity * price'));


    $monthSales = DB::table('sales')
        ->whereMonth('created_at', now()->month)
        ->whereYear('created_at', now()->year)
        ->sum(DB::raw('quantity * price'));

    return response()->json([
        'today_sales' => $todaySales ?? 0,
        'month_sales' => $monthSales ?? 0,
    ]);
});
