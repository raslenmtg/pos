<?php

namespace App\Http\Controllers;

use App\DeliveryLayout;
use App\Utils\BusinessUtil;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Saves the BL (bon de livraison) and BR (bordereau) layouts edited in the tabs of the invoice settings page.
 * No row is needed to print: DeliveryLayout::resolve() falls back to the model defaults.
 */
class DeliveryLayoutController extends Controller
{
    protected $businessUtil;

    public function __construct(BusinessUtil $businessUtil)
    {
        $this->businessUtil = $businessUtil;
    }

    public function save(Request $request)
    {
        // same permission as the invoice layout settings; adjust if yours differs
        if (! auth()->user()->can('business_settings.access')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) $request->session()->get('user.business_id');

        $request->validate([
            'type' => ['required', Rule::in(array_keys(DeliveryLayout::TYPES))],
        ]);

        $type = $request->input('type');

        try {
            $layout = DeliveryLayout::forBusiness($business_id)->where('type', $type)->first();
            $data = $this->payload($request, $layout);

            if ($layout) {
                $layout->update($data);
            } else {
                DeliveryLayout::create($data + ['type' => $type, 'business_id' => $business_id]);
            }

            $output = ['success' => 1, 'msg' => __('lang_v1.updated_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        // back to the invoice settings page, on the tab that was saved (tab_3 = BL, tab_4 = BR)
        $tab = $type === DeliveryLayout::TYPE_DELIVERY ? 'tab_3' : 'tab_4';

        return redirect(strtok(url()->previous(), '#').'#'.$tab)->with('status', $output);
    }

    /**
     * Turn the request into the columns to save.
     * Unchecked checkboxes are not submitted, so every flag is written explicitly as 0/1.
     */
    private function payload(Request $request, ?DeliveryLayout $existing): array
    {
        $data = [];

        foreach (DeliveryLayout::TEXT_FIELDS as $field) {
            $data[$field] = $request->input($field);
        }

        foreach (DeliveryLayout::FORM_FLAGS as $flag) {
            $data[$flag] = $request->boolean($flag) ? 1 : 0;
        }

        // common_settings: keep unknown keys already stored, overwrite the ones the form manages
        $settings = (array) ($existing->common_settings ?? []);

        foreach (array_keys(DeliveryLayout::EXTRA_FLAGS) as $key) {
            $settings[$key] = $request->boolean("common_settings.$key") ? 1 : 0;
        }

        foreach (DeliveryLayout::CUSTOM_FIELD_LISTS as $list => $allowed) {
            $picked = (array) $request->input("common_settings.$list", []);
            $settings[$list] = array_values(array_intersect($allowed, $picked));
        }

        $data['common_settings'] = $settings;

        return $data;
    }
}