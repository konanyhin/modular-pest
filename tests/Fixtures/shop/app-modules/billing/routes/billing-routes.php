<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Billing\Models\Invoice;

Route::get('/invoices', fn () => Invoice::all());
