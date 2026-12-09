<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Link quản lý đơn</title>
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
                            Bạn vừa yêu cầu lấy lại link quản lý đơn ở trang Tìm lại đơn. Bấm vào đơn của đội để mở lại:
                        </p>

                        @foreach ($orders as $order)
                            <div style="margin:0 0 12px;border:2px solid #121212;padding:12px 14px;">
                                <p style="margin:0 0 4px;font-size:15px;"><strong>{{ $order['code'] }}</strong> · {{ $order['team'] }}</p>
                                <p style="margin:0 0 10px;font-size:13px;color:#555555;">Trạng thái: {{ $order['status'] }}</p>
                                <a href="{{ $order['manageUrl'] }}" style="display:inline-block;background:#121212;color:#ffffff;text-decoration:none;padding:10px 16px;font-weight:bold;font-size:14px;">Mở trang quản lý đơn →</a>
                            </div>
                        @endforeach

                        <p style="margin:16px 0 0;font-size:13px;line-height:1.5;color:#555555;">
                            Link quản lý chỉ dành cho bạn, đừng gửi vào nhóm. Nếu bạn không yêu cầu, cứ bỏ qua email này.
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="border-top:2px solid #121212;padding:14px 24px;font-size:12px;line-height:1.5;color:#555555;">
                        Bạn nhận email này vì đã để lại email khi đặt áo tại {{ $shopName }}.
                        @if ($zaloPhone)
                            Cần hỗ trợ, nhắn Zalo shop: {{ $zaloPhone }}.
                        @endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
