<?php

require_once 'vendor/autoload.php';

use Straico\Straico;
use Straico\Exceptions\StraicoException;

// Initialize with environment variable
// Make sure to set STRAICO_API_KEY in your environment
// Or pass the API key directly: new Straico('your-api-key')
$straico = new Straico();

try {
    // Get user information
    echo "=== User Information ===\n";
    $user = $straico->user();
    echo "User: " . ($user['name'] ?? 'N/A') . "\n";
    echo "Coins: " . ($user['coins'] ?? 'N/A') . "\n\n";

    // Get available models
    echo "=== Available Models ===\n";
    $models = $straico->models();
    foreach (array_slice($models, 0, 5) as $model) {
        echo "- " . $model['name'] . "\n";
    }
    echo "\n";

    // Prompt completion example
    echo "=== Prompt Completion ===\n";
    $response = $straico->promptCompletion(
        model: 'openai/gpt-3.5-turbo',
        message: 'What is the capital of France?'
    );
    echo "Response: " . $response['choices'][0]['message']['content'] . "\n\n";

    // Image generation example
    echo "=== Image Generation ===\n";
    $imageResult = $straico->imageGeneration(
        model: 'openai/dall-e-3',
        description: 'A peaceful zen garden with cherry blossoms',
        size: '1024x1024',
        variations: 1
    );
    echo "Image URL: " . $imageResult['data'][0]['url'] . "\n\n";

    // RAG operations example
    echo "=== RAG Operations ===\n";

    // Create a RAG
    $rag = $straico->createRag(
        name: 'Test Knowledge Base',
        description: 'A test RAG instance'
    );
    echo "Created RAG: " . $rag['id'] . "\n";

    // List RAGs
    $rags = $straico->rags();
    echo "Total RAGs: " . count($rags) . "\n";

    // Query RAG
    $ragResponse = $straico->ragPromptCompletion(
        ragId: $rag['id'],
        model: 'openai/gpt-4',
        message: 'Tell me about the content'
    );
    echo "RAG Response: " . $ragResponse['choices'][0]['message']['content'] . "\n";

    // Clean up - delete RAG
    $straico->deleteRag($rag['id']);
    echo "Deleted RAG\n";

} catch (StraicoException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Code: " . $e->getCode() . "\n";
}
