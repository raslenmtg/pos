@php
	$subtype = '';
@endphp
@if(!empty($transaction_sub_type))
	@php
		$subtype = '?sub_type='.$transaction_sub_type;
	@endphp
@endif

@if(!empty($transactions))
	<table class="table">
		@foreach ($transactions as $transaction)
			<tr class="cursor-pointer" 
	    		title="Client: {{$transaction->contact->contact_type=='business'?$transaction->contact->supplier_business_name: $transaction->contact->name}} " >
				<td>
					{{ $loop->iteration}}.
				</td>
				<td class="col-md-3">
					{{ $transaction->invoice_no }} ({{$transaction->contact->contact_type=='business'?$transaction->contact->supplier_business_name: $transaction->contact->name}})
				</td>
				<td class="display_currency col-md-1">
					{{ $transaction->final_total }}
				</td>
				<td class="col-md-8 tw-flex tw-flex-wrap md:tw-flex-row tw-gap-1">
					@if(auth()->user()->can('sell.update') || auth()->user()->can('direct_sell.update'))
					<a href="{{action([\App\Http\Controllers\SellPosController::class, 'edit'], [$transaction->id]).$subtype}}" class="tw-dw-btn tw-dw-btn-sm tw-p-1 tw-dw-btn-outline tw-dw-btn-info ">
	    				<i class="fas fa-pen text-muted" aria-hidden="true" title="{{__('lang_v1.click_to_edit')}}"></i>
                        @lang('messages.edit')
	    			</a>
    			@endif

{{--					@if(!auth()->user()->can('sell.update') && auth()->user()->can('edit_pos_payment'))--}}{{--
						<a href="{{route('edit-pos-payment', ['id' => $transaction->id])}}" 
						title="@lang('lang_v1.add_edit_payment')" class="tw-dw-btn tw-dw-btn-sm tw-p-1 tw-dw-btn-outline tw-dw-btn-info ">
						    <i class="fas fa-money-bill-alt text-muted"></i>
						</a>
--}}{{--					@endif--}}

	    			<a href="{{action([\App\Http\Controllers\SellPosController::class, 'printInvoice'], [$transaction->id,'delivery_note'=>true])}}" class="print-invoice-link tw-dw-btn tw-dw-btn-sm tw-p-1 tw-dw-btn-outline tw-dw-btn-success ">
	    				<i class="fa fa-print text-muted" aria-hidden="true"></i>
                        @lang('lang_v1.delivery_note')
	    			</a>

						<a href="{{action([\App\Http\Controllers\SellPosController::class, 'printInvoice'], [$transaction->id])}}" class="print-invoice-link tw-dw-btn tw-dw-btn-sm tw-p-1 tw-dw-btn-outline tw-dw-btn-success">
	    				<i class="fa fa-print text-muted" aria-hidden="true" title="{{__('lang_v1.click_to_print')}}"></i>
                        @lang('messages.print')
	    			</a>

                    @if(auth()->user()->can('sell.delete') || auth()->user()->can('direct_sell.delete'))
	    			    <a href="{{action([\App\Http\Controllers\SellPosController::class, 'destroy'], [$transaction->id])}}" class="delete-sale tw-dw-btn tw-dw-btn-sm tw-p-1 tw-dw-btn-outline tw-dw-btn-error">
                            <i class="fa fa-trash text-danger" title="{{__('lang_v1.click_to_delete')}}"></i>
                            @lang('messages.delete')
                        </a>
	    			@endif
				</td>
			</tr>
		@endforeach
	</table>
@else
	<p>@lang('sale.no_recent_transactions')</p>
@endif