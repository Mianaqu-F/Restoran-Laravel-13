<?php

namespace App\Livewire;

use App\Models\Bill;
use App\Models\Review;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Attributes\Computed;

#[Layout('layouts.customer')]

class ReviewForm extends Component
{
    public Bill $bill;
    public int $rating = 0;
    public string $name = '';
    public string $comment = '';
    public bool $done = false;

    public const TAGS = [
        'Rasa enak',
        'Porsi pas',
        'Pelayanan ramah',
        'Penyajian cepat',
        'Tempat nyaman',
        'Harga sepadan',
    ];

    protected function commentParts(): array
    {
        return array_values(array_filter(
            array_map('trim', explode(',', $this->comment)),
            fn ($part) => $part !== ''
        ));
    }

    #[Computed]
    public function tableUrl(): ?string
    {
        $table = $this->bill->diningTable ?? null;

        if (! $table) {
            return null;
        }

        return route('customer.menu', $table->qr_token);
    }

    public function toggleTag(string $tag): void
    {
        if (! in_array($tag, self::TAGS, true)) {
            return;
        }

        $parts = $this->commentParts();

        if (in_array($tag, $parts, true)) {
            $parts = array_values(array_diff($parts, [$tag]));
        } else {
            $parts[] = $tag;
        }

        $new = implode(', ', $parts);

        if (mb_strlen($new) <= 500) {
            $this->comment = $new;
        }
    }

    public function mount(Bill $bill): void
    {
        $this->bill = $bill;
        $this->done = $bill->review()->exists();
    }

    public function submit(): void
    {
        abort_if($this->bill->paid_at === null, 403);

        if ($this->bill->review()->exists()) {
            $this->done = true;
            return;
        }

        $this->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'name' => ['nullable', 'string', 'max:60'],
            'comment' => ['nullable', 'string', 'max:500'],
        ], [
            'rating.required' => 'Pilih jumlah bintang dulu.',
            'rating.between' => 'Pilih jumlah bintang dulu.',
            'name.max' => 'Nama maksimal 60 karakter.',
            'comment.max' => 'Komentar maksimal 500 karakter.',
        ]);

        Review::create([
            'bill_id' => $this->bill->id,
            'rating' => $this->rating,
            'customer_name' => trim($this->name) ?: null,
            'comment' => trim($this->comment) ?: null,
        ]);

        $this->done = true;
    }

    public function render()
    {
        return view('livewire.review-form', [
            'tags' => self::TAGS,
            'selected' => $this->commentParts(),
        ]);
    }
}
