<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đơn {{ $code }} · {{ $status }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f4f0;font-family:Arial,Helvetica,sans-serif;color:#121212;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f0;padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border:2px solid #121212;">
                <tr>
                    <td style="background:#121212;color:#ffffff;padding:16px 24px;font-size:18px;font-weight:bold;letter-spacing:.5px;text-transform:uppercase;">
                        {{ $shopName }}
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px;">
                        <p style="margin:0 0 12px;font-size:15px;">Chào {{ $captain }},</p>
                        <p style="margin:0 0 16px;font-size:15px;line-height:1.5;">
                            Đơn <strong>{{ $code }}</strong> của đội <strong>{{ $team }}</strong> vừa chuyển sang:
                        </p>
                        <p style="margin:0 0 8px;">
                            <span style="display:inline-block;background:#97FB57;border:2px solid #121212;padding:6px 12px;font-size:16px;font-weight:bold;text-transform:uppercase;">{{ $status }}</span>
                        </p>
                        <p style="margin:0 0 16px;font-size:15px;line-height:1.5;">{{ $headline }}</p>

                        @if ($note)
                            <div style="margin:0 0 16px;border-left:4px solid #97FB57;background:#f4f4f0;padding:10px 14px;font-size:14px;line-height:1.5;">
                                <strong>Shop ghi chú:</strong><br>{!! nl2br(e($note)) !!}
                            </div>
                        @endif

                        <p style="margin:24px 0;">
                            <a href="{{ $trackUrl }}" style="display:inline-block;background:#121212;color:#ffffff;text-decoration:none;padding:12px 20px;font-weight:bold;font-size:15px;">Xem tiến độ đơn →</a>
                        </p>

                        <p style="margin:0 0 8px;font-size:13px;line-height:1.5;color:#555555;">
                            Link xem tiến độ gửi được cho cả đội:<br>
                            <a href="{{ $trackUrl }}" style="color:#121212;word-break:break-all;">{{ $trackUrl }}</a>
                        </p>
                        <p style="margin:0 0 8px;font-size:13px;line-height:1.5;color:#555555;">
                            Trang quản lý đơn (chỉ dành cho bạn, đừng gửi vào nhóm):<br>
                            <a href="{{ $manageUrl }}" style="color:#121212;word-break:break-all;">{{ $manageUrl }}</a>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="border-top:2px solid #121212;padding:14px 24px;font-size:12px;line-height:1.5;color:#555555;">
                        Bạn nhận email này vì đã để lại email khi đặt áo tại {{ $shopName }}.
                        @if ($zaloPhone)
                            Cần hỗ trợ, nhắn Zalo shop: {{ $zaloPhone }}.
                        @endif
                        Không muốn nhận nữa thì xoá email trong trang quản lý đơn.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
