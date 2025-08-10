<?php

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class HubspotService
{
    protected $client;
    protected $baseUri = 'https://api.hubapi.com';
    protected $defaultHeaders;

    public function __construct()
    {
        $config = require __DIR__ . '/config.php';
        $apiKey = $config['hubspot']['api_key'];

        $this->client = new Client([
            'base_uri' => $this->baseUri,
            'timeout' => 30,
            'http_errors' => false,
        ]);

        $this->defaultHeaders = [
            'Authorization' => "Bearer {$apiKey}",
            'Content-Type' => 'application/json',
        ];
    }

    public function recordCouponDeal(array $user, string $couponCode): void
    {
//        $properties = [
//            'dealname'    => "Coupon Used - {$couponCode}",
//            'dealstage'   => 'closedwon',
//            'dealtype'    => 'newbusiness',
//            'email'       => $user['email'],
//            'domain'      => 'test.local',
//            'couponcode' => $couponCode,
//        ];

        $properties = [
            'dealname' => "Coupon Used - {$couponCode}",
            'dealstage' => 'closedwon',
            'dealtype' => 'coupon',
            'email' => $user->email,
            'domain' => 'ca',
            'user_id' => $user->id,
            'coupon_code' => $couponCode,
        ];

        error_log(json_encode($properties));

        $this->sendDeal($properties, 'pe341539612_promo_code_applied','coupon', ['user_id' => $user['id']]);
    }

    public function createOrderDeal(array $order): void
    {
        $properties = [
            'dealname'          => "Order #{$order['id']}",
            'dealstage'         => 'appointmentscheduled',
            'dealtype'          => 'newbusiness',
            'amount'            => $order['total'],
            'email'             => $order['email'],
            'domain'            => 'test.local',
            'order_id'          => $order['id'],
            'bill_name'         => $order['billing_name'],
            'bill_company_name' => $order['billing_company_name'],
        ];

        $this->sendDeal($properties, 'order', ['order_id' => $order['id']]);
    }


    public function createCartAbandonedDeal(): void
    {
        $properties = [
            'dealname'            => "Payment for - Order #3343 via channel",
            'dealstage'           => 'closedwon',
            'amount'              => '7000',
            'email'               => 'ish@tee.com',
            'domain'              => 'ca',
//            'payment_channel'     => '$paymentChannel',
        ];

        $this->sendDeal($properties, 'pe341539612_payment_successful','payment_successful');
    }

    private function sendDeal(array $properties, string $eventName, string $type, array $context = []): void
    {
        error_log(json_encode($properties));

        try {
            $response = $this->client->post('/crm/v3/objects/deals', [
                'headers' => $this->defaultHeaders,
                'json' => [
                    'eventName' => $eventName,
                    'properties' => $properties
                ],
            ]);

            $body = json_decode($response->getBody(), true);

            if ($response->getStatusCode() === 201 && isset($body['id'])) {
                $dealId = $body['id'];
                $email = $properties['email'] ?? null;

                error_log("[{$type}] Deal created: ID = {$dealId}");

                if ($dealId && $email) {
                    $this->associateDealToContact($dealId, $email);
                }
            } else {
                error_log($response->getStatusCode());
                error_log("HubSpot {$type} deal creation failed: " . $response->getBody());
            }
        } catch (GuzzleException $e) {
            error_log("HubSpot {$type} error: " . $e->getMessage());
        }
    }

    private function associateDealToContact(string $dealId, string $email): void
    {
        try {
            $contactId = $this->getOrCreateContactIdByEmail($email);

            if (!$contactId) {
                error_log("No contact found/created for email: {$email}");
                return;
            }

            $response = $this->client->put("/crm/v3/objects/deals/{$dealId}/associations/contacts/{$contactId}/3", [
                'headers' => $this->defaultHeaders,
            ]);

            error_log($response->getBody());
            if ($response->getStatusCode() >= 300) {
                error_log("Failed to associate deal {$dealId} to contact {$contactId}: " . $response->getBody());
            } else {
                error_log("Associated deal {$dealId} to contact {$contactId}");
            }
        } catch (GuzzleException $e) {
            error_log("Association error: " . $e->getMessage());
        }
    }

    private function getOrCreateContactIdByEmail(string $email): ?string
    {
        try {
            // Search contact
            $searchResponse = $this->client->post('/crm/v3/objects/contacts/search', [
                'headers' => $this->defaultHeaders,
                'json' => [
                    'filterGroups' => [[
                        'filters' => [[
                            'propertyName' => 'email',
                            'operator' => 'EQ',
                            'value' => $email,
                        ]]
                    ]],
                    'properties' => ['email']
                ]
            ]);

            $searchBody = json_decode($searchResponse->getBody(), true);

            if ($searchResponse->getStatusCode() === 200 && !empty($searchBody['results'])) {
                return $searchBody['results'][0]['id'];
            }

            // Create new contact
            $createResponse = $this->client->post('/crm/v3/objects/contacts', [
                'headers' => $this->defaultHeaders,
                'json' => [
                    'properties' => [
                        'email' => $email
                    ]
                ]
            ]);

            $createBody = json_decode($createResponse->getBody(), true);

            if ($createResponse->getStatusCode() === 201) {
                return $createBody['id'];
            }

            error_log("Failed to create contact: " . $createResponse->getBody());
        } catch (GuzzleException $e) {
            error_log("Contact fetch/create error: " . $e->getMessage());
        }

        return null;
    }
}
