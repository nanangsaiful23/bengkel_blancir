<div class="content-wrapper">
  @include('layout' . '.error')

  <section class="content">
    <div class="row">
      <div class="col-xs-12">
        <div class="box">
          <div class="box-header">
            <h3 class="box-title">{{ $default['page_name'] }}</h3>
          </div>

          {!! Form::model($distributor, array('class' => 'form-horizontal')) !!}
            <div class="box-body">
              @include('layout' . '.distributor.form', ['SubmitButtonText' => 'View'])
            </div>
          {!! Form::close() !!}
          <div class="col-sm-12 btn btn-warning" onclick="changeView('asset')">Asset</div>
          <div id='asset' style="display: none; margin-top: 20px;">
            <h3 style="margin-bottom: 30px;">Total Asset: {{ showRupiah($distributor->getAsset()) }}</h3>
            <table class="table table-bordered table-striped">
              <thead>
              <tr>
                <th width="5%">No</th>
                <th width="15%">Nama</th>
                <th width="10%">Loading</th>
                <th width="10%">Terjual</th>
                <th width="10%">Stock</th>
                <th width="10%">Satuan</th>
                <th width="10%">Stock Uang</th>
                <th width="15%">Loading Terakhir</th>
                <th width="15%">Penjualan Terakhir</th>
              </tr>
              </thead>
              <tbody>
                <?php $i = 1 ?>
                @foreach($distributor->detailAssetFromGood(20) as $item)
                  <tr>
                    <td>{{ $i++ }}</td>
                    <td><a href="{{ url($role . '/good/' . $item->id . '/detail') }}" style="color: blue" target="_blank()">{{ $item->name }}</a></td>
                    <td>{{ $item->total_loading }}</td>
                    <td>{{ $item->total_transaction }}</td>
                    <td>{{ $item->last_stock }}</td>
                    <td>{{ $item->base_unit()->unit->code }}</td>
                    <td style="text-align: right;">{{ showRupiah($item->total) }}</td>
                    <td>{{ displayDate($item->last_loading) }}</td>
                    <td>{{ displayDate($item->last_transaction) }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
            {!! $distributor->detailAssetFromGood(20)->render() !!}
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

@section('js-addon')
  <script type="text/javascript">
    $(document).ready(function(){
        $('#hutang-history').hide();
        $('#hutang-internal-history').hide();
        $('#piutang-internal-history').hide();
        $('#piutang-history').hide();
        $('#hard-cash-history').hide();
        $('#titip-history').hide();
        $('#income').hide();
    });

    function changeView(name)
    {
      if(name == 'asset')
      {
        $('#asset').show();
        $('#income').hide();
        $('#outcome').hide();

        // document.getElementById("asset").style.overflowX = "auto";
      }
      else if(name == 'income')
      {
        $('#asset').hide();
        $('#outcome').hide();
        $('#income').show();
        changeView('hutang');
      }
      else if(name == 'outcome')
      {
        $('#outcome').show();
        $('#income').hide();
        $('#asset').hide();
        changeView('hutang-internal');
      }
      else if(name == 'hutang')
      {
        $('#hutang-history').show();
        $('#hutang-internal-history').hide();
        $('#piutang-history').hide();
        $('#piutang-internal-history').hide();
        $('#hard-cash-history').hide();
        $('#titip-history').hide();
      }
      else if(name == 'hutang-internal')
      {
        $('#piutang-history').hide();
        $('#hutang-history').hide();
        $('#hutang-internal-history').show();
        $('#piutang-internal-history').hide();
        $('#hard-cash-history').hide();
        $('#titip-history').hide();
      }
      else if(name == 'piutang-internal')
      {
        $('#piutang-history').hide();
        $('#hutang-history').hide();
        $('#hutang-internal-history').hide();
        $('#piutang-internal-history').show();
        $('#hard-cash-history').hide();
        $('#titip-history').hide();
      }
      else if(name == 'hard-cash')
      {
        $('#piutang-history').hide();
        $('#hutang-history').hide();
        $('#hutang-internal-history').hide();
        $('#piutang-internal-history').hide();
        $('#hard-cash-history').show();
        $('#titip-history').hide();
      }
      else if(name == 'titip')
      {
        $('#piutang-history').hide();
        $('#hutang-history').hide();
        $('#hutang-internal-history').hide();
        $('#piutang-internal-history').hide();
        $('#hard-cash-history').hide();
        $('#titip-history').show();
      }
      else 
      {
        $('#piutang-history').show();
        $('#hutang-history').hide();
        $('#hutang-internal-history').hide();
        $('#piutang-internal-history').hide();
        $('#hard-cash-history').hide();
        $('#titip-history').hide();
      }
    }

    function highlight(id)
    {
      if($("#" + id).prop('checked') == true)
        $('#div-' + id).css('background-color', "{{ config('app.app_color') }}");
      else
        $('#div-' + id).css('background-color', "white");
    }
  </script>
@endsection