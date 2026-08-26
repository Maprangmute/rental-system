<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'CASH';
    case BankTransfer = 'BANK_TRANSFER';
    case PromptPay = 'PROMPTPAY';
    case Other = 'OTHER';
}
