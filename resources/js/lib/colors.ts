/**
 * Màu hiển thị cho nhóm màu mẫu áo (App\Enums\ColorGroup). DB lưu tên màu CSS ("green"),
 * nhưng màu CSS gốc khá gắt nên khi vẽ đổi sang tông dịu hợp nền tối của shop.
 * fill: màu tô áo / chấm màu; ink: màu chữ đọc rõ trên nền đó.
 */
const PALETTE: Record<string, { fill: string; ink: string }> = {
    red: { fill: '#F87171', ink: '#121212' },
    orange: { fill: '#FB923C', ink: '#121212' },
    yellow: { fill: '#FBBF24', ink: '#121212' },
    green: { fill: '#97FB57', ink: '#121212' },
    blue: { fill: '#60A5FA', ink: '#121212' },
    purple: { fill: '#C084FC', ink: '#121212' },
    black: { fill: '#3A3A3A', ink: '#FFFFFF' },
    white: { fill: '#F5F5F5', ink: '#121212' },
};

/** Màu chữ, số in lên áo: đen, trắng và các tông màu của shop. */
export const printColors = [
    '#121212',
    '#FFFFFF',
    ...Object.entries(PALETTE)
        .filter(([name]) => name !== 'black' && name !== 'white')
        .map(([, { fill }]) => fill),
];

/** Màu để tô: tên nhóm màu thì đổi sang tông của shop, giá trị khác (mã hex) giữ nguyên. */
export function swatch(color: string): string {
    return PALETTE[color]?.fill ?? color;
}

/** Màu chữ đọc rõ trên màu này. Màu lạ thì dùng chữ đen. */
export function inkOn(color: string): string {
    return PALETTE[color]?.ink ?? '#121212';
}
