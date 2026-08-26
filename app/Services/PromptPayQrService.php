<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Setting;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class PromptPayQrService
{
    public function payloadForInvoice(Invoice $invoice): ?string
    {
        $identifier = $this->identifier();

        if (! $identifier) {
            return null;
        }

        return $this->payload($identifier, (string) $invoice->outstanding_amount, 'ROOM'.$invoice->room_id.'INV'.$invoice->id);
    }

    public function dataUriForInvoice(Invoice $invoice): ?string
    {
        $payload = $this->payloadForInvoice($invoice);

        if (! $payload) {
            return null;
        }

        return (new QRCode(new QROptions([
            'eccLevel' => EccLevel::M,
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => 8,
        ])))->render($payload);
    }

    public function pngForInvoice(Invoice $invoice): ?string
    {
        $dataUri = $this->dataUriForInvoice($invoice);

        if (! $dataUri) {
            return null;
        }

        return base64_decode(substr($dataUri, strpos($dataUri, ',') + 1)) ?: null;
    }

    public function identifier(): ?string
    {
        return Setting::query()->where('group', 'PROMPTPAY')->where('key', 'identifier')->value('value')
            ?: config('services.promptpay.identifier');
    }

    public function normalizedIdentifier(?string $identifier = null): ?string
    {
        $identifier ??= $this->identifier();

        if (! $identifier) {
            return null;
        }

        return preg_replace('/\D+/', '', $identifier);
    }

    public function receiverForIdentifier(?string $identifier = null): ?string
    {
        $identifier ??= $this->identifier();

        if (! $identifier) {
            return null;
        }

        return $this->normalizePromptPayTarget($identifier);
    }

    public function payload(string $identifier, string $amount, ?string $reference = null): string
    {
        $normalizedIdentifier = $this->normalizePromptPayTarget($identifier);
        $merchantAccount = $this->field('00', 'A000000677010111').$this->field('01', $normalizedIdentifier);

        $payload = ''
            .$this->field('00', '01')
            .$this->field('01', '12')
            .$this->field('29', $merchantAccount)
            .$this->field('53', '764')
            .$this->field('54', number_format((float) $amount, 2, '.', ''))
            .$this->field('58', 'TH')
            .$this->field('59', 'ROOMRENT')
            .$this->field('60', 'BANGKOK');

        if ($reference) {
            $payload .= $this->field('62', $this->field('05', substr($reference, 0, 25)));
        }

        return $payload.$this->field('63', $this->crc16($payload.'6304'));
    }

    /**
     * @return array<string, mixed>
     */
    public function parsePayload(string $payload): array
    {
        $fields = $this->parseTlv($payload);
        $merchantAccount = isset($fields['29']) ? $this->parseTlv($fields['29']) : [];
        $additional = isset($fields['62']) ? $this->parseTlv($fields['62']) : [];

        return [
            'raw' => $payload,
            'amount' => $fields['54'] ?? null,
            'currency' => $fields['53'] ?? null,
            'country' => $fields['58'] ?? null,
            'merchant_name' => $fields['59'] ?? null,
            'merchant_city' => $fields['60'] ?? null,
            'receiver' => $merchantAccount['01'] ?? $merchantAccount['02'] ?? $merchantAccount['03'] ?? null,
            'reference' => $additional['05'] ?? null,
            'crc_valid' => $this->crcValid($payload),
            'fields' => $fields,
        ];
    }

    private function normalizePromptPayTarget(string $identifier): string
    {
        $digits = preg_replace('/\D+/', '', $identifier);

        if (strlen($digits) === 10 && preg_match('/^0[689]/', $digits)) {
            return '0066'.substr($digits, 1);
        }

        return $digits;
    }

    private function field(string $id, string $value): string
    {
        return $id.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;
    }

    /**
     * @return array<string, string>
     */
    private function parseTlv(string $payload): array
    {
        $fields = [];
        $offset = 0;

        while ($offset + 4 <= strlen($payload)) {
            $id = substr($payload, $offset, 2);
            $length = (int) substr($payload, $offset + 2, 2);
            $value = substr($payload, $offset + 4, $length);

            if (strlen($value) !== $length) {
                break;
            }

            $fields[$id] = $value;
            $offset += 4 + $length;
        }

        return $fields;
    }

    private function crcValid(string $payload): bool
    {
        if (! preg_match('/6304([A-Fa-f0-9]{4})$/', $payload, $matches)) {
            return false;
        }

        $withoutCrc = substr($payload, 0, -4);

        return hash_equals(strtoupper($matches[1]), $this->crc16($withoutCrc));
    }

    private function crc16(string $payload): string
    {
        $crc = 0xFFFF;

        foreach (unpack('C*', $payload) as $byte) {
            $crc ^= ($byte << 8);

            for ($i = 0; $i < 8; $i++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
