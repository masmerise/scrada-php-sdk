<?php declare(strict_types=1);

namespace Scrada\CashBook\Type\Primitive;

enum LineType: int
{
    case PrivateTake = 1;
    case PrivateDeposit = 2;
    case Customer = 3;
    case Supplier = 4;
    case TransferBankToCash = 5;
    case TransferCashToBank = 6;
    case Cost = 7;
    case CashDifference = 8;
    /** Only allowed when no journal is linked. */
    case DailyReceiptsCash = 9;
    case TransferCashToCashIn = 12;
    case TransferCashToCashOut = 13;
    /** Own / custom type, requires a transaction type ID. */
    case Custom = 14;
}
