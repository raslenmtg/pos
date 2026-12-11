<?php

namespace App\Services;

use App\Contact;
use App\OcrProductMapping;
use App\Product;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class InvoiceMappingService
{
    public function __construct(private GeminiOcrService $gemini) {}

    /**
     * Given a raw uploaded invoice file, extract & map all line items:
     *  1. Look up the business's cached OCR→product mappings (free, instant).
     *  2. Fall back to a single Gemini API call for unknowns.
     *
     * @param  int     $businessId
     * @param  int|null $supplierId
     * @param  string  $imagePath   Absolute path to the uploaded file
     * @param  array   $catalog     [['id' => int, 'name' => string], ...]
     * @return array
     */
    public function extractFromInvoice(
        int $businessId,
        ?int $supplierId,
        string $imagePath,
        array $catalog
    ): array {
        $this->validateSupplier($businessId, $supplierId);

        // Call Gemini to extract all line items from the image
        $geminiData = $this->gemini->extractAndMap($imagePath, $catalog);

        $items = $geminiData['items'] ?? [];
        // Fallback for list response
        if (isset($geminiData[0]) && is_array($geminiData[0])) {
            $items = $geminiData;
            $geminiData = [];
        }

        $results = [];
        foreach ($items as $item) {
            $ocrText = $item['ocr_text'] ?? '';

            // Never trust a cached mapping unless its product still belongs to this business.
            $mapping = OcrProductMapping::where('business_id', $businessId)
                ->where('supplier_id', $supplierId)
                ->where('ocr_text', $ocrText)
                ->whereHas('product', function ($query) use ($businessId) {
                    $query->where('business_id', $businessId);
                })
                ->first();

            if ($mapping) {
                $item['product_id'] = $mapping->product_id;
                $item['source'] = 'mapping_table';
                $item['confidence'] = 1.0;

                $mapping->increment('confirmed_count');
                $mapping->touch('last_used_at');
            } else {
                $item['source'] = 'gemini';
            }

            $results[] = $item;
        }

        return [
            'invoice_date' => $geminiData['invoice_date'] ?? null,
            'ref_no'       => $geminiData['ref_no'] ?? null,
            'supplier'     => $geminiData['supplier'] ?? null,
            'items'        => $results,
        ];
    }

    /**
     * Persist confirmed OCR→product mappings after user review.
     *
     * @param  int        $businessId
     * @param  int|null   $supplierId
     * @param  array      $confirmedItems  Items that the user confirmed/corrected
     */
    public function confirmMappings(int $businessId, ?int $supplierId, array $confirmedItems): void
    {
        $this->validateSupplier($businessId, $supplierId);

        $productIds = collect($confirmedItems)
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->values();

        $validProductIds = Product::where('business_id', $businessId)
            ->whereIn('id', $productIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (count($validProductIds) !== $productIds->count()) {
            throw ValidationException::withMessages([
                'items' => 'One or more selected products do not belong to this business.',
            ]);
        }

        $validProductIds = array_flip($validProductIds);

        foreach ($confirmedItems as $item) {
            if (empty($item['product_id']) || empty($item['ocr_text'])) {
                continue;
            }

            if (! isset($validProductIds[(int) $item['product_id']])) {
                continue;
            }

            OcrProductMapping::updateOrCreate(
                [
                    'business_id' => $businessId,
                    'supplier_id' => $supplierId,
                    'ocr_text'    => $item['ocr_text'],
                ],
                [
                    'product_id'   => $item['product_id'],
                    'last_used_at' => now(),
                ]
            );
        }
    }

    private function validateSupplier(int $businessId, ?int $supplierId): void
    {
        if ($supplierId === null) {
            return;
        }

        $validSupplier = Contact::where('id', $supplierId)
            ->where('business_id', $businessId)
            ->whereIn('type', ['supplier', 'both'])
            ->exists();

        if (! $validSupplier) {
            throw ValidationException::withMessages([
                'supplier_id' => 'The selected supplier does not belong to this business.',
            ]);
        }
    }
}
