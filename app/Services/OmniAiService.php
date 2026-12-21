<?php

namespace App\Services;

use App\Models\AiRecommendationLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

class OmniAiService
{
    public function isOutOfScopeStory(string $story): bool
    {
        $normalized = mb_strtolower(trim($story));

        if ($normalized === '') {
            return true;
        }

        $outsideIntentPattern = '/\b(coding|pemrograman|programming|website|web|html|css|javascript|php|laravel|python|tugas sekolah|pr sekolah|curhat|cerita cinta|puisi|resep masakan|dokter|keuangan|investasi)\b/u';
        if (preg_match($outsideIntentPattern, $normalized)) {
            return true;
        }

        $campingContextPattern = '/\b(camping|camp|berkemah|pendakian|mendaki|hiking|trek|gunung|tenda|carrier|tas gunung|kompor|sleeping bag|matras|headlamp|peralatan|alat camping|bivak|outdoor)\b/u';

        return ! preg_match($campingContextPattern, $normalized);
    }

    public function recommend(
        string $story,
        array $availableEquipment,
        string $pickupDate,
        string $returnDate
    ): array {
        if ($this->isOutOfScopeStory($story)) {
            return $this->outOfScopeResult();
        }

        $equipmentForPrompt = collect($availableEquipment)->map(fn (array $item) => [
            'id' => (int) $item['id'],
            'name' => $item['name'],
            'category' => $item['category'],
            'capacity' => $item['capacity'],
            'available_stock' => (int) ($item['available_stock'] ?? $item['available']),
        ])->values()->all();

        $nights = (int) Carbon::parse($pickupDate)->diffInDays(Carbon::parse($returnDate));
        $prompt = json_encode([
            'story' => $story,
            'pickup_date' => $pickupDate,
            'return_date' => $returnDate,
            'duration_nights' => $nights,
            'available_equipment' => $equipmentForPrompt,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        try {
            $response = Http::timeout(12)
                ->acceptJson()
                ->withToken(config('services.omni.key'))
                ->post(config('services.omni.endpoint'), [
                    'model' => config('services.omni.model'),
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'Anda hanya boleh membantu penyewaan alat camping. Baca jumlah peserta, lama malam, cuaca, dan pengecualian dari cerita. Jika cerita menyebut sudah punya alat tertentu, jangan rekomendasikan alat itu. Gunakan hanya equipment_id dari daftar tersedia dan jangan melebihi available_stock. Jangan pernah menilai keamanan jalur pendakian, memberikan peringatan jalur, atau mengklaim jalur aman/berbahaya. Kembalikan JSON valid tanpa markdown dengan format {"in_scope":true,"summary":"...","items":[{"equipment_id":1,"quantity":1,"reason":"..."}]}. Jika cerita di luar penyewaan alat camping, kembalikan {"in_scope":false,"summary":"Cerita di luar konteks penyewaan alat camping.","items":[]}.',
                        ],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature' => 0.2,
                ]);

            if (! $response->successful()) {
                throw new \RuntimeException('OmniRoute mengembalikan status HTTP '.$response->status());
            }

            $content = data_get($response->json(), 'choices.0.message.content');
            if (! is_string($content)) {
                throw new \RuntimeException('Respons OmniRoute tidak memiliki isi JSON.');
            }

            $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($decoded)
                || ! array_key_exists('in_scope', $decoded)
                || ! is_bool($decoded['in_scope'])
                || ! isset($decoded['items'])
                || ! is_array($decoded['items'])
                || ! is_string($decoded['summary'] ?? null)) {
                throw new \RuntimeException('Format JSON AI tidak sesuai.');
            }

            if (! $decoded['in_scope']) {
                AiRecommendationLog::create([
                    'status' => 'success',
                    'prompt' => $prompt,
                    'response' => $content,
                ]);

                return $this->outOfScopeResult();
            }

            $allowed = collect($equipmentForPrompt)->keyBy('id');
            $items = [];
            foreach ($decoded['items'] as $item) {
                if (! is_array($item)
                    || ! isset($item['equipment_id'], $item['quantity'])
                    || ! is_numeric($item['equipment_id'])
                    || ! is_numeric($item['quantity'])) {
                    continue;
                }

                $id = (int) $item['equipment_id'];
                $quantity = (int) $item['quantity'];
                $equipment = $allowed->get($id);
                if (! $equipment || $quantity < 1) {
                    continue;
                }

                if (isset($items[$id])) {
                    continue;
                }

                $items[$id] = [
                    'equipment_id' => $id,
                    'quantity' => min($quantity, (int) $equipment['available_stock']),
                    'reason' => $this->sanitizeSafetyClaims(is_string($item['reason'] ?? null) ? $item['reason'] : ''),
                ];
            }

            AiRecommendationLog::create([
                'status' => 'success',
                'prompt' => $prompt,
                'response' => $content,
            ]);

            return [
                'ai_available' => true,
                'in_scope' => true,
                'summary' => $this->sanitizeSafetyClaims($decoded['summary']),
                'items' => array_values($items),
            ];
        } catch (Throwable $exception) {
            AiRecommendationLog::create([
                'status' => 'error',
                'prompt' => $prompt,
                'response' => isset($response) ? $response->body() : null,
                'error_message' => $exception->getMessage(),
            ]);

            return [
                'ai_available' => false,
                'in_scope' => true,
                'items' => [],
                'message' => 'Saran AI belum tersedia. Silakan pilih alat secara manual.',
            ];
        }
    }

    private function outOfScopeResult(): array
    {
        return [
            'ai_available' => true,
            'in_scope' => false,
            'items' => [],
            'message' => 'Cerita di luar konteks penyewaan alat camping. Silakan ceritakan kebutuhan camping/pendakian atau pilih alat manual.',
        ];
    }

    private function sanitizeSafetyClaims(string $text): string
    {
        $sentences = preg_split('/(?<=[.!?])\s+/u', trim($text)) ?: [];
        $safeSentences = array_values(array_filter($sentences, function (string $sentence): bool {
            $claimPattern = '/(?:jalur|rute|lintasan).*(?:aman|berbahaya|riskan|risiko|selamat|keselamatan|keamanan|tidak aman)|(?:aman|berbahaya|riskan|risiko|selamat|keselamatan|keamanan).*(?:jalur|rute|lintasan)|(?:menilai|penilaian|peringatan|keamanan|keselamatan).*(?:jalur|rute|lintasan)/iu';

            return ! preg_match($claimPattern, $sentence);
        }));

        return trim(implode(' ', $safeSentences));
    }
}
