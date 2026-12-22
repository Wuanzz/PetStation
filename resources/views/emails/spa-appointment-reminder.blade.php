<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isUrgent2h ? 'Nhắc lịch hẹn Spa sát giờ (còn dưới 2 giờ)' : 'Nhắc lịch hẹn Spa' }} - PetStation</title>
</head>
<body style="margin:0;padding:0;background-color:#f5f5f4;font-family:'Segoe UI',Arial,sans-serif;color:#1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f5f5f4;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e7e5e4;">
                    <tr>
                        <td style="background:{{ $isUrgent2h ? 'linear-gradient(135deg,#b45309,#d97706)' : 'linear-gradient(135deg,#0f766e,#0d9488)' }};padding:24px 28px;color:#ffffff;">
                            <p style="margin:0;font-size:12px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:{{ $isUrgent2h ? '#fef3c7' : '#ccfbf1' }};">
                                {{ $isUrgent2h ? 'PetStation Spa · Nhắc sát giờ (mốc 2h)' : 'PetStation Spa · Nhắc trước 24h' }}
                            </p>
                            <h1 style="margin:8px 0 0;font-size:22px;line-height:1.3;font-weight:800;color:#ffffff;">
                                {{ $isUrgent2h ? 'Còn chưa đầy 2 giờ nữa đến lịch hẹn Spa' : 'Nhắc lịch hẹn Spa sắp tới' }}
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">
                                Xin chào <strong>{{ $customerName }}</strong>,
                            </p>
                            <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#475569;">
                                @if($isUrgent2h)
                                    Còn chưa đầy <strong>2 giờ</strong> nữa là đến lịch hẹn chăm sóc Spa của bé tại PetStation. Quý khách vui lòng thu xếp thời gian để đưa bé đến đúng giờ nhé:
                                @else
                                    PetStation trân trọng nhắc lịch chăm sóc Spa của bé trong vòng 24 giờ tới. Thông tin chi tiết lịch hẹn của quý khách:
                                @endif
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px;">
                                <tr>
                                    <td style="padding:6px 12px;font-size:13px;color:#64748b;width:38%;">Mã lịch hẹn</td>
                                    <td style="padding:6px 12px;font-size:14px;font-weight:700;color:#ea580c;font-family:monospace;">{{ $appointment->booking_code }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 12px;font-size:13px;color:#64748b;">Bé thú cưng</td>
                                    <td style="padding:6px 12px;font-size:14px;font-weight:700;color:#0f172a;">{{ $petName }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 12px;font-size:13px;color:#64748b;">Dịch vụ</td>
                                    <td style="padding:6px 12px;font-size:14px;font-weight:700;color:#0f172a;">{{ $serviceName }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 12px;font-size:13px;color:#64748b;">Thời gian hẹn</td>
                                    <td style="padding:6px 12px;font-size:14px;font-weight:700;color:{{ $isUrgent2h ? '#b45309' : '#0f766e' }};">{{ $formattedTime }} · {{ $formattedDate }}</td>
                                </tr>
                            </table>

                            <div style="margin:20px 0;padding:14px 16px;background-color:{{ $isUrgent2h ? '#fffbeb' : '#f0fdfa' }};border-left:4px solid {{ $isUrgent2h ? '#d97706' : '#0d9488' }};border-radius:8px;font-size:14px;line-height:1.6;color:{{ $isUrgent2h ? '#92400e' : '#115e59' }};">
                                <strong>Lưu ý chuẩn bị:</strong> Quý khách vui lòng đưa bé đến trước giờ hẹn <strong>10–15 phút</strong> để nhân viên tiếp nhận, kiểm tra tình trạng lông/da và chuẩn bị không gian chăm sóc tốt nhất cho bé.
                            </div>

                            <p style="margin:24px 0 8px;">
                                <a href="{{ $appointmentsUrl }}" style="display:inline-block;background-color:{{ $isUrgent2h ? '#b45309' : '#0f766e' }};color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;padding:12px 22px;border-radius:10px;">Xem lịch hẹn của tôi</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px;background-color:#fafaf9;border-top:1px solid #e7e5e4;font-size:12px;color:#64748b;">
                            Email được gửi tự động từ hệ thống PetStation. Trân trọng cảm ơn quý khách đã tin tưởng!
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
