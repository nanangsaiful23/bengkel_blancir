<?php

namespace App\Http\Controllers\Base;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use App\Models\Transaction;
use App\Models\TransactionDetail;

trait ReportControllerBase 
{
    public function dailyReportBase($start_date, $end_date)
    {
        $all_normal = Transaction::whereDate('transactions.created_at', '>=', $start_date)
                                        ->whereDate('transactions.created_at', '<=', $end_date) 
                                        ->where('type', 'normal')
                                        ->orderBy('transactions.created_at','desc')
                                        ->get();

        $hpp_normal = TransactionDetail::select(DB::raw('SUM(transaction_details.quantity * transaction_details.buy_price) AS total'))
                                        ->join('transactions', 'transactions.id', 'transaction_details.transaction_id')
                                       ->whereDate('transaction_details.created_at', '>=', $start_date)
                                        ->whereDate('transaction_details.created_at', '<=', $end_date) 
                                        ->where('transactions.type', 'normal')
                                        ->where('transaction_details.type', 'normal')
                                        ->get();

        $transaction_details = TransactionDetail::join('good_units', 'good_units.id', 'transaction_details.good_unit_id')
                                                ->join('goods', 'goods.id', 'good_units.good_id')
                                                ->join('units', 'units.id', 'good_units.unit_id')
                                                ->select(DB::raw("goods.id, goods.code, goods.name, units.name as unit_name, SUM(transaction_details.quantity) as quantity, transaction_details.buy_price, transaction_details.selling_price"))
                                                ->whereDate('transaction_details.created_at', '>=', $start_date)
                                                ->whereDate('transaction_details.created_at', '<=', $end_date) 
                                                ->where('transaction_details.type', 'normal')
                                                ->with('good_unit')
                                                ->groupBy('goods.id')
                                                ->groupBy('goods.code')
                                                ->groupBy('goods.name')
                                                ->groupBy('units.name')
                                                ->groupBy('transaction_details.buy_price')
                                                ->groupBy('transaction_details.selling_price')
                                                ->orderBy('selling_price', 'desc')
                                                ->orderBy('quantity', 'desc')
                                                ->get();

        return [$all_normal, $hpp_normal, $transaction_details];
    }
}
