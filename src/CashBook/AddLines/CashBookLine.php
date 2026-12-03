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

/**
 * Create a line through the named constructor of its line type,
 * so that only the inputs that apply to that type can be (and must be) provided.
 */
final readonly class CashBookLine
{
    private function __construct(
        /**
         * Transaction type of this line.
         */
        public LineType $lineType,

        /**
         * The amount to transfer. Max precision is 2.
         */
        public Amount $amount,

        /**
         * Remark about the transaction.
         */
        public ?Remark $remark,

        /**
         * Line reference from an external system.
         */
        public ?ExternalReference $externalReference,

        /**
         * Line data from an external system.
         */
        public ?ExternalData $externalData,

        /**
         * Transaction type ID of this line. Only for line type Custom.
         */
        public ?TransactionTypeId $transactionTypeID = null,

        /**
         * Company name. Only for line types Customer and Supplier.
         */
        public ?CompanyName $companyName = null,

        /**
         * Invoice number. Only for line types Customer and Supplier.
         */
        public ?InvoiceNumber $invoiceNumber = null,

        /**
         * Other cash book ID (within the same company). Only for line types TransferCashToCashIn and TransferCashToCashOut.
         */
        public ?CashBookId $otherCashBookID = null,
    ) {}

    public static function privateTake(
        Amount $amount,
        ?Remark $remark = null,
        ?ExternalReference $externalReference = null,
        ?ExternalData $externalData = null,
    ): self {
        return new self(LineType::PrivateTake, $amount, $remark, $externalReference, $externalData);
    }

    public static function privateDeposit(
        Amount $amount,
        ?Remark $remark = null,
        ?ExternalReference $externalReference = null,
        ?ExternalData $externalData = null,
    ): self {
        return new self(LineType::PrivateDeposit, $amount, $remark, $externalReference, $externalData);
    }

    public static function customer(
        Amount $amount,
        CompanyName $companyName,
        ?InvoiceNumber $invoiceNumber = null,
        ?Remark $remark = null,
        ?ExternalReference $externalReference = null,
        ?ExternalData $externalData = null,
    ): self {
        return new self(
            LineType::Customer, $amount, $remark, $externalReference, $externalData,
            companyName: $companyName,
            invoiceNumber: $invoiceNumber,
        );
    }

    public static function supplier(
        Amount $amount,
        CompanyName $companyName,
        ?InvoiceNumber $invoiceNumber = null,
        ?Remark $remark = null,
        ?ExternalReference $externalReference = null,
        ?ExternalData $externalData = null,
    ): self {
        return new self(
            LineType::Supplier, $amount, $remark, $externalReference, $externalData,
            companyName: $companyName,
            invoiceNumber: $invoiceNumber,
        );
    }

    public static function transferBankToCash(
        Amount $amount,
        ?Remark $remark = null,
        ?ExternalReference $externalReference = null,
        ?ExternalData $externalData = null,
    ): self {
        return new self(LineType::TransferBankToCash, $amount, $remark, $externalReference, $externalData);
    }

    public static function transferCashToBank(
        Amount $amount,
        ?Remark $remark = null,
        ?ExternalReference $externalReference = null,
        ?ExternalData $externalData = null,
    ): self {
        return new self(LineType::TransferCashToBank, $amount, $remark, $externalReference, $externalData);
    }

    public static function cost(
        Amount $amount,
        ?Remark $remark = null,
        ?ExternalReference $externalReference = null,
        ?ExternalData $externalData = null,
    ): self {
        return new self(LineType::Cost, $amount, $remark, $externalReference, $externalData);
    }

    public static function cashDifference(
        Amount $amount,
        ?Remark $remark = null,
        ?ExternalReference $externalReference = null,
        ?ExternalData $externalData = null,
    ): self {
        return new self(LineType::CashDifference, $amount, $remark, $externalReference, $externalData);
    }

    /**
     * Only allowed when no journal is linked to the cash book.
     */
    public static function dailyReceiptsCash(
        Amount $amount,
        ?Remark $remark = null,
        ?ExternalReference $externalReference = null,
        ?ExternalData $externalData = null,
    ): self {
        return new self(LineType::DailyReceiptsCash, $amount, $remark, $externalReference, $externalData);
    }

    public static function transferCashToCashIn(
        Amount $amount,
        CashBookId $otherCashBookID,
        ?Remark $remark = null,
        ?ExternalReference $externalReference = null,
        ?ExternalData $externalData = null,
    ): self {
        return new self(
            LineType::TransferCashToCashIn, $amount, $remark, $externalReference, $externalData,
            otherCashBookID: $otherCashBookID,
        );
    }

    public static function transferCashToCashOut(
        Amount $amount,
        CashBookId $otherCashBookID,
        ?Remark $remark = null,
        ?ExternalReference $externalReference = null,
        ?ExternalData $externalData = null,
    ): self {
        return new self(
            LineType::TransferCashToCashOut, $amount, $remark, $externalReference, $externalData,
            otherCashBookID: $otherCashBookID,
        );
    }

    /**
     * Own / custom transaction type.
     */
    public static function custom(
        Amount $amount,
        TransactionTypeId $transactionTypeID,
        ?Remark $remark = null,
        ?ExternalReference $externalReference = null,
        ?ExternalData $externalData = null,
    ): self {
        return new self(
            LineType::Custom, $amount, $remark, $externalReference, $externalData,
            transactionTypeID: $transactionTypeID,
        );
    }

    /** @return array<string, float|int|string> */
    public function toArray(): array
    {
        return array_filter([
            'lineType' => $this->lineType->value,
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
