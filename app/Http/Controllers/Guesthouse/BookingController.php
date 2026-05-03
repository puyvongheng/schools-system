<?php

namespace App\Http\Controllers\Guesthouse;

use App\Http\Controllers\Controller;
use App\Models\Guesthouse\GuesthouseBooking;
use App\Models\Guesthouse\GuesthouseGuest;
use App\Models\Guesthouse\GuesthouseRoom;
use App\Models\Guesthouse\GuesthouseInvoice;
use App\Models\Guesthouse\GuesthousePayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class BookingController extends Controller
{
    public function index()
    {
        $bookings = GuesthouseBooking::with(['guest', 'room', 'invoice'])->orderBy('created_at', 'desc')->get();
        $rooms = GuesthouseRoom::all();
        return Inertia::render('Guesthouse/Bookings/Index', [
            'bookings' => $bookings,
            'rooms' => $rooms
        ]);
    }

    public function show(GuesthouseBooking $booking)
    {
        $booking->load(['guest', 'room', 'invoice', 'payments', 'utilities']);
        return Inertia::render('Guesthouse/Bookings/Show', [
            'booking' => $booking
        ]);
    }

    public function checkIn(Request $request)
    {
        $validated = $request->validate([
            'room_id' => 'required|exists:guesthouse_rooms,id',
            'full_name' => 'required|string',
            'phone' => 'nullable|string',
            'id_card' => 'nullable|string',
            'nationality' => 'nullable|string',
            'booking_type' => 'required|in:hourly,daily,monthly',
            'check_in' => 'required|date',
            'deposit_amount' => 'nullable|numeric',
            'expected_duration' => 'nullable|integer',
        ]);

        // Check if room is actually available in DB to prevent race conditions
        $room = GuesthouseRoom::find($validated['room_id']);
        if ($room->status !== 'available') {
            return redirect()->back()->withErrors(['room_id' => 'This room is not available (Status: ' . $room->status . ')']);
        }

        $activeBooking = GuesthouseBooking::where('room_id', $validated['room_id'])
            ->where('status', 'active')
            ->first();

        if ($activeBooking) {
            return redirect()->back()->withErrors(['room_id' => 'Room is already occupied by another active booking.']);
        }

        return DB::transaction(function () use ($validated, $room) {
            // Create or Find Guest
            $guest = GuesthouseGuest::create([
                'full_name' => $validated['full_name'],
                'phone' => $validated['phone'],
                'id_card' => $validated['id_card'],
                'nationality' => $validated['nationality'],
            ]);

            // Create Booking
            $booking = GuesthouseBooking::create([
                'guest_id' => $guest->id,
                'room_id' => $validated['room_id'],
                'check_in' => $validated['check_in'],
                'booking_type' => $validated['booking_type'],
                'status' => 'active',
                'deposit_amount' => $validated['deposit_amount'] ?? 0,
                'expected_duration' => $validated['expected_duration'],
            ]);

            // Update Room Status
            $room = GuesthouseRoom::find($validated['room_id']);
            $room->update(['status' => 'occupied']);

            return redirect()->back()->with('success', 'Check-in successful.');
        });
    }

    public function checkOut(Request $request, GuesthouseBooking $booking)
    {
        $check_out = Carbon::parse($request->check_out ?? now());
        $check_in = $booking->check_in;

        $duration = $check_in->diff($check_out);
        $total_hours = 0;
        $total_days = 0;
        $raw_amount = 0;

        if ($booking->booking_type === 'hourly') {
            $total_hours = ceil($check_in->diffInMinutes($check_out) / 60);
            if ($total_hours < 1)
                $total_hours = 1;
            $raw_amount = $total_hours * $booking->room->hourly_price;
        } elseif ($booking->booking_type === 'daily') {
            $total_days = ceil($check_in->diffInHours($check_out) / 24);
            if ($total_days < 1)
                $total_days = 1;
            $raw_amount = $total_days * $booking->room->daily_price;
        } else {
            // Monthly
            $total_months = ceil($check_in->diffInDays($check_out) / 30);
            if ($total_months < 1)
                $total_months = 1;
            $raw_amount = $total_months * $booking->room->monthly_price;
        }

        $deposit = $booking->deposit_amount;
        $utility_amount = $booking->utilities ?? 0; // Fallback if relationship not loaded correctly
        if ($booking->relationLoaded('utilities')) {
            $utility_amount = $booking->utilities()->where('status', 'unpaid')->sum('total_amount');
        } else {
            $utility_amount = DB::table('guesthouse_utilities')->where('booking_id', $booking->id)->where('status', 'unpaid')->sum('total_amount');
        }

        $total_amount = $raw_amount + $utility_amount - $deposit;

        // Calculate Overtime for messaging
        $overtime_text = '';
        if ($booking->booking_type === 'hourly' && $total_hours > $booking->expected_duration) {
            $diff = $total_hours - $booking->expected_duration;
            $overtime_text = " (Including {$diff}h Overtime / លើសម៉ោង {$diff}ម៉ោង)";
        } elseif ($booking->booking_type === 'daily' && $total_days > $booking->expected_duration) {
            $diff = $total_days - $booking->expected_duration;
            $overtime_text = " (Including {$diff}d Overtime / លើសម៉ោង {$diff}ថ្ងៃ)";
        }

        return DB::transaction(function () use ($booking, $check_out, $total_hours, $total_days, $total_amount, $overtime_text) {
            $booking->update([
                'check_out' => $check_out,
                'status' => 'completed'
            ]);

            // Create Invoice
            GuesthouseInvoice::create([
                'booking_id' => $booking->id,
                'total_hours' => $total_hours,
                'total_days' => $total_days,
                'total_amount' => $total_amount,
            ]);

            // Update Room Status to cleaning
            $booking->room->update(['status' => 'cleaning']);

            return redirect()->back()->with('success', 'Check-out successful. Total amount: $' . $total_amount . $overtime_text);
        });
    }

    public function pay(Request $request, GuesthouseBooking $booking)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric',
            'payment_method' => 'required|in:cash,aba,wing,card',
        ]);

        GuesthousePayment::create([
            'booking_id' => $booking->id,
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Payment recorded.');
    }
}
