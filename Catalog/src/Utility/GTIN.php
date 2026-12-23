<?php

namespace App\Utility\ProductIdentifiers;

class GTIN extends ScrubNumeric
{
    private array $digitSet = [];
    private ?bool $valid = null;

    public function __construct(?string $gtin = null)
    {
        if ($gtin)
        {
            $this->setGTIN($gtin);
        }
    }

    public function setGTIN(string $gtin): void
    {
        $this->digitSet = $this->scrub($gtin);
        $this->valid = null;
    }

    public function isValid(): bool
    {
        if (null !== $this->valid)
        {
            return $this->valid;
        }

        // As described by GS1 (which is pretty much the same technique used for UPC-A)
        $evenSum = 0;
        $oddSum = 0;
        $length = count($this->digitSet) - 1;

        for ($index = 0; $index < $length; $index++)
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

        return $this->valid = $checkDigit === $this->digitSet[$length];
    }

    public function toGTIN14(): ?string
    {
        if (!$this->isValid())
        {
            return null;
        }

        $length = count($this->digitSet);

        return str_repeat('0', 14 - $length) . implode('', $this->digitSet);
    }
}
