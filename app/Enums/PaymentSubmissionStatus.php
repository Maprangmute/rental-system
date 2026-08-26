<?php

namespace App\Enums;

enum PaymentSubmissionStatus: string
{
    case Pending = 'PENDING';
    case Verifying = 'VERIFYING';
    case Verified = 'VERIFIED';
    case ManualVerified = 'MANUAL_VERIFIED';
    case AmountMismatch = 'AMOUNT_MISMATCH';
    case Duplicate = 'DUPLICATE';
    case WrongReceiver = 'WRONG_RECEIVER';
    case Rejected = 'REJECTED';
    case Error = 'ERROR';
}
