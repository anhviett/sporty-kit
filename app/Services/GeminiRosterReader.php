<?php

namespace App\Services;

use App\Models\Sport;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use UnexpectedValueException;

/**
 * Đọc danh sách đội từ ảnh chụp màn hình hoặc video quay màn hình bằng Gemini API.
 *
 * Gemini trả thẳng từng người theo cột (tên in, số, size, vị trí); RosterParser::parseRows() chuẩn hoá và gắn cờ tiếp.
 * File nhỏ được gửi kèm trong request; tổng lớn hơn INLINE_LIMIT_BYTES thì tải qua Files API trước rồi xoá sau khi đọc.
 *
 * @phpstan-type ReadRow array{print_name: string|null, number: string|null, size: string|null, role: string|null, raw: string|null}
 */
class GeminiRosterReader
{
    private const string BASE_URL = 'https://generativelanguage.googleapis.com';

    /** Giới hạn gửi kèm của Gemini là 20MB cho cả request (base64 làm file to thêm khoảng 1/3), để dư cho an toàn. */
    private const int INLINE_LIMIT_BYTES = 12 * 1024 * 1024;

    /** Câu lệnh gửi Gemini; {{sport}}, {{sizes}}, {{role_line}} được điền theo môn trong prompt(). */
    private const string PROMPT_PATH = 'prompts/gemini/convert-list-player.md';

    /** Chờ tối đa bao lâu để Gemini xử lý xong video vừa tải lên. */
    private const int PROCESSING_TIMEOUT_SECONDS = 90;

