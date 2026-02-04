<?php

namespace App\Http\Controllers\Ecommerce;

use Inertia\Inertia;
use App\Http\Controllers\Controller;

class SellController extends Controller
{
    public function index()
    {
        return Inertia::render('Ecommerce/Sell');
    }
}
