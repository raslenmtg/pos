<?php

namespace App\Http\Controllers;

use App\Contact;
use App\Transaction;
use App\Utils\BusinessUtil;
use App\Utils\TransactionUtil;
use DB;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class GroupedInvoiceController extends Controller
{
    protected $businessUtil;
    protected $transactionUtil;

    /**
     * Amount paid on a grouped invoice = payments of the sales it groups
     * (no payment is ever stored on the grouped invoice itself).
     */
    private const PAID_FROM_SALES_SQL = '(SELECT COALESCE(SUM(IF(TP.is_return = 1, -1 * TP.amount, TP.amount)), 0)
        FROM transaction_payments AS TP
        INNER JOIN transactions AS gs ON gs.id = TP.transaction_id
        WHERE gs.grouped_invoice_id = transactions.id)';

    /** Amount paid on a single sale. */
    private const PAID_ON_SALE_SQL = '(SELECT COALESCE(SUM(IF(TP.is_return = 1, -1 * TP.amount, TP.amount)), 0)
        FROM transaction_payments AS TP
        WHERE TP.transaction_id = transactions.id)';

    public function __construct(BusinessUtil $businessUtil, TransactionUtil $transactionUtil)
    {
        $this->businessUtil = $businessUtil;
        $this->transactionUtil = $transactionUtil;
    }

    public function index()
    {
        if (! auth()->user()->can('sell.view') && ! auth()->user()->can('direct_sell.access') && ! auth()->user()->can('view_own_sell_only')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        if (request()->ajax()) {
            $is_admin = $this->businessUtil->is_admin(auth()->user());

            $salesInvoicesSql = DB::connection()->getDriverName() === 'sqlite'
                ? "(SELECT GROUP_CONCAT(cs.invoice_no, '|||') OVER (
                    ORDER BY cs.transaction_date
                    ROWS BETWEEN UNBOUNDED PRECEDING AND UNBOUNDED FOLLOWING
                ) FROM transactions AS cs
                    WHERE cs.grouped_invoice_id = transactions.id
                    LIMIT 1)"
                : "(SELECT GROUP_CONCAT(cs.invoice_no ORDER BY cs.transaction_date SEPARATOR '|||')
                    FROM transactions AS cs WHERE cs.grouped_invoice_id = transactions.id)";

            $groupedInvoices = Transaction::leftJoin('contacts', 'transactions.contact_id', '=', 'contacts.id')
                ->leftJoin('business_locations AS bl', 'transactions.location_id', '=', 'bl.id')
                ->where('transactions.business_id', $business_id)
                ->where('transactions.type', 'grouped_invoice')
                ->where('transactions.status', 'final')
                ->select(
                    'transactions.id',
                    'transactions.contact_id',
                    'transactions.invoice_no',
                    'transactions.transaction_date',
                    'transactions.final_total',
                    DB::raw("IF(contacts.contact_type = 'business', contacts.supplier_business_name, contacts.name) as contact_name"),
                    'bl.name as location_name',
                    DB::raw(self::PAID_FROM_SALES_SQL . ' as total_paid'),
                    DB::raw($salesInvoicesSql . ' as sales_invoices')
                );

            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $groupedInvoices->whereIn('transactions.location_id', $permitted_locations);
            }

            if (! $is_admin && auth()->user()->can('view_own_sell_only')) {
                $groupedInvoices->where('transactions.created_by', request()->session()->get('user.id'));
            }

            if (! empty(request()->input('location_id'))) {
                $groupedInvoices->where('transactions.location_id', request()->input('location_id'));
            }

            if (! empty(request()->input('customer_id'))) {
                $groupedInvoices->where('transactions.contact_id', request()->input('customer_id'));
            }

            if (! empty(request()->input('start_date')) && ! empty(request()->input('end_date'))) {
                $groupedInvoices->whereDate('transactions.transaction_date', '>=', request()->input('start_date'))
                    ->whereDate('transactions.transaction_date', '<=', request()->input('end_date'));
            }

            $status = request()->input('payment_status');
            if ($status === 'paid') {
                $groupedInvoices->whereRaw(self::PAID_FROM_SALES_SQL . ' >= transactions.final_total');
            } elseif ($status === 'partial') {
                $groupedInvoices->whereRaw(self::PAID_FROM_SALES_SQL . ' > 0')
                    ->whereRaw(self::PAID_FROM_SALES_SQL . ' < transactions.final_total');
            } elseif ($status === 'due') {
                $groupedInvoices->whereRaw(self::PAID_FROM_SALES_SQL . ' <= 0');
            }

            return DataTables::of($groupedInvoices)
                ->addColumn('action', function ($row) {
                    $html = '<div class="btn-group">
                                <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-info tw-w-max dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                                    ' . __('messages.actions') . '
                                    <span class="caret"></span><span class="sr-only">Toggle Dropdown</span>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-left" role="menu">';

                    if (auth()->user()->can('print_invoice')) {
                        // Printed with the business invoice layout through ContactController@printGlobalInvoice
                        $sale_ids = Transaction::where('grouped_invoice_id', $row->id)->pluck('id')->implode(',');
                        $html .= '<li><a href="#" class="print-grouped-invoice" data-href="' . route('contacts.global_invoice', [$row->contact_id]) . '" data-contact-id="' . $row->contact_id . '" data-ids="' . $sale_ids . '"><i class="fas fa-print" aria-hidden="true"></i> ' . __('lang_v1.print_invoice') . '</a></li>';
                    }

                    if (auth()->user()->can('sell.delete')) {
                        $html .= '<li><a href="#" class="delete-grouped-invoice" data-href="' . action([\App\Http\Controllers\GroupedInvoiceController::class, 'destroy'], [$row->id]) . '"><i class="fas fa-trash"></i> ' . __('messages.delete') . '</a></li>';
                    }

                    return $html . '</ul></div>';
                })
                ->editColumn('transaction_date', '{{@format_date($transaction_date)}}')
                ->editColumn('final_total', function ($row) {
                    return '<span class="final-total" data-orig-value="' . $row->final_total . '">' . $this->transactionUtil->num_f($row->final_total, true) . '</span>';
                })
                ->editColumn('total_paid', function ($row) {
                    return '<span class="total-paid" data-orig-value="' . $row->total_paid . '">' . $this->transactionUtil->num_f($row->total_paid, true) . '</span>';
                })
                ->addColumn('total_remaining', function ($row) {
                    $remaining = $row->final_total - $row->total_paid;

                    return '<span class="payment_due" data-orig-value="' . $remaining . '">' . $this->transactionUtil->num_f($remaining, true) . '</span>';
                })
                ->editColumn('sales_invoices', function ($row) {
                    if (empty($row->sales_invoices)) {
                        return '';
                    }
                    $chips = '';
                    foreach (explode('|||', $row->sales_invoices) as $invoice_no) {
                        $chips .= '<span class="label label-info" style="display:inline-block; margin:1px 2px;">' . e($invoice_no) . '</span>';
                    }
                    return $chips;
                })
                ->rawColumns(['action', 'final_total', 'total_paid', 'total_remaining', 'payment_status','sales_invoices'])
                ->filterColumn('sales_invoices', function ($query, $keyword) {
                    $query->whereExists(function ($sub) use ($keyword) {
                        $sub->select(DB::raw(1))
                            ->from('transactions as cs')
                            ->whereColumn('cs.grouped_invoice_id', 'transactions.id')
                            ->where('cs.invoice_no', 'like', "%{$keyword}%");
                    });
                })
                ->make(true);
        }

        $business_locations = \App\BusinessLocation::forDropdown($business_id, false);
        $customers = Contact::customersDropdown($business_id, false);

        return view('grouped_invoice.index')
            ->with(compact('business_locations', 'customers'));
    }

    public function create()
    {
        if (! auth()->user()->can('sell.create') && ! auth()->user()->can('direct_sell.access')) {
            abort(403, 'Unauthorized action.');
        }

        // The create page loads its sales table from this same URL through AJAX
        if (request()->ajax()) {
            return $this->getSalesForGrouping(request());
        }

        $business_id = request()->session()->get('user.business_id');

        $customers = Contact::customersDropdown($business_id, false);
        $business_locations = \App\BusinessLocation::forDropdown($business_id, false);

        return view('grouped_invoice.create')
            ->with(compact('customers', 'business_locations'));
    }

    public function store(Request $request)
    {
        if (! $request->ajax()) {
            abort(404);
        }

        if (! auth()->user()->can('sell.create') && ! auth()->user()->can('direct_sell.access')) {
            return ['success' => 0, 'msg' => 'Unauthorized action.'];
        }

        try {
            $validator = validator($request->all(), [
                'contact_id' => 'required|integer|exists:contacts,id',
                'sale_ids' => 'required|array|min:1',
                'sale_ids.*' => 'required|integer|distinct|exists:transactions,id',
                'transaction_date' => 'required|date',
                'invoice_no' => 'nullable|string|max:100',
                'location_id' => 'nullable|integer|exists:business_locations,id',
            ]);

            if ($validator->fails()) {
                return ['success' => 0, 'msg' => $validator->errors()->first()];
            }

            $business_id = $request->session()->get('user.business_id');
            $user_id = $request->session()->get('user.id');

            $contact = Contact::where('business_id', $business_id)->find($request->input('contact_id'));
            if (empty($contact)) {
                return ['success' => 0, 'msg' => 'Client introuvable.'];
            }

            $sale_ids = $request->input('sale_ids');

            DB::beginTransaction();

            // Lock the selected sales before checking whether they are already grouped.
            $sales = Transaction::where('business_id', $business_id)
                ->where('type', 'sell')
                ->where('status', 'final')
                ->whereIn('id', $sale_ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->with('payment_lines')
                ->get();

            if ($sales->count() !== count($sale_ids)) {
                DB::rollBack();

                return ['success' => 0, 'msg' => 'Une ou plusieurs ventes sélectionnées sont invalides.'];
            }

            $location_id = $sales->first()->location_id;

            foreach ($sales as $sale) {
                if ($sale->contact_id != $contact->id) {
                    DB::rollBack();

                    return ['success' => 0, 'msg' => 'Toutes les ventes doivent appartenir au même client.'];
                }
                if ($sale->location_id != $location_id) {
                    DB::rollBack();

                    return ['success' => 0, 'msg' => 'Toutes les ventes doivent être du même emplacement. Filtrez par emplacement.'];
                }
                if ($sale->grouped_invoice_id) {
                    DB::rollBack();

                    return ['success' => 0, 'msg' => 'La vente #' . $sale->invoice_no . ' fait déjà partie d\'une facture groupée.'];
                }
            }

            $invoice_no = $request->input('invoice_no');
            if (empty($invoice_no)) {
                $invoice_no = $this->transactionUtil->getInvoiceNumber($business_id, 'grouped_invoice', $location_id);
            }

            $final_total = $sales->sum('final_total');
            $total_paid = $sales->sum(function ($sale) {
                return $sale->payment_lines->sum(function ($p) {
                    return $p->is_return ? -1 * $p->amount : $p->amount;
                });
            });

            $groupedInvoice = Transaction::create([
                'business_id' => $business_id,
                'type' => 'grouped_invoice',
                'status' => 'final',
                'sub_status' => 'invoiced',
                'payment_status' => $total_paid >= $final_total ? 'paid' : ($total_paid > 0 ? 'partial' : 'due'),
                'contact_id' => $contact->id,
                'invoice_no' => $invoice_no,
                'transaction_date' => $request->input('transaction_date'),
                'total_before_tax' => $sales->sum('total_before_tax'),
                'tax_amount' => $sales->sum('tax_amount'),
                'tax_id' => $sales->first()->tax_id,
                'discount_amount' => $sales->sum('discount_amount'),
                'discount_type' => $sales->first()->discount_type ?? 'fixed',
                'shipping_charges' => $sales->sum('shipping_charges'),
                'final_total' => $final_total,
                'round_off_amount' => $sales->sum('round_off_amount'),
                'location_id' => $location_id,
                'created_by' => $user_id,
            ]);

            foreach ($sales as $sale) {
                $sale->sub_status = 'invoiced';
                $sale->grouped_invoice_id = $groupedInvoice->id;
                $sale->save();
            }

            DB::commit();

            return [
                'success' => 1,
                'msg' => 'Facture groupée créée avec succès.',
                'grouped_invoice_id' => $groupedInvoice->id,
                'invoice_no' => $groupedInvoice->invoice_no,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:' . $e->getFile() . ' Line:' . $e->getLine() . ' Message:' . $e->getMessage());

            return ['success' => 0, 'msg' => 'Erreur lors de la création de la facture groupée: ' . $e->getMessage()];
        }
    }

    public function destroy($id)
    {
        if (! auth()->user()->can('sell.delete')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $business_id = request()->session()->get('user.business_id');

            $groupedInvoice = Transaction::where('business_id', $business_id)
                ->where('type', 'grouped_invoice')
                ->findOrFail($id);

            DB::beginTransaction();

            Transaction::where('grouped_invoice_id', $id)
                ->update(['sub_status' => null, 'grouped_invoice_id' => null]);

            $groupedInvoice->delete();

            DB::commit();

            $output = ['success' => 1, 'msg' => 'Facture groupée annulée avec succès.'];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:' . $e->getFile() . ' Line:' . $e->getLine() . ' Message:' . $e->getMessage());
            $output = ['success' => 0, 'msg' => 'Erreur lors de l\'annulation: ' . $e->getMessage()];
        }

        if (request()->ajax()) {
            return $output;
        }

        return redirect()->back()->with('status', $output);
    }

    public function getSalesForGrouping(Request $request)
    {
        if (! $request->ajax()) {
            abort(404);
        }

        if (! auth()->user()->can('sell.create') && ! auth()->user()->can('direct_sell.access')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        $contact_id = $request->input('contact_id');

        if (empty($contact_id)) {
            return ['data' => []];
        }

        $query = Transaction::leftJoin('business_locations AS bl', 'transactions.location_id', '=', 'bl.id')
            ->where('transactions.business_id', $business_id)
            ->where('transactions.type', 'sell')
            ->where('transactions.status', 'final')
            ->where('transactions.contact_id', $contact_id)
            ->whereNull('transactions.grouped_invoice_id')
            ->where(function ($q) {
                $q->whereNull('transactions.sub_status')
                    ->orWhere('transactions.sub_status', '!=', 'invoiced');
            })
            ->select(
                'transactions.id',
                'transactions.transaction_date',
                'transactions.invoice_no',
                'transactions.final_total',
                'transactions.location_id',
                'bl.name as business_location'
            );

        if (! empty($request->input('start_date')) && ! empty($request->input('end_date'))) {
            $query->whereDate('transactions.transaction_date', '>=', $request->input('start_date'))
                ->whereDate('transactions.transaction_date', '<=', $request->input('end_date'));
        }

        if (! empty($request->input('location_id'))) {
            $query->where('transactions.location_id', $request->input('location_id'));
        }

        $permitted_locations = auth()->user()->permitted_locations();
        if ($permitted_locations != 'all') {
            $query->whereIn('transactions.location_id', $permitted_locations);
        }
        $sales = $query->orderBy('transactions.transaction_date', 'desc')->get();

        return ['data' => $sales];
    }
}