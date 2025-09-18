<?php

namespace App\Http\Controllers\Base;

use Illuminate\Http\Request;
use App\Imports\LoadingImport;
use Maatwebsite\Excel\Facades\Excel;

use App\Models\Account;
use App\Models\Distributor;
use App\Models\Good;
use App\Models\GoodLoading;
use App\Models\GoodLoadingDetail;
use App\Models\GoodPrice;
use App\Models\GoodUnit;
use App\Models\Journal;
use App\Models\Transaction;
use App\Models\TransactionDetail;

trait GoodLoadingControllerBase 
{
    public function indexGoodLoadingBase($start_date, $end_date, $distributor_id, $pagination)
    {
        if($distributor_id == "all")
        {
            if($pagination == 'all')
            {
                $good_loadings = GoodLoading::whereDate('good_loadings.created_at', '>=', $start_date)
                                            ->whereDate('good_loadings.created_at', '<=', $end_date) 
                                            ->orderBy('good_loadings.loading_date','asc')
                                            ->get();
            }
            else
            {
                $good_loadings = GoodLoading::whereDate('good_loadings.created_at', '>=', $start_date)
                                            ->whereDate('good_loadings.created_at', '<=', $end_date)
                                            ->orderBy('good_loadings.loading_date','asc')
                                            ->paginate($pagination);
            }
        }
        else
        {
            if($pagination == 'all')
            {
                $good_loadings = GoodLoading::whereDate('good_loadings.created_at', '>=', $start_date)
                                            ->whereDate('good_loadings.created_at', '<=', $end_date)
                                            ->where('good_loadings.distributor_id', $distributor_id)
                                            ->orderBy('good_loadings.loading_date','asc')
                                            ->get(); 
            }
            else
            {
                $good_loadings = GoodLoading::whereDate('good_loadings.created_at', '>=', $start_date)
                                            ->whereDate('good_loadings.created_at', '<=', $end_date)
                                            ->where('good_loadings.distributor_id', $distributor_id)
                                            ->orderBy('good_loadings.loading_date','asc')
                                            ->paginate($pagination);
            }
        }

        return $good_loadings;
    }

