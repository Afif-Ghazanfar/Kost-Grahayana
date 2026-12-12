<?php

namespace App\Http\Requests\Admin;

use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'payment_status' => ['nullable', 'in:'.implode(',', array_keys(Payment::STATUSES))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.date' => 'Format tanggal awal tidak valid.',
            'end_date.date' => 'Format tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
            'payment_status.in' => 'Status pembayaran yang dipilih tidak valid.',
        ];
    }

    /**
     * Kembalikan rentang tanggal [awal, akhir] (default: bulan berjalan).
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function dateRange(): array
    {
        $rawStart = $this->validated('start_date');
        $rawEnd = $this->validated('end_date');

        if ($rawStart && $rawEnd) {
            return [
                Carbon::parse((string) $rawStart)->startOfDay(),
                Carbon::parse((string) $rawEnd)->endOfDay(),
            ];
        }

        if ($rawStart) {
            $start = Carbon::parse((string) $rawStart)->startOfDay();

            return [$start, $start->copy()->endOfDay()];
        }

        if ($rawEnd) {
            $end = Carbon::parse((string) $rawEnd)->endOfDay();

            return [$end->copy()->startOfMonth()->startOfDay(), $end];
        }

        return [
            now()->startOfMonth()->startOfDay(),
            now()->endOfMonth()->endOfDay(),
        ];
    }

    public function paymentStatus(): ?string
    {
        $status = trim((string) ($this->validated('payment_status') ?? ''));

        return $status !== '' ? $status : null;
    }
}
