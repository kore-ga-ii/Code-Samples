<?php

namespace App\Utility\ProductIdentifiers;

class UPCE extends ScrubNumeric
{
    const TO_UPCA_PATTERNS = [
        '0%d%d00000%d%d%d',
        '0%d%d10000%d%d%d',
        '0%d%d20000%d%d%d',
        '0%d%d%d00000%d%d',
        '0%d%d%d%d00000%d',
        '0%d%d%d%d%d00005',
        '0%d%d%d%d%d00006',
        '0%d%d%d%d%d00007',
        '0%d%d%d%d%d00008',
        '0%d%d%d%d%d00009'
    ];

    private array $digitSet = [];

    public function __construct(?string $upc = null)
    {
        if ($upc)
        {
            $this->setUPC($upc);
        }
    }

    public function setUPC(string $upc): void
    {
        $this->digitSet = $this->scrub($upc);
    }

    public function appendCheckDigit(array $converted): array
    {
        $evenSum = 0;
        $oddSum = 0;

        for ($index = 0; $index < 11; $index++)
        {
            if ($index % 2 === 0)
            {
                $oddSum += $converted[$index];
            }
            else
            {
                $evenSum += $converted[$index];
            }
        }

        $checkDigit = (3 * $oddSum + $evenSum) % 10;

        if ($checkDigit > 0)
        {
            $checkDigit = 10 - $checkDigit;
        }

        array_push($converted, $checkDigit);

        return $converted;
    }

    public function toGTIN14(): ?string
    {
        $convertedString = sprintf(
            self::TO_UPCA_PATTERNS[$this->digitSet[5]],
            $this->digitSet[0],
            $this->digitSet[1],
            $this->digitSet[2],
            $this->digitSet[3],
            $this->digitSet[4],
        );

        $convertedSet = $this->scrub($convertedString);

        return implode('', array_merge([0, 0], $this->appendCheckDigit($convertedSet)));
    }
}
