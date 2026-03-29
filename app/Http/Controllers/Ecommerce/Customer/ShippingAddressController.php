<?php

namespace App\Http\Controllers\Ecommerce\Customer;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Orders\ShippingAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShippingAddressController extends Controller
{
    /**
     * GET ALL ADDRESSES OF CURRENT USER
     */
    public function index()
    {
        $addresses = ShippingAddress::where('user_id', Auth::id())
            ->orderByDesc('is_default')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $addresses
        ]);
    }


    /**
     * STORE new address
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'           => 'required|string|max:255',
            'phone'          => 'required|string|max:30',
            'address_line1'  => 'required|string|max:255',
            'address_line2'  => 'nullable|string|max:255',
            'city'           => 'required|string|max:100',
            'state'          => 'nullable|string|max:100',
            'postal_code'    => 'nullable|string|max:20',
            'country'        => 'nullable|string|max:100',
            'is_default'     => 'boolean'
        ]);

        // If marked as default, old defaults are cleared in the Model boot() automatically.
        $address = ShippingAddress::create([
            'user_id'       => Auth::id(),
            'name'          => $request->name,
            'phone'         => $request->phone,
            'address_line1' => $request->address_line1,
            'address_line2' => $request->address_line2,
            'city'          => $request->city,
            'state'         => $request->state,
            'postal_code'   => $request->postal_code,
            'country'       => $request->country ?? 'Cambodia',
            'is_default'    => (bool) $request->is_default,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Address created successfully',
            'data' => $address
        ], 201);
    }


    /**
     * UPDATE ADDRESS
     */
    public function update(Request $request, $id)
    {
        $address = ShippingAddress::where('user_id', Auth::id())
            ->findOrFail($id);

        $request->validate([
            'name'           => 'required|string|max:255',
            'phone'          => 'required|string|max:30',
            'address_line1'  => 'required|string|max:255',
            'address_line2'  => 'nullable|string|max:255',
            'city'           => 'required|string|max:100',
            'state'          => 'nullable|string|max:100',
            'postal_code'    => 'nullable|string|max:20',
            'country'        => 'nullable|string|max:100',
            'is_default'     => 'boolean'
        ]);

        // Auto default handling works because model boot() takes care of it.
        $address->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Address updated successfully',
            'data' => $address
        ]);
    }


    /**
     * SET DEFAULT ADDRESS
     */
    public function setDefault($id)
    {
        $address = ShippingAddress::where('user_id', Auth::id())
            ->findOrFail($id);

        $address->update(['is_default' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Default address updated',
            'data' => $address
        ]);
    }


    /**
     * DELETE ADDRESS
     */
    public function destroy($id)
    {
        $address = ShippingAddress::where('user_id', Auth::id())
            ->findOrFail($id);

        $address->delete();

        return response()->json([
            'success' => true,
            'message' => 'Address deleted successfully'
        ]);
    }
}
