<?php

namespace App\Http\Controllers;

use App\Traits\FacebookConversionsApi;
use App\Account;
use App\Business;
use App\Notifications\TestEmailNotification;
use App\System;
use App\TaxRate;
use App\Unit;
use App\User;
use App\Utils\BusinessUtil;
use App\Utils\ModuleUtil;
use App\Utils\RestaurantUtil;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
//use Modules\Superadmin\Entities\Package;
//use Modules\Superadmin\Entities\Subscription;
use Spatie\Permission\Models\Permission;

class BusinessController extends Controller
{
    use FacebookConversionsApi;
    /*
    |--------------------------------------------------------------------------
    | BusinessController
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new business/business as well as their
    | validation and creation.
    |
    */

    /**
     * All Utils instance.
     */
    protected $businessUtil;

    protected $restaurantUtil;

    protected $moduleUtil;

    protected $mailDrivers;

    /**
     * Constructor
     *
     * @param  ProductUtils  $product
     * @return void
     */
    public function __construct(BusinessUtil $businessUtil, RestaurantUtil $restaurantUtil, ModuleUtil $moduleUtil)
    {
        $this->businessUtil = $businessUtil;
        $this->moduleUtil = $moduleUtil;

        $this->theme_colors = [
            'primary' => 'Blue',
            // 'black' => 'Black',
            'purple' => 'Purple',
            'green' => 'Green',
            'red' => 'Red',
            'yellow' => 'Yellow',
            'orange' => 'Orange',
            'sky' => 'Sky',
            // 'blue-light' => 'Blue Light',
            // 'black-light' => 'Black Light',
            // 'purple-light' => 'Purple Light',
            // 'green-light' => 'Green Light',
            // 'red-light' => 'Red Light',
        ];

        $this->mailDrivers = [
            'smtp' => 'SMTP',
            // 'sendmail' => 'Sendmail',
            // 'mailgun' => 'Mailgun',
            // 'mandrill' => 'Mandrill',
            // 'ses' => 'SES',
            // 'sparkpost' => 'Sparkpost'
        ];
    }

    /**
     * Shows registration form
     *
     * @return \Illuminate\Http\Response
     */
    public function getRegister()
    {

        $currencies = $this->businessUtil->allCurrencies();

        $timezone_list = $this->businessUtil->allTimeZones();

        $months = [];
        for ($i = 1; $i <= 12; $i++) {
            $months[$i] = __('business.months.'.$i);
        }

        $accounting_methods = $this->businessUtil->allAccountingMethods();
        $package_id = request()->package;

        $system_settings = System::getProperties(['superadmin_enable_register_tc', 'superadmin_register_tc'], true);
        if (! config('offline.enabled')) {
            $this->sendFacebookApiEvent(request(), 'InitiateCheckout', ['currency' => 'TND', 'value' => 90]);
        }
        return view('business.register', compact(
            'currencies',
            'timezone_list',
            'months',
            'accounting_methods',
            'package_id',
            'system_settings'
        ));
    }

