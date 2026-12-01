<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMilkSaleRequest;
use App\Models\MilkSale;
use Illuminate\Http\RedirectResponse;

class MilkSaleController extends Controller
{
    public function store(StoreMilkSaleRequest $request): RedirectResponse
    {
        MilkSale::create($request->validated());

        return back()->with('success', 'Sales record added.');
    }

    public function destroy(MilkSale $milkSale): RedirectResponse
    {
        $milkSale->delete();

        return back()->with('success', 'Sales record deleted.');
    }
}