    public function storeGoodLoadingBase($role, $role_id, $type, Request $request)
    {
        $data = $request->input();

        if($data['distributor_name'] != null)
        {
            $distributor = Distributor::where('name', $data['distributor_name'])->first();

            if($distributor == null)
            {
                $data_distributor['name'] = $data['distributor_name'];

                $distributor = Distributor::create($data_distributor);
            }
            $data['distributor_id'] = $distributor->id;
        }

        $request->total_item_price = unformatNumber($request->total_item_price);
        $data_loading['note']      = $data['note'];
        $data_loading['total_item_price'] = $request->total_item_price;
        $data_loading['role']         = $role;
        $data_loading['role_id']      = $role_id;
        $data_loading['checker']      = $data['checker'];
        $data_loading['loading_date'] = $data['loading_date'];
        $data_loading['distributor_id']   = $data['distributor_id'];
        $data_loading['type']         = $type;

        $last_loading = GoodLoading::orderBy('id', 'desc')->first();

        if($last_loading != null)
        {
            if($last_loading->distributor_id == $data_loading['distributor_id'] && $last_loading->loading_date == $data_loading['loading_date'] && $last_loading->total_item_price == $data_loading['total_item_price'] && $last_loading->note == $data_loading['note'])
            {
                return $last_loading;
            }
        }
        
        $good_loading = GoodLoading::create($data_loading);

        for($i = 0; $i < sizeof($data['names']); $i++) 
        { 
            if($data['names'][$i] != null)
            {
                $data_good['code'] = $data['barcodes'][$i];
                $data_good['name'] = $data['name_temps'][$i];

                $good = Good::find($data['names'][$i]);

                if($type != 'internal')
                {
                    $data_good['last_distributor_id'] = $data['distributor_id'];
                }

                $good_unit = GoodUnit::where('good_id', $data['names'][$i])
                                     ->where('unit_id', $data['units'][$i])
                                     ->first();

                if($good_unit)
                {
                    if($good_unit->selling_price != $data['sell_prices'][$i])
                    {
                        $data_price['role']         = $role;
                        $data_price['role_id']      = $role_id;
                        $data_price['good_unit_id'] = $good_unit->id;
                        $data_price['old_buy_price']    = $good_unit->buy_price;
                        $data_price['recent_buy_price'] = $data['prices'][$i];
                        $data_price['old_price']    = $good_unit->selling_price;
                        $data_price['recent_price'] = $data['sell_prices'][$i];
                        $data_price['reason']       = 'Diubah saat loading';

                        GoodPrice::create($data_price);
                    }

                    $data_unit['good_id']       = $data['names'][$i];
                    $data_unit['unit_id']       = $data['units'][$i];
                    $data_unit['buy_price']     = $data['prices'][$i];
                    $data_unit['selling_price'] = $data['sell_prices'][$i];

                    $good_unit->update($data_unit);
                }
                else
                {
                    $data_unit['good_id']       = $data['names'][$i];
                    $data_unit['unit_id']       = $data['units'][$i];
                    $data_unit['buy_price']     = $data['prices'][$i];
                    $data_unit['selling_price'] = $data['sell_prices'][$i];

                    $good_unit = GoodUnit::create($data_unit);

                    $data_price['role']         = $role;
                    $data_price['role_id']      = $role_id;
                    $data_price['good_unit_id'] = $good_unit->id;
                    $data_price['old_price']    = $good_unit->selling_price;
                    $data_price['recent_price'] = $data['sell_prices'][$i];
                    $data_price['reason']       = 'Harga pertama';

                    GoodPrice::create($data_price);
                }

                $data_detail['good_loading_id'] = $good_loading->id;
                $data_detail['good_unit_id']    = $good_unit->id;
                $data_detail['last_stock']      = $data['old_stocks'][$i];
                $data_detail['quantity']        = $data['quantities'][$i];
                $data_detail['real_quantity']   = $data['quantities'][$i] * $good_unit->unit->quantity;
                $data_detail['price']           = $data['prices'][$i];
                $data_detail['selling_price']   = $data['sell_prices'][$i];
                $data_detail['expiry_date']     = $data['exp_dates'][$i];

                GoodLoadingDetail::create($data_detail);

                $data_good['total_loading']     = $good->total_loading + round($data_detail['real_quantity'] / $good->base_unit()->unit->quantity, 3);
                $data_good['last_stock']        = $data_good['total_loading'] - $good->total_transaction;
                $data_good['last_loading']      = $good_loading->loading_date;

                $good->update($data_good);
            }
        }
            
        return $good_loading;
    }

    public function storeExcelGoodLoadingBase($role, $role_id, Request $request)
    {
        // $data = $request
        if($request->hasFile('file')) 
        {
            $distributor = Distributor::where('name', $request->distributor_name)->first();

            if($distributor == null)
            {
                if($request->distributor_id == null || $request->distributor_id == 'null')
                {
                    $data_distributor['name'] = $request->distributor_name;

                    $distributor = Distributor::create($data_distributor);
                }
                else
                {
                    $distributor = Distributor::find($request->distributor_id);
                }
            }

            $data_loading['role']             = $role;
            $data_loading['role_id']          = $role_id;
            $data_loading['checker']          = "Upload by sistem";
            $data_loading['loading_date']     = date('Y-m-d');
            $data_loading['distributor_id']   = $distributor->id;
            $data_loading['total_item_price'] = $request->total_item_price;
            $data_loading['note']             = "Upload by sistem";
            $data_loading['payment']          = "cash";

            $good_loading = GoodLoading::create($data_loading);
            Excel::import(new LoadingImport($role, $role_id, $good_loading->id), $request->file('file'));

            #tabel journal 
            $data_journal['type']               = 'good_loading';
            $data_journal['type_id']            = $good_loading->id;
            $data_journal['journal_date']       = date('Y-m-d');
            $data_journal['name']               = 'Loading barang ' . $good_loading->distributor->name . ' tanggal ' . displayDate($good_loading->loading_date) . ' (ID loading ' . $good_loading->id . ')';
            $data_journal['debit_account_id']   = Account::where('code', '1141')->first()->id;
            $data_journal['debit']              = unformatNumber($request->total_item_price);
            $data_journal['credit_account_id']  = Account::where('code', '3001')->first()->id; #modal awal pas pertama upload barang
            $data_journal['credit']             = unformatNumber($request->total_item_price);

            Journal::create($data_journal);

            return $good_loading;
        }
    }

