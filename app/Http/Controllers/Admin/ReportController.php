<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

use App\Http\Controllers\Base\ReportControllerBase;

class ReportController extends Controller
{
    use ReportControllerBase;

    public function __construct()
    {
        $this->middleware('admin');
    }

    public function daily()
    {
        [$default['type'], $default['color'], $default['data']] = alert();

        $default['page_name'] = 'Laporan Harian';
        $default['page'] = 'report';
        $default['section'] = 'daily';

        [$all_normal, $hpp_normal, $transaction_details] = $this->dailyReportBase(date('Y-m-d'), date('Y-m-d'));

        return view('admin.layout.page', compact('default', 'all_normal', 'hpp_normal', 'transaction_details'));
    }
}
