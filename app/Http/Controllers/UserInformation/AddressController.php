<?php
namespace App\Http\Controllers\UserInformation;
use App\Http\Controllers\Controller;
use App\Models\UserInformation\UserInformation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB};
use App\Models\UserInformation\Address;
class AddressController extends Controller
{


    // globle edit  user inframtion adress dob and other adress 

    public function show($id)
    {
        $address = Address::findOrFail($id);
        return response()->json([
            'address' => $address,
        ]);
    }

    public function update(Request $request, $id)
    {
        $address = Address::findOrFail($id);

        $data = $request->validate([
            'province' => 'nullable|string',
            'district' => 'nullable|string',
            'commune' => 'nullable|string',
            'village' => 'nullable|string',
            'address_line1' => 'nullable|string',
            'city' => 'nullable|string',
            'country' => 'nullable|string',
        ]);

        $address_line1 = $data['village'] . ', ' . $data['commune'] . ', ' . $data['district'] . ', ' . $data['province'];
        \DB::transaction(
            function () use ($address, $data) {

                $birthAddress = $address;
                $birthAddress->fill([
                    'province' => $data['province'] ?? null,
                    'district' => $data['district'] ?? null,
                    'commune' => $data['commune'] ?? null,
                    'village' => $data['village'] ?? null,
                    'country' => 'Cambodia',
                    'address_line1' => $data['address_line1'] ?? $address_line1 ?? null,
                    'city' => $data['city'] ?? null,
                    'country' => $data['country'] ?? 'Cambodia',
                ]);
                $birthAddress->save();

            }
        );



        return response()->json(['success' => true, 'message' => 'Addresses updated successfully']);
    }



}
