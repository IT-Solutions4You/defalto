<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * Range encoder of the LZMA format, used by Core_PaymentQr_Helper::encodeLzma() for PAY by square.
 * Probabilities are 11-bit values (initially 1024) kept by the caller in arrays passed by reference.
 */
class Core_PaymentQrRangeEncoder_Helper
{
    private const TOP = 0x1000000;
    private int $low = 0;
    private int $range = 0xFFFFFFFF;
    private int $cache = 0;
    private int $cacheSize = 1;
    private string $output = '';

    /**
     * Encodes one bit with an adaptive probability.
     *
     * @param array $probabilities Probabilities
     * @param int   $index         Index of the probability
     * @param int   $bit           0 or 1
     * @return void
     */
    public function encodeBit(array &$probabilities, int $index, int $bit): void
    {
        $probability = $probabilities[$index];
        $bound = ($this->range >> 11) * $probability;

        if (0 === $bit) {
            $this->range = $bound;
            $probabilities[$index] = $probability + ((2048 - $probability) >> 5);
        } else {
            $this->low += $bound;
            $this->range -= $bound;
            $probabilities[$index] = $probability - ($probability >> 5);
        }

        $this->normalize();
    }

    /**
     * Encodes bits with a fixed probability of one half, most significant bit first.
     *
     * @param int $value    Value
     * @param int $bitCount Number of bits
     * @return void
     */
    public function encodeDirectBits(int $value, int $bitCount): void
    {
        for ($bitIndex = $bitCount - 1; $bitIndex >= 0; $bitIndex--) {
            $this->range >>= 1;

            if (($value >> $bitIndex) & 1) {
                $this->low += $this->range;
            }

            $this->normalize();
        }
    }

    /**
     * Encodes a value with a bit tree, most significant bit first.
     *
     * @param array $probabilities Probabilities
     * @param int   $offset        Index of the tree in the probabilities
     * @param int   $bitCount      Number of bits
     * @param int   $value         Value
     * @return void
     */
    public function encodeBitTree(array &$probabilities, int $offset, int $bitCount, int $value): void
    {
        $node = 1;

        for ($bitIndex = $bitCount - 1; $bitIndex >= 0; $bitIndex--) {
            $bit = ($value >> $bitIndex) & 1;
            $this->encodeBit($probabilities, $offset + $node, $bit);
            $node = ($node << 1) | $bit;
        }
    }

    /**
     * Encodes a value with a bit tree, least significant bit first.
     *
     * @param array $probabilities Probabilities
     * @param int   $bitCount      Number of bits
     * @param int   $value         Value
     * @return void
     */
    public function encodeReverseBitTree(array &$probabilities, int $bitCount, int $value): void
    {
        $node = 1;

        for ($bitIndex = 0; $bitIndex < $bitCount; $bitIndex++) {
            $bit = $value & 1;
            $this->encodeBit($probabilities, $node, $bit);
            $node = ($node << 1) | $bit;
            $value >>= 1;
        }
    }

    /**
     * Writes the remaining bytes and returns the encoded stream.
     *
     * @return string Encoded bytes
     */
    public function finish(): string
    {
        for ($index = 0; $index < 5; $index++) {
            $this->shiftLow();
        }

        return $this->output;
    }

    /**
     * Keeps the range at least 2^24 by writing bytes of the low value.
     *
     * @return void
     */
    private function normalize(): void
    {
        while ($this->range < self::TOP) {
            $this->range = ($this->range << 8) & 0xFFFFFFFF;
            $this->shiftLow();
        }
    }

    /**
     * Writes the top byte of the low value, propagating a carry into the delayed bytes.
     *
     * @return void
     */
    private function shiftLow(): void
    {
        if ($this->low < 0xFF000000 || $this->low > 0xFFFFFFFF) {
            $carry = $this->low >> 32;
            $byte = $this->cache;

            do {
                $this->output .= chr(($byte + $carry) & 0xFF);
                $byte = 0xFF;
            } while (--$this->cacheSize !== 0);

            $this->cache = ($this->low >> 24) & 0xFF;
        }

        $this->cacheSize++;
        $this->low = ($this->low & 0x00FFFFFF) << 8;
    }
}
