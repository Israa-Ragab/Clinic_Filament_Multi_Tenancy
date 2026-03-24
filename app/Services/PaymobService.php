<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymobService
{
    protected $baseUrl = 'https://accept.paymob.com/api';
    protected $apiKey;

    public function __construct()
    {
        $this->apiKey = config('services.paymob.api_key');
    }

    
    public function getAuthToken()
    {
        $response = Http::post("{$this->baseUrl}/auth/tokens", [
            'api_key' => $this->apiKey,
        ]);

        return $response->json()['token'] ?? null;
    }

    
    public function createOrder($token, $amountCents)
    {
        $response = Http::post("{$this->baseUrl}/ecommerce/orders", [
            'auth_token' => $token,
            'delivery_needed' => 'false',
            'amount_cents' => $amountCents,
            'currency' => 'EGP',
            'items' => [],
        ]);

        // return order id
        return $response->json()['id'] ?? null;
    }

 
    public function getPaymentKey($token, $orderId, $amountCents, $user, $integrationId)
    {
        $response = Http::post("{$this->baseUrl}/acceptance/payment_keys", [
            'auth_token' => $token,
            'amount_cents' => $amountCents,
            'expiration' => 3600,
            'order_id' => $orderId,
             'billing_data' => [
                'first_name' => $user->name,
                'last_name'  => 'Clinic Owner',
                'email'      => $user->email,
                'phone_number' => $user->phone ?? '01000000000',
                'apartment'  => 'NA',
                'floor' => 'NA',
                'street' => 'NA',
                'building' => 'NA',
                'shipping_method' => 'NA',
                'postal_code' => 'NA',
                'city' => 'Cairo',
                'country' => 'EG',
                'state' => 'Cairo'
            ],
            'currency' => 'EGP',
            'integration_id' => $integrationId,
        ]);

        return $response->json()['token'] ?? null;
    }

    public function prepareWalletPayment($paymentToken, $walletNumber)
    {
        $walletResponse = Http::post("{$this->baseUrl}/acceptance/payments/pay", [
            'source' => [
                'identifier' => $walletNumber,
                'subtype' => 'WALLET',
            ],
            'payment_token' => $paymentToken,
        ]);

        $data = $walletResponse->json();
        
    
        return $data['redirect_url'] ?? $data['iframe_redirection_url'] ?? null;
    }
}