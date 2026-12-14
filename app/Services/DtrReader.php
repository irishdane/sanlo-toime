<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Reads a photo of a (usually handwritten) DTR sheet with Google Gemini and
 * returns plain rows: day, time in/out as written, a note, and what kind of day it is.
 * The scholar always reviews the rows before anything is saved.
 */
class DtrReader
{
    private const PROMPT = <<<'TXT'
You are reading a photo of a university scholar's monthly attendance sheet (Daily Time Record).
It is a printed table, filled in by hand, with columns like DATE, NAME, IN, OUT, INITIAL.
The DATE column holds the day of the month (1-31). There may be a second table side by side (e.g. days 16-31): read every table on the page.

For every day row, return:
- day: the day of the month as written in the DATE column.
- time_in, time_out: copied exactly as handwritten (e.g. "7:58", "12:00", "2:15"). Keep "am"/"pm" only if it is written. Empty string if the cell is blank or unreadable.
- note: any words written in the NAME column or elsewhere on that row that are NOT the scholar's name and NOT their initials/signature, e.g. "WFH", "Holiday", "Absent", "Swap", "Make-up". Never include the person's name. Empty string if none.
- kind:
  - "worked" if the row has a time in OR a time out, no matter what is written in the name column (e.g. "WFH" with times is worked).
  - "holiday" if there are no times and the row says holiday, no duty, no classes, suspended, or similar.
  - "absent" if there are no times and the row says absent.
Skip rows that are completely blank or only have the name with no times and no remark.
A bracket or arrow spanning two rows means the note applies to each of those rows.
Some scholars have two duties in one day (e.g. 8:00-10:00 and 4:00-6:00): if a date has two or more rows, or the sheet has separate morning and afternoon IN/OUT columns, return each filled time pair as its own row with the same day, in time order.
Also return the month (1-12) and year written on the sheet, or 0 if not shown.
Do not guess digits you cannot see; leave them empty instead.
TXT;

    public static function configured(): bool
    {
        return filled(config('services.gemini.key'));
    }

    /**
     * @return array{month:int, year:int, rows: list<array{day:int, time_in:string, time_out:string, note:string, kind:string}>}
     */
    public function read(string $imageBytes, string $mimeType): array
    {
        if (! self::configured()) {
            throw new RuntimeException('The AI reader is not set up (missing GEMINI_API_KEY).');
        }

        $body = [
            'model' => config('services.gemini.model'),
            'input' => [
                ['type' => 'text', 'text' => self::PROMPT],
                ['type' => 'image', 'data' => base64_encode($imageBytes), 'mime_type' => $mimeType],
            ],
            'response_format' => [
                'type' => 'text',
                'mime_type' => 'application/json',
                'schema' => self::schema(),
            ],
        ];

        $response = $this->send($body);
        // If this model/API version rejects the schema option, ask again and rely on the prompt.
        if ($response->status() === 400) {
            unset($body['response_format']);
            $body['input'][0]['text'] .= "\nAnswer with JSON only, in this shape: "
                .'{"month":0,"year":0,"rows":[{"day":1,"time_in":"","time_out":"","note":"","kind":"worked"}]}';
            $response = $this->send($body);
        }

        try {
            $response->throw();
        } catch (RequestException $e) {
            Log::warning('Gemini DTR read failed', ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);
            throw new RuntimeException(
                $response->status() === 429
                    ? 'The free AI reader is busy or has reached today\'s limit. Try again later, or type the days.'
                    : 'The AI reader could not read this photo right now.',
                previous: $e
            );
        }

        return self::normalize(self::decode(self::outputText($response->json() ?? [])));
    }

    private function send(array $body)
    {
        return Http::withHeaders([
            'x-goog-api-key' => config('services.gemini.key'),
            'Api-Revision' => config('services.gemini.api_revision'),
        ])->acceptJson()->timeout(120)->post(config('services.gemini.url'), $body);
    }

