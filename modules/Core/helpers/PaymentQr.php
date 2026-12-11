<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

use Mpdf\QrCode\Output\Png;
use Mpdf\QrCode\QrCode;

/**
 * Payment QR codes for bank transfers: the payload of each supported standard and its PNG image.
 *
 * - PAY by square (Slovakia): tab separated payment, CRC32, raw LZMA1 (lc=3, lp=0, pb=2), base32hex.
 *   The LZMA stream is written by encodeLzma() in PHP, so no xz program is needed on the server.
 * - QR Platba / SPAYD (Czech Republic): SPD*1.0 text format.
 * - EPC QR / GiroCode (SEPA countries): EPC069-12 version 002, euro only.
 *
 * A payment is an array: iban, swift, amount (float), currency (ISO 4217), variable_symbol, due_date (Y-m-d),
 * note and beneficiary (name of the company).
 */
class Core_PaymentQr_Helper
{
    public const FORMAT_PAY_BY_SQUARE = 'paybysquare';
    public const FORMAT_SPAYD = 'spayd';
    public const FORMAT_EPC = 'epc';
    /** Rule value that shows the payment details without a QR code. */
    public const FORMAT_NONE = 'none';
    /** Supported formats with their names (the names are product names and are not translated). */
    public const FORMATS = [
        self::FORMAT_PAY_BY_SQUARE => 'PAY by square',
        self::FORMAT_SPAYD => 'QR Platba (SPAYD)',
        self::FORMAT_EPC => 'EPC QR (GiroCode)',
    ];
    /** Largest variable symbol: 10 digits. */
    public const VARIABLE_SYMBOL_LENGTH = 10;
    private const BASE32HEX = '0123456789ABCDEFGHIJKLMNOPQRSTUV';

    /**
     * Tells whether a format can encode a payment in the currency (EPC QR is for euro only).
     *
     * @param string $format   Format code
     * @param string $currency ISO 4217 currency code
     * @return bool True when the format supports the currency
     */
    public static function isCurrencySupported(string $format, string $currency): bool
    {
        if (!isset(self::FORMATS[$format]) || !preg_match('/^[A-Z]{3}$/', $currency)) {
            return false;
        }

        return self::FORMAT_EPC !== $format || 'EUR' === $currency;
    }

    /**
     * Returns the variable symbol of a document: the digits of its number, the last 10 when there are more.
     * For example FA2026-0012 gives 20260012.
     *
     * @param string $documentNumber Document number
     * @return string Digits, empty when the number has none
     */
    public static function getVariableSymbol(string $documentNumber): string
    {
        $digits = preg_replace('/\D/', '', $documentNumber);

        return substr($digits, -self::VARIABLE_SYMBOL_LENGTH);
    }

    /**
     * Returns the content of the QR code for a payment.
     *
     * @param string $format  Format code
     * @param array  $payment Payment data (see class description)
     * @return string QR code content
     * @throws Exception For an unknown format
     */
    public static function getPayload(string $format, array $payment): string
    {
        return match ($format) {
            self::FORMAT_PAY_BY_SQUARE => self::getPayBySquarePayload($payment),
            self::FORMAT_SPAYD => self::getSpaydPayload($payment),
            self::FORMAT_EPC => self::getEpcPayload($payment),
            default => throw new Exception('Unknown payment QR code format: ' . $format),
        };
    }

    /**
     * Returns a PNG image of a QR code as a data URI.
     *
     * @param string $payload QR code content
     * @param int    $size    Width and height in pixels
     * @return string data:image/png;base64,...
     */
    public static function getImageDataUri(string $payload, int $size = 300): string
    {
        $qrCode = new QrCode($payload, QrCode::ERROR_CORRECTION_MEDIUM);

        return 'data:image/png;base64,' . base64_encode((new Png())->output($qrCode, $size, [255, 255, 255], [0, 0, 0], 9));
    }

