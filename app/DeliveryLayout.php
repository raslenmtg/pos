<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class DeliveryLayout extends Model
{
    protected $table = 'delivery_layout';

    protected $guarded = ['id'];

    const TYPE_DELIVERY = 'BL'; // Bon de livraison
    const TYPE_RECEIPT = 'BR';  // Bordereau

    const TYPES = [
        self::TYPE_DELIVERY => 'Bon de livraison',
        self::TYPE_RECEIPT => 'Bordereau',
    ];

    /** tinyint(1) columns of the table (all cast to boolean) */
    const FLAGS = [
        'show_time', 'show_brand', 'show_prices', 'show_sku', 'show_cat_code','show_total_payed','show_total_due',
        'show_image', 'show_sale_description', 'show_sales_person', 'show_logo', 'show_business_name',
        'show_location_name', 'show_landmark', 'show_city', 'show_state', 'show_zip_code',
        'show_mobile_number', 'show_alternate_number', 'show_email','show_tax_1',
        'show_payments', 'show_customer', 'show_commission_agent', 'show_reward_point',
        'show_previous_bal',
    ];

    /** flags that have a checkbox in the form (show_tax_2 keeps its DB default) */
    const FORM_FLAGS = [
        'show_time', 'show_brand', 'show_prices', 'show_sku', 'show_cat_code', 'show_image','show_total_payed','show_total_due',
        'show_sale_description', 'show_sales_person', 'show_logo', 'show_business_name', 'show_location_name',
        'show_landmark', 'show_city', 'show_state', 'show_zip_code', 'show_mobile_number',
        'show_alternate_number', 'show_email', 'show_payments', 'show_customer','show_tax_1',
        'show_commission_agent', 'show_reward_point',  'show_previous_bal',
    ];

    /** plain text columns edited in the form */
    const TEXT_FIELDS = [
       'header_text', 'footer_text',
        'sub_heading_line1', 'sub_heading_line2', 'sub_heading_line3', 'sub_heading_line4', 'sub_heading_line5',
    ];

    /** extra checkboxes stored inside the common_settings JSON column => default value */
    const EXTRA_FLAGS = [
        'show_client_id' => false,
        'show_customer_tax_number' => true,
        'show_shipping_address' => true,
        'show_product_description' => false,
        'show_discount' => true,
        'show_total_in_words' => false,
        'show_received_by' => true,
        'show_signature' => false,
    ];

    /** custom field lists stored inside common_settings */
    const CUSTOM_FIELD_LISTS = [
        'contact_custom_fields' => ['custom_field1', 'custom_field2', 'custom_field3', 'custom_field4'],
        'location_custom_fields' => ['custom_field1', 'custom_field2', 'custom_field3', 'custom_field4'],
        'product_custom_fields' => ['product_custom_field1', 'product_custom_field2', 'product_custom_field3', 'product_custom_field4'],
    ];

    public function getCasts()
    {
        return array_merge(
            parent::getCasts(),
            array_fill_keys(self::FLAGS, 'boolean'),
            ['common_settings' => 'array']
        );
    }

    /* ---------------------------------------------------------------
     |  Helpers
     * ------------------------------------------------------------- */

    /** Read a value from the common_settings JSON */
    public function setting(string $key, $default = false)
    {
        return data_get($this->common_settings ?? [], $key, $default);
    }

    /** Differences between the two documents when the database has no row yet */
    const TYPE_DEFAULTS = [
        self::TYPE_DELIVERY => [
            'invoice_heading' => 'Bon de livraison',
            'common_settings' => [ 'show_signature' => 0, 'show_received_by' => 1],
        ],
        self::TYPE_RECEIPT => [
            'invoice_heading' => 'Bordereau',
            'common_settings' => ['show_signature' => 1, 'show_received_by' => 1],
        ],
    ];

    /** Default values (same as the table defaults, plus the per-type differences above) */
    public static function defaults(string $type = self::TYPE_DELIVERY): array
    {
        $override = self::TYPE_DEFAULTS[$type] ?? [];

        return [
            'type' => $type,
            'show_time' => 1, 'show_brand' => 0, 'show_prices' => 0, 'show_sku' => 1, 'show_cat_code' => 0,
            'show_image' => 0, 'show_sale_description' => 0,
            'show_total_payed' => 0, 'show_total_due' => 0,
            'show_sales_person' => 0, 'show_logo' => 1, 'show_business_name' => 0, 'show_location_name' => 1,
            'show_landmark' => 0, 'show_city' => 1, 'show_state' => 0, 'show_zip_code' => 0,
            'show_mobile_number' => 1, 'show_alternate_number' => 0, 'show_email' => 0,
            'show_payments' => 0, 'show_customer' => 1,
            'show_commission_agent' => 0, 'show_reward_point' => 0,
            'show_previous_bal' => 0,
            'common_settings' => array_merge(
                array_map('intval', self::EXTRA_FLAGS),
                $override['common_settings'] ?? []
            ),
        ];
    }

    /** Stored layout of a business for a type, or an unsaved instance with defaults */
    public static function resolve(int $business_id, string $type = self::TYPE_DELIVERY): self
    {
        return static::where('business_id', $business_id)->where('type', $type)->first()
            ?: new static(array_merge(self::defaults($type), ['business_id' => $business_id]));
    }

    public function scopeForBusiness($query, int $business_id)
    {
        return $query->where('business_id', $business_id);
    }

    /**
     * Build an (unsaved) InvoiceLayout carrying this layout's settings.
     * TransactionUtil::getReceiptDetails() reads the invoice layout flags to decide which keys
     * to put in $receipt_details, so passing this object makes it honour the delivery layout.
     *
     * @param  string|null  $date_format  business date format (no time), used when "show_time" is off
     */
    public function toInvoiceLayout(InvoiceLayout $base, ?string $date_format = null): InvoiceLayout
    {
        $il = $base->replicate();

        foreach (array_merge(self::FLAGS, self::TEXT_FIELDS, ['letter_head']) as $column) {
            $il->{$column} = $this->{$column};
        }
        $il->logo = $this->logo ?: $base->logo;

        $settings = array_merge((array) $base->common_settings, (array) $this->common_settings);
        $il->common_settings = $settings;

        // getReceiptDetails() reads show_client_id from the layout attribute, not from common_settings
        $il->show_client_id = ! empty($settings['show_client_id']) ? 1 : 0;

        foreach (array_keys(self::CUSTOM_FIELD_LISTS) as $list) {
            $il->{$list} = $settings[$list] ?? [];
        }

        // getReceiptDetails() appends these to the heading ("Facture Non payée"); not wanted on a delivery note
        $il->invoice_heading_paid = null;
        $il->invoice_heading_not_paid = null;

        // getReceiptDetails() has no show_time flag: a date_time_format without hours does the job
        if (! $this->show_time && ! empty($date_format)) {
            $il->date_time_format = $date_format;
        }

        $il->show_qr_code = 0;

        return $il;
    }
}