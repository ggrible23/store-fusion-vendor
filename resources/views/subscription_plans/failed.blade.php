@include('layouts.app')
@include('layouts.header')
<div class="siddhi-checkout siddhi-checkout-payment ec-payresult">
    <div class="container position-relative">
        <div class="py-5 row">
            <div class="col-md-12 mb-3">
                <div>
                    <div class="siddhi-cart-item mb-3 rounded shadow-sm bg-white overflow-hidden">
                        <div class="siddhi-cart-item-profile bg-white p-3">
                            <div class="card card-default">
                                @if($message = Session::get('error'))
                                    <div class="ec-payresult-body">
                                <div class="ec-payresult-icon">😕</div>
                                <h2>{{trans('lang.data_failed')}}</h2>
                                                <p><strong>{{ trans('lang.error') }}!</strong> {{ $message }}</p>
                                            
                            </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@include('layouts.footer')
@include('layouts.nav')
