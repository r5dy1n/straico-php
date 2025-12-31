<?php

namespace Straico;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Straico\Exceptions\StraicoException;

class Straico
{
    private const BASE_URL = 'https://api.straico.com';

    private string $apiKey;
    private Client $httpClient;

    /**
     * Initialize Straico API client
     *
     * @param string|null $apiKey API key (if null, will try to load from STRAICO_API_KEY environment variable)
     * @throws StraicoException
     */
    public function __construct(?string $apiKey = null)
    {
        $this->apiKey = $apiKey ?? getenv('STRAICO_API_KEY');

        if (empty($this->apiKey)) {
            throw new StraicoException('API key is required. Pass it to constructor or set STRAICO_API_KEY environment variable.');
        }

        $this->httpClient = new Client([
            'base_uri' => self::BASE_URL,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
            'timeout' => 60,
        ]);
    }

    /**
     * Make HTTP request to Straico API
     *
     * @param string $method HTTP method (GET, POST, PUT, DELETE)
     * @param string $endpoint API endpoint
     * @param array $data Request data
     * @return array Response data
     * @throws StraicoException
     */
    private function request(string $method, string $endpoint, array $data = []): array
    {
        try {
            $options = [];

            if (!empty($data)) {
                if ($method === 'GET') {
                    $options['query'] = $data;
                } else {
                    $options['json'] = $data;
                }
            }

            $response = $this->httpClient->request($method, $endpoint, $options);
            $body = (string) $response->getBody();

            return json_decode($body, true) ?? [];
        } catch (GuzzleException $e) {
            throw new StraicoException(
                'API request failed: ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        } catch (\Exception $e) {
            throw new StraicoException(
                'Unexpected error: ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Get user account information
     *
     * @return array User data including coins, name, and plan
     * @throws StraicoException
     */
    public function user(): array
    {
        return $this->request('GET', '/v0/user');
    }

    /**
     * Get available AI models (v0)
     *
     * @return array List of available models with pricing and specifications
     * @throws StraicoException
     */
    public function models(): array
    {
        return $this->request('GET', '/v0/models');
    }

    /**
     * Get available AI models (v1)
     *
     * @return array List of available models with pricing and specifications
     * @throws StraicoException
     */
    public function modelsV1(): array
    {
        return $this->request('GET', '/v1/models');
    }

    /**
     * Get available AI models (v2) - OpenAI-Compatible format
     *
     * @return array List of available models with pricing and specifications
     * @throws StraicoException
     */
    public function modelsV2(): array
    {
        return $this->request('GET', '/v2/models');
    }

    /**
     * Get specific model information (v2)
     *
     * @param string $modelId Model identifier
     * @return array Model information
     * @throws StraicoException
     */
    public function model(string $modelId): array
    {
        return $this->request('GET', "/v2/model/{$modelId}");
    }

    /**
     * Execute prompt completion with AI model (v0)
     *
     * @param string $model Model name to use
     * @param string $message Prompt message
     * @param array $options Additional options (files, images, youtube_urls, display_transcripts, etc.)
     * @return array Completion response with choices and content
     * @throws StraicoException
     */
    public function promptCompletion(string $model, string $message, array $options = []): array
    {
        $data = array_merge([
            'model' => $model,
            'message' => $message,
        ], $options);

        return $this->request('POST', '/v0/prompt/completion', $data);
    }

    /**
     * Execute prompt completion with AI model (v1)
     *
     * @param string $model Model name to use
     * @param string $message Prompt message
     * @param array $options Additional options (files, images, youtube_urls, display_transcripts, etc.)
     * @return array Completion response with choices and content
     * @throws StraicoException
     */
    public function promptCompletionV1(string $model, string $message, array $options = []): array
    {
        $data = array_merge([
            'model' => $model,
            'message' => $message,
        ], $options);

        return $this->request('POST', '/v1/prompt/completion', $data);
    }

    /**
     * Execute chat completion with AI model (v0)
     *
     * @param string $model Model name to use
     * @param array $messages Array of message objects with 'role' and 'content'
     * @param array $options Additional options
     * @return array Completion response with choices and content
     * @throws StraicoException
     */
    public function chatCompletion(string $model, array $messages, array $options = []): array
    {
        $data = array_merge([
            'model' => $model,
            'messages' => $messages,
        ], $options);

        return $this->request('POST', '/v0/chat/completion', $data);
    }

    /**
     * Execute chat completion with AI model (v1)
     *
     * @param string $model Model name to use
     * @param array $messages Array of message objects with 'role' and 'content'
     * @param array $options Additional options
     * @return array Completion response with choices and content
     * @throws StraicoException
     */
    public function chatCompletionV1(string $model, array $messages, array $options = []): array
    {
        $data = array_merge([
            'model' => $model,
            'messages' => $messages,
        ], $options);

        return $this->request('POST', '/v1/chat/completion', $data);
    }

    /**
     * Execute chat completion with AI model (v2)
     *
     * @param string $model Model name to use
     * @param array $messages Array of message objects with 'role' and 'content'
     * @param array $options Additional options
     * @return array Completion response with choices and content
     * @throws StraicoException
     */
    public function chatCompletionV2(string $model, array $messages, array $options = []): array
    {
        $data = array_merge([
            'model' => $model,
            'messages' => $messages,
        ], $options);

        return $this->request('POST', '/v2/chat/completion', $data);
    }

    /**
     * Upload a file
     *
     * @param string $filePath Path to file to upload
     * @return array Upload response with file information
     * @throws StraicoException
     */
    public function uploadFile(string $filePath): array
    {
        try {
            if (!file_exists($filePath)) {
                throw new StraicoException("File not found: {$filePath}");
            }

            $response = $this->httpClient->post('/v0/file/upload', [
                'multipart' => [
                    [
                        'name' => 'file',
                        'contents' => fopen($filePath, 'r'),
                        'filename' => basename($filePath),
                    ],
                ],
            ]);

            $body = (string) $response->getBody();
            return json_decode($body, true) ?? [];
        } catch (GuzzleException $e) {
            throw new StraicoException(
                'File upload failed: ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Generate images based on description
     *
     * @param string $model Image generation model
     * @param string $description Image description
     * @param string $size Image size (e.g., "512x512", "1024x1024")
     * @param int $variations Number of variations to generate
     * @return array Response with generated image URLs
     * @throws StraicoException
     */
    public function imageGeneration(string $model, string $description, string $size = '1024x1024', int $variations = 1): array
    {
        return $this->request('POST', '/v0/image/generation', [
            'model' => $model,
            'description' => $description,
            'size' => $size,
            'variations' => $variations,
        ]);
    }

    /**
     * Create a new RAG (Retrieval Augmented Generation) instance
     *
     * @param string $name RAG name
     * @param string $description RAG description
     * @param array $files Array of file data to upload
     * @return array Created RAG data
     * @throws StraicoException
     */
    public function createRag(string $name, string $description, array $files = []): array
    {
        return $this->request('POST', '/v0/rag', [
            'name' => $name,
            'description' => $description,
            'files' => $files,
        ]);
    }

    /**
     * List all user RAGs
     *
     * @return array List of RAG instances
     * @throws StraicoException
     */
    public function rags(): array
    {
        return $this->request('GET', '/v0/rag');
    }

    /**
     * Get specific RAG by ID
     *
     * @param string $ragId RAG identifier
     * @return array RAG data
     * @throws StraicoException
     */
    public function rag(string $ragId): array
    {
        return $this->request('GET', "/v0/rag/{$ragId}");
    }

    /**
     * Update a RAG instance with new files
     *
     * @param string $ragId RAG identifier
     * @param array $filePaths Array of file paths to add to the RAG
     * @return array Updated RAG data
     * @throws StraicoException
     */
    public function updateRag(string $ragId, array $filePaths): array
    {
        try {
            $multipart = [];

            foreach ($filePaths as $filePath) {
                if (!file_exists($filePath)) {
                    throw new StraicoException("File not found: {$filePath}");
                }

                $multipart[] = [
                    'name' => 'files',
                    'contents' => fopen($filePath, 'r'),
                    'filename' => basename($filePath),
                ];
            }

            $response = $this->httpClient->put("/v0/rag/{$ragId}", [
                'multipart' => $multipart,
            ]);

            $body = (string) $response->getBody();
            return json_decode($body, true) ?? [];
        } catch (GuzzleException $e) {
            throw new StraicoException(
                'RAG update failed: ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Delete a RAG instance
     *
     * @param string $ragId RAG identifier
     * @return array Deletion response
     * @throws StraicoException
     */
    public function deleteRag(string $ragId): array
    {
        return $this->request('DELETE', "/v0/rag/{$ragId}");
    }

    /**
     * Execute prompt completion using RAG context
     *
     * @param string $ragId RAG identifier
     * @param string $model Model name to use
     * @param string $prompt Prompt message
     * @param array $options Optional retriever parameters (search_type, k, fetch_k, lambda_mult, score_threshold)
     * @return array Completion response with RAG context and references
     * @throws StraicoException
     */
    public function ragPromptCompletion(string $ragId, string $model, string $prompt, array $options = []): array
    {
        $data = array_merge([
            'model' => $model,
            'prompt' => $prompt,
        ], $options);

        return $this->request('POST', "/v0/rag/{$ragId}/prompt", $data);
    }

    /**
     * Create an autonomous agent
     *
     * @param array $config Agent configuration
     * @return array Created agent data
     * @throws StraicoException
     */
    public function createAgent(array $config): array
    {
        return $this->request('POST', '/v0/agent', $config);
    }

    /**
     * Execute prompt completion using an agent
     *
     * @param string $agentId Agent identifier
     * @param string $prompt Prompt message
     * @param array $options Optional retriever parameters (search_type, k, fetch_k, lambda_mult, score_threshold)
     * @return array Completion response with agent context and references
     * @throws StraicoException
     */
    public function agentPromptCompletion(string $agentId, string $prompt, array $options = []): array
    {
        $data = array_merge([
            'prompt' => $prompt,
        ], $options);

        return $this->request('POST', "/v0/agent/{$agentId}/prompt", $data);
    }
}
