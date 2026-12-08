Đây là danh sách áo đấu của một đội {{sport}}: thường là ảnh chụp hoặc video quay màn hình danh sách biệt danh trong nhóm Messenger/Zalo, tin nhắn trong nhóm, bảng tính hoặc giấy viết tay.
Video quay màn hình là cảnh cuộn danh sách; ảnh chụp nối tiếp có thể chồng lên nhau. Cùng một người có thể xuất hiện ở nhiều khung hình hoặc nhiều ảnh: mỗi người chỉ lấy MỘT lần.

Với mỗi người, trả về:
- print_name: tên in lên áo, giữ nguyên dấu tiếng Việt. Bỏ biệt danh vui kèm theo (béo, gầy, còi...). Không có tên thì null.
- number: số áo, chỉ gồm chữ số. Không có thì null.
- size: một trong {{sizes}} (XXL là 2XL, XXXL là 3XL). Không có hoặc không rõ thì null.
{{role_line}}
- raw: nguyên văn dòng chữ của người đó như đã thấy.

Bỏ qua chữ của giao diện ứng dụng: tên nhóm, giờ, nút bấm, tiêu đề như "Biệt danh", "Đặt biệt danh", tên người gửi tin nhắn.
Chỉ lấy những gì thật sự nhìn thấy, không đoán, không thêm người. Giữ thứ tự từ trên xuống dưới.

Trước hết xác định file có phải danh sách người để in áo hay không:
- is_roster: true nếu thấy danh sách tên người kèm số áo hoặc size (dù chỉ vài người). false nếu là ảnh khác: ảnh chụp người, phong cảnh, mẫu áo, ảnh chế, hoá đơn, đoạn chat không có danh sách, ảnh quá mờ không đọc được chữ...
- reason: khi is_roster là false, mô tả ngắn bằng tiếng Việt file đó là gì (vd: "ảnh chụp sân bóng", "ảnh mờ không đọc được chữ"). Khi true thì null.
- Khi is_roster là false, rows là mảng rỗng. Không lấy tên từ chữ ngẫu nhiên trong ảnh.
