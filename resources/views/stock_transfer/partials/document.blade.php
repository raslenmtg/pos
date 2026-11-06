{{-- Variables: $sell_transfer, $location_details, $lot_n_exp_enabled, $doc_title, $doc_type ('transfer'|'sortie'|'entree') --}}
@php
    // true  => colonnes inversées : sur le bon d'entrée, la colonne de gauche = emplacement de réception
    // false => toujours Origine (gauche) → Destination (droite), l'émetteur du document est mis en évidence
    $swap_parties = false;

    $business = session('business');
    $is_bon = in_array($doc_type, ['sortie', 'entree']);
    $show_prices = ! $is_bon && auth()->user()->can('view_purchase_price');
    $origin = $location_details['sell'];
    $dest = $location_details['purchase'];
    $issuer = $doc_type === 'entree' ? $dest : $origin;

    $statuses = ['pending' => 'En attente', 'in_transit' => 'En transit', 'final' => 'Terminé', 'completed' => 'Terminé'];
    $status_label = $statuses[$sell_transfer->status] ?? $sell_transfer->status;

    if ($swap_parties && $doc_type === 'entree') {
        $cols = [['Réception (entrée)', $dest, true], ['Origine (sortie)', $origin, false]];
    } else {
        $cols = [['Origine (sortie)', $origin, $doc_type !== 'entree'], ['Destination (entrée)', $dest, $doc_type === 'entree']];
    }

    $addr = function ($l) {
        return implode(', ', array_filter([$l->landmark ?? null, $l->city ?? null, $l->state ?? null, $l->zip_code ?? null, $l->country ?? null]));
    };
    $logo = ! empty($business->logo) ? asset('uploads/business_logos/' . $business->logo) : null;
    $created_by = optional($sell_transfer->sales_person)->user_full_name;
    $printed_by = trim((auth()->user()->surname ?? '') . ' ' . auth()->user()->first_name . ' ' . (auth()->user()->last_name ?? ''));
    $qty_label = $doc_type === 'entree' ? 'Qté attendue' : 'Qté';
    $total = 0; $total_qty = 0;

    $sign = [
        'sortie' => ['Préparé par (magasinier)', 'Transporteur / Chauffeur', 'Responsable du dépôt'],
        'entree' => ['Réceptionné par (magasinier)', 'Transporteur / Chauffeur', 'Responsable du dépôt'],
        'transfer' => ['Expéditeur', 'Transporteur', 'Réceptionnaire'],
    ][$doc_type];
