<?php

namespace App\Services;

use App\Models\Finance\Airport;
use App\Models\Finance\Car;
use App\Models\Finance\Funactivity;
use App\Models\Finance\HotelTransfer;
use App\Models\Finance\Tour;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StandardTransactionInput
{
    public static function programs(): array
    {
        $options = ['umum' => 'Operasional Umum'];
        foreach (['tour' => Tour::class, 'mobil' => Car::class, 'activity' => Funactivity::class] as $type => $model) {
            foreach ($model::orderBy('title')->get() as $item) {
                $label = ['tour' => 'Tour', 'mobil' => 'Mobil', 'activity' => 'Fun Activity'][$type];
                $options[$type . '_' . $item->id] = $label . ' — ' . $item->title;
            }
        }
        foreach (Airport::all() as $item) {
            $options['transfer_airport_' . $item->id] = 'Airport Transfer — ' . ($item->route_title ?? $item->destination);
        }
        foreach (HotelTransfer::all() as $item) {
            $options['transfer_hotel_' . $item->id] = 'Hotel Transfer — ' . $item->start . ' → ' . $item->destination;
        }
        return $options;
    }

    /** Normalize only the new form; existing operational forms remain compatible. */
    public static function prepare(Request $request): void
    {
        if (!$request->has('standard_form')) {
            return;
        }
        $data = $request->validate([
            'program' => 'required|string',
            'unit' => 'required|string|in:Pax,Orang,Hari,Jam,Unit,Paket,Trip,Kali,Liter,Buah,Lembar,Malam',
            'volume' => 'required|numeric|min:0.001|max:99999999',
            'unit_price' => 'required|numeric|min:0.01|max:999999999999',
            'notes' => 'nullable|string|max:5000',
            'payment_status' => 'required|in:lunas,piutang',
        ]);
        $program = $data['program'];
        $ids = ['tour_id' => null, 'car_id' => null, 'activity_id' => null, 'transfer_type' => null, 'transfer_id' => null, 'transfer_route' => null];
        $scope = 'umum';
        if ($program !== 'umum') {
            if (preg_match('/^(tour|mobil|activity)_(\d+)$/', $program, $matches)) {
                $scope = $matches[1];
                [$model, $field] = match ($scope) {
                    'tour' => [Tour::class, 'tour_id'],
                    'mobil' => [Car::class, 'car_id'],
                    'activity' => [Funactivity::class, 'activity_id'],
                };
                if (!$model::whereKey($matches[2])->exists()) {
                    throw ValidationException::withMessages(['program' => 'Program tidak ditemukan.']);
                }
                $ids[$field] = (int) $matches[2];
            } elseif (preg_match('/^transfer_(airport|hotel)_(\d+)$/', $program, $matches)) {
                $model = $matches[1] === 'airport' ? Airport::class : HotelTransfer::class;
                if (!$model::whereKey($matches[2])->exists()) {
                    throw ValidationException::withMessages(['program' => 'Rute transfer tidak ditemukan.']);
                }
                $scope = 'transfer';
                $ids['transfer_type'] = $matches[1];
                $ids['transfer_id'] = (int) $matches[2];
            } else {
                throw ValidationException::withMessages(['program' => 'Pilih program yang valid.']);
            }
        }
        // Never trust a browser-supplied total. The server calculates it again.
        $amount = round((float) $data['volume'] * (float) $data['unit_price'], 2);
        if ($amount <= 0 || $amount > 99999999999999.99) {
            throw ValidationException::withMessages(['unit_price' => 'Total transaksi di luar batas yang diizinkan.']);
        }
        $request->merge(array_merge($ids, ['scope' => $scope, 'amount' => number_format($amount, 2, '.', '')]));
    }
}