    private static function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'month' => ['type' => 'integer'],
                'year' => ['type' => 'integer'],
                'rows' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'day' => ['type' => 'integer'],
                            'time_in' => ['type' => 'string'],
                            'time_out' => ['type' => 'string'],
                            'note' => ['type' => 'string'],
                            'kind' => ['type' => 'string', 'enum' => ['worked', 'holiday', 'absent']],
                        ],
                        'required' => ['day', 'time_in', 'time_out', 'note', 'kind'],
                    ],
                ],
            ],
            'required' => ['month', 'year', 'rows'],
        ];
    }

    /** Text the model produced: Interactions API "steps", with simpler shapes as fallbacks. */
    public static function outputText(array $json): string
    {
        $text = '';
        foreach ($json['steps'] ?? [] as $step) {
            if (($step['type'] ?? '') !== 'model_output') {
                continue;
            }
            foreach ($step['content'] ?? [] as $part) {
                if (($part['type'] ?? '') === 'text') {
                    $text .= $part['text'] ?? '';
                }
            }
        }
        if ($text === '' && isset($json['output_text'])) {
            $text = (string) $json['output_text'];
        }
        if ($text === '') { // generateContent-style response
            foreach ($json['candidates'][0]['content']['parts'] ?? [] as $part) {
                $text .= $part['text'] ?? '';
            }
        }

        return $text;
    }

    private static function decode(string $text): array
    {
        $text = trim($text);
        // Tolerate ```json fences or extra words around the JSON object.
        if (($start = strpos($text, '{')) !== false && ($end = strrpos($text, '}')) !== false) {
            $text = substr($text, $start, $end - $start + 1);
        }
        $data = json_decode($text, true);
        if (! is_array($data)) {
            throw new RuntimeException('The AI reader returned something unreadable. Try again or type the days.');
        }

        return $data;
    }

    /** Never trust model output: keep only well-formed values. */
    public static function normalize(array $data): array
    {
        $time = function ($v): string {
            $v = strtolower(trim((string) $v));
            return preg_match('/^\d{1,2}\s*[:.;]\s*\d{2}\s*([ap]\.?m?\.?)?$/', $v) ? $v : '';
        };

        $rows = [];
        $perDay = [];
        foreach ((array) ($data['rows'] ?? []) as $r) {
            if (! is_array($r)) {
                continue;
            }
            $day = (int) ($r['day'] ?? 0);
            if ($day < 1 || $day > 31) {
                continue;
            }
            $in = $time($r['time_in'] ?? '');
            $out = $time($r['time_out'] ?? '');
            $kind = in_array($r['kind'] ?? '', ['worked', 'holiday', 'absent'], true) ? $r['kind'] : 'worked';
            if ($in !== '' || $out !== '') {
                $kind = 'worked'; // a written time always means the scholar reported for duty
            }
            if ($kind === 'worked' && $in === '' && $out === '') {
                continue; // nothing to record
            }
            // A day can have several duty times (rows); drop exact repeats and keep at most MAX_SHIFTS.
            $key = "$day|$in|$out|$kind";
            if (isset($rows[$key]) || ($perDay[$day] ?? 0) >= \App\Models\DtrEntry::MAX_SHIFTS) {
                continue;
            }
            $perDay[$day] = ($perDay[$day] ?? 0) + 1;
            $rows[$key] = [
                'day' => $day,
                'time_in' => $in,
                'time_out' => $out,
                'note' => mb_substr(trim(strip_tags((string) ($r['note'] ?? ''))), 0, 100),
                'kind' => $kind,
            ];
        }
        // By day, keeping the order the sheet gave within a day.
        $rows = collect(array_values($rows))->sortBy('day')->values()->all();

        $month = (int) ($data['month'] ?? 0);
        $year = (int) ($data['year'] ?? 0);

        return [
            'month' => $month >= 1 && $month <= 12 ? $month : 0,
            'year' => $year >= 2000 && $year <= 2100 ? $year : 0,
            'rows' => $rows,
        ];
    }
}
