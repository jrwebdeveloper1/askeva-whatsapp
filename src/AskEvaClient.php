<?php

namespace Askeva\WhatsApp;

use Askeva\WhatsApp\Contracts\AskevaTenantAccount;
use Askeva\WhatsApp\Contracts\TenantResolverInterface;
use Askeva\WhatsApp\Events\AskevaMessageFailed;
use Askeva\WhatsApp\Events\AskevaMessageSent;
use Askeva\WhatsApp\Models\AskevaAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AskEvaClient
{
    protected $baseUrl;
    protected $token;
    protected int|string|null $tenantId = null;

    public function __construct($baseUrl, $token, int|string|null $tenantId = null)
    {
        $this->baseUrl = $baseUrl;
        $this->token = $token;
        $this->tenantId = $tenantId;
    }

    /**
     * Return a cloned client scoped to a specific tenant ID or account model.
     */
    public function forTenant(int|string|AskevaTenantAccount $tenant): self
    {
        if ($tenant instanceof AskevaTenantAccount) {
            return $this->withCredentials(
                $tenant->getAskevaToken(),
                $tenant->getAskevaBaseUrl() ?: $this->baseUrl,
                $tenant->getTenantId()
            );
        }

        $account = $this->findAccountForTenant($tenant);

        return $this->withCredentials(
            $account?->getAskevaToken(),
            $account?->getAskevaBaseUrl() ?: $this->baseUrl,
            $tenant
        );
    }

    /**
     * Return a cloned client with explicit credentials.
     */
    public function withCredentials(?string $token, ?string $baseUrl = null, int|string|null $tenantId = null): self
    {
        $clone = clone $this;
        $clone->token = $token;
        $clone->baseUrl = $baseUrl ?: $this->baseUrl;
        $clone->tenantId = $tenantId;

        return $clone;
    }

    /**
     * Get the currently scoped tenant ID, if any.
     */
    public function getTenantId(): int|string|null
    {
        return $this->tenantId;
    }

    /**
     * Send a base template message via Askeva API.
     *
     * @param array $payload The request body as per API docs
     * @return array The API response.
     */
    public function sendTemplateMessage(array $payload): array
    {
        [$baseUrl, $token, $tenantId] = $this->resolveCredentials();

        if (empty($token) || empty($baseUrl)) {
            Log::error('Askeva API error: Token or Base URL is not configured.', [
                'tenant_id' => $tenantId,
            ]);

            $error = [
                'error' => true,
                'status' => 500,
                'message' => 'API Token or Base URL is not configured (ASKEVA_TOKEN / ASKEVA_BASE_URL).'
            ];

            event(new AskevaMessageFailed($tenantId, $payload, $error));

            return $error;
        }

        $url = "{$baseUrl}?token={$token}";

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($url, $payload);

            if ($response->successful()) {
                $data = $response->json() ?? [];
                Log::info('Askeva message sent successfully', [
                    'tenant_id' => $tenantId,
                    'response' => $data,
                ]);
                event(new AskevaMessageSent($tenantId, $payload, $data));

                return $data;
            }

            Log::error('Askeva API error', [
                'tenant_id' => $tenantId,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            $error = [
                'error' => true,
                'status' => $response->status(),
                'message' => 'Failed to send message: ' . $response->body()
            ];

            event(new AskevaMessageFailed($tenantId, $payload, $error));

            return $error;
        } catch (\Exception $e) {
            Log::error('Askeva API Exception: ' . $e->getMessage(), [
                'tenant_id' => $tenantId,
            ]);

            $error = [
                'error' => true,
                'status' => 500,
                'message' => $e->getMessage()
            ];

            event(new AskevaMessageFailed($tenantId, $payload, $error));

            return $error;
        }
    }

    /**
     * Resolve credentials for the current call without mutating singleton state.
     *
     * @return array{0: ?string, 1: ?string, 2: int|string|null}
     */
    protected function resolveCredentials(): array
    {
        if ($this->tenantId !== null) {
            return [$this->baseUrl, $this->token, $this->tenantId];
        }

        if (config('askeva.multi_tenancy.enabled', false)) {
            $resolvedTenantId = $this->resolveTenantIdFromHost();

            if ($resolvedTenantId !== null) {
                $account = $this->findAccountForTenant($resolvedTenantId);

                return [
                    $account?->getAskevaBaseUrl() ?: $this->baseUrl,
                    $account?->getAskevaToken(),
                    $resolvedTenantId,
                ];
            }
        }

        return [$this->baseUrl, $this->token, null];
    }

    protected function resolveTenantIdFromHost(): int|string|null
    {
        $resolver = config('askeva.multi_tenancy.resolver');

        if (is_callable($resolver)) {
            return $resolver();
        }

        if (is_string($resolver) && class_exists($resolver)) {
            $instance = app($resolver);
            if ($instance instanceof TenantResolverInterface) {
                return $instance->resolve();
            }
        }

        if (app()->bound(TenantResolverInterface::class)) {
            return app(TenantResolverInterface::class)->resolve();
        }

        return null;
    }

    protected function findAccountForTenant(int|string $tenantId): ?AskevaTenantAccount
    {
        $modelClass = config('askeva.multi_tenancy.account_model', AskevaAccount::class);
        $tenantColumn = config('askeva.multi_tenancy.tenant_column', 'tenant_id');

        return $modelClass::query()
            ->where($tenantColumn, $tenantId)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Format the phone number to E.164 (ensure country code exists).
     * If you prefer to format outside, pass the formatted number.
     * By default, it just returns the provided number.
     */
    protected function formatPhone($phone)
    {
        return $phone; // Adjust this if you want auto-prefixing e.g., '91'
    }

    /**
     * Send a text template message.
     */
    public function sendTextTemplate($to, $templateName, $languageCode = 'en')
    {
        $payload = [
            'to' => $this->formatPhone($to),
            'type' => 'template',
            'template' => [
                'language' => [
                    'policy' => 'deterministic',
                    'code' => $languageCode,
                ],
                'name' => $templateName,
            ],
        ];

        return $this->sendTemplateMessage($payload);
    }

    /**
     * Send a text template with variables.
     */
    public function sendTextWithVariables($to, $templateName, array $variables, $languageCode = 'en')
    {
        $parameters = array_map(fn($var) => ['type' => 'text', 'text' => (string) $var], $variables);

        $payload = [
            'to' => $this->formatPhone($to),
            'type' => 'template',
            'template' => [
                'language' => [
                    'policy' => 'deterministic',
                    'code' => $languageCode,
                ],
                'name' => $templateName,
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => $parameters,
                    ],
                ],
            ],
        ];

        return $this->sendTemplateMessage($payload);
    }

    /**
     * Send an image template.
     */
    public function sendImageTemplate($to, $templateName, $imageLink, $languageCode = 'en')
    {
        $payload = [
            'to' => $this->formatPhone($to),
            'type' => 'template',
            'template' => [
                'language' => [
                    'policy' => 'deterministic',
                    'code' => $languageCode,
                ],
                'name' => $templateName,
                'components' => [
                    [
                        'type' => 'header',
                        'parameters' => [
                            [
                                'type' => 'image',
                                'image' => ['link' => $imageLink],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        return $this->sendTemplateMessage($payload);
    }

    /**
     * Send an image template with variables.
     */
    public function sendImageWithVariables($to, $templateName, $imageLink, array $variables, $languageCode = 'en')
    {
        $parameters = array_map(fn($var) => ['type' => 'text', 'text' => (string) $var], $variables);

        $payload = [
            'to' => $this->formatPhone($to),
            'type' => 'template',
            'template' => [
                'language' => [
                    'policy' => 'deterministic',
                    'code' => $languageCode,
                ],
                'name' => $templateName,
                'components' => [
                    [
                        'type' => 'header',
                        'parameters' => [
                            [
                                'type' => 'image',
                                'image' => ['link' => $imageLink],
                            ],
                        ],
                    ],
                    [
                        'type' => 'body',
                        'parameters' => $parameters,
                    ],
                ],
            ],
        ];

        return $this->sendTemplateMessage($payload);
    }

    /**
     * Send a video template.
     */
    public function sendVideoTemplate($to, $templateName, $videoLink, $languageCode = 'en')
    {
        $payload = [
            'to' => $this->formatPhone($to),
            'type' => 'template',
            'template' => [
                'language' => [
                    'policy' => 'deterministic',
                    'code' => $languageCode,
                ],
                'name' => $templateName,
                'components' => [
                    [
                        'type' => 'header',
                        'parameters' => [
                            [
                                'type' => 'video',
                                'video' => ['link' => $videoLink],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        return $this->sendTemplateMessage($payload);
    }

    /**
     * Send a video template with variables.
     */
    public function sendVideoWithVariables($to, $templateName, $videoLink, array $variables, $languageCode = 'en')
    {
        $parameters = array_map(fn($var) => ['type' => 'text', 'text' => (string) $var], $variables);

        $payload = [
            'to' => $this->formatPhone($to),
            'type' => 'template',
            'template' => [
                'language' => [
                    'policy' => 'deterministic',
                    'code' => $languageCode,
                ],
                'name' => $templateName,
                'components' => [
                    [
                        'type' => 'header',
                        'parameters' => [
                            [
                                'type' => 'video',
                                'video' => ['link' => $videoLink],
                            ],
                        ],
                    ],
                    [
                        'type' => 'body',
                        'parameters' => $parameters,
                    ],
                ],
            ],
        ];

        return $this->sendTemplateMessage($payload);
    }

    /**
     * Send a document template.
     */
    public function sendDocumentTemplate($to, $templateName, $documentLink, $documentFilename, $languageCode = 'en')
    {
        $payload = [
            'to' => $this->formatPhone($to),
            'type' => 'template',
            'template' => [
                'language' => [
                    'policy' => 'deterministic',
                    'code' => $languageCode,
                ],
                'name' => $templateName,
                'components' => [
                    [
                        'type' => 'header',
                        'parameters' => [
                            [
                                'type' => 'document',
                                'document' => [
                                    'link' => $documentLink,
                                    'filename' => $documentFilename,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        return $this->sendTemplateMessage($payload);
    }

    /**
     * Send a document template with variables.
     */
    public function sendDocumentWithVariables($to, $templateName, $documentLink, $documentFilename, array $variables, $languageCode = 'en')
    {
        $parameters = array_map(fn($var) => ['type' => 'text', 'text' => (string) $var], $variables);

        $payload = [
            'to' => $this->formatPhone($to),
            'type' => 'template',
            'template' => [
                'language' => [
                    'policy' => 'deterministic',
                    'code' => $languageCode,
                ],
                'name' => $templateName,
                'components' => [
                    [
                        'type' => 'header',
                        'parameters' => [
                            [
                                'type' => 'document',
                                'document' => [
                                    'link' => $documentLink,
                                    'filename' => $documentFilename,
                                ],
                            ],
                        ],
                    ],
                    [
                        'type' => 'body',
                        'parameters' => $parameters,
                    ],
                ],
            ],
        ];

        return $this->sendTemplateMessage($payload);
    }

    /**
     * Send a carousel template without variables.
     * 
     * @param array $cards Array of associative arrays, e.g., [['image_link' => 'http...']]
     */
    public function sendCarouselTemplate($to, $templateName, array $cards, $languageCode = 'en')
    {
        $formattedCards = array_map(function ($card, $index) {
            return [
                'card_index' => $index,
                'components' => [
                    [
                        'type' => 'header',
                        'parameters' => [
                            [
                                'type' => 'image',
                                'image' => ['link' => $card['image_link']],
                            ],
                        ],
                    ],
                ],
            ];
        }, $cards, array_keys($cards));

        $payload = [
            'to' => $this->formatPhone($to),
            'type' => 'template',
            'template' => [
                'language' => [
                    'policy' => 'deterministic',
                    'code' => $languageCode,
                ],
                'name' => $templateName,
                'components' => [
                    [
                        'type' => 'carousel',
                        'cards' => $formattedCards,
                    ],
                ],
            ],
        ];

        return $this->sendTemplateMessage($payload);
    }

    /**
     * Send a carousel template with variables.
     *
     * @param array $cards Array of associative arrays, e.g., [['image_link' => '...', 'variables' => ['var1']]]
     */
    public function sendCarouselWithVariables($to, $templateName, array $cards, $languageCode = 'en')
    {
        $formattedCards = array_map(function ($card, $index) {
            $parameters = array_map(fn($var) => ['type' => 'text', 'text' => (string) $var], $card['variables']);
            return [
                'card_index' => $index,
                'components' => [
                    [
                        'type' => 'header',
                        'parameters' => [
                            [
                                'type' => 'image',
                                'image' => ['link' => $card['image_link']],
                            ],
                        ],
                    ],
                    [
                        'type' => 'body',
                        'parameters' => $parameters,
                    ],
                ],
            ];
        }, $cards, array_keys($cards));

        $payload = [
            'to' => $this->formatPhone($to),
            'type' => 'template',
            'template' => [
                'language' => [
                    'policy' => 'deterministic',
                    'code' => $languageCode,
                ],
                'name' => $templateName,
                'components' => [
                    [
                        'type' => 'carousel',
                        'cards' => $formattedCards,
                    ],
                ],
            ],
        ];

        return $this->sendTemplateMessage($payload);
    }

    /**
     * Send an authentication template (e.g., OTP).
     */
    public function sendAuthenticationTemplate($to, $templateName, $otp, $languageCode = 'en')
    {
        $payload = [
            'to' => $this->formatPhone($to),
            'type' => 'template',
            'template' => [
                'language' => [
                    'policy' => 'deterministic',
                    'code' => $languageCode,
                ],
                'name' => $templateName,
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => [
                            [
                                'type' => 'text',
                                'text' => $otp,
                            ],
                        ],
                    ],
                    [
                        'type' => 'button',
                        'sub_type' => 'url',
                        'index' => '0',
                        'parameters' => [
                            [
                                'type' => 'text',
                                'text' => $otp,
                            ],
                        ],
                    ],
                ],
            ],
        ];

        return $this->sendTemplateMessage($payload);
    }
}
