<?php

namespace App\Http\Requests;

use Illuminate\Support\Arr;

class QuoteCampaignRequest extends StoreCampaignRequest
{
    public function rules(): array
    {
        return Arr::only(parent::rules(), [
            'route', 'message', 'spintax_message', 'recipient_type',
            'tag_ids', 'tag_ids.*', 'phone_numbers', 'phone_numbers.*',
        ]);
    }
}
