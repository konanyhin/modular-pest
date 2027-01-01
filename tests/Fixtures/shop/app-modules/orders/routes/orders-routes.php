<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Orders\Actions\PlaceOrder;

Route::post('/orders', fn (Request $request, PlaceOrder $placeOrder) => $placeOrder->handle($request->integer('product_id')));