    /**
     * Handles the registration of a new business and it's owner
     *
     * @return \Illuminate\Http\Response
     */
    public function postRegister(Request $request)
    {
      /*  if(!config('constants.allow_registration')) {
            $output = ['success' => 0,
                'msg' => 'Inscription est désactivée pour le moment, veuillez nous contacter.',
            ];
            return redirect('login')->with('status', $output);
        }*/


        try {
            $request->validate(
                [
                    'name'       => 'max:255',
                    'mobile'     => 'required|digits:8',
                    'first_name' => 'max:255',
                    'email'      => 'required|email|unique:users|max:255',
                    'username'   => 'required|min:4|max:255|unique:users',
                    'password'   => 'required|min:5|max:255|confirmed',
                ],
                [
                    'mobile.required'     => 'Le champ téléphone est obligatoire.',
                    'mobile.digits'       => 'Le téléphone doit contenir exactement 8 chiffres.',
                    'email.required'      => 'Le champ e-mail est obligatoire.',
                    'email.email'         => 'Veuillez saisir une adresse e-mail valide.',
                    'email.unique'        => 'Cette adresse e-mail est déjà utilisée.',
                    'username.required'   => 'Le champ nom d\'utilisateur est obligatoire.',
                    'username.min'        => 'Le nom d\'utilisateur doit contenir au moins 4 caractères.',
                    'username.unique'     => 'Ce nom d\'utilisateur est déjà utilisé.',
                    'password.required'   => 'Le champ mot de passe est obligatoire.',
                    'password.min'        => 'Le mot de passe doit contenir au moins 5 caractères.',
                    'password.confirmed'  => 'La confirmation du mot de passe ne correspond pas.',
                ]
            );

            DB::beginTransaction();

            //Create owner.
            $owner_details = $request->only(['first_name', 'last_name', 'username', 'email', 'password']);

            $owner_details['language'] = 'fr';
            $owner_details['surname'] = 'Mr';
 

            $user = User::create_user($owner_details);

            $business_details = $request->only(['name' ]);

            $business_details['currency_id'] = 142;
            $business_details['time_zone'] = 'Africa/Tunis';
            $business_details['fy_start_month'] = 1;
            $business_details['currency_precision'] = 3;
            $business_details['accounting_method'] = 'fifo';
            $business_details['date_format'] = 'd/m/Y';

            $business_location = $request->only(['name', 'mobile']);
            $business_location['country']='Tunisia';
            $business_location['city']=' ';
            $business_location['state']=' ';
            $business_location['zip_code']=0000;
            $business_location['landmark']=$owner_details['email'];

            //Create the business
            $business_details['owner_id'] = $user->id;


/*
            //upload logo
            $logo_name = $this->businessUtil->uploadFile($request, 'business_logo', 'business_logos', 'image');
            if (! empty($logo_name)) {
                $business_details['logo'] = $logo_name;
            } */

            //default enabled modules
            $business_details['enabled_modules'] = ['purchases', 'add_sale', 'pos_sale', 'stock_transfers', 'stock_adjustment', 'manufacture', 'expenses'];

            $business = $this->businessUtil->createNewBusiness($business_details);

            if (! config('offline.enabled')) {
                try {
                    $superadminBase = new \\Modules\\Superadmin\\Http\\Controllers\\BaseController();
                    $superadminBase->_add_subscription($business->id, 4, 'offline', 1, 1, true);
                } catch (\\Throwable $ex) {
                    \\Log::error('Error while adding subscription for business ID: '.($business->id ?? 'unknown').". Message: ".$ex->getMessage());
                }
            }

            //Update user with business id
            $user->business_id = $business->id;
            $user->save();

            $this->businessUtil->newBusinessDefaultResources($business->id, $user->id);
            $new_location = $this->businessUtil->addLocation($business->id, $business_location);

            //create new permission with the new location
            Permission::create(['name' => 'location.'.$new_location->id]);

            DB::commit();

            // Network notifications are not part of the standalone offline setup.
            if (! config('offline.enabled')) {
                $this->businessUtil->notifyNewBusinessRegistered($business, $user, $business_location['mobile'] ?? null);
            }

            $customData = [
                'content_name' => 'Business Registration',
                'content_ids' => [$business->id],
            ];

            $userData = [
                'em' => $user->email,
                'ph' => $business_location['mobile'],
                'fn' => $user->first_name,
                'ln' => $user->last_name,
            ];

            if (! config('offline.enabled')) {
                $this->sendFacebookApiEvent($request, 'Lead', $customData, $userData);
            }

            $output = ['success' => 1,
                'msg' => __('business.business_created_succesfully'),
            ];

            return redirect('login')->with('status', $output);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->validator)->withInput();
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => 'Une erreur est survenue. Veuillez réessayer.',
            ];

