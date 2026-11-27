<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\Airport;
use App\Models\Finance\Car;
use App\Models\Finance\Funactivity;
use App\Models\Finance\HotelTransfer;
use App\Models\Finance\Tour;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProgramCreationController extends Controller
{
    public function create(Request $request)
    {
        $category = in_array($request->query('category'), ['tour', 'mobil', 'transfer', 'activity'], true)
            ? $request->query('category') : 'tour';

        return view('admin.finance.programs.create', compact('category'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(['tour', 'mobil', 'transfer', 'activity'])],
            'title' => ['exclude_if:category,transfer', 'required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['nullable', 'numeric', 'min:0',
                $request->input('category') === 'transfer' && $request->input('transfer_type') === 'hotel'
                    ? 'max:2147483647' : 'max:999999999999',
                Rule::when($request->input('category') === 'transfer' && $request->input('transfer_type') === 'hotel', ['integer']),
            ],
            'transfer_type' => ['exclude_unless:category,transfer', 'required', Rule::in(['airport', 'hotel'])],
            'start' => ['exclude_unless:category,transfer', 'required', 'string', 'max:191'],
            'destination' => ['exclude_unless:category,transfer', 'required', 'string', 'max:191'],
        ]);

        if ($data['category'] === 'transfer') {
            $model = $data['transfer_type'] === 'airport' ? Airport::class : HotelTransfer::class;
            $program = $model::create([
                'start' => $data['start'], 'destination' => $data['destination'],
                'price' => $data['price'] ?? 0, 'status' => 'Hide',
            ]);

            return redirect()->route('admin.finance.transfers.show', [$data['transfer_type'], $program->id])
                ->with('success', 'Program transfer berhasil ditambahkan dan dapat digunakan untuk transaksi.');
        }

        $model = match ($data['category']) {
            'tour' => Tour::class,
            'mobil' => Car::class,
            'activity' => Funactivity::class,
        };
        $baseSlug = Str::slug($data['title']) ?: 'program';
        $slug = $baseSlug;
        $suffix = 2;
        while ($model::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $suffix++;
        }
        $attributes = [
            'title' => $data['title'], 'slug' => $slug, 'status' => 'Hide',
            'content' => nl2br(e($data['description'] ?? '')),
        ];
        if ($data['category'] !== 'mobil') {
            $attributes['hit'] = 0;
        }
        $attributes[$data['category'] === 'tour' ? 'harga' : 'price'] = $data['price'] ?? 0;
        $program = $model::create($attributes);
        $route = match ($data['category']) {
            'tour' => 'admin.finance.tours.show',
            'mobil' => 'admin.finance.cars.show',
            'activity' => 'admin.finance.activities.show',
        };

        return redirect()->route($route, $program->id)
            ->with('success', 'Program berhasil ditambahkan dan dapat digunakan untuk transaksi.');
    }
}
