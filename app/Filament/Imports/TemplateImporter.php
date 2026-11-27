<?php

namespace App\Filament\Imports;

use App\Filament\Resources\Templates\Schemas\TemplateForm;
use App\Models\Sport;
use App\Models\Template;
use App\Services\SpreadsheetReader;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Nhập mẫu áo. Mẫu trùng môn + tên được cập nhật, không tạo bản sao.
 * Ảnh mẫu vẫn tải lên ở trang sửa mẫu.
 */
class TemplateImporter extends SpreadsheetImporter
{
    /** @var Collection<int, Sport>|null */
    private ?Collection $sports = null;

    public static function model(): string
    {
        return Template::class;
    }

    public static function label(): string
    {
        return 'mẫu áo';
    }

    public static function columns(): array
    {
        return [
            'sport' => ['label' => 'Môn', 'aliases' => ['sport', 'mã môn'], 'required' => true, 'example' => 'Bóng đá'],
            'name' => ['label' => 'Tên mẫu', 'aliases' => ['tên', 'name'], 'required' => true, 'example' => 'Mẫu 31 · Sọc ngang'],
            'color' => ['label' => 'Màu chính', 'aliases' => ['màu', 'color'], 'example' => '#97FB57'],
            'color_group' => ['label' => 'Nhóm màu', 'aliases' => ['color group'], 'example' => 'Xanh'],
            'sort_order' => ['label' => 'Thứ tự', 'aliases' => ['sort order'], 'example' => '10'],
            'is_active' => ['label' => 'Đang bán', 'aliases' => ['active', 'is active'], 'example' => 'Có'],
        ];
    }

    protected function saveRow(array $data): bool
    {
        $sport = $this->findSport((string) $data['sport']);
        $template = Template::query()->firstOrNew(['sport_id' => $sport->id, 'name' => trim((string) $data['name'])]);

        if ($data['color'] !== null) {
            $color = '#'.ltrim($data['color'], '#');

            if (! preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
                throw new InvalidArgumentException('"Màu chính" phải là mã màu dạng #97FB57, đang là "'.$data['color'].'".');
            }

            $template->color = strtoupper($color);
        }

        if ($data['color_group'] !== null) {
            $template->color_group = $this->findColorGroup($data['color_group']);
        }

        if ($data['sort_order'] !== null) {
            $template->sort_order = $this->toAmount($data['sort_order'], 'Thứ tự') ?? 0;
        }

        $template->is_active = $this->toBool($data['is_active'], $template->exists ? $template->is_active : true);

        $isNew = ! $template->exists;
        $template->save();

        return $isNew;
    }

    /** Nhận mã môn ("football") hoặc tên môn ("Bóng đá"). */
    private function findSport(string $value): Sport
    {
        $this->sports ??= Sport::query()->get();
        $needle = SpreadsheetReader::normalize($value);

        return $this->sports->first(fn (Sport $sport): bool => in_array($needle, [SpreadsheetReader::normalize($sport->code), SpreadsheetReader::normalize($sport->name)], true))
            ?? throw new InvalidArgumentException('không có môn "'.$value.'". Dùng một trong: '.$this->sports->pluck('name')->join(', ').'.');
    }

    private function findColorGroup(string $value): string
    {
        $needle = SpreadsheetReader::normalize($value);

        foreach (TemplateForm::COLOR_GROUPS as $code => $label) {
            if ($needle === $code || $needle === SpreadsheetReader::normalize($label)) {
                return $code;
            }
        }

        throw new InvalidArgumentException('"Nhóm màu" chỉ nhận: '.implode(', ', TemplateForm::COLOR_GROUPS).'.');
    }
}
