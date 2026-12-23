<?php

namespace App\Utility\ProductIdentifiers;

class UPCA extends ScrubNumeric
{
    private array $digitSet = [];
    private ?bool $valid = null;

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
        $this->valid = null;
    }

    public function isValid(): bool
    {
        if (null !== $this->valid)
        {
            return $this->valid;
        }

        // As described in wikipedia...
        $evenSum = 0;
        $oddSum = 0;

        for ($index = 0; $index < 11; $index++)
        {
            if ($index % 2 === 0)
            {
                $oddSum += $this->digitSet[$index];
            }
            else
            {
                $evenSum += $this->digitSet[$index];
            }
        }

        $checkDigit = (3 * $oddSum + $evenSum) % 10;

        if ($checkDigit > 0)
        {
            $checkDigit = 10 - $checkDigit;
        }

        return $this->valid = $checkDigit === $this->digitSet[11];
    }

    public function toGTIN14(): ?string
    {
        if (!$this->isValid())
        {
            return null;
        }

        return implode('', array_merge([0, 0], $this->digitSet));
    }
}
