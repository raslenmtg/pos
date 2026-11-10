@extends('layouts.app')
@section('title', __('product.add_new_product'))
<style>
.select2-results__option .cs-row{display:flex;align-items:center;gap:10px;padding:2px 0}
.cs-img{width:44px;height:44px;flex:0 0 44px;object-fit:contain;border:1px solid #e5e7eb;border-radius:4px;background:#fff}
.cs-noimg{display:inline-block;background:#f3f4f6}
.cs-info{flex:1;min-width:0}
.cs-name{font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cs-meta{font-size:11px;color:#6b7280}
.cs-price{font-weight:700;white-space:nowrap}
.select2-container--default .select2-results__option--highlighted .cs-meta{color:#e5e7eb}

/* ===== Bannière du champ catalogue ===== */
.cs-banner{display:flex;align-items:center;gap:12px;margin:0 0 8px;padding:10px 14px;border-radius:10px;color:#fff;
background:linear-gradient(90deg,#4f46e5,#3b82f6);box-shadow:0 4px 14px rgba(79,70,229,.25)}
.cs-banner .cs-ico{width:38px;height:38px;flex:0 0 38px;border-radius:50%;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:17px}
.cs-banner .cs-title{font-size:15px;font-weight:700;line-height:1.25}
.cs-banner .cs-title b{background:#fde047;color:#1f2937;padding:0 7px;border-radius:6px;white-space:nowrap}
.cs-banner .cs-sub{font-size:12px;opacity:.9;margin-top:2px}
.cs-banner .cs-badge{margin-left:auto;font-size:10px;font-weight:800;letter-spacing:.8px;background:#fff;color:#4f46e5;padding:3px 8px;border-radius:999px}
</style>
@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('product.add_new_product')</h1>
    <!-- <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Level</a></li>
        <li class="active">Here</li>
    </ol> -->
</section>

<!-- Main content -->
<section class="content">
    @php
    $form_class = empty($duplicate_product) ? 'create' : '';
    $is_image_required = !empty($common_settings['is_product_image_required']);
    @endphp
    {!! Form::open(['url' => action([\App\Http\Controllers\ProductController::class, 'store']), 'method' => 'post',
    'id' => 'product_add_form','class' => 'product_form ' . $form_class, 'files' => true ]) !!}

    <!-- QR Scanner Modal -->
    <div class="modal fade" id="qrScannerModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Scan QR Code</h4>
                </div>
                <div class="modal-body">
                    <div id="qr-scanner-container"></div>
                </div>
            </div>
        </div>
    </div>
    @component('components.widget', ['class' => 'box-primary'])
    <div class="row">
        <div class="col-sm-6">
        <div class="form-group">
            <div class="cs-banner">
                <div class="cs-ico"><i class="fa fa-search"></i></div>
                <div>
                    <div class="cs-title">Cherchez parmi <b>50 000+</b> produits prêts à l'emploi</div>
                    <div class="cs-sub">Tapez un nom ou scannez un code-barres : la fiche se remplit toute seule.</div>
                </div>
            </div>
            <select id="catalog_search" style="width:100%"></select>
        </div>
        </div>
    </div>
    <div class="row">
        <div class="col-sm-4">
            <div class="form-group">
                {!! Form::label('name', __('product.product_name') . ':*') !!}
                {!! Form::text('name', !empty($duplicate_product->name) ? $duplicate_product->name : null, ['class' => 'form-control', 'required',
                'placeholder' => __('product.product_name')]); !!}
            </div>
        </div>

        <div class="col-sm-4">
            <div class="form-group">
                {!! Form::label('sku', __('product.sku') . ':') !!} @show_tooltip(__('tooltip.sku'))
                <div class="input-group">
                    {!! Form::text('sku', null, ['class' => 'form-control', 'id' => 'sku_input',
                    'placeholder' => __('product.sku')]); !!}
                    <span class="input-group-btn">
                        <button type="button" class="btn btn-default bg-white btn-flat" id="qr_scan_sku_btn" title="Scan QR Code">
                            <i class="fa fa-camera text-success fa-lg"></i>
                        </button>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="form-group">
                {!! Form::label('barcode_type', __('product.barcode_type') . ':*') !!}
                {!! Form::select('barcode_type', $barcode_types, !empty($duplicate_product->barcode_type) ? $duplicate_product->barcode_type : $barcode_default, ['class' => 'form-control select2', 'required']); !!}
            </div>
        </div>

        <div class="clearfix"></div>
        <div class="col-sm-4">
            <div class="form-group">
                {!! Form::label('unit_id', __('product.unit') . ':*') !!}
                <div class="input-group">
                    {!! Form::select('unit_id', $units, !empty($duplicate_product->unit_id) ? $duplicate_product->unit_id : session('business.default_unit'), ['class' => 'form-control select2', 'required']); !!}
                    <span class="input-group-btn">
                        <button type="button" @if(!auth()->user()->can('unit.create')) disabled @endif class="btn btn-default bg-white btn-flat btn-modal" data-href="{{action([\App\Http\Controllers\UnitController::class, 'create'], ['quick_add' => true])}}" title="@lang('unit.add_unit')" data-container=".view_modal"><i class="fa fa-plus-circle text-primary fa-lg"></i></button>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-sm-4 @if(!session('business.enable_sub_units')) hide @endif">
            <div class="form-group">
                {!! Form::label('sub_unit_ids', __('lang_v1.related_sub_units') . ':') !!} @show_tooltip(__('lang_v1.sub_units_tooltip'))

                {!! Form::select('sub_unit_ids[]', [], !empty($duplicate_product->sub_unit_ids) ? $duplicate_product->sub_unit_ids : null, ['class' => 'form-control select2', 'multiple', 'id' => 'sub_unit_ids']); !!}
            </div>
        </div>
        @if(!empty($common_settings['enable_secondary_unit']))
        <div class="col-sm-4">
            <div class="form-group">
                {!! Form::label('secondary_unit_id', __('lang_v1.secondary_unit') . ':') !!} @show_tooltip(__('lang_v1.secondary_unit_help'))
                {!! Form::select('secondary_unit_id', $units, !empty($duplicate_product->secondary_unit_id) ? $duplicate_product->secondary_unit_id : null, ['class' => 'form-control select2']); !!}
            </div>
        </div>
        @endif

        <div class="col-sm-4 @if(!session('business.enable_brand')) hide @endif">
            <div class="form-group">
                {!! Form::label('brand_id', __('product.brand') . ':') !!}
                <div class="input-group">
                    {!! Form::select('brand_id', $brands, !empty($duplicate_product->brand_id) ? $duplicate_product->brand_id : null, ['placeholder' => __('messages.please_select'), 'class' => 'form-control select2']); !!}
                    <span class="input-group-btn">
                        <button type="button" @if(!auth()->user()->can('brand.create')) disabled @endif class="btn btn-default bg-white btn-flat btn-modal" data-href="{{action([\App\Http\Controllers\BrandController::class, 'create'], ['quick_add' => true])}}" title="@lang('brand.add_brand')" data-container=".view_modal"><i class="fa fa-plus-circle text-primary fa-lg"></i></button>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-sm-4 @if(!session('business.enable_category')) hide @endif">
            <div class="form-group">
                {!! Form::label('category_id', __('product.category') . ':') !!}
                {!! Form::select('category_id', $categories, !empty($duplicate_product->category_id) ? $duplicate_product->category_id : null, ['placeholder' => __('messages.please_select'), 'class' => 'form-control select2']); !!}
            </div>
        </div>

        <div class="col-sm-4 @if(!(session('business.enable_category') && session('business.enable_sub_category'))) hide @endif">
            <div class="form-group">
                {!! Form::label('sub_category_id', __('product.sub_category') . ':') !!}
                {!! Form::select('sub_category_id', $sub_categories, !empty($duplicate_product->sub_category_id) ? $duplicate_product->sub_category_id : null, ['placeholder' => __('messages.please_select'), 'class' => 'form-control select2']); !!}
            </div>
        </div>

        @php
        $default_location = null;
        if(count($business_locations) == 1){
        $default_location = array_key_first($business_locations->toArray());
        }
        @endphp
        <div class="col-sm-4">
            <div class="form-group">
                {!! Form::label('product_locations', __('business.business_locations') . ':') !!} @show_tooltip(__('lang_v1.product_location_help'))
                {!! Form::select('product_locations[]', $business_locations, $default_location, ['class' => 'form-control select2', 'multiple','required', 'id' => 'product_locations']); !!}
            </div>
        </div>


        <div class="clearfix"></div>

        <div class="col-sm-4">
            <div class="form-group">
                <br>
                <label>
                    {!! Form::checkbox('enable_stock', 1, !empty($duplicate_product) ? $duplicate_product->enable_stock : true, ['class' => 'input-icheck', 'id' => 'enable_stock']); !!} <strong>@lang('product.manage_stock')</strong>
                </label>@show_tooltip(__('tooltip.enable_stock')) <p class="help-block"><i>@lang('product.enable_stock_help')</i></p>
            </div>
        </div>
        <div class="col-sm-4 @if(!empty($duplicate_product) && $duplicate_product->enable_stock == 0) hide @endif" id="alert_quantity_div">
            <div class="form-group">
                {!! Form::label('alert_quantity', __('product.alert_quantity') . ':') !!} @show_tooltip(__('tooltip.alert_quantity'))
                {!! Form::text('alert_quantity', !empty($duplicate_product->alert_quantity) ? @format_quantity($duplicate_product->alert_quantity) : null , ['class' => 'form-control input_number',
                'placeholder' => __('product.alert_quantity'), 'min' => '0']); !!}
            </div>
        </div>
        @if(!empty($common_settings['enable_product_warranty']))
        <div class="col-sm-4">
            <div class="form-group">
                {!! Form::label('warranty_id', __('lang_v1.warranty') . ':') !!}
                {!! Form::select('warranty_id', $warranties, null, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select')]); !!}
            </div>
        </div>
        @endif
        <!-- include module fields -->
        @if(!empty($pos_module_data))
        @foreach($pos_module_data as $key => $value)
        @if(!empty($value['view_path']))
        @includeIf($value['view_path'], ['view_data' => $value['view_data']])
        @endif
        @endforeach
        @endif
        <div class="clearfix"></div>
        <div class="col-sm-8">
            <div class="form-group">
                {!! Form::label('product_description', __('lang_v1.product_description') . ':') !!}
                {!! Form::textarea('product_description', !empty($duplicate_product->product_description) ? $duplicate_product->product_description : null, ['class' => 'form-control']); !!}
            </div>
        </div>
        <div class="col-sm-4">
            <div class="form-group">
                {!! Form::label('image', __('lang_v1.product_image') . ':') !!}
                {!! Form::file('image', ['id' => 'upload_image', 'accept' => 'image/*',
                'required' => $is_image_required, 'class' => 'upload-element']); !!}
                <small>
                    <p class="help-block">@lang('purchase.max_file_size', ['size' => (config('constants.document_size_limit') / 1000000)]) <br> @lang('lang_v1.aspect_ratio_should_be_1_1')</p>
                </small>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="form-group">
            {!! Form::label('product_brochure', __('lang_v1.product_brochure') . ':') !!}
            {!! Form::file('product_brochure', ['id' => 'product_brochure', 'accept' => implode(',', array_keys(config('constants.document_upload_mimes_types')))]); !!}
            <small>
                <p class="help-block">
                    @lang('purchase.max_file_size', ['size' => (config('constants.document_size_limit') / 1000000)])
                    @includeIf('components.document_help_text')
                </p>
            </small>
        </div>
    </div>
    @endcomponent

    @component('components.widget', ['class' => 'box-primary'])
    <div class="row">
        <div class="col-sm-4">
            <div class="form-group">
                <br>
                <label>
                    {!! Form::checkbox('not_for_selling', 1, !(empty($duplicate_product)) ? $duplicate_product->not_for_selling : false, ['class' => 'input-icheck']); !!} <strong>@lang('lang_v1.not_for_selling')</strong>
                </label> @show_tooltip(__('lang_v1.tooltip_not_for_selling'))
            </div>
            <div class="form-group">
                <label>
                    {!! Form::checkbox('online_store_enabled', 1, !(empty($duplicate_product)) ? $duplicate_product->online_store_enabled : true, ['class' => 'input-icheck', 'id' => 'online_store_enabled']); !!}
                    <strong><i class="fa fa-globe"></i> Vendre en ligne (boutique e-commerce)</strong>
                </label>
                <p class="help-block"><i>Afficher ce produit dans la boutique en ligne de votre entreprise.</i></p>
            </div>
        </div>

     
        <!--custom fields-->
        <div class="clearfix"></div>
        @include('layouts.partials.module_form_part')
    </div>
    @endcomponent

    @component('components.widget', ['class' => 'box-primary'])
    <div class="row">

        <div class="col-sm-4 @if(!session('business.enable_price_tax')) hide @endif">
            <div class="form-group">
                {!! Form::label('tax', __('product.applicable_tax') . ':') !!}
                {!! Form::select('tax', $taxes, !empty($duplicate_product->tax) ? $duplicate_product->tax : null, ['placeholder' => __('messages.please_select'), 'class' => 'form-control select2'], $tax_attributes); !!}
            </div>
        </div>

        {!! Form::hidden('tax_type', 'inclusive'); !!}

        <div class="clearfix"></div>

        <div class="col-sm-4">
            <div class="form-group">
                {!! Form::label('type', __('product.product_type') . ':*') !!} @show_tooltip(__('tooltip.product_type'))
                {!! Form::select('type', $product_types, !empty($duplicate_product->type) ? $duplicate_product->type : null, ['class' => 'form-control select2',
                'required', 'data-action' => !empty($duplicate_product) ? 'duplicate' : 'add', 'data-product_id' => !empty($duplicate_product) ? $duplicate_product->id : '0']); !!}
            </div>
        </div>

        <div class="form-group col-sm-12" id="product_form_part">
            @include('product.partials.single_product_form_part', ['profit_percent' => $default_profit_percent])
        </div>

        <input type="hidden" id="variation_counter" value="1">
        <input type="hidden" id="default_profit_percent" value="{{ $default_profit_percent }}">

    </div>
    @endcomponent
    <div class="row">
        <div class="col-sm-12">
            <input type="hidden" name="submit_type" id="submit_type">
            <div class="text-center">
                <div class="btn-group">
                    @if($selling_price_group_count)
                    <button type="submit" value="submit_n_add_selling_prices" class="tw-dw-btn tw-dw-btn-warning tw-dw-btn-lg tw-text-white submit_product_form">@lang('lang_v1.save_n_add_selling_price_group_prices')</button>
                    @endif

                    @can('product.opening_stock')
                    <button id="opening_stock_button" @if(!empty($duplicate_product) && $duplicate_product->enable_stock == 0) disabled @endif type="submit" value="submit_n_add_opening_stock" class="tw-dw-btn tw-dw-btn-lg tw-text-white bg-purple submit_product_form">@lang('lang_v1.save_n_add_opening_stock')</button>
                    @endcan

                    <button type="submit" value="save_n_add_another" class="tw-dw-btn tw-dw-btn-lg bg-maroon submit_product_form">@lang('lang_v1.save_n_add_another')</button>

                    <button type="submit" value="submit" class="tw-dw-btn tw-dw-btn-primary tw-dw-btn-lg tw-text-white submit_product_form">@lang('messages.save')</button>
                </div>

            </div>
        </div>
    </div>
    {!! Form::close() !!}

</section>
<!-- /.content -->

@endsection

@section('javascript')

<script src="{{ asset('js/product.js?v=' . $asset_v) }}"></script>
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

<script type="text/javascript">
    let html5Qrcode = null;
    let isScanning = false;

    $(document).ready(function() {
        __page_leave_confirmation('#product_add_form');

        // QR Scanner button click
        $('#qr_scan_sku_btn').click(function() {
            $('#qrScannerModal').modal('show');
            setTimeout(function() {
                initQRScanner();
            }, 300);
        });

        // Close modal event
        $('#qrScannerModal').on('hidden.bs.modal', function() {
            stopQRScanner();
        });

        onScan.attachTo(document, {
            suffixKeyCodes: [13], // enter-key expected at the end of a scan
            reactToPaste: true, // Compatibility to built-in scanners in paste-mode (as opposed to keyboard-mode)
            onScan: function(sCode, iQty) {
                $('input#sku_input').val(sCode);
            },
            onScanError: function(oDebug) {
                console.log(oDebug);
            },
            minLength: 2,
            ignoreIfFocusOn: ['input', '.form-control']
            // onKeyDetect: function(iKeyCode){ // output all potentially relevant key events - great for debugging!
            //     console.log('Pressed: ' + iKeyCode);
            // }
        });
    });

    function initQRScanner() {
        if (isScanning) return;

        try {
            html5Qrcode = new Html5Qrcode("qr-scanner-container");

            Html5Qrcode.getCameras().then(devices => {
                if (devices && devices.length) {
                    let cameraId = devices[0].id;
                    // Use back camera if available
                    const backCamera = devices.find(device =>
                        device.label.toLowerCase().includes('back') ||
                        device.label.toLowerCase().includes('rear') ||
                        device.label.toLowerCase().includes('environment')
                    );
                    if (backCamera) {
                        cameraId = backCamera.id;
                    }

                    html5Qrcode.start(
                        cameraId,
                        {
                            fps: 10,
                            qrbox: function(viewfinderWidth, viewfinderHeight) {
                                // Make qrbox wider for barcode scanning
                                let widthPercentage = 0.7; // 80% of width
                                let heightPercentage = 0.3; // 30% of height
                                return {
                                    width: Math.floor(viewfinderWidth * widthPercentage),
                                    height: Math.floor(viewfinderHeight * heightPercentage)
                                };
                            },
                            aspectRatio: 1.0,
                            supportedScanTypes: [Html5QrcodeScanType.SCAN_TYPE_CAMERA],
                        },
                        onScanSuccess
                    ).then(() => {
                        isScanning = true;
                    }).catch(err => {
                        console.error('Failed to start scanner:', err);
                        alert('Camera permission denied');
                    });
                } else {
                    alert('No camera found');
                }
            }).catch(err => {
                console.error('Failed to get cameras:', err);
                alert('Error accessing camera. Please check permissions.');
            });

        } catch (error) {
            console.error('QR Scanner initialization error:', error);
            alert('Error initializing QR scanner. Please make sure camera permissions are granted.');
        }
    }

    function onScanSuccess(decodedText, decodedResult) {
        // Set the scanned text in the SKU input
        $('#sku_input').val(decodedText);

        // Close the modal
        $('#qrScannerModal').modal('hide');
    }

    function stopQRScanner() {
        if (html5Qrcode && isScanning) {
            try {
                html5Qrcode.stop().then(() => {
                    html5Qrcode.clear();
                    isScanning = false;
                }).catch(err => {
                    console.error('Error stopping scanner:', err);
                    isScanning = false;
                });
            } catch (error) {
                console.error('Error in stopQRScanner:', error);
                isScanning = false;
            }
        }
    }
</script>

    <script>
            var CFG = {
                api: 'https://simplexgestion.tn/catalog-api/search',
                select: '#catalog_search',
                minChars: 2,
                fields: {
                    name: '#name',
                    sku: '#sku_input',
                    brand: '#brand_id',              // <select>, matched by its text
                    price: '#single_dsp_inc_tax',    // selling price (incl. tax)
                    image: '#upload_image',          // <input type=file>
                },
            };

            function notify(type, msg) {
                if (window.toastr && toastr[type]) { toastr[type](msg); }
            }

            function setValue(sel, value) {
                var $el = $(sel);
                if (!$el.length || value === undefined || value === null) { return; }
                $el.val(value).trigger('input').trigger('change');
            }

            function setPrice(sel, price) {
                var $el = $(sel);
                if (!$el.length || price === undefined || price === null) { return; }
                if (typeof window.__write_number === 'function') {
                    window.__write_number($el, price);
                } else {
                    $el.val(price);
                }
                $el.trigger('change').trigger('keyup');
            }

            function setBrand(sel, brand) {
                var $el = $(sel);
                if (!$el.length || !brand) { return; }
                var wanted = String(brand).trim().toLowerCase();
                var found = null;
                $el.find('option').each(function () {
                    if ($(this).text().trim().toLowerCase() === wanted) { found = $(this).val(); return false; }
                });
                if (found !== null) {
                    $el.val(found).trigger('change');
                } else {
                    notify('warning', 'Marque « ' + brand + ' » introuvable : ajoutez-la ou choisissez-en une.');
                }
            }


            function setImage(sel, url) {
                var input = $(sel)[0];
                if (!input || !url || !window.DataTransfer) { return; }
                fetch(url)
                    .then(function (r) { if (!r.ok) { throw new Error('http ' + r.status); } return r.blob(); })
                    .then(function (blob) {
                        var ext = (blob.type.split('/')[1] || 'webp').split('+')[0].replace('jpeg', 'jpg');
                        var file = new File([blob], 'catalog.' + ext, { type: blob.type });
                        var dt = new DataTransfer();
                        dt.items.add(file);
                        input.files = dt.files;
                        $(input).trigger('change');
                    })
                    .catch(function () {
                        notify('warning', "L'image du catalogue n'a pas pu être importée automatiquement.");
                    });
            }

            function fillForm(p) {
                setValue(CFG.fields.name, p.name);
                setValue(CFG.fields.sku, p.sku);
                setBrand(CFG.fields.brand, p.brand);
                setPrice(CFG.fields.price, p.price);
                setImage(CFG.fields.image, p.image_url);
            }

            // ====== dropdown rendering (DOM nodes, never raw HTML => no injection from API data) ======
            function renderItem(item) {
                if (item.loading) { return item.text; }
                var $row = $('<div class="cs-row"></div>');
                var $img = $('<img class="cs-img" loading="lazy" alt="">');
                if (item.image_url) {
                    $img.attr('src', item.image_url).on('error', function () { $(this).replaceWith('<span class="cs-img cs-noimg"></span>'); });
                } else {
                    $img = $('<span class="cs-img cs-noimg"></span>');
                }
                var $info = $('<div class="cs-info"></div>');
                $info.append($('<div class="cs-name"></div>').text(item.name || ''));
                var meta = [item.brand, item.sku].filter(Boolean).join(' · ');
                $info.append($('<div class="cs-meta"></div>').text(meta));
                var $price = $('<div class="cs-price"></div>').text(item.price != null ? Number(item.price).toFixed(3) : '');
                return $row.append($img, $info, $price);
            }

            function init() {
                var $s = $(CFG.select);
                if (!$s.length || !$.fn.select2) { return; }

                function pick(item) {
                    if (!$s.find('option[value="' + item.id + '"]').length) {
                        $s.append(new Option(item.name, item.id, true, true));
                    }
                    $s.val(item.id).trigger('change.select2');
                    $s.select2('close');
                    fillForm(item);
                }

                $s.select2({
                    width: '100%',
                    allowClear: true,
                    placeholder: 'Rechercher dans le catalogue',
                    minimumInputLength: CFG.minChars,
                    templateResult: renderItem,
                    templateSelection: function (i) { return i.name || i.text || i.id; },
                    language: {
                        inputTooShort: function (a) { return 'Saisissez au moins ' + (a.minimum - a.input.length) + ' caractère(s)'; },
                        searching: function () { return 'Recherche…'; },
                        noResults: function () { return 'Aucun produit trouvé'; },
                        errorLoading: function () { return 'Erreur de chargement du catalogue'; },
                    },
                    ajax: {
                        url: CFG.api,
                        dataType: 'json',
                        delay: 300,
                        cache: true,
                        data: function (params) { return { q: params.term }; },
                        processResults: function (data, params) {
                            var rows = (data && data.results ? data.results : []).map(function (r) {
                                r.id = r.sku; r.text = r.name; return r;
                            });
                            // Barcode scanner: one exact match => select it right away
                            if (rows.length === 1 && String(rows[0].sku) === String(params.term).trim()) {
                                setTimeout(function () { pick(rows[0]); }, 0);
                            }
                            return { results: rows };
                        },
                    },
                });

                $s.on('select2:select', function (e) { fillForm(e.params.data); });
                $s.on('select2:open', function () {
                    var el = document.querySelector('.select2-container--open .select2-search__field');
                    if (el) { el.focus(); }
                });
            }

            $(init);
    </script>
@endsection