            return back()->with('status', $output)->withInput();
        }
    }

    /**
     * Handles the validation username
     *
     * @return \Illuminate\Http\Response
     */
    public function postCheckUsername(Request $request)
    {
        $username = $request->input('username');

        if (! empty($request->input('username_ext'))) {
            $username .= $request->input('username_ext');
        }

        $count = User::where('username', $username)->count();

        if ($count == 0) {
            echo 'true';
            exit;
        } else {
            echo 'false';
            exit;
        }
    }

    /**
     * Shows business settings form
     *
     * @return \Illuminate\Http\Response
     */
    public function getBusinessSettings()
    {
        if (! auth()->user()->can('business_settings.access')) {
            abort(403, 'Unauthorized action.');
        }

        $timezones = DateTimeZone::listIdentifiers(DateTimeZone::ALL);
        $timezone_list = [];
        foreach ($timezones as $timezone) {
            $timezone_list[$timezone] = $timezone;
        }

        $business_id = request()->session()->get('user.business_id');
        $business = Business::where('id', $business_id)->first();

        $currencies = $this->businessUtil->allCurrencies();
        $tax_details = TaxRate::forBusinessDropdown($business_id);
        $tax_rates = $tax_details['tax_rates'];

        $months = [];
        for ($i = 1; $i <= 12; $i++) {
            $months[$i] = __('business.months.'.$i);
        }

        $accounting_methods = [
            'fifo' => __('business.fifo'),
            'lifo' => __('business.lifo'),
        ];
        $commission_agent_dropdown = [
            '' => __('lang_v1.disable'),
            'logged_in_user' => __('lang_v1.logged_in_user'),
            'user' => __('lang_v1.select_from_users_list'),
            'cmsn_agnt' => __('lang_v1.select_from_commisssion_agents_list'),
        ];

        $units_dropdown = Unit::forDropdown($business_id, true);

        $date_formats = Business::date_formats();

        $shortcuts = json_decode($business->keyboard_shortcuts, true);

        $pos_settings = empty($business->pos_settings) ? $this->businessUtil->defaultPosSettings() : json_decode($business->pos_settings, true);

        $email_settings = empty($business->email_settings) ? $this->businessUtil->defaultEmailSettings() : $business->email_settings;

        $sms_settings = empty($business->sms_settings) ? $this->businessUtil->defaultSmsSettings() : $business->sms_settings;

        $modules = $this->moduleUtil->availableModules();

        $theme_colors = $this->theme_colors;

        $mail_drivers = $this->mailDrivers;

        $allow_superadmin_email_settings = System::getProperty('allow_email_settings_to_businesses');

        $custom_labels = ! empty($business->custom_labels) ? json_decode($business->custom_labels, true) : [];

        $common_settings = ! empty($business->common_settings) ? $business->common_settings : [];

        $weighing_scale_setting = ! empty($business->weighing_scale_setting) ? $business->weighing_scale_setting : [];

        $payment_types = $this->moduleUtil->payment_types(null, false, $business_id);

        $business_accounts = Account::where('business_id', $business_id)
                                ->orderBy('name')
                                ->get();

        return view('business.settings', compact('business', 'currencies', 'tax_rates', 'timezone_list', 'months', 'accounting_methods', 'commission_agent_dropdown', 'units_dropdown', 'date_formats', 'shortcuts', 'pos_settings', 'modules', 'theme_colors', 'email_settings', 'sms_settings', 'mail_drivers', 'allow_superadmin_email_settings', 'custom_labels', 'common_settings', 'weighing_scale_setting', 'payment_types', 'business_accounts'));
    }

    /**
     * Updates business settings
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function postBusinessSettings(Request $request)
    {
        if (! auth()->user()->can('business_settings.access')) {
            abort(403, 'Unauthorized action.');
        }

        try {
          

            $business_details = $request->only(['name', 'start_date', 'timbre_value', 'default_profit_percent', 'default_sales_tax', 'default_sales_discount', 'sell_price_tax', 'sku_prefix', 'tax_number_1', 'fy_start_month', 'accounting_method', 'sales_cmsn_agnt', 'item_addition_method', 'currency_symbol_placement', 'on_product_expiry',
                'stop_selling_before', 'default_unit', 'expiry_type', 'date_format',
                'time_format', 'ref_no_prefixes', 'theme_color', 'rp_name', 'amount_for_unit_rp',
                'min_order_total_for_rp', 'max_rp_per_order',
                'redeem_amount_per_unit_rp', 'min_order_total_for_redeem',
                'min_redeem_point', 'max_redeem_point', 'rp_expiry_period',
                'rp_expiry_type', 'custom_labels', 'weighing_scale_setting',
                'currency_precision', 'quantity_precision', ]);

            if (! empty($request->input('enable_rp')) && $request->input('enable_rp') == 1) {
                $business_details['enable_rp'] = 1;
            } else {
                $business_details['enable_rp'] = 0;
            }

            $business_details['amount_for_unit_rp'] = ! empty($business_details['amount_for_unit_rp']) ? $this->businessUtil->num_uf($business_details['amount_for_unit_rp']) : 1;
            $business_details['min_order_total_for_rp'] = ! empty($business_details['min_order_total_for_rp']) ? $this->businessUtil->num_uf($business_details['min_order_total_for_rp']) : 1;
            $business_details['redeem_amount_per_unit_rp'] = ! empty($business_details['redeem_amount_per_unit_rp']) ? $this->businessUtil->num_uf($business_details['redeem_amount_per_unit_rp']) : 1;
            $business_details['min_order_total_for_redeem'] = ! empty($business_details['min_order_total_for_redeem']) ? $this->businessUtil->num_uf($business_details['min_order_total_for_redeem']) : 1;

            $business_details['default_profit_percent'] = ! empty($business_details['default_profit_percent']) ? $this->businessUtil->num_uf($business_details['default_profit_percent']) : 0;

            $business_details['default_sales_discount'] = ! empty($business_details['default_sales_discount']) ? $this->businessUtil->num_uf($business_details['default_sales_discount']) : 0;

            if (! empty($business_details['start_date'])) {
                $business_details['start_date'] = $this->businessUtil->uf_date($business_details['start_date']);
            }

            $business_details['enable_tooltip'] = 1;
           /* if (! empty($request->input('enable_tooltip')) && $request->input('enable_tooltip') == 1) {
                $business_details['enable_tooltip'] = 1;
            } else {
                $business_details['enable_tooltip'] = 0;
            }*/

            $business_details['enable_product_expiry'] = ! empty($request->input('enable_product_expiry')) && $request->input('enable_product_expiry') == 1 ? 1 : 0;
            if ($business_details['on_product_expiry'] == 'keep_selling') {
                $business_details['stop_selling_before'] = null;
            }

            $business_details['stock_expiry_alert_days'] = ! empty($request->input('stock_expiry_alert_days')) ? $request->input('stock_expiry_alert_days') : 30;

          
            //upload logo
            $logo_name = $this->businessUtil->uploadFile($request, 'business_logo', 'business_logos', 'image');
            if (! empty($logo_name)) {
                $business_details['logo'] = $logo_name;
            }

            //enable_lot_number is not listed: its checkbox is commented out of settings_purchase.blade.php, so
            //an unchecked-by-absence value would switch lot numbers off for the tenant on every settings save.
            //Add it back here together with the checkbox.
            $checkboxes = ['enable_editing_product_from_purchase',
                'enable_inline_tax','enable_timbre',
                'enable_brand', 'enable_category', 'enable_sub_category', 'enable_price_tax', 'enable_purchase_status',
                'enable_racks', 'enable_row', 'enable_position', 'enable_sub_units', ];
            foreach ($checkboxes as $value) {
                $business_details[$value] = ! empty($request->input($value)) && $request->input($value) == 1 ? 1 : 0;
            }

            $business_id = request()->session()->get('user.business_id');
            $business = Business::where('id', $business_id)->first();

            //Update business settings
            if (! empty($business_details['logo'])) {
                $business->logo = $business_details['logo'];
            } else {
                unset($business_details['logo']);
            }

         
            //System settings
            $shortcuts = $request->input('shortcuts');
            $business_details['keyboard_shortcuts'] = json_encode($shortcuts);

            //pos_settings
            $pos_settings = (array) $request->input('pos_settings', []);

            // Unchecked counter-sale options are omitted by HTML checkboxes.
            // Normalize them before applying defaults so a disabled timbre stays disabled.
            $pos_settings['counter_sale_invoice_no'] = !empty($pos_settings['counter_sale_invoice_no']) ? 1 : 0;
            $pos_settings['counter_sale_timbre'] = !empty($pos_settings['counter_sale_timbre']) ? 1 : 0;

            $default_pos_settings = $this->businessUtil->defaultPosSettings();
            foreach ($default_pos_settings as $key => $value) {
                if (! isset($pos_settings[$key])) {
                    $pos_settings[$key] = $value;
                }
            }
            $business_details['pos_settings'] = json_encode($pos_settings);

            $business_details['custom_labels'] = json_encode($business_details['custom_labels']);

            $business_details['common_settings'] = ! empty($request->input('common_settings')) ? $request->input('common_settings') : [];
            // Telegram: keep the chat link (set from the Telegram tab) and take the alert choices from the form.
            $telegram = is_array($business->common_settings['telegram'] ?? null) ? $business->common_settings['telegram'] : [];
            if (! empty($business_details['common_settings']['telegram']['saved'])) {
                $posted = (array) ($business_details['common_settings']['telegram']['events'] ?? []);
                $events = [];
                foreach (config('telegram_notifications.events') as $key => $event) {
                    $events[$key] = ['enabled' => ! empty($posted[$key]['enabled']) ? 1 : 0];
                    if (isset($event['threshold'])) {
                        $events[$key]['threshold'] = (isset($posted[$key]['threshold']) && is_numeric($posted[$key]['threshold'])) ? (float) $posted[$key]['threshold'] : '';
                    }
                }
                $telegram['events'] = $events;
            }
            if (! empty($telegram)) {
                $business_details['common_settings']['telegram'] = $telegram;
            } else {
                unset($business_details['common_settings']['telegram']);
            }
            // Ecommerce subdomain
            if ($request->filled('online_store_subdomain')) {
                $subdomain = preg_replace('/[^a-z0-9\-]/', '', strtolower($request->input('online_store_subdomain')));
                $business->online_store_subdomain = $subdomain ?: null;
            } else {
                $business->online_store_subdomain = null;
            }
            $business->save();
            //update session data
            $request->session()->put('business', $business);

               // Save the updated business details to the database
            $business->update($business_details);


            //update current financial year to session
            $financial_year = $this->businessUtil->getCurrentFinancialYear($business->id);
            $request->session()->put('financial_year', $financial_year);

            $output = ['success' => 1,
                'msg' => __('business.settings_updated_success'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect('business/settings')->with('status', $output);
    }

    /**
     * Handles the validation email
     *
     * @return \Illuminate\Http\Response
     */
    public function postCheckEmail(Request $request)
    {
        $email = $request->input('email');

        $query = User::where('email', $email);

        if (! empty($request->input('user_id'))) {
            $user_id = $request->input('user_id');
            $query->where('id', '!=', $user_id);
        }

        $exists = $query->exists();
        if (! $exists) {
            echo 'true';
            exit;
        } else {
            echo 'false';
            exit;
        }
    }

    public function getEcomSettings()
    {
        try {
            $api_token = request()->header('API-TOKEN');
            $api_settings = $this->moduleUtil->getApiSettings($api_token);

            $settings = Business::where('id', $api_settings->business_id)
                        ->value('ecom_settings');

            $settings_array = ! empty($settings) ? json_decode($settings, true) : [];

            if (! empty($settings_array['slides'])) {
                foreach ($settings_array['slides'] as $key => $value) {
                    $settings_array['slides'][$key]['image_url'] = ! empty($value['image']) ? url('uploads/img/'.$value['image']) : '';
                }
            }
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            return $this->respondWentWrong($e);
        }

        return $this->respond($settings_array);
    }

    /**
     * Handles the testing of email configuration
     *
     * @return \Illuminate\Http\Response
     */
    public function testEmailConfiguration(Request $request)
    {
        try {
            $email_settings = $request->input();

            $data['email_settings'] = $email_settings;
            \Notification::route('mail', $email_settings['mail_from_address'])
            ->notify(new TestEmailNotification($data));

            $output = [
                'success' => 1,
                'msg' => __('lang_v1.email_tested_successfully'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
            $output = [
                'success' => 0,
                'msg' => $e->getMessage(),
            ];
        }

        return $output;
    }

    /**
     * Handles the testing of sms configuration
     *
     * @return \Illuminate\Http\Response
     */
    public function testSmsConfiguration(Request $request)
    {
        try {
            $sms_settings = $request->input();

            $data = [
                'sms_settings' => $sms_settings,
                'mobile_number' => $sms_settings['test_number'],
                'sms_body' => 'This is a test SMS',
            ];
            if (! empty($sms_settings['test_number'])) {
                $response = $this->businessUtil->sendSms($data);
            } else {
                $response = __('lang_v1.test_number_is_required');
            }

            $output = [
                'success' => 1,
                'msg' => $response,
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
            $output = [
                'success' => 0,
                'msg' => $e->getMessage(),
            ];
        }

        return $output;
    }
}
