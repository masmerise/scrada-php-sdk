<?php declare(strict_types=1);

namespace Scrada\Journal\AddLines;

use Scrada\Core\Type\Primitive\Date;
use Scrada\Journal\Type\Primitive\Amount;
use Scrada\Journal\Type\Primitive\CategoryId;
use Scrada\Journal\Type\Primitive\ExternalData;
use Scrada\Journal\Type\Primitive\ExternalReference;
use Scrada\Journal\Type\Primitive\InvoiceNumber;
use Scrada\Journal\Type\Primitive\LineType;
use Scrada\Journal\Type\Primitive\Remark;
use Scrada\Journal\Type\Primitive\VatType;
use Webmozart\Assert\Assert;

final readonly class JournalLine
{
    private function __construct(
        /**
         * Transaction type of this line.
         */
        public LineType $lineType,

        /**
         * VAT type of the line. The matching VAT percentage is sent along automatically.
         */
        public VatType $vatType,

        /**
         * The line amount including VAT. Max precision is 2.
         */
        public Amount $amount,

        /**
         * Category ID for the transaction.
         */
        public CategoryId $categoryID,

        /**
         * Remark about the line. Required when the VAT category in Scrada requires it.
         */
        public ?Remark $remark = null,

        /**
         * Only for line type Correction: the invoice number related to this correction.
         */
        public ?InvoiceNumber $correctionForInvoice = null,

        /**
         * Only for line type Correction: the date being corrected.
         */
        public ?Date $correctionForDate = null,

        /**
         * Line reference from an external system.
         */
        public ?ExternalReference $externalReference = null,

        /**
         * Line data from an external system.
         */
        public ?ExternalData $externalData = null,
    ) {}

    public static function parameters(
        LineType $lineType,
        VatType $vatType,
        Amount $amount,
        CategoryId $categoryID,
        ?Remark $remark = null,
        ?InvoiceNumber $correctionForInvoice = null,
        ?Date $correctionForDate = null,
        ?ExternalReference $externalReference = null,
        ?ExternalData $externalData = null,
    ): self {
        if ($lineType !== LineType::Correction) {
            Assert::null($correctionForInvoice, 'Correction for invoice is only usable for line type Correction.');
            Assert::null($correctionForDate, 'Correction for date is only usable for line type Correction.');
        }

        return new self(
            lineType: $lineType,
            vatType: $vatType,
            amount: $amount,
            categoryID: $categoryID,
            remark: $remark,
            correctionForInvoice: $correctionForInvoice,
            correctionForDate: $correctionForDate,
            externalReference: $externalReference,
            externalData: $externalData,
        );
    }

    /** @return array<string, float|int|string|null> */
    public function toArray(): array
    {
        return [
            'lineType' => $this->lineType->value,
            'vatTypeID' => $this->vatType->value,
            // required key, null for VAT "NA"
            'vatPerc' => $this->vatType->percentage(),
            'amount' => $this->amount->toFloat(),
            'categoryID' => $this->categoryID->toString(),
            ...array_filter([
                'remark' => $this->remark?->toString(),
                'correctionForInvoice' => $this->correctionForInvoice?->toString(),
                'correctionForDate' => $this->correctionForDate?->toString(),
                'externalReference' => $this->externalReference?->toString(),
                'externalData' => $this->externalData?->toString(),
            ], static fn (mixed $v): bool => $v !== null),
        ];
    }
}
