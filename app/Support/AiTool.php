<?php

namespace App\Support;

/**
 * Reading a structured answer from Claude. Newer models don't accept a forced tool
 * (tool_choice "tool"), so we offer the tool, ask for it, and take the answer from the
 * tool call or, failing that, from JSON written in the reply.
 */
class AiTool
{
    /** tool_choice to send: let the model choose, and the prompt asks it to call the tool. */
    public const CHOICE = ['type' => 'auto'];

    /** The tool's input from a reply's content blocks, or the JSON object in its text, or null. */
    public static function input(?array $content, string $tool): ?array
    {
        $content = collect($content ?? []);
        $call = $content->first(fn ($b) => ($b['type'] ?? '') === 'tool_use' && ($b['name'] ?? '') === $tool) ?? $content->firstWhere('type', 'tool_use');
        if (is_array($call['input'] ?? null)) {
            return $call['input'];
        }
        $text = $content->where('type', 'text')->pluck('text')->implode("\n");
        if (preg_match('/\{.*\}/s', $text, $m)) {
            $json = json_decode($m[0], true);
            return is_array($json) ? $json : null;
        }
        return null;
    }
}
