<?php
namespace App\Http\Controllers\Finance;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\KHQR\KHQR;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class BAKONGtController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
        ];
    }
    protected $khqr;

    public function __construct(KHQR $khqr)
    {
        $this->khqr = $khqr;
    }

    // ---------------------------
    // Generate KHQR
    // ---------------------------
    public function create(Request $req)
    {

        $bankAcc     = $req->bank_account     ?? env("BAKONG_ACC");
        $merchant    = $req->merchant_name    ?? env("BAKONG_MERCHANT");
        $city        = $req->merchant_city    ?? env("BAKONG_CITY");
        $amount      = $req->amount           ?? 0.1;
        $currency    = $req->currency         ?? "USD";
        $storeLabel  = $req->store_label      ?? env("BAKONG_STORE");
        $phone       = $req->phone_number     ?? env("BAKONG_PHONE");
        $billNumber  = $req->bill_number      ?? "INV" . time();
        $terminal    = $req->terminal_label   ?? env("BAKONG_TERMINAL");
        $isStatic    = $req->is_static        ?? false;

    

        $qr = $this->khqr->create_qr(
            $bankAcc,
            $merchant,
            $city,
            $amount,
            $currency,
            $storeLabel,
            $phone,
            $billNumber,
            $terminal,
            $isStatic
        );

        $md5 = $this->khqr->generate_md5($qr);

        return response()->json([
            "qr_string" => $qr,
            "md5" => $md5
        ]);
    }




    public function create0(Request $req)
    {
        $bankAcc     = $req->bank_account     ?? env("BAKONG_ACC");
        $merchant    = $req->merchant_name    ?? env("BAKONG_MERCHANT");
        $city        = $req->merchant_city    ?? env("BAKONG_CITY");
        $amount      = $req->amount           ?? 0.1;
        $currency    = $req->currency         ?? "USD";
        $storeLabel  = $req->store_label      ?? env("BAKONG_STORE");
        $phone       = $req->phone_number     ?? env("BAKONG_PHONE");
        $billNumber  = $req->bill_number      ?? "INV" . time();
        $terminal    = $req->terminal_label   ?? env("BAKONG_TERMINAL");
        $isStatic    = $req->is_static        ?? false;

        $data = $this->khqr->send_qr_with_md5(
            $bankAcc,
            $merchant,
            $city,
            $amount,
            $currency,
            $storeLabel,
            $phone,
            $billNumber,
            $terminal,
            $isStatic
        );

        return response()->json($data);
    }


    public function createv2(Request $req)
    {

        $bankAcc     = $req->bank_account     ?? env("BAKONG_ACC");
        $merchant    = $req->merchant_name    ?? env("BAKONG_MERCHANT");
        $city        = $req->merchant_city    ?? env("BAKONG_CITY");
        $amount      = $req->amount           ?? 0.1;
        $currency    = $req->currency         ?? "USD";
        $storeLabel  = $req->store_label      ?? env("BAKONG_STORE");
        $phone       = $req->phone_number     ?? env("BAKONG_PHONE");
        $billNumber  = $req->bill_number      ?? "INV" . time();
        $terminal    = $req->terminal_label   ?? env("BAKONG_TERMINAL");
        $isStatic    = $req->is_static        ?? false;



        $data = $this->khqr->send_qr_with_md5(
            "heng_puyvong2@aclb",
            "Koy Shop",
            "Phnom Penh",
            $req->amount ?? 0.1,
            "USD",
            "Store A",
            "85569717070",
            "INV" . time(),
            "POS01",
            false
        );

        return response()->json($data);
    }


    public function createshoet(Request $req)
    {
        $data = $this->khqr->send_qr_with_md5(
            env("BAKONG_ACC"),
            env("BAKONG_MERCHANT"),
            env("BAKONG_CITY"),
            $req->amount ?? 0.1,
            $req->currency ?? "USD",
            env("BAKONG_STORE"),
            env("BAKONG_PHONE"),
            "INV" . time(),
            env("BAKONG_TERMINAL"),
            false
        );

        return response()->json($data);
    }



    // ---------------------------
    // Check Payment (Server-Side)
    // ---------------------------
    public function check($md5)
    {
        $status = $this->khqr->check_payment($md5);

        return response()->json([
            "status" => $status
        ]);
    }



    public function bulkCheck(Request $req)
    {
        $md5_list = $req->md5_list; // array of md5

        $paid_md5 = $this->khqr->check_bulk_payments($md5_list);
        return response()->json([
            "paid" => $paid_md5
        ]);
    }

}
