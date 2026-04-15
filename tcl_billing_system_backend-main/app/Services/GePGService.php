<?php
namespace App\Services;
use App\Models\Payment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Events\PaymentFailed;
use App\Events\PaymentSucceeded;

class GePGService
{
    protected string $baseUrl;
    protected string $clientId;
    protected string $apiKey;
    protected string $currency;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('gepg.base_url'), '/');
        $this->clientId = config('gepg.client_id');
        $this->apiKey = config('gepg.api_key');
        $this->currency = config('gepg.currency', 'TZS');
    }

    /**
     * Request a control number from GePG for a payment.
     * Returns control number and payment instructions, or throws on failure.
     * When GEPG_CLIENT_ID/GEPG_API_KEY are empty, mock mode: generate fake control number, no HTTP call.
     */
    private function getFirstValue($value)
{
    if (is_array($value)) {
        return reset($value);
    }
    return $value;
}
public function requestControlNumber(Payment $payment): array
{
    $reference = 'PAY-' . $payment->id . '-' . now()->format('YmdHis');

    // =========================
    // MOCK MODE
    // =========================
    if (config('gepg.mode') === 'mock' || empty($this->clientId) || empty($this->apiKey)) {
        $controlNumber = 'MOCK-' . $payment->id . '-' . Str::random(8);

        $payment->update([
            'gepg_control_number' => $controlNumber,
            'gepg_reference' => $reference,
            'gepg_response' => ['mock' => true],
        ]);

        return [
            'control_number' => $controlNumber,
            'reference' => $reference,
            'amount' => $payment->amount,
            'currency' => $this->currency,
        ];
    }

    // =========================
    // BUILD REQUEST
    // =========================
    $url   = $this->buildUrl(config('gepg.endpoints.control_number', '/bill/20/submission'));
    $reqId = now()->format('YmdHis') . strtoupper(bin2hex(random_bytes(3)));

    $payload = $this->buildBillPayload($payment, $reqId);
    $billId  = $this->extractBillIdFromPayload($payload);
    $billXml = $this->buildBillRequestXml($payload);

    // =========================
    // CANONICALIZE billSubReq ONLY
    // =========================
    $dom = new \DOMDocument('1.0', 'UTF-8');
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = false;

    if (!$dom->loadXML($billXml)) {
        throw new \RuntimeException('Invalid XML before signing');
    }

    $xpath = new \DOMXPath($dom);
    $node  = $xpath->query('//billSubReq')->item(0);

    if (!$node) {
        throw new \RuntimeException('billSubReq not found');
    }

    $canonical = $node->C14N();

    if ($canonical === false) {
        throw new \RuntimeException('Canonicalization failed');
    }

    // =========================
    // SIGN
    // =========================
    $signature = $this->signXml($canonical);

    // =========================
    // FINAL REQUEST
    // =========================
    $requestBody = "<Gepg>{$canonical}<signature>{$signature}</signature></Gepg>";

    // =========================
    // MINIMAL LOGS (ONLY WHAT MATTERS)
    // =========================
   Log::info('🔵 GEPG FULL REQUEST', [
    'req_id'        => $reqId,
    'bill_id'       => $billId,
    'url'           => $url,
    'payload_array' => $payload,          // raw array
    'bill_xml'      => $billXml,          // before canonicalization
    'canonical_xml' => $canonical,        // signed content
    'hash'          => hash('sha256', $canonical),
    'signature'     => $signature,
    'final_xml'     => $requestBody,      // actual sent request
]);

    // =========================
    // SEND
    // =========================
    $response = Http::timeout(15)
        ->withHeaders([
            'Content-Type' => 'application/xml',
            'Accept' => 'application/xml',
            'Gepg-Com'  => config('gepg.gepg_com'),
            'Gepg-Code' => config('gepg.gepg_code'),
            'Gepg-Alg'  => config('gepg.gepg_alg', 'SHA256'),
        ])
        ->withBody($requestBody, 'application/xml')
        ->post($url);

  Log::info('🟢 GEPG FULL RESPONSE', [
    'status'  => $response->status(),
    'headers' => $response->headers(),
    'body'    => $response->body(),
]);

    if (!$response->successful()) {
        throw new \RuntimeException('GePG request failed: ' . $response->body());
    }

    $data = $this->parseXml($response->body());
    $controlNumber = $this->extractControlNumber($data);

    // =========================
    // SAVE
    // =========================
    $payment->update([
        'gepg_control_number' => $controlNumber,
        'gepg_reference' => $reference,
        'metadata' => array_merge($payment->metadata ?? [], ['g1_req_id' => $reqId]),
        'gepg_response' => $data,
    ]);

    return [
        'control_number' => $controlNumber,
        'reference' => $reference,
        'req_id' => $reqId,
        'bill_id' => $billId,
        'amount' => $payment->amount,
        'currency' => $this->currency,
        'status' => $controlNumber ? 'assigned' : 'pending',
    ];
}
    /**
     * Validate payment status with GePG (polling).
     * Use when callback is not yet received.
     */
    public function validatePayment(string $controlNumber): ?array
    {
        $url = $this->buildUrl(config('gepg.endpoints.validate', '/api/payment/validate'));

        /** @var Response $response */
        $response = $this->httpClient()->post($url, [
            'client_id' => $this->clientId,
            'api_key' => $this->apiKey,
            'control_number' => $controlNumber,
        ]);

        if (!$response->successful()) {
            return null;
        }

        return $response->json();
    }

    private function buildUrl(string $endpoint): string
    {
        $baseUrl = $this->baseUrl;
        $endpoint = ltrim($endpoint, '/');

        if (str_ends_with($baseUrl, '/api') && str_starts_with($endpoint, 'api/')) {
            $endpoint = substr($endpoint, 4);
        }

        return rtrim($baseUrl, '/') . '/' . $endpoint;
    }

  private function filterPayload(array $payload): array
{
    $filtered = [];

    $allowedEmpty = ['CollPsp', 'CustEmail', 'CustAccnt', 'BillItemMiscAmt'];

    foreach ($payload as $key => $value) {
        if (is_array($value)) {
            $value = $this->filterPayload($value);

            // Keep structural containers
            if (empty($value) && !in_array($key, ['BillItems', 'BillItem'], true)) {
                continue;
            }
        }

        // Force empty allowed fields to empty string
        if (($value === null || $value === '' || $value === []) && in_array($key, $allowedEmpty, true)) {
            $filtered[$key] = '';
            continue;
        }

        // Skip truly empty values
        if ($value === null || $value === '' || $value === []) {
            continue;
        }

        $filtered[$key] = $value;
    }

    return $filtered;
}
    private function httpClient(): PendingRequest
    {
        $client = Http::timeout(10);
        $authType = strtolower((string) config('gepg.auth.type', 'none'));

        if ($authType === 'basic') {
            $username = config('gepg.auth.username') ?: config('gepg.sp_sys_id');
            $password = config('gepg.auth.password') ?: config('gepg.sp_code');
            if ($username || $password) {
                $client = $client->withBasicAuth($username, $password);
            }
        } elseif ($authType === 'bearer') {
            $token = config('gepg.auth.token');
            if ($token) {
                $client = $client->withToken($token);
            }
        } elseif ($authType === 'header') {
            $header = config('gepg.auth.header', 'Authorization');
            $token = config('gepg.auth.token');
            if ($header && $token) {
                $client = $client->withHeaders([$header => $token]);
            }
        }

        return $client;
    }

    /**
     * Process GePG callback payload and update payment, create invoice/receipt.
     * Call this from PaymentController::callback().
     */
    public function processCallback(array|string $payload): ?Payment
    {
        $data = is_string($payload) ? $this->parseXml($payload) : $payload;
        // Normalize common GePG response wrappers.
        if (isset($data['BillTrxInf'])) {
            $data = $data['BillTrxInf'];
        } elseif (isset($data['gepgBillSubRes']['BillTrxInf'])) {
            $data = $data['gepgBillSubRes']['BillTrxInf'];
        } elseif (isset($data['billSubRes']['BillDtls']['BillDtl'])) {
            $data = $data['billSubRes']['BillDtls']['BillDtl'];
        }
        $controlNumber = $data['control_number'] ?? $data['ControlNumber'] ?? $data['reference'] ?? null;

        $billDetail = $this->extractBillDetail($data);
        if (!$controlNumber && $billDetail) {
            $controlNumber = $billDetail['BillCntrNum'] ?? null;
        }

        if (!$controlNumber) {
            $billId = $billDetail['BillId'] ?? $this->extractPaymentInfo($data)['BillId'] ?? null;
            if (!$billId) {
                Log::warning('GePG callback missing control number and bill id', ['payload' => $data]);
                return null;
            }
        }

        $payment = $controlNumber
            ? Payment::where('gepg_control_number', $controlNumber)->first()
            : null;

        if (!$payment) {
            $billId = $billDetail['BillId'] ?? $this->extractPaymentInfo($data)['BillId'] ?? null;
            if ($billId) {
                $payment = Payment::where('gepg_reference', $billId)->first()
                    ?? (is_numeric($billId) ? Payment::find($billId) : null);
            }
        }

        if (!$payment) {
            Log::warning('GePG callback: payment not found', ['control_number' => $controlNumber]);
            return null;
        }

        $paymentInfo = $this->extractPaymentInfo($data);
        $statusRaw = strtoupper((string) ($data['status'] ?? $data['Status'] ?? ''));
        $hasExplicitStatus = $statusRaw !== '';
        $success = $paymentInfo ? true : in_array($statusRaw, ['SUCCESS', 'COMPLETED', 'PAID', '1'], true);

        $update = [
            'gepg_response' => array_merge($payment->gepg_response ?? [], $data),
        ];

        if ($controlNumber) {
            $update['gepg_control_number'] = $controlNumber;
        }

        if ($paymentInfo || $hasExplicitStatus) {
            $update['status'] = $success
                ? 'success'
                : ($statusRaw === 'FAILED' || $statusRaw === '0' ? 'failed' : 'pending');
            $update['paid_at'] = $success ? now() : null;
        }

        $payment->update($update);

        if ($success) {
            app(\App\Services\InvoiceReceiptService::class)->createForPayment($payment);
            event(new PaymentSucceeded($payment));
        } elseif ($payment->status === 'failed') {
            event(new PaymentFailed($payment));
        }

        return $payment;
    }