    public function updateGoodLoadingBase($role, $role_id, $good_loading_id, Request $request)
    {
        $data = $request->input();

        $request->total_item_price = unformatNumber($request->total_item_price);
        $data_loading['note']      = $data['note'];
        $data_loading['total_item_price'] = $request->total_item_price;
        $data_loading['checker']      = $data['checker'];
        $data_loading['loading_date'] = $data['loading_date'];
        $data_loading['distributor_id'] = $data['distributor_id'];

        $good_loading = GoodLoading::find($good_loading_id);

        if($good_loading->distributor_id != $data['distributor_id'])
        {
            foreach($good_loading->details as $detail)
            {
                $data_detail['last_distributor_id'] = $data['distributor_id'];

                $good = Good::find($detail->good_unit->good_id);
                $good->update($data_detail);
            }
        }
        $good_loading->update($data_loading);
        $laba_goods = [];

        $change_ids = explode(';', $data['change']);

        $data_good['last_distributor_id'] = $data['distributor_id'];

        for($i = 0; $i < sizeof($change_ids); $i++) 
        { 
            if($change_ids[$i] != null)
            {
                $j = $change_ids[$i] - 1;
                $good_loading_detail = GoodLoadingDetail::find($data['ids'][$j]);

                $good_unit = $good_loading_detail->good_unit;

                $good = Good::find($good_unit->good_id);
                $data_good['name'] = $data['name_temps'][$j];
                $data_good['total_loading'] = $good->total_loading;
                $data_good['total_transaction'] = $good->total_transaction;

                $good->update($data_good);

                if($good_unit)
                {
                    if($good_unit->selling_price != $data['sell_prices'][$j])
                    {
                        $data_price['role']         = $role;
                        $data_price['role_id']      = $role_id;
                        $data_price['good_unit_id'] = $good_unit->id;
                        $data_price['old_buy_price']    = $good_unit->buy_price;
                        $data_price['recent_buy_price'] = $data['prices'][$j];
                        $data_price['old_price']    = $good_unit->selling_price;
                        $data_price['recent_price'] = $data['sell_prices'][$j];
                        $data_price['reason']       = 'Diubah saat loading';

                        GoodPrice::create($data_price);
                    }

                    $data_unit['buy_price']     = $data['prices'][$j];
                    $data_unit['selling_price'] = $data['sell_prices'][$j];

                    $good_unit->update($data_unit);
                }

                $data_detail['quantity']        = $data['quantities'][$j];
                $data_detail['real_quantity']   = $data['quantities'][$j] * $good_unit->unit->quantity;
                $data_detail['price']           = $data['prices'][$j];
                $data_detail['selling_price']   = $data['sell_prices'][$j];


                $data_good['total_loading']     = $good->total_loading - round($good_loading_detail->real_quantity / $good->base_unit()->unit->quantity, 3) + round($data_detail['real_quantity'] / $good->base_unit()->unit->quantity, 3);
                $data_good['last_stock']        = $data_good['total_loading'] - $good->total_transaction;
                $data_good['last_loading']      = $good_loading->loading_date;
                $good->update($data_good);

                $good_loading_detail->update($data_detail);
            }
        }

       return $good_loading; 
    }

    public function deleteGoodLoadingBase($good_loading_id)
    {
        $good_loading = GoodLoading::find($good_loading_id);

        $journal = Journal::where('type','good_loading')
                          ->where('type_id', $good_loading->id)
                          ->first();

        $journal->delete();
        $good_loading->delete();

        return true;
    }
}
