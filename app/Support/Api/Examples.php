<?php

namespace App\Support\Api;

/** Example answers for the docs. DeveloperApiTest checks their fields against real ones. */
class Examples
{
    public const SEND = [
        'id' => 'snd_01JG7Z4QC5M4V7Y2H8K3N6P9RT', 'object' => 'send', 'mode' => 'test', 'route' => 'corporate', 'from' => 'Kadunafoods',
        'reference' => 'order-1042', 'pages' => 1, 'encoding' => 'gsm', 'recipients' => 2, 'duplicates_removed' => 0, 'skipped' => [],
        'price_per_page_kobo' => 595, 'total_kobo' => 1190, 'currency' => 'NGN', 'balance_after_kobo' => 48810, 'scheduled_for' => null,
        'messages' => [
            ['id' => 'msg_01JG7Z4RD6N5W8Z3J9M4P7QASV', 'to' => '+2348031234567', 'status' => 'queued', 'cost_kobo' => 595],
            ['id' => 'msg_01JG7Z4SE7P6X9A4KAN5Q8RBTW', 'to' => '+2348021234567', 'status' => 'queued', 'cost_kobo' => 595],
        ],
        'created_at' => '2026-12-26T14:31:43Z',
    ];

    public const ESTIMATE = [
        'object' => 'estimate', 'mode' => 'test', 'route' => 'corporate', 'pages' => 1, 'encoding' => 'gsm', 'characters' => 30, 'characters_left_on_page' => 130,
        'recipients' => 2, 'duplicates_removed' => 0, 'skipped' => [], 'price_per_page_kobo' => 595, 'total_kobo' => 1190, 'currency' => 'NGN',
        'balance_kobo' => 50000, 'balance_covers_it' => true, 'scheduled_for' => null,
    ];

    public const MESSAGE = [
        'id' => 'msg_01JG7Z4RD6N5W8Z3J9M4P7QASV', 'object' => 'message', 'mode' => 'live', 'send_id' => 'snd_01JG7Z4QC5M4V7Y2H8K3N6P9RT', 'reference' => 'order-1042',
        'to' => '+2348031234567', 'from' => 'Kadunafoods', 'route' => 'corporate', 'text' => 'Your order 1042 is on its way.', 'pages' => 1, 'encoding' => 'gsm',
        'status' => 'delivered', 'failure_reason' => null, 'cost_kobo' => 595, 'billing' => 'charged', 'currency' => 'NGN',
        'created_at' => '2026-12-26T14:31:43Z', 'scheduled_for' => null, 'sent_at' => '2026-12-26T14:31:45Z', 'delivered_at' => '2026-12-26T14:31:58Z',
    ];

    public const MESSAGES = ['object' => 'list', 'data' => [self::MESSAGE], 'has_more' => true, 'next_cursor' => 'msg_01JG7Z4RD6N5W8Z3J9M4P7QASV'];

    public const BALANCE = ['object' => 'balance', 'mode' => 'live', 'balance_kobo' => 48810, 'held_kobo' => 1190, 'currency' => 'NGN', 'frozen' => false, 'low_balance_alert_kobo' => 50000];

    public const PRICING = ['object' => 'pricing', 'currency' => 'NGN', 'routes' => ['promotional' => ['price_per_page_kobo' => 655], 'corporate' => ['price_per_page_kobo' => 595]]];

    public const SENDER_ID = [
        'id' => 'sid_01JG7Z8XK2C4D6F8H0J2M4N6PQ', 'object' => 'sender_id', 'name' => 'Kadunafoods', 'status' => 'approved', 'corporate' => true,
        'rejection_reason' => null, 'created_at' => '2026-12-20T09:12:00Z', 'approved_at' => '2026-12-21T10:30:00Z',
    ];

    public const SENDER_IDS = ['object' => 'list', 'data' => [self::SENDER_ID], 'has_more' => false, 'next_cursor' => null, 'shared_sender_id' => null];

    public const NEW_SENDER_ID = [
        'id' => 'sid_01JG7Z8XK2C4D6F8H0J2M4N6PQ', 'object' => 'sender_id', 'name' => 'Kadunafoods', 'status' => 'pending', 'corporate' => false,
        'rejection_reason' => null, 'created_at' => '2026-12-26T14:31:43Z', 'approved_at' => null, 'review_time' => '24 to 72 hours',
    ];

    public const ENDPOINT = [
        'id' => 'we_01JG7ZB5M7Q9S1T3V5W7X9Y1Z3', 'object' => 'webhook_endpoint', 'mode' => 'test', 'url' => 'https://shop.example.com/hooks/windsms', 'description' => 'Order updates',
        'events' => ['message.delivered', 'message.undelivered', 'message.failed'], 'enabled' => true, 'failing_since' => null, 'created_at' => '2026-12-26T14:31:43Z',
    ];

    public const NEW_ENDPOINT = self::ENDPOINT + ['secret' => 'whsec_C2FVsBQIhrscChlQIMV+b5sSYspob7oD'];

    public const ENDPOINTS = ['object' => 'list', 'data' => [self::ENDPOINT], 'has_more' => false, 'next_cursor' => null];

    public const DELETED = ['id' => 'we_01JG7ZB5M7Q9S1T3V5W7X9Y1Z3', 'object' => 'webhook_endpoint', 'deleted' => true];

    public const TESTED = ['object' => 'webhook_test', 'event_id' => 'evt_01JG7Z9AB3D5F7H9J1K3M5N7PQ', 'type' => 'webhook.test'];

    public const NOT_FOUND = ['error' => [
        'type' => 'not_found_error', 'code' => 'resource_not_found', 'message' => 'There is no message with this id.',
        'doc_url' => 'https://windsms.example/docs/errors#resource_not_found', 'request_id' => 'req_01JG7Z5TF8Q7Y0B5MBP6R9SCVX',
    ]];

    public const INVALID_NUMBER = ['error' => [
        'type' => 'invalid_request_error', 'code' => 'invalid_phone_number', 'message' => '0803123 is too short to be a Nigerian mobile number.', 'param' => 'to[1]',
        'errors' => [['param' => 'to[1]', 'code' => 'invalid_phone_number', 'reason' => 'too_short', 'message' => '0803123 is too short to be a Nigerian mobile number.']],
        'doc_url' => 'https://windsms.example/docs/errors#invalid_phone_number', 'request_id' => 'req_01JG7Z5TF8Q7Y0B5MBP6R9SCVX',
    ]];

    public const NO_MONEY = ['error' => [
        'type' => 'balance_error', 'code' => 'insufficient_balance', 'message' => 'This costs ₦11.90 but your wallet has ₦5.00. Top up at least ₦6.90, then send again.',
        'balance_kobo' => 500, 'required_kobo' => 1190, 'doc_url' => 'https://windsms.example/docs/errors#insufficient_balance', 'request_id' => 'req_01JG7Z5TF8Q7Y0B5MBP6R9SCVX',
    ]];
}