private function buildBillPayload(Payment $payment, ?string $reqId = null): array
{
    $expiresAt = now()->addHours((int) config('gepg.bill_expiry_hours', 24));

    $billId     = $this->buildBillId($payment);
    $spCode     = (string) config('gepg.sp_code');
    $spGrpCode  = (string) (config('gepg.sp_grp_code') ?: $spCode);
    $billAmount = number_format((float) $payment->amount, 2, '.', '');
    $billDesc   = (string) data_get($payment->metadata, 'description', 'Payment for service');

    $payerName  = $payment->payer_name ?? 'Payer';
    $payerCell  = (string) data_get($payment->metadata, 'cust_cell_num', '255739309394');
    $payerEmail = '';

    $operator   = 'TBCT001';    

    return [
        'billSubReq' => [
            'BillHdr' => [
                'ReqId'      => $reqId,
                'SpGrpCode'  => $spGrpCode,
                'SysCode'    => config('gepg.sp_sys_id'),
                'BillTyp'    => '1',
                'PayTyp'     => '2',
                'GrpBillId'  => $billId,
            ],
            'BillDtls' => [
                'BillDtl' => [
                    'BillId'        => $billId,
                    'SpCode'        => $spCode,
                    'CollCentCode'  => config('gepg.coll_cent_code'),
                    'BillDesc'      => $billDesc,
                    'CustTin'       => '',
                    'CustId'        => $billId,
                    'CustIdTyp'     => '5',
                    'CustAccnt'     => $billId,
                    'CustName'      => $payerName,
                    'CustCellNum'   => $payerCell,
                    'CustEmail'     => $payerEmail,
                    'BillGenDt'     => now()->format('Y-m-d\TH:i:s'),
                    'BillExprDt'    => $expiresAt->format('Y-m-d\TH:i:s'),
                    'BillGenBy'     => $operator,
                    'BillApprBy'    => $operator,
                    'BillAmt'       => $billAmount,
                    'BillEqvAmt'    => $billAmount,
                    'MinPayAmt'     => '0.01',
                    'Ccy'           => $payment->currency ?: $this->currency,
                    'ExchRate'      => '1.00',
                    'BillPayOpt'    => (string) config('gepg.bill_pay_opt', '2'),
                    'PayPlan'       => (string) config('gepg.pay_plan', '1'),
                    'PayLimTyp'     => '1',
                    'PayLimAmt'     => '0.00',
                    'CollPsp'       => '',
                    'BillItems'     => [
                        'BillItem' => [
                            'RefBillId'        => $billId,
                            'SubSpCode'        => config('gepg.sub_sp_code'),
                            'GfsCode'          => config('gepg.gfs_code'),
                            'BillItemRef'      => $billId,
                            'UseItemRefOnPay'  => 'N',
                            'BillItemAmt'      => $billAmount,      
                            'BillItemEqvAmt'   => $billAmount,         
                            'CollSp'           => $spCode,
                        ]
                    ],
                ],
            ],
        ],
    ];
}
 
