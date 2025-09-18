<?php

namespace App\Http\Controllers\Base;

use Illuminate\Http\Request;

use App\Models\Account;
use App\Models\OtherTransaction;
use App\Models\PiutangPayment;

trait OtherTransactionControllerBase 
{
    public function indexOtherTransactionBase($start_date, $end_date, $pagination)
    {
        if($pagination == 'all')
           $other_transactions = OtherTransaction::whereDate('created_at', '>=', $start_date)
                                                ->whereDate('created_at', '<=', $end_date) 
                                                ->get();
        else
           $other_transactions = OtherTransaction::whereDate('created_at', '>=', $start_date)
                                                ->whereDate('created_at', '<=', $end_date) 
                                                ->paginate($pagination);

        return $other_transactions;
    }

    public function storeOtherTransactionBase(Request $request)
    {
        $request->money = unformatNumber($request->money);
        $this->validate($request, [
            'money' => array('required', 'regex:/^[\d\s,]*$/'),
        ]);

        $data_box['type']    = $request->type;
        $data_box['name']    = $request->name;
        $data_box['nominal'] = $request->money;

        $transaction = OtherTransaction::create($data_box);

        // if($request->type == 'piutang_transaction')
        // {
        //     $data_member['member_id']    = $request->member_id;
        //     $data_member['payment_date'] = date('Y-m-d');
        //     $data_member['money']        = $request->money;

        //     $payment = PiutangPayment::create($data_member);

        //     if($request->payment == 'cash')
        //     {
        //         $data_piutang['debit_account_id']   = Account::where('code', '1111')->first()->id;
        //     }
        //     elseif($request->payment == 'transfer')
        //     {
        //         $data_piutang['debit_account_id']   = Account::where('code', '1112')->first()->id;
        //     }

        //     $data_piutang['type']               = 'piutang_transaction';
        //     $data_piutang['OtherTransaction_date']       = date('Y-m-d');
        //     $data_piutang['name']               = 'Pembayaran ' . $request->payment . ' piutang member ' . $payment->member->name . ' (ID member ' . $payment->member->id . ') (note = ' . $request->note . ')';
        //     $data_piutang['debit']              = $request->money;
        //     $data_piutang['credit_account_id']  = Account::where('code', '1131')->first()->id;
        //     $data_piutang['credit']             = $request->money;

        //     $OtherTransaction = OtherTransaction::create($data_piutang);
        // }

        return $transaction;
    }
}
