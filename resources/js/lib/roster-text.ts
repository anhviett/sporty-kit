/**
 * Ghép danh sách đội thành đoạn chữ để đội trưởng dán vào nhóm Zalo/Messenger cho cả đội tự soát.
 *
 * FC ABC · #0012
 * 15 người · chỉ in số · chữ trắng
 *
 * 1. Số 7 · ĐỨC ANH · 2XL
 * 2. Số ? · LÊ PHÚ THIỆN · chưa có size
 *
 * Size: 3 S · 5 M · 4 L
 * Còn thiếu: 1 người chưa có số, 1 người chưa có size
 */
export type RosterTextMember = { number: string | null; name: string | null; size: string | null }

export type RosterTextInput = {
  team: string
  code?: string | null
  printMode: string // App\Enums\PrintMode
  printColor?: string | null // App\Enums\PrintColor
  sizes?: string[] // thứ tự size của môn, để dòng tổng hợp xếp S → 3XL
  members: RosterTextMember[]
}

const blank = (value: string | null | undefined) => !value || !value.trim()

export function rosterText({ team, code, printMode, printColor, sizes = [], members }: RosterTextInput): string {
  const nameRequired = printMode !== 'number_only'
  const mode = nameRequired ? 'in tên + số' : 'chỉ in số'
  const color = printColor === 'black' ? 'chữ đen' : printColor === 'white' ? 'chữ trắng' : null

  // Xếp theo số áo để mỗi người dễ tìm dòng của mình; người chưa có số xuống cuối.
  const sorted = [...members].sort((a, b) => {
    const x = blank(a.number) ? Infinity : Number(a.number)
    const y = blank(b.number) ? Infinity : Number(b.number)
    return x - y
  })

  const lines = sorted.map((member, index) => {
    const number = blank(member.number) ? 'Số ?' : `Số ${member.number}`
    const name = blank(member.name) ? (nameRequired ? 'chưa có tên' : null) : member.name
    const size = blank(member.size) ? 'chưa có size' : member.size
    return `${index + 1}. ${[number, name, size].filter(Boolean).join(' · ')}`
  })

  const counts = new Map<string, number>()
  for (const member of members) {
    if (!blank(member.size)) counts.set(member.size!, (counts.get(member.size!) ?? 0) + 1)
  }
  const order = (size: string) => (sizes.includes(size) ? sizes.indexOf(size) : sizes.length)
  const summary = [...counts.entries()]
    .sort((a, b) => order(a[0]) - order(b[0]))
    .map(([size, count]) => `${count} ${size}`)
    .join(' · ')

  const missing = [
    [members.filter((m) => blank(m.number)).length, 'chưa có số'],
    [nameRequired ? members.filter((m) => blank(m.name)).length : 0, 'chưa có tên'],
    [members.filter((m) => blank(m.size)).length, 'chưa có size'],
  ]
    .filter(([count]) => count)
    .map(([count, label]) => `${count} người ${label}`)
    .join(', ')

  return [
    [team, code].filter(Boolean).join(' · '),
    [`${members.length} người`, mode, color].filter(Boolean).join(' · '),
    '',
    ...lines,
    '',
    summary ? `Size: ${summary}` : null,
    missing ? `Còn thiếu: ${missing}` : null,
  ]
    .filter((line) => line !== null)
    .join('\n')
    .trim()
}

/**
 * Chép vào bộ nhớ tạm. navigator.clipboard chỉ có trên HTTPS (hoặc localhost);
 * mở bằng IP trong mạng nội bộ thì dùng cách cũ qua ô chữ ẩn.
 */
export async function copyText(text: string): Promise<boolean> {
  try {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(text)
      return true
    }
  } catch {
    // Trình duyệt chặn: thử cách cũ bên dưới.
  }

  const area = document.createElement('textarea')
  area.value = text
  area.setAttribute('readonly', '')
  area.style.position = 'fixed'
  area.style.opacity = '0'
  document.body.appendChild(area)
  area.select()
  area.setSelectionRange(0, text.length)
  const ok = document.execCommand('copy')
  area.remove()
  return ok
}
