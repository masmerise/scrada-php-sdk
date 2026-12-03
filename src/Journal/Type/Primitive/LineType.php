<?php declare(strict_types=1);

namespace Scrada\Journal\Type\Primitive;

/** Do not combine miscellaneous and correction lines in the same request. */
enum LineType: int
{
    /** "Divers" */
    case Miscellaneous = 1;
    /** All correction lines must have the same remark. */
    case Correction = 3;
}
