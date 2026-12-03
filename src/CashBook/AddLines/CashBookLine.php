<?php declare(strict_types=1);

namespace Scrada\CashBook\AddLines;

use Scrada\CashBook\Type\Primitive\Amount;
use Scrada\CashBook\Type\Primitive\CashBookId;
use Scrada\CashBook\Type\Primitive\CompanyName;
use Scrada\CashBook\Type\Primitive\ExternalData;
use Scrada\CashBook\Type\Primitive\ExternalReference;
use Scrada\CashBook\Type\Primitive\InvoiceNumber;
use Scrada\CashBook\Type\Primitive\LineType;
use Scrada\CashBook\Type\Primitive\Remark;
use Scrada\CashBook\Type\Primitive\TransactionTypeId;
use Webmozart\Assert\Assert;

final readonly class CashBookLine
{
    private function __construct(
        /**
         * The amount to transfer. Max precision is 2.
         */
        public Amount $amount,

        /**
         * Transaction type of this line. Use either this line type (recommended) or the transaction type ID.
         */
        public ?LineType $lineType = null,

        /**
         * Transaction type ID of this line. Required for line type Custom.
         */
        public ?TransactionTypeId $transactionTypeID = null,

        /**
         * Company name. Required for line types Customer and Supplier, otherwise leave it empty.
         */
        public ?CompanyName $companyName = null,

        /**
         * Invoice number. Optional for line types Customer and Supplier, otherwise leave it empty.
         */
        public ?InvoiceNumber $invoiceNumber = null,

        /**
         * Remark about the transaction.
         */
        public ?Remark $remark = null,

        /**
         * Other cash book ID (within the same company) for line types TransferCashToCashIn and TransferCashToCashOut.
         */
        public ?CashBookId $otherCashBookID = null,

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
        Amount $amount,
        ?LineType $lineType = null,
        ?TransactionTypeId $transactionTypeID = null,
        ?CompanyName $companyName = null,
        ?InvoiceNumber $invoiceNumber = null,
        ?Remark $remark = null,
        ?CashBookId $otherCashBookID = null,
        ?ExternalReference $externalReference = null,
        ?ExternalData $externalData = null,
    ): self {
        if ($lineType === LineType::Custom) {
            Assert::notNull($transactionTypeID, 'Line type Custom requires a transaction type ID.');
        }

        if ($lineType === LineType::Customer || $lineType === LineType::Supplier) {
            Assert::notNull($companyName, 'Line types Customer and Supplier require a company name.');
        }

        return new self(
            amount: $amount,
            lineType: $lineType,
            transactionTypeID: $transactionTypeID,
            companyName: $companyName,
            invoiceNumber: $invoiceNumber,
            remark: $remark,
            otherCashBookID: $otherCashBookID,
            externalReference: $externalReference,
            externalData: $externalData,
        );
    }

    /** @return array<string, float|int|string> */
    public function toArray(): array
    {
        return array_filter([
            'lineType' => $this->lineType?->value,
            'transactionTypeID' => $this->transactionTypeID?->toString(),
            'amount' => $this->amount->toFloat(),
            'companyName' => $this->companyName?->toString(),
            'invoiceNumber' => $this->invoiceNumber?->toString(),
            'remark' => $this->remark?->toString(),
            'otherCashBookID' => $this->otherCashBookID?->toString(),
            'externalReference' => $this->externalReference?->toString(),
            'externalData' => $this->externalData?->toString(),
        ], static fn (mixed $v): bool => $v !== null);
    }
}
