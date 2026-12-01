<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\Sire;
use App\Http\Requests\StoreSireRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SireController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());
        $query = Sire::query();

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('breed', 'like', "%{$search}%")
                    ->orWhere('bull_code', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        $sires = $query->orderBy('name')
            ->orderBy('bull_code')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Sire $sire) => [
                'id' => $sire->id,
                'name' => $sire->name,
                'breed' => $sire->breed,
                'bullCode' => $sire->bull_code,
                'notes' => $sire->notes,
            ]);

        return Inertia::render('Sires/Index', [
            'sires' => $sires,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(StoreSireRequest $request): RedirectResponse
    {
        Sire::create($request->validated());

        return back()->with('success', 'Sire added.');
    }

    public function update(StoreSireRequest $request, Sire $sire): RedirectResponse
    {
        $sire->update($request->validated());

        return back()->with('success', 'Sire updated.');
    }

    public function destroy(Sire $sire): RedirectResponse
    {
        DB::transaction(function () use ($sire) {
            Animal::where('sire_id', $sire->id)->update(['sire_id' => null]);
            $sire->delete();
        });

        return back()->with('success', 'Sire deleted.');
    }
}
