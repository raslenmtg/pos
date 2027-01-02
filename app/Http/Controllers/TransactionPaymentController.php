<?php

namespace App\Http\Controllers;

use App\Account;
use App\Contact;
use App\Events\TransactionPaymentAdded;
use App\Events\TransactionPaymentUpdated;
use App\Exceptions\AdvanceBalanceNotAvailable;
use App\Transaction;
use App\TransactionPayment;
use App\Utils\CashRegisterUtil;
use App\Utils\ModuleUtil;
use App\Utils\TransactionUtil;
use App\Utils\Util;
use Datatables;
use DB;
use Illuminate\Http\Request;

class TransactionPaymentController extends Controller
{
    protected $transactionUtil;

    protected $moduleUtil;
    protected $util;
    protected $cashRegisterUtil;

    /**
     * Constructor
     *
     * @param  TransactionUtil  $transactionUtil
     * @return void
     */
    public function __construct(TransactionUtil $transactionUtil,
                                ModuleUtil $moduleUtil,
                                Util $util,
                                CashRegisterUtil $cashRegisterUtil,)
    {
        $this->transactionUtil = $transactionUtil;
        $this->moduleUtil = $moduleUtil;
        $this->util = $util;
        $this->cashRegisterUtil=$cashRegisterUtil;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {
            $business_id = $request->session()->get('user.business_id');
            $transaction_id = $request->input('transaction_id');
            $transaction = Transaction::where('business_id', $business_id)->with(['contact'])->findOrFail($transaction_id);

            $transaction_before = $transaction->replicate();

            if (! (auth()->user()->can('purchase.payments') || auth()->user()->can('hms.add_booking_payment') || auth()->user()->can('sell.payments') || auth()->user()->can('all_expense.access') || auth()->user()->can('view_own_expense'))) {
                abort(403, 'Unauthorized action.');
            }

            if ($transaction->payment_status != 'paid') {
                $inputs = $request->only(['amount', 'method', 'note',
                    'card_transaction_number',
                    'cheque_number', 'bank_account_number', ]);
                $inputs['paid_on'] = $this->transactionUtil->uf_date($request->input('paid_on'), true);
                $inputs['transaction_id'] = $transaction->id;
                $inputs['amount'] = $this->transactionUtil->num_uf($inputs['amount']);
                $inputs['created_by'] = auth()->user()->id;
                $inputs['payment_for'] = $transaction->contact_id;

                if ($inputs['method'] == 'custom_pay_1') {
                    $inputs['transaction_no'] = $request->input('transaction_no_1');
                    if ($request->has('due_date_1')) {
                        $inputs['due_date'] = $this->transactionUtil->uf_date($request->input('due_date_1'), true);
                    }
                } elseif ($inputs['method'] == 'custom_pay_2') {
                    $inputs['transaction_no'] = $request->input('transaction_no_2');
                } elseif ($inputs['method'] == 'custom_pay_3') {
                    $inputs['transaction_no'] = $request->input('transaction_no_3');
                }

                if (! empty($request->input('account_id')) && $inputs['method'] != 'advance') {
                    $inputs['account_id'] = $request->input('account_id');
                }

                $prefix_type = 'purchase_payment';
                if (in_array($transaction->type, ['sell', 'sell_return'])) {
                    $prefix_type = 'sell_payment';
                } elseif (in_array($transaction->type, ['expense', 'expense_refund'])) {
                    $prefix_type = 'expense_payment';
                }

                DB::beginTransaction();

                $ref_count = $this->transactionUtil->setAndGetReferenceCount($prefix_type);
                //Generate reference number
                $inputs['payment_ref_no'] = $this->transactionUtil->generateReferenceNumber($prefix_type, $ref_count);

                $inputs['business_id'] = $request->session()->get('business.id');
                $inputs['document'] = $this->transactionUtil->uploadFile($request, 'document', 'documents');

                //Pay from advance balance
                $payment_amount = $inputs['amount'];
                $contact_balance = ! empty($transaction->contact) ? $transaction->contact->balance : 0;
                if ($inputs['method'] == 'advance' && $inputs['amount'] > $contact_balance) {
                    throw new AdvanceBalanceNotAvailable(__('lang_v1.required_advance_balance_not_available'));
                }

                if (! empty($inputs['amount'])) {
                    $tp = TransactionPayment::create($inputs);

                    if (! empty($request->input('denominations'))) {
                        $this->transactionUtil->addCashDenominations($tp, $request->input('denominations'));
                    }

                    $inputs['transaction_type'] = $transaction->type;
                    event(new TransactionPaymentAdded($tp, $inputs));
                }

                //update payment status
                $payment_status = $this->transactionUtil->updatePaymentStatus($transaction_id, $transaction->final_total);
                $transaction->payment_status = $payment_status;

                $this->transactionUtil->activityLog($transaction, 'payment_edited', $transaction_before);

                DB::commit();

                //Telegram notifications (after commit, never throws)
                if (! empty($tp)) {
                    app(\App\Services\Telegram\TelegramNotifier::class)->transactionPaymentAdded($tp->id);
                }
            }

            $output = ['success' => true,
                'msg' => __('purchase.payment_added_success'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            $msg = __('messages.something_went_wrong');

            if (get_class($e) == \App\Exceptions\AdvanceBalanceNotAvailable::class) {
                $msg = $e->getMessage();
            } else {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
            }

            $output = ['success' => false,
                'msg' => $msg,
            ];
        }

        return redirect()->back()->with(['status' => $output]);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        if (! (auth()->user()->can('sell.payments') || auth()->user()->can('purchase.payments') || auth()->user()->can('hms.add_booking_payment'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $transaction = Transaction::where('id', $id)
                                        ->with(['contact', 'business', 'transaction_for'])
                                        ->first();
            $payments_query = TransactionPayment::where('transaction_id', $id);

            $accounts_enabled = false;
            if ($this->moduleUtil->isModuleEnabled('account')) {
                $accounts_enabled = true;
                $payments_query->with(['payment_account']);
            }

            $payments = $payments_query->get();
            $location_id = ! empty($transaction->location_id) ? $transaction->location_id : null;
            $payment_types = $this->transactionUtil->payment_types($location_id, true);

            return view('transaction_payment.show_payments')
                    ->with(compact('transaction', 'payments', 'payment_types', 'accounts_enabled'));
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        if (! auth()->user()->can('edit_purchase_payment') && ! auth()->user()->can('edit_sell_payment') && ! auth()->user()->can('all_expense.access') && ! auth()->user()->can('view_own_expense') && !auth()->user()->can('hms.edit_booking_payment')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');

            $payment_line = TransactionPayment::with(['denominations'])
                ->where('method', '!=', 'advance')
                ->whereHas('transaction', function ($query) use ($business_id) {
                    $query->where('business_id', $business_id);
                })
                ->findOrFail($id);

            $transaction = Transaction::where('id', $payment_line->transaction_id)
                ->where('business_id', $business_id)
                ->with(['contact', 'location'])
                ->firstOrFail();

            $can_edit = in_array($transaction->type, ['purchase', 'purchase_return'])
                ? auth()->user()->can('edit_purchase_payment')
                : (in_array($transaction->type, ['sell', 'sell_return'])
                    ? auth()->user()->can('edit_sell_payment')
                    : ($transaction->type == 'hms_booking' && auth()->user()->can('hms.edit_booking_payment')));

            if (in_array($transaction->type, ['expense', 'expense_refund'])) {
                $can_edit = auth()->user()->can('all_expense.access')
                    || (auth()->user()->can('view_own_expense') && (int) $transaction->created_by === (int) auth()->id());
            }

            if (! $can_edit) {
                abort(403, 'Unauthorized action.');
            }

            $payment_types = $this->transactionUtil->payment_types($transaction->location);

            //Accounts
            $accounts = $this->moduleUtil->accountsDropdown($business_id, true, false, true);

            return view('transaction_payment.edit_payment_row')
                        ->with(compact('transaction', 'payment_types', 'payment_line', 'accounts'));
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        if (! auth()->user()->can('edit_purchase_payment') && ! auth()->user()->can('edit_sell_payment') && ! auth()->user()->can('all_expense.access') && ! auth()->user()->can('view_own_expense') && !auth()->user()->can('hms.edit_booking_payment')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $business_id = $request->session()->get('user.business_id');

            DB::beginTransaction();

            $inputs = $request->only(['amount', 'method', 'note',
                'card_transaction_number',
                'cheque_number', 'bank_account_number', ]);
            $inputs['paid_on'] = $this->transactionUtil->uf_date($request->input('paid_on'), true);
            $inputs['amount'] = $this->transactionUtil->num_uf($inputs['amount']);

            if ($inputs['method'] == 'custom_pay_1') {
                $inputs['transaction_no'] = $request->input('transaction_no_1');
                if ($request->has('due_date_1')) {
                    $inputs['due_date'] = $this->transactionUtil->uf_date($request->input('due_date_1'), true);
                }
            } elseif ($inputs['method'] == 'custom_pay_2') {
                $inputs['transaction_no'] = $request->input('transaction_no_2');
            } elseif ($inputs['method'] == 'custom_pay_3') {
                $inputs['transaction_no'] = $request->input('transaction_no_3');
            }

            if (! empty($request->input('account_id'))) {
                $inputs['account_id'] = $request->input('account_id');
            }

            $payment = TransactionPayment::where('method', '!=', 'advance')
                ->whereHas('transaction', function ($query) use ($business_id) {
                    $query->where('business_id', $business_id);
                })
                ->lockForUpdate()
                ->findOrFail($id);

            $transaction = Transaction::where('business_id', $business_id)
                ->where('id', $payment->transaction_id)
                ->lockForUpdate()
                ->firstOrFail();

            $can_edit = in_array($transaction->type, ['purchase', 'purchase_return'])
                ? auth()->user()->can('edit_purchase_payment')
                : (in_array($transaction->type, ['sell', 'sell_return'])
                    ? auth()->user()->can('edit_sell_payment')
                    : (in_array($transaction->type, ['expense', 'expense_refund'])
                        ? (auth()->user()->can('all_expense.access')
                            || (auth()->user()->can('view_own_expense') && $transaction->created_by == auth()->id()))
                        : ($transaction->type == 'hms_booking' && auth()->user()->can('hms.edit_booking_payment'))));

            if (! $can_edit) {
                abort(403, 'Unauthorized action.');
            }

            if (! empty($request->input('denominations'))) {
                $this->transactionUtil->updateCashDenominations($payment, $request->input('denominations'));
            }

            //Update parent payment if exists
            if (! empty($payment->parent_id)) {
                $parent_payment = TransactionPayment::where('id', $payment->parent_id)
                    ->whereNull('transaction_id')
                    ->where('payment_for', $transaction->contact_id)
                    ->whereIn('payment_for', Contact::where('business_id', $business_id)->select('id'))
                    ->lockForUpdate()
                    ->firstOrFail();
                $parent_payment->amount = $parent_payment->amount - ($payment->amount - $inputs['amount']);
                $parent_payment->save();
            }

            $transaction_before = $transaction->replicate();
            $document_name = $this->transactionUtil->uploadFile($request, 'document', 'documents');
            if (! empty($document_name)) {
                $inputs['document'] = $document_name;
            }

            $payment->update($inputs);

            //update payment status
            $payment_status = $this->transactionUtil->updatePaymentStatus($payment->transaction_id);
            $transaction->payment_status = $payment_status;

            $this->transactionUtil->activityLog($transaction, 'payment_edited', $transaction_before);

            DB::commit();

            //event
           // event(new TransactionPaymentUpdated($payment, $transaction->type));

            $output = ['success' => true,
                'msg' => __('purchase.payment_updated_success'),
            ];
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect()->back()->with(['status' => $output]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        if (! auth()->user()->can('delete_purchase_payment') && ! auth()->user()->can('delete_sell_payment') && ! auth()->user()->can('all_expense.access') && ! auth()->user()->can('view_own_expense') && !auth()->user()->can('hms.delete_booking_payment')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $business_id = request()->session()->get('user.business_id');

                DB::beginTransaction();

                // Resolve the payment only through a transaction or contact owned by this business.
                $payment = TransactionPayment::where('id', $id)
                    ->where(function ($query) use ($business_id) {
                        $query->whereHas('transaction', function ($transaction_query) use ($business_id) {
                            $transaction_query->where('business_id', $business_id);
                        })->orWhere(function ($advance_query) use ($business_id) {
                            $advance_query->whereNull('transaction_id')
                                ->whereIn('payment_for', Contact::where('business_id', $business_id)->select('id'));
                        });
                    })
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! empty($payment->transaction_id)) {
                    $transaction = Transaction::where('id', $payment->transaction_id)
                        ->where('business_id', $business_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $can_delete = false;
                    if (in_array($transaction->type, ['purchase', 'purchase_return'])) {
                        $can_delete = auth()->user()->can('delete_purchase_payment');
                    } elseif (in_array($transaction->type, ['sell', 'sell_return'])) {
                        $can_delete = auth()->user()->can('delete_sell_payment');
                    } elseif (in_array($transaction->type, ['expense', 'expense_refund'])) {
                        $can_delete = auth()->user()->can('all_expense.access')
                            || (auth()->user()->can('view_own_expense') && $transaction->created_by == auth()->id());
                    } elseif ($transaction->type == 'hms_booking') {
                        $can_delete = auth()->user()->can('hms.delete_booking_payment');
                    }

                    if (! $can_delete) {
                        abort(403, 'Unauthorized action.');
                    }

                    if (! empty($payment->parent_id)) {
                        TransactionPayment::where('id', $payment->parent_id)
                            ->whereNull('transaction_id')
                            ->where('payment_for', $transaction->contact_id)
                            ->whereIn('payment_for', Contact::where('business_id', $business_id)->select('id'))
                            ->lockForUpdate()
                            ->firstOrFail();
                    }

                    TransactionPayment::deletePayment($payment);
                } else { //advance payment
                    $contact = Contact::where('business_id', $business_id)
                        ->where('id', $payment->payment_for)
                        ->firstOrFail();

                    $can_delete_advance = (
                        in_array($contact->type, ['supplier', 'both']) && auth()->user()->can('delete_purchase_payment')
                    ) || (
                        in_array($contact->type, ['customer', 'both']) && auth()->user()->can('delete_sell_payment')
                    );

                    if (! $can_delete_advance) {
                        abort(403, 'Unauthorized action.');
                    }

                    // For advance_payment rows, transaction_id stores the source
                    // transaction_payments ID. Keep the transaction_type condition so
                    // regular register movements are never affected.
                    \App\CashRegisterTransaction::where('transaction_id', $payment->id)
                        ->where('transaction_type', 'advance_payment')
                        ->lockForUpdate()
                        ->delete();

                    $adjusted_payments = TransactionPayment::where('parent_id', $payment->id)
                        ->lockForUpdate()
                        ->get();

                    foreach ($adjusted_payments as $adjusted_payment) {
                        if (! empty($adjusted_payment->transaction_id)) {
                            Transaction::where('id', $adjusted_payment->transaction_id)
                                ->where('business_id', $business_id)
                                ->firstOrFail();
                        }
                    }

                    $total_adjusted_amount = $adjusted_payments->sum('amount');

                    //Get customer advance share from payment and deduct from advance balance
                    $total_customer_advance = $payment->amount - $total_adjusted_amount;
                    if ($total_customer_advance > 0) {
                        $this->transactionUtil->updateContactBalance($payment->payment_for, $total_customer_advance, 'deduct');
                    }

                    //Delete all child payments
                    foreach ($adjusted_payments as $adjusted_payment) {
                        //Make parent payment null as it will get deleted
                        $adjusted_payment->parent_id = null;
                        TransactionPayment::deletePayment($adjusted_payment, false);
                    }

                    // The unallocated part was deducted above. The allocated child
                    // payments are also deleted, so do not restore the source advance.
                    TransactionPayment::deletePayment($payment, false);
                }

                DB::commit();

                $output = ['success' => true,
                    'msg' => __('purchase.payment_deleted_success'),
                ];
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                DB::rollBack();
                throw $e;
            } catch (\Exception $e) {
                DB::rollBack();

                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    /**
     * Adds new payment to the given transaction.
     *
     * @param  int  $transaction_id
     * @return \Illuminate\Http\Response
     */
    public function addPayment($transaction_id)
    {
        if (! auth()->user()->can('purchase.payments') && ! auth()->user()->can('sell.payments') && ! auth()->user()->can('all_expense.access') && ! auth()->user()->can('view_own_expense') && !auth()->user()->can('hms.add_booking_payment')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');

            $transaction = Transaction::where('business_id', $business_id)
                                        ->with(['contact', 'location'])
                                        ->findOrFail($transaction_id);
            if ($transaction->payment_status != 'paid') {
                $show_advance = in_array($transaction->type, ['sell', 'purchase']) ? true : false;
                $payment_types = $this->transactionUtil->payment_types($transaction->location, $show_advance);

                $paid_amount = $this->transactionUtil->getTotalPaid($transaction_id);
                $amount = $transaction->final_total - $paid_amount;
                if ($amount < 0) {
                    $amount = 0;
                }

                $amount_formated = $this->transactionUtil->num_f($amount);

                $payment_line = new TransactionPayment();
                $payment_line->amount = $amount;
                $payment_line->method = 'cash';
                $payment_line->paid_on = \Carbon::now()->toDateTimeString();

                //Accounts
                $accounts = $this->moduleUtil->accountsDropdown($business_id, true, false, true);

                $view = view('transaction_payment.payment_row')
                ->with(compact('transaction', 'payment_types', 'payment_line', 'amount_formated', 'accounts'))->render();

                $output = ['status' => 'due',
                    'view' => $view, ];
            } else {
                $output = ['status' => 'paid',
                    'view' => '',
                    'msg' => __('purchase.amount_already_paid'),  ];
            }

            return json_encode($output);
        }
    }

    /**
     * Shows contact's payment due modal
     *
     * @param  int  $contact_id
     * @return \Illuminate\Http\Response
     */
    public function getPayContactDue($contact_id)
    {
        if (! (auth()->user()->can('sell.payments') || auth()->user()->can('purchase.payments'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');

            $due_payment_type = request()->input('type');
          /*  $query = Contact::where('contacts.id', $contact_id)
                ->leftjoin('transactions AS t', 'contacts.id', '=', 't.contact_id');
            if ($due_payment_type == 'purchase') {
                $query->select(
                    DB::raw("SUM(IF(t.type = 'purchase', final_total, 0)) as total_purchase"),
                    DB::raw("SUM(IF(t.type = 'purchase', (SELECT SUM(amount) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as total_paid"),
                    'contacts.name',
                    'contacts.supplier_business_name',
                    'contacts.id as contact_id'
                );
            } elseif ($due_payment_type == 'purchase_return') {
                $query->select(
                    DB::raw("SUM(IF(t.type = 'purchase_return', final_total, 0)) as total_purchase_return"),
                    DB::raw("SUM(IF(t.type = 'purchase_return', (SELECT SUM(amount) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as total_return_paid"),
                    'contacts.name',
                    'contacts.supplier_business_name',
                    'contacts.id as contact_id'
                );
            } elseif ($due_payment_type == 'sell') {
                $query->select(
                    DB::raw("SUM(IF(t.type = 'sell' AND t.status = 'final', final_total, 0)) as total_invoice"),
                    DB::raw("SUM(IF(t.type = 'sell' AND t.status = 'final', (SELECT SUM(IF(is_return = 1,-1*amount,amount)) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as total_paid"),
                    'contacts.name',
                    'contacts.supplier_business_name',
                    'contacts.id as contact_id'
                );
            } elseif ($due_payment_type == 'sell_return') {
                $query->select(
                    DB::raw("SUM(IF(t.type = 'sell_return', final_total, 0)) as total_sell_return"),
                    DB::raw("SUM(IF(t.type = 'sell_return', (SELECT SUM(amount) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as total_return_paid"),
                    'contacts.name',
                    'contacts.supplier_business_name',
                    'contacts.id as contact_id'
                );
            }

            //Query for opening balance details
            $query->addSelect(
                DB::raw("SUM(IF(t.type = 'opening_balance', final_total, 0)) as opening_balance"),
                DB::raw("SUM(IF(t.type = 'opening_balance', (SELECT SUM(amount) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as opening_balance_paid")
            );
            $contact_details = $query->first();

            $payment_line = new TransactionPayment();
            if ($due_payment_type == 'purchase') {
                $contact_details->total_purchase = empty($contact_details->total_purchase) ? 0 : $contact_details->total_purchase;
                $payment_line->amount = $contact_details->total_purchase -
                    $contact_details->total_paid;
            } elseif ($due_payment_type == 'purchase_return') {
                $payment_line->amount = $contact_details->total_purchase_return -
                    $contact_details->total_return_paid;
            } elseif ($due_payment_type == 'sell') {
                $contact_details->total_invoice = empty($contact_details->total_invoice) ? 0 : $contact_details->total_invoice;

                $payment_line->amount = $contact_details->total_invoice -
                    $contact_details->total_paid;
            } elseif ($due_payment_type == 'sell_return') {
                $payment_line->amount = $contact_details->total_sell_return -
                    $contact_details->total_return_paid;
            }

            //If opening balance due exists add to payment amount
            $contact_details->opening_balance = ! empty($contact_details->opening_balance) ? $contact_details->opening_balance : 0;
            $contact_details->opening_balance_paid = ! empty($contact_details->opening_balance_paid) ? $contact_details->opening_balance_paid : 0;
            $ob_due = $contact_details->opening_balance - $contact_details->opening_balance_paid;
            if ($ob_due > 0) {
                $payment_line->amount += $ob_due;
            }

            $amount_formated = $this->transactionUtil->num_f($payment_line->amount);

            $contact_details->total_paid = empty($contact_details->total_paid) ? 0 : $contact_details->total_paid;*/

            $payment_line = new TransactionPayment();
            $payment_line->method = 'cash';
            $payment_line->paid_on = \Carbon::now()->toDateTimeString();

            $payment_types = $this->transactionUtil->payment_types(null, false, $business_id);

            //Accounts
            $accounts =[];
            if ($this->moduleUtil->isModuleEnabled('account')) {
                $accounts = $this->moduleUtil->accountsDropdown($business_id, true);
            }
            return view('transaction_payment.pay_supplier_due_modal')
                ->with(compact('contact_id', 'payment_types', 'payment_line', 'due_payment_type', 'accounts'));
        }
    }

    /**
     * Display a listing of payments for printing.
     *
     * @param  int  $transaction_id
     * @return \Illuminate\Http\Response
     */
    public function printPayments($transaction_id)
    {
        if (! (auth()->user()->can('sell.payments') || auth()->user()->can('purchase.payments') || auth()->user()->can('hms.add_booking_payment'))) {
            abort(403, 'Unauthorized action.');
        }

        $transaction = Transaction::where('id', $transaction_id)
                                    ->with(['contact', 'business', 'transaction_for'])
                                    ->firstOrFail();
        $payments_query = TransactionPayment::where('transaction_id', $transaction_id);

        $accounts_enabled = false;
        if ($this->moduleUtil->isModuleEnabled('account')) {
            $accounts_enabled = true;
            $payments_query->with(['payment_account']);
        }

        $payments = $payments_query->get();
        $location_id = ! empty($transaction->location_id) ? $transaction->location_id : null;
        $payment_types = $this->transactionUtil->payment_types($location_id, true);

        return view('transaction_payment.print_payments')
                ->with(compact('transaction', 'payments', 'payment_types', 'accounts_enabled'));
    }

    /**
     * Print a single payment receipt.
     *
     * @param  int  $payment_id
     * @return \Illuminate\Http\Response
     */
    public function printSinglePayment($payment_id)
    {
        if (! (auth()->user()->can('sell.payments') ||
            auth()->user()->can('purchase.payments') ||
            auth()->user()->can('edit_sell_payment') ||
            auth()->user()->can('delete_sell_payment') ||
            auth()->user()->can('edit_purchase_payment') ||
            auth()->user()->can('delete_purchase_payment') ||
            auth()->user()->can('hms.add_booking_payment'))) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('business.id');
        $payment = TransactionPayment::where('business_id', $business_id)->findOrFail($payment_id);

        $children = TransactionPayment::where('business_id', $business_id)
            ->where('parent_id', $payment_id)
            ->with(['transaction'])
            ->get();

        $transaction = null;
        if (! empty($payment->transaction_id)) {
            $transaction = Transaction::where('id', $payment->transaction_id)
                ->with(['contact', 'location', 'transaction_for'])->first();
        } elseif ($children->isNotEmpty() && ! empty($children->first()->transaction)) {
            $transaction = $children->first()->transaction->load(['contact', 'location']);
        }

        $contact = optional($transaction)->contact;
        if (empty($contact) && ! empty($payment->payment_for)) {
            $contact = \App\Contact::find($payment->payment_for);
        }

        // Kind of payment
        if (! empty($payment->transaction_id)) {
            $mode = 'invoice';
        } elseif ($children->isNotEmpty()) {
            $mode = 'bulk';
        } elseif ($payment->is_advance) {
            $mode = 'advance';
        } else {
            $mode = 'other';
        }

        // Direction: money received, or money paid out
        $type = optional($transaction)->type;
        if (in_array($type, ['sell', 'purchase_return'])) {
            $received = true;
        } elseif (in_array($type, ['purchase', 'sell_return', 'expense', 'payroll', 'hms_booking'])) {
            $received = false;
        } elseif (optional($contact)->type == 'supplier') {
            $received = false;
        } else {
            $received = $payment->payment_type != 'debit';
        }
        if ($payment->is_return) {
            $received = ! $received;
        }

        if ($payment->is_return) {
            $title = 'Remboursement';
        } elseif ($mode == 'advance') {
            $title = $received ? "Reçu d'acompte" : "Avis d'acompte";
        } elseif ($mode == 'bulk') {
            $title = $received ? "Reçu d'encaissement sur solde" : 'Avis de décaissement sur solde';
        } elseif ($mode == 'invoice') {
            if (optional($transaction)->type == 'opening_balance') {
                $title = $received ? 'Reçu de règlement du solde initial' : 'Avis de règlement du solde initial';
            } else {
                $title = $received ? 'Reçu de règlement de vente' : 'Avis de règlement de vente';
            }
        } else {
            $title = $received ? "Reçu d'encaissement" : 'Avis de décaissement';
        }

        // Documents settled by this payment
        $type_labels = [
            'sell' => 'Vente', 'sell_return' => 'Avoir de vente', 'purchase' => 'Achat',
            'purchase_return' => 'Avoir sur achat', 'opening_balance' => 'Solde',
            'expense' => 'Dépense', 'payroll' => 'Rémunération',
        ];
        $doc_ref = function ($t) {
            if (empty($t)) {
                return '—';
            }
            if ($t->type == 'opening_balance') {
                return 'Crédit initial';
            }
            return in_array($t->type, ['sell', 'sell_return']) ? $t->invoice_no : $t->ref_no;
        };
        $make_line = function ($t, $amount) use ($type_labels, $doc_ref) {
            return [
                'type' => $type_labels[optional($t)->type] ?? 'Document',
                'ref' => $doc_ref($t),
                'date' => optional($t)->transaction_date,
                'total' =>optional($t)->type == 'opening_balance'?null: optional($t)->final_total,
                'amount' => $amount,
            ];
        };

        $lines = [];
        if ($mode == 'invoice') {
            $lines[] = $make_line($transaction, $payment->is_return ? -$payment->amount : $payment->amount);
        } elseif (in_array($mode, ['bulk', 'advance'])) {
            foreach ($children as $child) {
                $lines[] = $make_line($child->transaction, $child->amount);
            }
            $unallocated = $payment->amount - $children->sum('amount');
            if ($unallocated > 0.0001) {
                $lines[] = ['type' => 'Acompte', 'ref' => $payment->payment_ref_no,
                    'date' => null, 'total' => null, 'amount' => $unallocated];
            }
        } else {
            $lines[] = ['type' => 'Paiement', 'ref' => $payment->payment_ref_no, 'date' => null, 'total' => null,
                'amount' => $payment->is_return ? -$payment->amount : $payment->amount];
        }

        // Payment details (label => value)
        $payment_types = $this->transactionUtil->payment_types(null, false, $business_id);
        $method_rows = [[__('lang_v1.payment_method'), $payment_types[$payment->method] ?? $payment->method]];
        if ($payment->method == 'card' && ! empty($payment->card_transaction_number)) {
            $method_rows[] = [__('lang_v1.card_transaction_number'), $payment->card_transaction_number];
        }
        if ($payment->method == 'cheque' && ! empty($payment->cheque_number)) {
            $method_rows[] = [__('lang_v1.cheque_number'), $payment->cheque_number];
        }
        if ($payment->method == 'bank_transfer' && ! empty($payment->bank_account_number)) {
            $method_rows[] = [__('lang_v1.bank_account_no'), $payment->bank_account_number];
        }
        if (in_array($payment->method, ['custom_pay_1', 'custom_pay_2', 'custom_pay_3']) && ! empty($payment->transaction_no)) {
            $method_rows[] = [__('lang_v1.transaction_number'), $payment->transaction_no];
        }
        if ($payment->method == 'custom_pay_1' && ! empty($payment->due_date)) {
            $method_rows[] = [__('lang_v1.traite_date_echeance'), $this->transactionUtil->format_date($payment->due_date)];
        }

        $business = \App\Business::find($business_id);
        $location = optional($transaction)->location;
        if($received)
            $contact_due=$this->util->getContactDue($contact->id, $business_id);
        return view('transaction_payment.print_single_payment')
            ->with(compact('payment', 'transaction', 'contact', 'business', 'location',
                'title', 'received', 'lines', 'method_rows','contact_due'));
    }

    /**
     * Shared helper: load a payment and its parent transaction for print views.
     */
    private function loadPaymentForPrint($payment_id)
    {
        $business_id = request()->session()->get('business.id');
        $payment = TransactionPayment::findOrFail($payment_id);
        $transaction = null;

        if (! empty($payment->transaction_id)) {
            $transaction = Transaction::where('id', $payment->transaction_id)
                ->with(['contact', 'location', 'business', 'transaction_for'])
                ->first();
        } else {
            $child = TransactionPayment::where('business_id', $business_id)
                ->where('parent_id', $payment_id)
                ->with(['transaction', 'transaction.contact', 'transaction.location', 'transaction.business'])
                ->first();
            $transaction = $child ? $child->transaction : null;
        }

        return [$payment, $transaction];
    }

    /**
     * Print Tunisian Lettre de Change (Traite).
     */
    public function printLettreDeChange($payment_id)
    {
        if (! (auth()->user()->can('sell.payments') || auth()->user()->can('purchase.payments'))) {
            abort(403, 'Unauthorized action.');
        }

        [$payment, $transaction] = $this->loadPaymentForPrint($payment_id);

        $util = app(\App\Utils\Util::class);
        $amount_in_words = $util->numToWord($payment->amount);

        // Load the first active (non-closed) bank account of the business
        $business_id = request()->session()->get('user.business_id');
        $business_account = Account::where('business_id', $business_id)
            ->where('is_closed', 0)
            ->orderBy('id')
            ->first();

        return view('transaction_payment.print_lettre_de_change')
            ->with(compact('payment', 'transaction', 'amount_in_words', 'business_account'));
    }

    /**
     * Adds Payments for Contact due
     *
     * @param  \Illuminate\Http\Request  $request
     */
    public function postPayContactDue(Request $request)
    {
        if (! (auth()->user()->can('sell.payments') || auth()->user()->can('purchase.payments'))) {
            abort(403, 'Unauthorized action.');
        }

        try {
            DB::beginTransaction();

            //$business_id = request()->session()->get('business.id');
            $tp = $this->transactionUtil->payContact($request);

            // Record advance/due payment in the open cash register when called from POS.
            // Uses transaction_type='advance_payment' to distinguish from regular sell payments.
            if ($request->input('from_pos')) {
                $this->cashRegisterUtil->addAdvancePayment($tp);
            }

            /*$pos_settings = ! empty(session()->get('business.pos_settings')) ? json_decode(session()->get('business.pos_settings'), true) : [];
            $enable_cash_denomination_for_payment_methods = ! empty($pos_settings['enable_cash_denomination_for_payment_methods']) ? $pos_settings['enable_cash_denomination_for_payment_methods'] : [];
            //add cash denomination
            if (in_array($tp->method, $enable_cash_denomination_for_payment_methods) && ! empty($request->input('denominations')) && ! empty($pos_settings['enable_cash_denomination_on']) && $pos_settings['enable_cash_denomination_on'] == 'all_screens') {
                $denominations = [];

                foreach ($request->input('denominations') as $key => $value) {
                    if (! empty($value)) {
                        $denominations[] = [
                            'business_id' => $business_id,
                            'amount' => $key,
                            'total_count' => $value,
                        ];
                    }
                }

                if (! empty($denominations)) {
                    $tp->denominations()->createMany($denominations);
                }
            }*/

            DB::commit();

            //Telegram notifications (after commit, never throws)
            if (! empty($tp)) {
                app(\App\Services\Telegram\TelegramNotifier::class)->contactPaymentAdded($tp->id);
            }

            $output = ['success' => true,
                'msg' => __('purchase.payment_added_success'),
                'payment_id' => optional($tp)->id,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }
        if ($request->input('from_pos')) {
            return response()->json($output);
        }
        return redirect()->back()->with(['status' => $output]);
    }

    /**
     * view details of single..,
     * payment.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function viewPayment($payment_id)
    {
        if (! (auth()->user()->can('sell.payments') ||
                auth()->user()->can('purchase.payments') ||
                auth()->user()->can('edit_sell_payment') ||
                auth()->user()->can('delete_sell_payment') ||
                auth()->user()->can('edit_purchase_payment') ||
                auth()->user()->can('delete_purchase_payment') ||
                auth()->user()->can('hms.add_booking_payment')
            )) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $business_id = request()->session()->get('business.id');
            $single_payment_line = TransactionPayment::findOrFail($payment_id);

            $transaction = null;
            if (! empty($single_payment_line->transaction_id)) {
                $transaction = Transaction::where('id', $single_payment_line->transaction_id)
                                ->with(['contact', 'location', 'transaction_for'])
                                ->first();
            } else {
                $child_payment = TransactionPayment::where('business_id', $business_id)
                        ->where('parent_id', $payment_id)
                        ->with(['transaction', 'transaction.contact', 'transaction.location', 'transaction.transaction_for'])
                        ->first();
                $transaction = ! empty($child_payment) ? $child_payment->transaction : null;
            }

            $payment_types = $this->transactionUtil->payment_types(null, false, $business_id);

            return view('transaction_payment.single_payment_view')
                    ->with(compact('single_payment_line', 'transaction', 'payment_types'));
        }
    }

    /**
     * Retrieves all the child payments of a parent payments
     * payment.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function showChildPayments($payment_id)
    {
        if (! (auth()->user()->can('sell.payments') ||
                auth()->user()->can('purchase.payments') ||
                auth()->user()->can('edit_sell_payment') ||
                auth()->user()->can('delete_sell_payment') ||
                auth()->user()->can('edit_purchase_payment') ||
                auth()->user()->can('delete_purchase_payment')
            )) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $business_id = request()->session()->get('business.id');

            $child_payments = TransactionPayment::where('business_id', $business_id)
                                                    ->where('parent_id', $payment_id)
                                                    ->with(['transaction', 'transaction.contact'])
                                                    ->get();

            $payment_types = $this->transactionUtil->payment_types(null, false, $business_id);

            return view('transaction_payment.show_child_payments')
                    ->with(compact('child_payments', 'payment_types'));
        }
    }

    /**
     * Retrieves list of all opening balance payments.
     *
     * @param  int  $contact_id
     * @return \Illuminate\Http\Response
     */
    public function getOpeningBalancePayments($contact_id)
    {
        if (! (auth()->user()->can('sell.payments') ||
                auth()->user()->can('purchase.payments') ||
                auth()->user()->can('edit_sell_payment') ||
                auth()->user()->can('delete_sell_payment') ||
                auth()->user()->can('edit_purchase_payment') ||
                auth()->user()->can('delete_purchase_payment')
            )) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('business.id');
        if (request()->ajax()) {
            $query = TransactionPayment::leftjoin('transactions as t', 'transaction_payments.transaction_id', '=', 't.id')
                ->where('t.business_id', $business_id)
                ->where('t.type', 'opening_balance')
                ->where('t.contact_id', $contact_id)
                ->where('transaction_payments.business_id', $business_id)
                ->select(
                    'transaction_payments.amount',
                    'method',
                    'paid_on',
                    'transaction_payments.payment_ref_no',
                    'transaction_payments.document',
                    'transaction_payments.id',
                    'cheque_number',
                    'card_transaction_number',
                    'bank_account_number'
                )
                ->groupBy('transaction_payments.id');

            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $query->whereIn('t.location_id', $permitted_locations);
            }

            return Datatables::of($query)
                ->editColumn('paid_on', '{{@format_datetime($paid_on)}}')
                ->editColumn('method', function ($row) {
                    $method = __('lang_v1.'.$row->method);
                    if ($row->method == 'cheque') {
                        $method .= '<br>('.__('lang_v1.cheque_no').': '.$row->cheque_number.')';
                    } elseif ($row->method == 'card') {
                        $method .= '<br>('.__('lang_v1.card_transaction_no').': '.$row->card_transaction_number.')';
                    } elseif ($row->method == 'bank_transfer') {
                        $method .= '<br>('.__('lang_v1.bank_account_no').': '.$row->bank_account_number.')';
                    } elseif ($row->method == 'custom_pay_1') {
                        $method = __('lang_v1.custom_payment_1').'<br>('.__('lang_v1.transaction_no').': '.$row->transaction_no.')';
                    } elseif ($row->method == 'custom_pay_2') {
                        $method = __('lang_v1.custom_payment_2').'<br>('.__('lang_v1.transaction_no').': '.$row->transaction_no.')';
                    } elseif ($row->method == 'custom_pay_3') {
                        $method = __('lang_v1.custom_payment_3').'<br>('.__('lang_v1.transaction_no').': '.$row->transaction_no.')';
                    }

                    return $method;
                })
                ->editColumn('amount', function ($row) {
                    return '<span class="display_currency paid-amount" data-orig-value="'.$row->amount.'" data-currency_symbol = true>'.$row->amount.'</span>';
                })
                ->addColumn('action', '<button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline  tw-dw-btn-primary view_payment" data-href="{{ action([\App\Http\Controllers\TransactionPaymentController::class, \'viewPayment\'], [$id]) }}"><i class="fas fa-eye"></i> @lang("messages.view")
                    </button> <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline  tw-dw-btn-info edit_payment" 
                    data-href="{{action([\App\Http\Controllers\TransactionPaymentController::class, \'edit\'], [$id]) }}"><i class="glyphicon glyphicon-edit"></i> @lang("messages.edit")</button>
                    &nbsp; <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline  tw-dw-btn-error delete_payment" 
                    data-href="{{ action([\App\Http\Controllers\TransactionPaymentController::class, \'destroy\'], [$id]) }}"
                    ><i class="fa fa-trash" aria-hidden="true"></i> @lang("messages.delete")</button> @if(!empty($document))<a href="{{asset("/uploads/documents/" . $document)}}" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline  tw-dw-btn-accent" download=""><i class="fa fa-download"></i> @lang("purchase.download_document")</a>@endif')
                ->rawColumns(['amount', 'method', 'action'])
                ->make(true);
        }
    }
}
