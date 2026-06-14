<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'title'            => $this->title,
            'amount'           => $this->amount,
            'type'             => $this->type,
            'transaction_date' => $this->transaction_date->toDateString(),
            'note'             => $this->note,
            'category'         => [
                'id'   => $this->category->id,
                'name' => $this->category->name,
            ],
            'created_at'       => $this->created_at->toDateTimeString(),
        ];
    }
}