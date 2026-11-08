<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Testimony;
use App\Models\Tour;
use App\Models\Car;
use App\Models\Booking;
use App\Models\JobApplication;
use App\Models\Funactivity;
use App\Models\HotelTransfer;
use App\Models\Airport;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'users' => User::count(),
            'testimonies' => Testimony::count(),
            'tours' => Tour::count(),
            'cars' => Car::count(),
            'bookings' => Booking::count(),
            'job_applications' => JobApplication::count(),
            'fun_activities' => Funactivity::count(),
            'hotel_transfers' => HotelTransfer::count(),
            'airports' => Airport::count(),
        ];

        $recent_testimonies = Testimony::latest()->take(5)->get();
        $recent_bookings = Booking::latest()->take(5)->get();
        $recent_job_applications = JobApplication::latest()->take(5)->get();

        // Chart Data: Monthly Bookings for the current year
        $monthlyBookings = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyBookings[] = Booking::whereYear('created_at', date('Y'))
                ->whereMonth('created_at', $m)
                ->count();
        }

        return view('admin.dashboard', compact(
            'stats',
            'recent_testimonies',
            'recent_bookings',
            'recent_job_applications',
            'monthlyBookings'
        ));
    }

    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp,svg|max:10240',
        ]);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $extension = $file->getClientOriginalExtension() ?: 'png';
            $filename = 'content_' . time() . '_' . Str::random(10) . '.' . strtolower($extension);
            $destinationPath = public_path('images/content');

            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            $file->move($destinationPath, $filename);

            return response()->json([
                'success' => true,
                'url' => asset('images/content/' . $filename),
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Tidak ada file gambar yang diunggah.'], 400);
    }
}
