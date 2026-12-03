<?php declare(strict_types=1);

namespace Scrada\Journal\AddLines;

use Scrada\Journal\Type\Primitive\Amount;
use Scrada\Journal\Type\Primitive\ExternalData;
use Scrada\Journal\Type\Primitive\ExternalReference;
use Scrada\Journal\Type\Primitive\InvoiceId;
use Scrada\Journal\Type\Primitive\InvoiceReference;
use Scrada\Journal\Type\Primitive\PaymentMethodId;
use Scrada\Journal\Type\Primitive\Remark;

final readonly class JournalPaymentMethod
{
    private function __construct(
        /**
         * The payment method ID.
         */
        public PaymentMethodId $paymentMethodID,

        /**
         * The amount. Max precision is 2.
         */
        public Amount $amount,

        /**
         * The remark. Depending on the payment method it can be required.
         */
        public ?Remark $remark = null,

        /**
         * ID of the invoice in Scrada that has been paid.
         */
        public ?InvoiceId $invoiceID = null,

        /**
         * Invoice payment reference. It should also be present on an invoice in Scrada.
         */
        public ?InvoiceReference $invoiceReference = null,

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
        PaymentMethodId $paymentMethodID,
        Amount $amount,
        ?Remark $remark = null,
        ?InvoiceId $invoiceID = null,
        ?InvoiceReference $invoiceReference = null,
        ?ExternalReference $externalReference = null,
        ?ExternalData $externalData = null,
    ): self {
        return new self(
            paymentMethodID: $paymentMethodID,
            amount: $amount,
            remark: $remark,
            invoiceID: $invoiceID,
            invoiceReference: $invoiceReference,
            externalReference: $externalReference,
            externalData: $externalData,
        );
    }

    /** @return array<string, float|string> */
    public function toArray(): array
    {
        return array_filter([
            'paymentMethodID' => $this->paymentMethodID->toString(),
            'amount' => $this->amount->toFloat(),
            'remark' => $this->remark?->toString(),
            'invoiceID' => $this->invoiceID?->toString(),
            'invoiceReference' => $this->invoiceReference?->toString(),
            'externalReference' => $this->externalReference?->toString(),
            'externalData' => $this->externalData?->toString(),
        ], static fn (mixed $v): bool => $v !== null);
    }
}