    /**
     * PAY by square: payment order with one payment and one bank account, as the PAY by square 1.1 specification
     * describes it.
     *
     * @param array $payment Payment data
     * @return string Base32hex text
     */
    protected static function getPayBySquarePayload(array $payment): string
    {
        $data = implode("\t", [
            '',                                                     // invoice id
            '1',                                                    // number of payments
            '1',                                                    // payment order
            self::formatAmount((float)$payment['amount']),
            (string)$payment['currency'],
            str_replace('-', '', (string)($payment['due_date'] ?? '')),
            self::getDigits((string)($payment['variable_symbol'] ?? ''), 10),
            '',                                                     // constant symbol
            '',                                                     // specific symbol
            '',                                                     // originator's reference
            self::getText((string)($payment['note'] ?? ''), 140),
            '1',                                                    // number of bank accounts
            self::getAlphanumeric((string)$payment['iban']),
            self::getAlphanumeric((string)($payment['swift'] ?? '')),
            '0',                                                    // no standing order
            '0',                                                    // no direct debit
            self::getText((string)($payment['beneficiary'] ?? ''), 70),
            '',                                                     // beneficiary address line 1
            '',                                                     // beneficiary address line 2
        ]);
        $data = strrev(hash('crc32b', $data, true)) . $data;
        // Header: type 0 (payment), version 0, document type 0, reserved 0; then the length of the data.
        $bytes = "\x00\x00" . pack('v', strlen($data)) . self::encodeLzma($data);

        return self::encodeBase32Hex($bytes);
    }

    /**
     * QR Platba (Short Payment Descriptor 1.0).
     *
     * @param array $payment Payment data
     * @return string SPD text
     */
    protected static function getSpaydPayload(array $payment): string
    {
        $account = self::getAlphanumeric((string)$payment['iban']);
        $swift = self::getAlphanumeric((string)($payment['swift'] ?? ''));
        $parts = [
            'SPD',
            '1.0',
            'ACC:' . $account . ('' !== $swift ? '+' . $swift : ''),
            'AM:' . self::formatAmount((float)$payment['amount']),
            'CC:' . $payment['currency'],
        ];
        $variableSymbol = self::getDigits((string)($payment['variable_symbol'] ?? ''), 10);
        $dueDate = str_replace('-', '', (string)($payment['due_date'] ?? ''));
        $note = self::getSpaydText((string)($payment['note'] ?? ''), 60);
        $beneficiary = self::getSpaydText((string)($payment['beneficiary'] ?? ''), 35);

        if ('' !== $variableSymbol) {
            $parts[] = 'X-VS:' . $variableSymbol;
        }

        if (preg_match('/^\d{8}$/', $dueDate)) {
            $parts[] = 'DT:' . $dueDate;
        }

        if ('' !== $note) {
            $parts[] = 'MSG:' . $note;
        }

        if ('' !== $beneficiary) {
            $parts[] = 'RN:' . $beneficiary;
        }

        return implode('*', $parts);
    }

    /**
     * EPC QR code (SEPA credit transfer, version 002, UTF-8). The variable symbol is part of the remittance text,
     * because EPC has no field for it.
     *
     * @param array $payment Payment data
     * @return string EPC text
     */
    protected static function getEpcPayload(array $payment): string
    {
        $variableSymbol = self::getDigits((string)($payment['variable_symbol'] ?? ''), 10);
        $note = trim(('' !== $variableSymbol ? 'VS ' . $variableSymbol . ' ' : '') . (string)($payment['note'] ?? ''));

        return implode("\n", [
            'BCD',
            '002',
            '1',
            'SCT',
            self::getAlphanumeric((string)($payment['swift'] ?? '')),
            self::getText((string)($payment['beneficiary'] ?? ''), 70),
            self::getAlphanumeric((string)$payment['iban']),
            'EUR' . self::formatAmount((float)$payment['amount']),
            '',
            '',
            self::getText($note, 140),
        ]);
    }

    /**
     * Returns an amount with two decimals and a dot.
     *
     * @param float $amount Amount
     * @return string For example 1234.50
     */
    protected static function formatAmount(float $amount): string
    {
        return number_format(round($amount, 2), 2, '.', '');
    }