@endphp
<style>
    .stx{font-family:'Inter','Segoe UI',Helvetica,Arial,sans-serif;color:#1a202c;font-size:11.5px;line-height:1.45}
    .stx, .stx *{box-sizing:border-box;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    .stx table{width:100%;border-collapse:collapse}
    .stx td,.stx th{vertical-align:top;text-align:left}
    .stx .r{text-align:right}.stx .c{text-align:center}
    .stx .muted{color:#64748b}
    .stx .head{display:flex;justify-content:space-between;gap:20px;padding-bottom:12px;border-bottom:2.5px solid #1e3a5f}
    .stx .head img{max-height:60px;max-width:180px;margin-bottom:6px;display:block}
    .stx .biz{font-size:17px;font-weight:700;color:#1e3a5f}
    .stx .biz-sub{font-size:11px;color:#475569;margin-top:2px}
    .stx .doc{text-align:right}
    .stx .doc .t{font-size:22px;font-weight:800;letter-spacing:.8px;text-transform:uppercase;color:#1e3a5f;line-height:1.1}
    .stx .doc .n{font-size:13px;font-weight:600;margin-top:4px}
    .stx .meta{margin:14px 0;border:1px solid #cbd5e1}
    .stx .meta td{width:25%;padding:6px 10px;border-right:1px solid #cbd5e1}
    .stx .meta td:last-child{border-right:0}
    .stx .meta .k,.stx .lbl{font-size:9px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:#64748b}
    .stx .meta .v{font-size:12px;font-weight:600;margin-top:1px}
    .stx .parties{display:flex;align-items:stretch;gap:0;margin-bottom:14px}
    .stx .party{flex:1;border:1px solid #cbd5e1;padding:9px 12px}
    .stx .party.me{border-color:#1e3a5f;border-width:1.5px}
    .stx .party .tag{display:inline-block;margin-left:6px;padding:0 6px;border:1px solid #1e3a5f;border-radius:3px;font-size:8.5px;font-weight:700;color:#1e3a5f;letter-spacing:.6px}
    .stx .party .nm{font-size:13.5px;font-weight:700;margin:3px 0 2px}
    .stx .arrow{width:34px;display:flex;align-items:center;justify-content:center;font-size:20px;color:#1e3a5f;font-weight:700}
    .stx .items{border:1px solid #94a3b8}
    .stx .items th{background:#eef2f7;padding:7px 8px;border:1px solid #94a3b8;font-size:9.5px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#1e3a5f}
    .stx .items td{padding:7px 8px;border:1px solid #d5dbe3}
    .stx .items tr{page-break-inside:avoid}
    .stx .items .sku{font-size:10px;color:#64748b}
    .stx .items tfoot td{border:1px solid #94a3b8;font-weight:700;background:#f8fafc}
    .stx .blank{height:26px}
    .stx .below{display:flex;gap:16px;margin-top:12px}
    .stx .box{flex:1;border:1px solid #cbd5e1;padding:8px 10px;min-height:64px}
    .stx .box .line{border-bottom:1px dotted #94a3b8;height:19px}
    .stx .sig{margin-top:16px;border:1px solid #94a3b8;page-break-inside:avoid}
    .stx .sig td{width:33.33%;height:92px;padding:7px 10px;border-right:1px solid #94a3b8}
    .stx .sig td:last-child{border-right:0}
    .stx .sig .lbl{color:#1e3a5f}
    .stx .sig small{display:block;margin-top:2px;color:#94a3b8;font-size:9.5px}
    @page{size:A4 portrait;margin:12mm}
</style>

<div class="stx">
    <div class="head">
        <div>
            @if($logo)<img src="{{ $logo }}" alt="">@endif
            <div class="biz">{{ $business->name ?? '' }}</div>
            <div class="biz-sub">
                {{ $issuer->name }}@if($addr($issuer)) — {{ $addr($issuer) }}@endif
                @if(!empty($issuer->mobile))<br>Tél : {{ $issuer->mobile }}@endif
                @if(!empty($issuer->email)) · {{ $issuer->email }}@endif
                @if(!empty($business->tax_number_1))<br>{{ $business->tax_label_1 ?: 'M.F' }} : {{ $business->tax_number_1 }}@endif
            </div>
        </div>
        <div class="doc">
            <div class="t">{{ $doc_title }}</div>
            <div class="n">N° {{ $sell_transfer->ref_no }}</div>
        </div>
    </div>

    <table class="meta">
        <tr>
            <td><div class="k">Date</div><div class="v">{{ @format_date($sell_transfer->transaction_date) }}</div></td>
            <td><div class="k">Statut du transfert</div><div class="v">{{ $status_label }}</div></td>
            <td><div class="k">Établi par</div><div class="v">{{ $created_by ?: '—' }}</div></td>
            <td><div class="k">Nombre d'articles</div><div class="v">{{ $sell_transfer->sell_lines->count() }}</div></td>
        </tr>
    </table>

    <div class="parties">
        @foreach($cols as $i => $col)
            @php [$label, $l, $is_issuer] = $col; @endphp
            <div class="party {{ $is_issuer ? 'me' : '' }}">
                <div class="lbl">{{ $label }}@if($is_bon && $is_issuer)@endif</div>
                <div class="nm">{{ $l->name }}</div>
                @if($addr($l)){{ $addr($l) }}<br>@endif
                @if(!empty($l->mobile))Tél : {{ $l->mobile }}<br>@endif
                @if(!empty($l->email)){{ $l->email }}@endif
            </div>
            @if($i === 0)<div class="arrow">→</div>@endif
        @endforeach
    </div>

    <table class="items">
        <thead>
        <tr>
            <th class="c" style="width:30px">#</th>
            <th style="width:15%">Référence</th>
            <th>Désignation</th>
            @if($lot_n_exp_enabled)<th style="width:16%">Lot / Exp.</th>@endif
            <th class="r" style="width:{{ $doc_type === 'entree' ? '11' : '14' }}%">{{ $qty_label }}</th>
            @if($doc_type === 'entree')
                <th class="r" style="width:11%">Qté reçue</th>
            @endif
            @if($show_prices)
                <th class="r" style="width:13%">P.U</th>
                <th class="r" style="width:14%">Sous-total</th>
            @endif
        </tr>
        </thead>
        <tbody>
        @foreach($sell_transfer->sell_lines as $line)
            @php
                $total += $line->unit_price_inc_tax * $line->quantity;
                $total_qty += $line->quantity;
            @endphp
            <tr>
                <td class="c">{{ $loop->iteration }}</td>
                <td>{{ $line->variations->sub_sku }}</td>
                <td>
                    {{ $line->product->name }}@if($line->product->type == 'variable') — {{ $line->variations->product_variation->name }} / {{ $line->variations->name }}@endif
                </td>
                @if($lot_n_exp_enabled)
                    <td>
                        @if(!empty($line->lot_details)){{ $line->lot_details->lot_number ?? '' }}@if(!empty($line->lot_details->exp_date))<div class="sku">{{ @format_date($line->lot_details->exp_date) }}</div>@endif @else — @endif
                    </td>
                @endif
                <td class="r"><strong>{{ $line->quantity }}</strong> {{ !empty($line->sub_unit) ? $line->sub_unit->short_name : ($line->product->unit->short_name ?? '') }}</td>
                @if($doc_type === 'entree')<td></td>@endif
                @if($show_prices)
                    <td class="r"><span class="display_currency" data-currency_symbol="true">{{ $line->unit_price_inc_tax }}</span></td>
                    <td class="r"><span class="display_currency" data-currency_symbol="true">{{ $line->unit_price_inc_tax * $line->quantity }}</span></td>
                @endif
            </tr>
        @endforeach
        </tbody>
        <tfoot>
        <tr>
            <td colspan="{{ $lot_n_exp_enabled ? 4 : 3 }}" class="r">TOTAL QUANTITÉ</td>
            <td class="r">{{$total_qty }} </td>
            @if($doc_type === 'entree')<td></td><td></td>@endif
            @if($show_prices)

                <td></td><td class="r">
                    <span class="display_currency" data-currency_symbol="true">{{ $sell_transfer->final_total }} </span>
                    @if($sell_transfer->shipping_charges)
                        <p>  (Frais inclus:@format_currency($sell_transfer->shipping_charges)) </p>
                    @endif
                </td>
            @endif
        </tr>
        </tfoot>
    </table>

    <div class="below">
        <div class="box">
            <div class="lbl">Observations</div>
            @if($sell_transfer->additional_notes)
                <div style="margin-top:3px">{{ $sell_transfer->additional_notes }}</div>
            @else
                <div class="line"></div><div class="line"></div>
            @endif
        </div>
        @if($is_bon)
            <div class="box">
                <div class="lbl">Transport</div>
                <div style="margin-top:4px">Véhicule (immat.) : <span class="muted">…………………………………</span></div>
                <div style="margin-top:6px">Chauffeur : <span class="muted">………………………………………………</span></div>
                <div style="margin-top:6px">Date : <span class="muted">………… h …………</span></div>
            </div>
        @endif
    </div>

    <table class="sig">
        <tr>
            @foreach($sign as $s)
                <td><div class="lbl">{{ $s }}</div></td>
            @endforeach
        </tr>
    </table>
</div>