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
        $request->nominal = unformatNumber($request->nominal);
        $this->validate($request, [
            'nominal' => array('required', 'regex:/^[\d\s,]*$/'),
        ]);

        $data_box['type']    = $request->type;
        $data_box['note']    = $request->note;
        $data_box['nominal'] = $request->nominal;

        $transaction = OtherTransaction::create($data_box);

        return $transaction;
    }
}
