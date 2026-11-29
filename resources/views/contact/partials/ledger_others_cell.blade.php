{!! $data['others'] !!}

@if(!empty($show_lines) && !empty($data['transaction_id']) && !empty($data['transaction_type']) && in_array($data['transaction_type'], ['sell', 'purchase']))
	{{-- Lines are loaded on demand (modal), they are not part of the paginated rows --}}
	<button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-info show_ledger_lines" data-transaction-id="{{ $data['transaction_id'] }}" data-title="{{ $data['type'] }} {{ $data['ref_no'] }}">
		<i class="fas fa-eye"></i> @lang('messages.view')
	</button>
@endif

@if(!empty($is_admin) && !empty($data['transaction_id']) && !empty($data['transaction_type']) && $data['transaction_type'] == 'ledger_discount')
	<br>
	<button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-xs tw-dw-btn-error delete_ledger_discount" data-href="{{action([\App\Http\Controllers\LedgerDiscountController::class, 'destroy'], ['ledger_discount' => $data['transaction_id']])}}"><i class="fas fa-trash"></i></button>
	<button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-primary btn-modal" data-href="{{action([\App\Http\Controllers\LedgerDiscountController::class, 'edit'], ['ledger_discount' => $data['transaction_id']])}}" data-container="#edit_ledger_discount_modal"><i class="fas fa-edit"></i></button>
@endif
