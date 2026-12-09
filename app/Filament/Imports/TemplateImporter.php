<?php

namespace App\Filament\Imports;

use App\Enums\ColorGroup;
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
            'color_groups' => ['label' => 'Nhóm màu', 'aliases' => ['màu', 'color', 'color groups'], 'example' => 'Đỏ, Đen'],
            'sort_order' => ['label' => 'Thứ tự', 'aliases' => ['sort order'], 'example' => '10'],
            'is_active' => ['label' => 'Đang bán', 'aliases' => ['active', 'is active'], 'example' => 'Có'],
        ];
    }

    protected function saveRow(array $data): bool
    {
        $sport = $this->findSport((string) $data['sport']);
        $template = Template::query()->firstOrNew(['sport_id' => $sport->id, 'name' => trim((string) $data['name'])]);

        if ($data['color_groups'] !== null) {
            $template->color_groups = $this->findColorGroups($data['color_groups']);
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

    /**
     * Nhận nhiều nhóm màu cách nhau bởi dấu phẩy, chấm phẩy hoặc "/", theo tên ("Đỏ") hoặc mã ("red").
     *
     * @return list<string>
     */
    private function findColorGroups(string $value): array
    {
        $groups = [];

        foreach (preg_split('/[,;\/]+/', $value) ?: [] as $part) {
            $needle = SpreadsheetReader::normalize($part);

            if ($needle === '') {
                continue;
            }

            $group = collect(ColorGroup::cases())->first(fn (ColorGroup $group): bool => in_array($needle, [$group->value, SpreadsheetReader::normalize($group->label())], true))
                ?? throw new InvalidArgumentException('"Nhóm màu" chỉ nhận: '.collect(ColorGroup::cases())->map->label()->join(', ').'.');

            $groups[] = $group->value;
        }

        return array_values(array_unique($groups));
    }
}