    /**
     * Returns upper-case letters and digits only (IBAN, SWIFT).
     *
     * @param string $value Value
     * @return string Cleaned value
     */
    protected static function getAlphanumeric(string $value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($value));
    }

    /**
     * Returns at most $length digits of a value.
     *
     * @param string $value  Value
     * @param int    $length Largest number of digits
     * @return string Digits
     */
    protected static function getDigits(string $value, int $length): string
    {
        return substr(preg_replace('/\D/', '', $value), 0, $length);
    }

    /**
     * Returns a single-line text of at most $length characters without tabs.
     *
     * @param string $value  Text
     * @param int    $length Largest number of characters
     * @return string Text
     */
    protected static function getText(string $value, int $length): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', strip_tags(decode_html($value))));

        return mb_substr($value, 0, $length);
    }

    /**
     * Returns a SPAYD text value: a single line without the * separator.
     *
     * @param string $value  Text
     * @param int    $length Largest number of characters
     * @return string Text
     */
    protected static function getSpaydText(string $value, int $length): string
    {
        return self::getText(str_replace('*', ' ', $value), $length);
    }

    /**
     * Encodes bytes as base32hex without padding (the PAY by square alphabet).
     *
     * @param string $bytes Binary data
     * @return string Text of 0-9 and A-V
     */
    protected static function encodeBase32Hex(string $bytes): string
    {
        $bits = '';

        foreach (str_split(bin2hex($bytes)) as $hexDigit) {
            $bits .= str_pad(base_convert($hexDigit, 16, 2), 4, '0', STR_PAD_LEFT);
        }

        $bits .= str_repeat('0', (5 - strlen($bits) % 5) % 5);
        $text = '';

        foreach (str_split($bits, 5) as $chunk) {
            $text .= self::BASE32HEX[bindec($chunk)];
        }

        return $text;
    }

    /**
     * Compresses data into a raw LZMA1 stream (lc=3, lp=0, pb=2) with the end of payload marker, as
     * "xz --format=raw --lzma1=lc=3,lp=0,pb=2" does. Every byte is written as a literal: the payment data has
     * about a hundred bytes, so a valid stream matters, not the compression ratio.
     *
     * @param string $data Data
     * @return string Compressed stream
     */
    public static function encodeLzma(string $data): string
    {
        $encoder = new Core_PaymentQrRangeEncoder_Helper();
        $isMatch = array_fill(0, 12 * 4, 1024);
        $literals = array_fill(0, 0x300 * 8, 1024);
        $previousByte = 0;
        $length = strlen($data);

        // Only literals are written, so the LZMA state stays 0 and every literal is a normal one.
        for ($position = 0; $position < $length; $position++) {
            $byte = ord($data[$position]);
            $encoder->encodeBit($isMatch, $position & 3, 0);
            $base = ($previousByte >> 5) * 0x300;
            $symbol = 1;

            for ($bitIndex = 7; $bitIndex >= 0; $bitIndex--) {
                $bit = ($byte >> $bitIndex) & 1;
                $encoder->encodeBit($literals, $base + $symbol, $bit);
                $symbol = ($symbol << 1) | $bit;
            }

            $previousByte = $byte;
        }

        // End of payload marker: a match of the shortest length with the distance 0xFFFFFFFF.
        $posState = $length & 3;
        $isRep = array_fill(0, 12, 1024);
        $lengthChoice = [1024];
        $lengthLow = array_fill(0, 4 * 8, 1024);
        $posSlot = array_fill(0, 64, 1024);
        $align = array_fill(0, 16, 1024);
        $encoder->encodeBit($isMatch, $posState, 1);
        $encoder->encodeBit($isRep, 0, 0);
        $encoder->encodeBit($lengthChoice, 0, 0);
        $encoder->encodeBitTree($lengthLow, $posState * 8, 3, 0);
        $encoder->encodeBitTree($posSlot, 0, 6, 63);
        $reduced = 0xFFFFFFFF - (3 << 30);
        $encoder->encodeDirectBits($reduced >> 4, 26);
        $encoder->encodeReverseBitTree($align, 4, $reduced & 0xF);

        return $encoder->finish();
    }
}
