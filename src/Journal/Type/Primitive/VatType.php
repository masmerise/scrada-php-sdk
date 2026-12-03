<?php declare(strict_types=1);

namespace Scrada\Journal\Type\Primitive;

enum VatType: string
{
    case Belgium0 = 'cbff0b5e-96e3-4201-91d0-51304cee2605';
    case Belgium6 = '7befe0fc-7131-4b15-9fe6-ca4b9280b63c';
    case Belgium12 = '647ed17b-fb6f-4772-baf5-928de98f4db1';
    case Belgium21 = '8424d909-78b9-483c-9b1d-4584fb537846';
    case BelgiumNotApplicable = 'cc9b638f-3b54-44c8-91e5-83d337ae6591';

    case Netherlands0 = 'fb145f3f-c866-4322-9169-8d8219d40e8a';
    case Netherlands9 = '3aa951e7-f307-4902-b315-b764eb81d211';
    case Netherlands21 = 'aeb8b26c-00b1-4c6a-9cf2-bc1c71d89196';
    case NetherlandsNotApplicable = 'a29f353e-5549-460a-97cb-70a607b28581';

    case Luxembourg0 = '1693aca4-a715-4543-be5d-64f0210f0078';
    case Luxembourg3 = '03120fb9-18ea-43a1-9119-1af511895e28';
    case Luxembourg8 = '3f3556ee-6afb-43d1-9545-d309087ac461';
    case Luxembourg14 = 'd5b9db32-49d7-4929-9e60-dec7b00c2e2f';
    case Luxembourg17 = 'e701b521-2ff0-4176-9533-3e297d52809e';
    case LuxembourgNotApplicable = 'ea73a071-18dd-4964-8fd7-fe58ff782c2c';

    /** The VAT percentage Scrada expects for this VAT type (`null` when not applicable). */
    public function percentage(): ?float
    {
        return match ($this) {
            self::Belgium0, self::Netherlands0, self::Luxembourg0 => 0.0,
            self::Luxembourg3 => 3.0,
            self::Belgium6 => 6.0,
            self::Luxembourg8 => 8.0,
            self::Netherlands9 => 9.0,
            self::Belgium12 => 12.0,
            self::Luxembourg14 => 14.0,
            self::Luxembourg17 => 17.0,
            self::Belgium21, self::Netherlands21 => 21.0,
            self::BelgiumNotApplicable, self::NetherlandsNotApplicable, self::LuxembourgNotApplicable => null,
        };
    }
}