    public function isConfigured(): bool
    {
        return filled(config('services.gemini.key'));
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return list<ReadRow>
     *
     * @throws ConnectionException
     * @throws RequestException
     * @throws NotARosterException khi file không phải danh sách đội
     * @throws UnexpectedValueException khi Gemini không trả được danh sách hợp lệ
     */
    public function read(array $files, Sport $sport): array
    {
        $totalBytes = array_sum(array_map(fn (UploadedFile $file): int => (int) $file->getSize(), $files));
        $sendInline = $totalBytes <= self::INLINE_LIMIT_BYTES;
        $uploadedNames = [];

        try {
            $parts = [];

            foreach ($files as $file) {
                if ($sendInline) {
                    $parts[] = ['inline_data' => ['mime_type' => $this->mimeType($file), 'data' => base64_encode($file->getContent())]];

                    continue;
                }

                $uploaded = $this->upload($file);
                $uploadedNames[] = $uploaded['name'];
                $parts[] = ['file_data' => ['mime_type' => $uploaded['mimeType'], 'file_uri' => $uploaded['uri']]];
            }

            $parts[] = ['text' => $this->prompt($sport)];

            $response = $this->client()
                ->timeout(180)
                ->post('/v1beta/models/'.config('services.gemini.model').':generateContent', [
                    'contents' => [['role' => 'user', 'parts' => $parts]],
                    'generationConfig' => [
                        'temperature' => 0,
                        'responseMimeType' => 'application/json',
                        'responseSchema' => $this->responseSchema(),
                    ],
                ])
                ->throw();
        } finally {
            foreach ($uploadedNames as $name) {
                // File trên Gemini tự hết hạn sau 48 giờ; xoá ngay cho gọn, lỗi thì bỏ qua.
                rescue(fn () => $this->client()->delete('/v1beta/'.$name), report: false);
            }
        }

        $decoded = json_decode((string) $response->json('candidates.0.content.parts.0.text'), true);

        if (! is_array($decoded) || ! is_array($decoded['rows'] ?? null)) {
            throw new UnexpectedValueException('Gemini không trả về danh sách: '.$response->json('candidates.0.finishReason', 'không rõ lý do'));
        }

        if (($decoded['is_roster'] ?? true) === false) {
            throw new NotARosterException(is_string($decoded['reason'] ?? null) ? trim($decoded['reason']) : '');
        }

        return array_values(array_filter($decoded['rows'], 'is_array'));
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(self::BASE_URL)
            ->withHeaders(['x-goog-api-key' => (string) config('services.gemini.key')])
            ->acceptJson();
    }

    /**
     * Tải một file lên Files API (kiểu resumable: xin link tải, rồi gửi nội dung), chờ đến khi Gemini xử lý xong.
     *
     * @return array{name: string, uri: string, mimeType: string, state?: string}
     */
    private function upload(UploadedFile $file): array
    {
        $mimeType = $this->mimeType($file);

        $uploadUrl = $this->client()
            ->withHeaders([
                'X-Goog-Upload-Protocol' => 'resumable',
                'X-Goog-Upload-Command' => 'start',
                'X-Goog-Upload-Header-Content-Length' => (string) $file->getSize(),
                'X-Goog-Upload-Header-Content-Type' => $mimeType,
            ])
            ->post('/upload/v1beta/files', ['file' => ['display_name' => 'roster']])
            ->throw()
            ->header('X-Goog-Upload-URL');

        if ($uploadUrl === '') {
            throw new UnexpectedValueException('Gemini không trả về link tải file lên.');
        }

        $uploaded = Http::withHeaders(['X-Goog-Upload-Offset' => '0', 'X-Goog-Upload-Command' => 'upload, finalize'])
            ->withBody($file->getContent(), $mimeType)
            ->timeout(180)
            ->post($uploadUrl)
            ->throw()
            ->json('file');

        // Video cần vài giây để Gemini xử lý (PROCESSING) trước khi dùng được (ACTIVE).
        $waited = 0;

        while (($uploaded['state'] ?? 'ACTIVE') === 'PROCESSING') {
            if ($waited >= self::PROCESSING_TIMEOUT_SECONDS) {
                throw new UnexpectedValueException('Gemini xử lý video quá lâu.');
            }

            Sleep::for(2)->seconds();
            $waited += 2;
            $uploaded = $this->client()->get('/v1beta/'.$uploaded['name'])->throw()->json();
        }

        if (($uploaded['state'] ?? null) === 'FAILED') {
            throw new UnexpectedValueException('Gemini không xử lý được file.');
        }

        return $uploaded;
    }

    /**
     * Câu lệnh cho Gemini (resources/prompts/gemini/convert-list-player.md), điền bảng size và vị trí của môn.
     */
    private function prompt(Sport $sport): string
    {
        $sizes = implode(', ', $sport->setting('sizes', ['S', 'M', 'L', 'XL', '2XL', '3XL']));
        $roles = $sport->setting('roles') ?? [];
        $roleLine = $roles === []
            ? '- role: luôn để null.'
            : '- role: một trong các mã '.collect($roles)->map(fn (string $label, string $code): string => $code.' ('.$label.')')->implode(', ').'; không ghi rõ thì null.';

        return strtr(file_get_contents(resource_path(self::PROMPT_PATH)), [
            '{{sport}}' => $sport->name,
            '{{sizes}}' => $sizes,
            '{{role_line}}' => $roleLine,
        ]);
    }

    /**
     * Khuôn JSON bắt buộc Gemini trả về (OpenAPI schema rút gọn của Gemini).
     *
     * @return array<string, mixed>
     */
    private function responseSchema(): array
    {
        $nullableString = ['type' => 'STRING', 'nullable' => true];

        return [
            'type' => 'OBJECT',
            'properties' => [
                'is_roster' => ['type' => 'BOOLEAN'],
                'reason' => $nullableString,
                'rows' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'print_name' => $nullableString,
                            'number' => $nullableString,
                            'size' => $nullableString,
                            'role' => $nullableString,
                            'raw' => $nullableString,
                        ],
                        'required' => ['print_name', 'number', 'size', 'role', 'raw'],
                    ],
                ],
            ],
            'required' => ['is_roster', 'reason', 'rows'],
            'propertyOrdering' => ['is_roster', 'reason', 'rows'],
        ];
    }

    /** Điện thoại hay gửi video .mov là video/quicktime; Gemini cần đúng mime type. */
    private function mimeType(UploadedFile $file): string
    {
        return $file->getMimeType() ?? 'application/octet-stream';
    }
}