private function buildBillRequestXml(array $payload): string
{
    $data = $payload['billSubReq'] ?? [];
    $hdr  = $data['BillHdr'] ?? [];
    $dtl  = $data['BillDtls']['BillDtl'] ?? [];
    $item = $dtl['BillItems']['BillItem'] ?? [];

    $xml = '<billSubReq>';
    $xml .= '<BillHdr>';
    foreach ($hdr as $k => $v) $xml .= "<{$k}>" . htmlspecialchars((string)$v) . "</{$k}>";
    $xml .= '</BillHdr>';

    $xml .= '<BillDtls><BillDtl>';
    foreach ($dtl as $k => $v) {
        if ($k === 'BillItems') continue;
        if ($v === '' || $v === null) {
            $xml .= "<{$k}/>";
        } else {
            $xml .= "<{$k}>" . htmlspecialchars((string)$v) . "</{$k}>";
        }
    }

    $xml .= '<BillItems><BillItem>';
    foreach ($item as $k => $v) {
        $xml .= "<{$k}>" . htmlspecialchars((string)$v) . "</{$k}>";
    }
    $xml .= '</BillItem></BillItems>';

    $xml .= '</BillDtl></BillDtls>';
    $xml .= '</billSubReq>';

    return $xml;
}
private function appendXmlNodes(\SimpleXMLElement $xml, array $data): void
{
    foreach ($data as $key => $value) {

        // =========================
        // HANDLE ARRAY VALUES
        // =========================
        if (is_array($value)) {

            if ($this->isList($value)) {
                foreach ($value as $item) {
                    $child = $xml->addChild($key);

                    if (is_array($item)) {
                        $this->appendXmlNodes($child, $item);
                    } else {
                        $this->addNodeValue($child, $key, $item);
                    }
                }
            } else {
                $child = $xml->addChild($key);
                $this->appendXmlNodes($child, $value);
            }

        } else {
            // =========================
            // HANDLE SINGLE VALUE
            // =========================
            $child = $xml->addChild($key);
            $this->addNodeValue($child, $key, $value);
        }
    }
}
private function addNodeValue(\SimpleXMLElement $node, string $key, $value): void
{
    $node[0] = (string) $value;
}
    public function signXml(string $content)
{
    $privateKeyPath = config('gepg.private_key_file');

    if (!file_exists($privateKeyPath)) {
        throw new \RuntimeException('Private key file not found');
    }

    // 🔑 Load private key
    $privateKey = openssl_pkey_get_private(
        file_get_contents($privateKeyPath),
        config('gepg.cert_pass')
    );

    if (!$privateKey) {
        throw new \RuntimeException('Failed to load private key');
    }

    // 🧹 VERY IMPORTANT: normalize content before signing
    $content = trim($content);

    // 🔐 Sign using SHA256 (GePG standard)
    $signature = '';
    if (!openssl_sign($content, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
        throw new \RuntimeException('Failed to sign payload');
    }

    // 📦 Encode (NO line breaks)
    $encoded = base64_encode($signature);

    return trim($encoded);
}
public function verifySignature(string $data, string $signature): bool
{
    $publicKeyPath = config('gepg.public_key_file');

    if (!file_exists($publicKeyPath)) {
        throw new \RuntimeException('Public key file not found');
    }

    // 🔑 Load public key
    $publicKey = openssl_pkey_get_public(
        file_get_contents($publicKeyPath)
    );

    if (!$publicKey) {
        throw new \RuntimeException('Failed to load public key');
    }

    // 🧹 Normalize data (same as signing)
    $data = trim($data);

    // 🔐 Verify signature (GePG uses SHA256)
    $result = openssl_verify(
        $data,
        base64_decode($signature),
        $publicKey,
        OPENSSL_ALGO_SHA256
    );

    return $result === 1;
}
  private function buildBillId(Payment $payment): string
    {
        $reference = $payment->gepg_reference;

        if (is_string($reference) && $reference !== '') {
            return preg_replace('/[^A-Za-z0-9\-]/', '', $reference) ?: $reference;
        }

        return 'PAY-' . $payment->id . '-' . now()->format('YmdHis');
    }
    private function extractBillIdFromPayload(array $payload): ?string
    {
        return $payload['billSubReq']['BillHdr']['GrpBillId']
            ?? $payload['billSubReq']['BillTrxInf']['BillId']
            ?? null;
    }
  private function parseXml(string $xml): array
    {
        $parsed = @simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NOCDATA);
        if ($parsed === false) {
            throw new \RuntimeException('Failed to parse GePG XML response.');
        }

        $json = json_encode($parsed);
        return $json ? json_decode($json, true) : [];
    }

    private function extractBillDetail(array $data): ?array
    {
        $paths = [
            ['Gepg', 'gepgBillSubRes', 'BillTrxInf'],
            ['Gepg', 'billSubRes', 'BillDtls', 'BillDtl'],
            ['gepgBillSubRes', 'BillTrxInf'],
            ['billSubRes', 'BillDtls', 'BillDtl'],
        ];

        foreach ($paths as $path) {
            $billDtl = $this->getNestedValue($data, $path);
            if (!$billDtl) {
                continue;
            }

            if (is_array($billDtl) && $this->isList($billDtl)) {
                return $billDtl[0] ?? null;
            }

            return is_array($billDtl) ? $billDtl : null;
        }

        if (isset($data['BillId']) || isset($data['BillCntrNum'])) {
            return $data;
        }

        return null;
    }

    private function extractControlNumber(array $data): ?string
    {
        $detail = $this->extractBillDetail($data);
        return $detail['BillCntrNum'] ?? $detail['ControlNumber'] ?? $detail['control_number'] ?? null;
    }

    private function extractPaymentInfo(array $data): ?array
    {
        $paths = [
            ['Gepg', 'gepgPmtSpInfo', 'PymtTrxInf'],
            ['gepgPmtSpInfo', 'PymtTrxInf'],
            ['Gepg', 'gepgBillSubRes', 'BillTrxInf'],
            ['gepgBillSubRes', 'BillTrxInf'],
        ];

        foreach ($paths as $path) {
            $info = $this->getNestedValue($data, $path);
            if (!$info) {
                continue;
            }

            if (is_array($info) && $this->isList($info)) {
                return $info[0] ?? null;
            }

            return is_array($info) ? $info : null;
        }

        return null;
    }

    private function getNestedValue(array $data, array $path): mixed
    {
        $current = $data;
        foreach ($path as $key) {
            if (!is_array($current) || !array_key_exists($key, $current)) {
                return null;
            }
            $current = $current[$key];
        }

        return $current;
    }

    private function isList(array $value): bool
    {
        if (function_exists('array_is_list')) {
            return array_is_list($value);
        }

        return array_keys($value) === range(0, count($value) - 1);
    }

    private function resolvePath(string $path): string
    {
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:\\\\/', $path)) {
            return $path;
        }

        return base_path($path);
    }

    private function mapHashAlgo(string $algo): int
    {
        $normalized = strtoupper($algo);
        return match ($normalized) {
            'RSA-SHA1', 'SHA1' => OPENSSL_ALGO_SHA1,
            'RSA-SHA256', 'SHA256' => OPENSSL_ALGO_SHA256,
            'RSA-SHA384', 'SHA384' => OPENSSL_ALGO_SHA384,
            'RSA-SHA512', 'SHA512' => OPENSSL_ALGO_SHA512,
            default => OPENSSL_ALGO_SHA256,
        };
    }
}

