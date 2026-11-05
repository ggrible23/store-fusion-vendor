<?php

namespace Modules\AI\app\Core\Engines;

use Modules\AI\app\Core\Contracts\AIEngineInterface;
use OpenAI\Laravel\Facades\OpenAI;


class OpenAIEngine implements AIEngineInterface
{
    public function boot(): void
    {
        // TODO: Implement boot() method.
    }

    public function core($prompt, $imageUrl = null): string
    {
        // A missing API key used to surface as an unhandled 500 in the middle of
        // the add-product form (ApiKeyIsMissing). Turn it into a clean 400 the
        // AJAX error handler can show the vendor, instead of a broken request.
        if (!config('openai.api_key')) {
            abort(400, 'AI auto-fill is not configured yet. Set the OpenAI API key in the AI settings, or fill in the product details manually.');
        }

        $content = [['type' => 'text', 'text' => $prompt]];

        if (!empty($imageUrl)) {
            $content[] = [
                'type' => 'image_url',
                'image_url' => ['url' => $imageUrl],
            ];
        }

        $response = OpenAI::chat()->create([
            'model' => 'gpt-4o',
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $content,
                ],
            ],
            'temperature' => 0.3,
        ]);

        return $response->choices[0]->message->content;
    }


}


